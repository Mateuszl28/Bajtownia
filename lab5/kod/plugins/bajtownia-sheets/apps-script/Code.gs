/**
 * Bajtownia — most między sklepem a Arkuszem Google (wariant Apps Script).
 *
 * Wklej do: Arkusz → Rozszerzenia → Apps Script. W „Ustawieniach projektu →
 * Właściwości skryptu” dodaj TOKEN (ta sama wartość co BAJTOWNIA_SHEETS_TOKEN
 * w wp-config.php). Wdróż jako aplikację internetową: „Wykonaj jako: ja”,
 * „Kto ma dostęp: każdy”. Adres /exec wpisz w wp-config.php jako
 * BAJTOWNIA_SHEETS_WEBAPP_URL.
 *
 * Wszystkie żądania to POST z JSON-em: { token, action, ... }.
 * Token jest w treści, nie w adresie, więc nie trafia do logów serwera.
 */

const SHEET_ORDERS = 'Zamowienia';
const SHEET_PRODUCTS = 'Produkty';
const ORDER_HEADERS = ['Nr', 'Data', 'Miasto', 'Pozycje', 'Kwota', 'Status', 'Weryfikacja', 'Aktualizacja'];
// Zakładki, do których WordPress może dopisywać wiersze akcją 'append' (lista dozwolonych).
const APPEND_SHEETS = {
  Faktury: ['Numer', 'Wystawiona', 'Termin', 'Sprzedawca', 'NIP', 'Netto', 'VAT', 'Brutto', 'Waluta', 'Pozycji', 'Status'],
  FakturyPozycje: ['Numer faktury', 'Nazwa', 'Ilość', 'Cena netto', 'VAT %', 'Netto', 'VAT', 'Brutto'],
};

function doPost(e) {
  let data;
  try {
    data = JSON.parse(e.postData.contents);
  } catch (err) {
    return reply_({ ok: false, error: 'bad_json' });
  }

  const token = PropertiesService.getScriptProperties().getProperty('TOKEN');
  if (!token || data.token !== token) {
    return reply_({ ok: false, error: 'forbidden' });
  }

  switch (data.action) {
    case 'ping':
      return reply_({ ok: true, title: SpreadsheetApp.getActive().getName() });
    case 'append_order':
      return reply_(appendOrder_(data.row));
    case 'products':
      return reply_(readProducts_());
    case 'update_status':
      return reply_(updateStatus_(String(data.number), String(data.status)));
    case 'order_status':
      return reply_(orderStatus_(String(data.number), String(data.verify)));
    case 'append':
      return reply_(appendRows_(String(data.sheet), data.rows));
    default:
      return reply_({ ok: false, error: 'unknown_action' });
  }
}

/** Dopisuje zamówienie; ten sam numer zamówienia nie trafi do arkusza dwa razy. */
function appendOrder_(row) {
  if (!Array.isArray(row) || row.length < 2) {
    return { ok: false, error: 'bad_row' };
  }
  const lock = LockService.getScriptLock();
  lock.waitLock(10000); // dwa równoległe eksporty nie zapiszą duplikatu
  try {
    const sheet = sheetOrCreate_(SHEET_ORDERS, ORDER_HEADERS);
    const last = sheet.getLastRow();
    if (last > 1) {
      const numbers = sheet.getRange(2, 1, last - 1, 1).getValues().map(r => String(r[0]));
      if (numbers.indexOf(String(row[0])) !== -1) {
        return { ok: true, duplicate: true };
      }
    }
    sheet.appendRow(row.map(safe_));
    return { ok: true };
  } finally {
    lock.releaseLock();
  }
}

/** Zwraca wiersze zakładki Produkty: [SKU, Cena, Stan] jako tekst, tak jak je widać. */
function readProducts_() {
  const sheet = sheetOrCreate_(SHEET_PRODUCTS, ['SKU', 'Cena', 'Stan']);
  const last = sheet.getLastRow();
  const rows = last > 1 ? sheet.getRange(2, 1, last - 1, 3).getDisplayValues() : [];
  return { ok: true, rows: rows };
}

/** Zmienia status zamówienia (kolumna F) i datę aktualizacji (H). */
function updateStatus_(number, status) {
  const sheet = sheetOrCreate_(SHEET_ORDERS, ORDER_HEADERS);
  const row = findOrderRow_(sheet, number);
  if (!row) {
    return { ok: false, error: 'not_found' };
  }
  sheet.getRange(row, 6).setValue(status);
  sheet.getRange(row, 8).setValue(new Date());
  return { ok: true };
}

/**
 * Status zamówienia dla czatbota: tylko gdy skrót e-maila klienta się zgadza.
 * Zwraca wyłącznie status, datę, kwotę i liczbę pozycji — bez danych osobowych.
 */
function orderStatus_(number, verify) {
  const sheet = sheetOrCreate_(SHEET_ORDERS, ORDER_HEADERS);
  const row = findOrderRow_(sheet, number);
  if (!row) {
    return { ok: true, found: false };
  }
  const v = sheet.getRange(row, 1, 1, 8).getDisplayValues()[0];
  if (!verify || v[6] !== verify) {
    return { ok: true, found: false }; // ta sama odpowiedź co przy braku zamówienia: nie zdradza, że numer istnieje
  }
  return { ok: true, found: true, number: v[0], date: v[1], items: v[3], total: v[4], status: v[5], updated: v[7] };
}

function findOrderRow_(sheet, number) {
  const last = sheet.getLastRow();
  if (last < 2) {
    return 0;
  }
  const numbers = sheet.getRange(2, 1, last - 1, 1).getValues().map(r => String(r[0]));
  const i = numbers.indexOf(number);
  return i === -1 ? 0 : i + 2;
}

/** Dopisuje wiersze do zakładki z listy dozwolonych (np. faktury z pluginu AI). */
function appendRows_(name, rows) {
  if (!APPEND_SHEETS[name]) {
    return { ok: false, error: 'sheet_not_allowed' };
  }
  if (!Array.isArray(rows) || !rows.length || rows.length > 200) {
    return { ok: false, error: 'bad_rows' };
  }
  const sheet = sheetOrCreate_(name, APPEND_SHEETS[name]);
  const width = APPEND_SHEETS[name].length;
  const clean = rows.map(r => (Array.isArray(r) ? r : []).slice(0, width).concat(Array(width).fill('')).slice(0, width)
    .map(safe_));
  sheet.getRange(sheet.getLastRow() + 1, 1, clean.length, width).setValues(clean);
  return { ok: true, added: clean.length };
}

function sheetOrCreate_(name, headers) {
  const ss = SpreadsheetApp.getActive();
  let sheet = ss.getSheetByName(name);
  if (!sheet) {
    sheet = ss.insertSheet(name);
    sheet.appendRow(headers);
    sheet.setFrozenRows(1);
  }
  return sheet;
}

/** Tekst zaczynający się od =, +, -, @ arkusz potraktowałby jako formułę: wstrzyknięcie formuły z danych klienta. */
function safe_(c) {
  return typeof c === 'string' && /^[=+\-@]/.test(c) ? "'" + c : c;
}

function reply_(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj)).setMimeType(ContentService.MimeType.JSON);
}
