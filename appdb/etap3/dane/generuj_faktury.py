"""Generuje testowe faktury PDF (fikcyjne firmy) do sprawdzenia ekstrakcji.

1. poprawna faktura, 3 pozycje, VAT 23%
2. błąd sumy: suma brutto na fakturze zawyżona o 100 zł
3. błędny NIP sprzedawcy (zła cyfra kontrolna) i dwie stawki VAT
4. skan: faktura zapisana jako obraz (bez warstwy tekstowej), lekko obrócona
"""
import subprocess, tempfile
from pathlib import Path
import pymupdf

OUT = Path(__file__).parent / "faktury"
CHROME = r"C:\Program Files\Google\Chrome\Application\chrome.exe"
NABYWCA = ("Bajtownia sp. z o.o.", "ul. Przykładowa 1, 00-001 Warszawa", "5260001246")


def nip_ok(n):
    w = [6, 5, 7, 2, 3, 4, 5, 6, 7]
    return sum(int(n[i]) * w[i] for i in range(9)) % 11 == int(n[9])


def zl(v):
    return f"{v:,.2f}".replace(",", " ").replace(".", ",")


def html(f):
    rows, sn, sv, sb = "", 0, 0, 0
    for i, (name, qty, price, vat) in enumerate(f["poz"], 1):
        n = round(qty * price, 2); v = round(n * vat / 100, 2); b = round(n + v, 2)
        sn += n; sv += v; sb += b
        rows += f"<tr><td>{i}</td><td>{name}</td><td>{qty}</td><td>szt.</td><td>{zl(price)}</td><td>{vat}%</td><td>{zl(n)}</td><td>{zl(v)}</td><td>{zl(b)}</td></tr>"
    sb_shown = sb + f.get("blad_brutto", 0)
    return f"""<!doctype html><meta charset=utf-8><style>
body{{font:10pt 'Segoe UI',sans-serif;margin:16mm;color:#222}} h1{{font-size:18pt;margin:0}} .top{{display:flex;justify-content:space-between}}
.box{{width:46%;border:1px solid #bbb;padding:8px 10px;margin-top:14px}} .box b{{display:block;font-size:8pt;color:#666;text-transform:uppercase}}
table{{width:100%;border-collapse:collapse;margin-top:16px}} th,td{{border:1px solid #bbb;padding:4px 6px;text-align:right}} th{{background:#eee}} td:nth-child(2),th:nth-child(2){{text-align:left}}
.sum{{width:55%;margin-left:auto}} .pay{{margin-top:18px}}</style>
<div class=top><div><h1>Faktura VAT</h1><p>Nr <b>{f['nr']}</b></p></div><div style='text-align:right'>Data wystawienia: {f['data']}<br>Data sprzedaży: {f['data']}<br>Miejsce: {f['miasto']}</div></div>
<div class=top><div class=box><b>Sprzedawca</b>{f['sprz'][0]}<br>{f['sprz'][1]}<br>NIP: {f['sprz'][2]}</div><div class=box><b>Nabywca</b>{NABYWCA[0]}<br>{NABYWCA[1]}<br>NIP: {NABYWCA[2]}</div></div>
<table><tr><th>Lp.</th><th>Nazwa</th><th>Ilość</th><th>J.m.</th><th>Cena netto</th><th>VAT</th><th>Wartość netto</th><th>Kwota VAT</th><th>Wartość brutto</th></tr>{rows}</table>
<table class=sum><tr><th>Razem netto</th><th>VAT</th><th>Razem brutto</th></tr><tr><td>{zl(sn)}</td><td>{zl(sv)}</td><td><b>{zl(sb_shown)} PLN</b></td></tr></table>
<div class=pay>Sposób płatności: przelew<br>Termin płatności: <b>{f['termin']}</b><br>Nr konta: {f['konto']}<br><br><b>Do zapłaty: {zl(sb_shown)} PLN</b></div>"""


FAKTURY = [
    dict(plik="1-poprawna.pdf", nr="FV/2026/12/041", data="2026-12-02", termin="2026-12-16", miasto="Wrocław",
         sprz=("Delta Komponenty sp. z o.o. (firma fikcyjna)", "ul. Testowa 12, 50-001 Wrocław", "8971023456"),
         konto="11 1020 3040 0000 1234 5678 9012",
         poz=[("Dysk SSD NVMe 1 TB, M.2 2280", 10, 239.00, 23), ("Pamięć DDR5 2×16 GB 6000 MHz", 5, 329.00, 23), ("Kabel DisplayPort 1.4, 2 m", 20, 18.50, 23)]),
    dict(plik="2-blad-sumy.pdf", nr="12/2026/KX", data="2026-12-05", termin="2026-12-19", miasto="Łódź",
         sprz=("Kabelmax s.c. (firma fikcyjna)", "ul. Próbna 3, 90-001 Łódź", "7251357909"),
         konto="22 1140 2004 0000 3102 7654 3210", blad_brutto=100.00,
         poz=[("Przedłużacz listwa 6 gniazd", 15, 42.00, 23), ("Kabel HDMI 2.1, 3 m", 30, 24.90, 23)]),
    dict(plik="3-zly-nip.pdf", nr="FA 2026/0388", data="2026-12-08", termin="2026-12-22", miasto="Gdańsk",
         sprz=("Biuro Serwisowe Omega (firma fikcyjna)", "ul. Wzorcowa 7, 80-001 Gdańsk", "5832104753"),
         konto="33 1050 1764 1000 0090 3011 2244",
         poz=[("Usługa serwisowa: diagnostyka laptopów", 4, 150.00, 23), ("Książka: Naprawa sprzętu komputerowego", 2, 89.00, 5)]),
    dict(plik="4-skan.pdf", nr="FV 77/12/2026", data="2026-12-10", termin="2026-12-24", miasto="Kraków",
         sprz=("Sigma Peryferia sp. z o.o. (firma fikcyjna)", "ul. Przykładowa 99, 30-001 Kraków", "6762450087"),
         konto="44 1160 2202 0000 0004 5678 1122",
         poz=[("Mysz bezprzewodowa ergonomiczna", 12, 79.00, 23), ("Klawiatura mechaniczna TKL", 6, 189.00, 23), ("Podkładka pod mysz XL", 12, 29.00, 23)]),
]

for f in FAKTURY:
    for side in ("sprz",):
        print(f["plik"], "NIP sprzedawcy", f[side][2], "poprawny" if nip_ok(f[side][2]) else "NIEPOPRAWNY")
    with tempfile.TemporaryDirectory() as tmp:
        src = Path(tmp) / "f.html"; src.write_text(html(f), encoding="utf-8")
        out = OUT / f["plik"]
        subprocess.run([CHROME, "--headless=new", "--no-pdf-header-footer", f"--user-data-dir={tmp}\\p", f"--print-to-pdf={out}", src.as_uri()], check=True, capture_output=True, timeout=120)
    if "skan" in f["plik"]:
        d = pymupdf.open(out); pix = d[0].get_pixmap(dpi=110, colorspace=pymupdf.csGRAY); d.close()
        from PIL import Image, ImageFilter
        img = Image.frombytes("L", (pix.width, pix.height), pix.samples).rotate(1.2, expand=False, fillcolor=245).filter(ImageFilter.GaussianBlur(0.6))
        tmpimg = OUT / "_skan.jpg"; img.save(tmpimg, quality=60)
        doc = pymupdf.open(); page = doc.new_page(width=595, height=842); page.insert_image(page.rect, filename=str(tmpimg)); doc.save(out); tmpimg.unlink()
print("NIP nabywcy", NABYWCA[2], nip_ok(NABYWCA[2]))
