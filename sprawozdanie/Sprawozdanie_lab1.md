# Sprawozdanie 1: środowisko, repozytorium i szkielet projektu

**Autor:** Mateusz Łagocki
**Projekt:** sklep internetowy **Bajtownia** (branża IT: sprzęt i akcesoria komputerowe)
**Repozytorium:** https://github.com/Mateuszl28/Bajtownia (tag `lab1`)
**Środowisko:** LocalWP, WordPress 7.2, PHP 8.2.29, nginx 1.26.1, MySQL 8.4.0

## 1. Cel i wynik

Celem było przygotowanie lokalnego środowiska WordPress, repozytorium Git obejmującego tylko kod zespołu oraz szkieletu motywu i dwóch pluginów. Strona działa pod adresem `http://bajtownia.local` na autorskim motywie, bez page buildera i bez motywu nadrzędnego.

![Strona główna na motywie Bajtownia](zrzuty/lab1_strona_glowna.png)

## 2. Realizacja zadań

| Zadanie | Realizacja |
|---|---|
| Strona w LocalWP | Bajtownia: PHP 8.2.29, nginx, MySQL 8.4.0 |
| Tryb debugowania | 5 stałych w `wp-config.php` przed linią „stop editing” |
| Pluginy narzędziowe | Query Monitor 4.2.0 i ACF 6.8.13.1 aktywne; WooCommerce 11.3.2 zainstalowany, nieaktywny do zajęć 3 |
| Usunięcie zbędnych danych | przykładowy wpis i strona usunięte; pluginów Hello Dolly i Akismet nie było w tej instalacji |
| Repozytorium | katalog `wp-content`, `.gitignore` wpuszcza motyw, dwa pluginy, README i sprawozdania |
| Motyw | `themes/bajtownia`, napisany od zera |
| Pluginy zespołu | szkielety `bajtownia-sheets` i `bajtownia-ai`, aktywne, jeszcze bez funkcji |

## 3. Konfiguracja środowiska

```php
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );      // błędy zapisywane do wp-content/debug.log
define( 'WP_DEBUG_DISPLAY', true );  // błędy widoczne na stronie (tylko lokalnie!)
define( 'SCRIPT_DEBUG', true );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
```

Local dodaje do `wp-config.php` własne definicje `WP_DEBUG` i `WP_ENVIRONMENT_TYPE`. Zostały usunięte, ponieważ stałej w PHP nie można zdefiniować dwa razy, a druga próba kończy się ostrzeżeniem.

![Lista wtyczek: WooCommerce zainstalowany, ale nieaktywny](zrzuty/lab1_pluginy.png)

## 4. Repozytorium

Plik `.gitignore` najpierw ignoruje wszystko (`/*`), a potem dopuszcza wybrane katalogi (`!/themes/bajtownia/` i kolejne). Rdzeń WordPressa, cudze pluginy i przesłane obrazy nie trafiają do Gita, bo zespół ich nie pisze i aktualizują się osobno. Ignorowane są też logi, `vendor/`, `node_modules/` oraz pliki z kluczami i danymi logowania.

Zmiany zapisano w małych commitach z prefiksami `chore`, `feat` i `docs`. Stan po zajęciach oznacza tag `lab1`. Plik `README.md` opisuje, jak uruchomić projekt na drugim komputerze.

## 5. Motyw

| Plik | Rola |
|---|---|
| `style.css` | nagłówek z metadanymi motywu |
| `functions.php` | ładuje moduły z katalogu `inc/` |
| `inc/setup.php` | funkcje motywu (`add_theme_support`) i lokalizacje menu |
| `inc/assets.php` | ładowanie CSS i JS przez `wp_enqueue_*` |
| `inc/template-tags.php` | funkcje pomocnicze szablonów |
| `header.php`, `footer.php` | wspólny początek i koniec strony, `wp_head()` i `wp_footer()` |
| `front-page.php` | strona główna |
| `page.php`, `single.php` | pojedyncza strona i pojedynczy wpis |
| `index.php` | szablon zapasowy: blog, archiwa, wyszukiwanie |
| `404.php` | brak strony |
| `acf-json/` | miejsce na definicje pól ACF (od zajęć 2) |

Szablony escapują wartości funkcjami `esc_html()`, `esc_url()` i `esc_attr()`, a teksty interfejsu przechodzą przez funkcje tłumaczeń z domeną `bajtownia`. Na wąskim ekranie menu zwija się pod przycisk z atrybutem `aria-expanded`. Bez JavaScriptu menu pozostaje widoczne.

![Widok na telefonie z rozwiniętym menu](zrzuty/lab1_telefon.png)

![Motyw Bajtownia włączony w panelu](zrzuty/lab1_motyw.png)

## 6. Sprawdzenie działania

| Adres | Kod HTTP | Wynik |
|---|---|---|
| `/` | 200 | strona główna |
| `/o-nas/` | 200 | strona |
| `/aktualnosci/` | 200 | lista wpisów (pusta) |
| `/?s=abc` | 200 | wyniki wyszukiwania |
| `/nie-ma-takiej/` | 404 | własny szablon błędu |

Na żadnej z tych stron nie pojawiły się ostrzeżenia PHP, a `debug.log` pozostał po teście pusty. Query Monitor pokazuje, który plik szablonu obsłużył żądanie:

![Query Monitor: zakładka Template dla strony „O nas”](zrzuty/lab1_query_monitor.png)

## 7. Problemy i rozwiązania

- **WP-CLI poza terminalem Local.** Polecenie `wp rewrite structure` uruchamia drugi proces PHP, który nie dostał rozszerzenia `mysqli`, i kończyło się błędem. Strukturę odnośników `/%postname%/` ustawiono więc przez opcję `permalink_structure`, a reguły odświeżono poleceniem `wp rewrite flush`.
- **Bloki ACF.** Zainstalowana darmowa wersja ACF nie zawiera funkcji `acf_register_block_type()`; własne bloki są w wersji PRO. Przed zajęciami 2 trzeba wybrać ACF PRO albo Secure Custom Fields, darmowy fork z obsługą bloków.

## 8. Wnioski

Tryb debugowania i Query Monitor od początku pokazują błędy oraz użyte szablony. Repozytorium zawiera tylko kod zespołu, więc jest małe i czytelne, ale treści z bazy danych trzeba odtworzyć osobno. Następny krok to pola i bloki ACF na stronie głównej.
