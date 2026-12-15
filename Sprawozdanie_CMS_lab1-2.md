# Sprawozdanie: sklep internetowy Bajtownia, zajęcia 1 i 2

**Autor:** Mateusz Łagocki
**Projekt:** sklep internetowy **Bajtownia** (branża IT: sprzęt i akcesoria komputerowe)
**Repozytorium:** https://github.com/Mateuszl28/Bajtownia (foldery `lab1` i `lab2`, tagi `lab1` i `lab2`)
**Środowisko:** LocalWP, WordPress 7.2, PHP 8.2.29, nginx 1.26.1, MySQL 8.4.0

## 1. Cel i wynik

Na zajęciach 1 przygotowano lokalne środowisko WordPress, repozytorium z kodem zespołu oraz szkielet motywu i dwóch pluginów. Na zajęciach 2 motyw dostał komplet szablonów, menu, obszar widgetów i listę ostatnich wpisów na stronie głównej.

Strona działa pod adresem `http://bajtownia.local` na autorskim motywie, bez page buildera i bez motywu nadrzędnego. Obsługuje stronę główną, wpisy, strony, listy wpisów, wyszukiwanie i błąd 404.

![Strona główna z sekcją „Z bloga” i widgetami w stopce](lab2/zrzuty/lab2_strona_glowna.png)

## 2. Realizacja zadań

| Zadanie | Realizacja | Plik |
|---|---|---|
| Strona w LocalWP | Bajtownia: PHP 8.2, nginx, MySQL 8.4 | — |
| Tryb debugowania | 5 stałych w `wp-config.php` | `wp-config.php` |
| Pluginy narzędziowe | Query Monitor i ACF aktywne, WooCommerce zainstalowany i wyłączony | — |
| Repozytorium | katalog `wp-content` z `.gitignore`, osobny folder na każde zajęcia | `.gitignore`, `README.md` |
| Aktywny motyw z miniaturą | obraz 1200×900 px | `style.css`, `screenshot.png` |
| Menu główne i menu w stopce | dwie lokalizacje: `primary` i `footer` | `inc/setup.php` |
| Obszar widgetów | `footer-1`, w stopce tekst o sklepie i wyszukiwarka | `inc/widgets.php`, `footer.php` |
| 3 ostatnie wpisy | osobne `WP_Query` z `no_found_rows` | `front-page.php` |
| Pojedynczy wpis | pełna treść, data, autor, kategorie | `single.php`, `inc/template-tags.php` |
| Strona i błąd 404 | `page.php`; komunikat i `get_search_form()` | `page.php`, `404.php` |
| Pluginy zespołu | szkielety `bajtownia-sheets` i `bajtownia-ai` | `plugins/` |
| Treści testowe | 10 wpisów z `wp post generate` i 3 wpisy z treścią | baza danych |
| Makiety 4 widoków | rozdział 8 | `lab2/makiety/` |

## 3. Środowisko

W `wp-config.php` przed linią „That's all, stop editing!” dodano:

```php
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );      // błędy zapisywane do wp-content/debug.log
define( 'WP_DEBUG_DISPLAY', true );  // błędy widoczne na stronie (tylko lokalnie!)
define( 'SCRIPT_DEBUG', true );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
```

Local dodaje do `wp-config.php` własne definicje `WP_DEBUG` i `WP_ENVIRONMENT_TYPE`. Zostały usunięte, ponieważ stałej w PHP nie można zdefiniować dwa razy, a druga próba kończy się ostrzeżeniem.

Zainstalowano Query Monitor 4.2.0 i ACF 6.8.13.1. WooCommerce 11.3.2 pozostaje wyłączony do zajęć 3. Usunięto przykładowy wpis i stronę, a pluginów Hello Dolly i Akismet ta instalacja nie zawierała.

![Lista wtyczek: WooCommerce zainstalowany, ale nieaktywny](lab1/zrzuty/lab1_pluginy.png)

## 4. Repozytorium

Plik `.gitignore` najpierw ignoruje wszystko (`/*`), a potem dopuszcza wybrane katalogi: motyw, dwa pluginy zespołu, foldery zajęć i README. Rdzeń WordPressa, cudze pluginy i przesłane obrazy nie trafiają do Gita, bo zespół ich nie pisze i aktualizują się osobno. Ignorowane są też logi, `vendor/`, `node_modules/` oraz pliki z kluczami i danymi logowania.

| Katalog | Zawartość |
|---|---|
| `themes/`, `plugins/` | aktualny kod, z którego korzysta strona |
| `lab1/`, `lab2/` | stan kodu po danych zajęciach (`kod/`) oraz zrzuty ekranu |

Zmiany zapisano w małych commitach z prefiksami `chore`, `feat`, `style`, `fix` i `docs`. Stan po każdych zajęciach oznacza tag. Plik `README.md` opisuje, jak podłączyć repozytorium do `wp-content` na drugim komputerze.

## 5. Motyw

| Plik | Rola |
|---|---|
| `style.css` | nagłówek z metadanymi motywu |
| `functions.php` | ładuje moduły z katalogu `inc/` |
| `inc/setup.php` | funkcje motywu (`add_theme_support`) i lokalizacje menu |
| `inc/assets.php` | ładowanie CSS i JS przez `wp_enqueue_*` |
| `inc/widgets.php` | obszar widgetów w stopce |
| `inc/filters.php` | filtry: długość i końcówka zajawki |
| `inc/template-tags.php` | funkcje pomocnicze szablonów: logo, data, dane wpisu |
| `header.php`, `footer.php` | wspólny początek i koniec strony, `wp_head()` i `wp_footer()` |
| `front-page.php` | strona główna z 3 ostatnimi wpisami |
| `single.php`, `page.php` | pojedynczy wpis i pojedyncza strona |
| `index.php` | szablon zapasowy: blog, archiwa, wyszukiwanie |
| `404.php` | brak strony |
| `template-parts/content.php` | karta wpisu na listach |
| `acf-json/` | miejsce na definicje pól ACF |

Szablony escapują wartości funkcjami `esc_html()`, `esc_url()` i `esc_attr()`, a teksty interfejsu przechodzą przez funkcje tłumaczeń z domeną `bajtownia`. Na wąskim ekranie menu zwija się pod przycisk z atrybutem `aria-expanded`. Bez JavaScriptu menu pozostaje widoczne.

![Widok na telefonie z rozwiniętym menu](lab1/zrzuty/lab1_telefon.png)

![Pojedynczy wpis: data, autor, kategoria i nawigacja](lab2/zrzuty/lab2_wpis.png)

## 6. Sprawdzenie działania

| Adres | Kod HTTP | Szablon | Wynik |
|---|---|---|---|
| `/` | 200 | `front-page.php` | strona główna, 3 wpisy |
| `/o-nas/` | 200 | `page.php` | strona |
| `/jak-dobrac-zasilacz-do-komputera/` | 200 | `single.php` | wpis |
| `/aktualnosci/`, `/aktualnosci/page/2/` | 200 | `index.php` | lista wpisów: 10 i 3 |
| `/category/poradniki/` | 200 | `index.php` | 2 wpisy z kategorii |
| `/?s=dysk` | 200 | `index.php` | 2 wyniki |
| `/nie-ma-takiej/` | 404 | `404.php` | komunikat i wyszukiwarka |

Na żadnej z tych stron nie pojawiły się ostrzeżenia PHP, a `debug.log` pozostał pusty.

## 7. Pytania do sprawozdania

### 7.1. Który szablon wybrał WordPress?

| Widok | Wybrany plik | Dlaczego |
|---|---|---|
| Strona główna | `front-page.php` | Ten plik stoi pierwszy w hierarchii strony głównej i istnieje w motywie. |
| Wpis | `single.php` | WordPress szuka najpierw plików dla konkretnego wpisu i typu (`single-post-….php`, `single-post.php`). Motyw ich nie ma, więc wygrywa `single.php`. |
| Nieistniejący adres | `404.php` | Zapytanie nie znalazło treści, więc `is_404()` zwraca prawdę. Bez tego pliku zadziałałby `index.php`. |

![Strona główna: front-page.php, a karta wpisu content.php użyta 3 razy](lab2/zrzuty/lab2_qm_glowna.png)

![Wpis: single.php](lab2/zrzuty/lab2_qm_wpis.png)

![Nieistniejący adres: 404.php](lab2/zrzuty/lab2_qm_404.png)

### 7.2. Czym różni się akcja od filtra?

**Akcja** wykonuje kod w określonym momencie, a WordPress nie używa zwróconej wartości. W motywie akcja `widgets_init` rejestruje obszar widgetów:

```php
add_action( 'widgets_init', 'bajtownia_widgets_init' );
```

**Filtr** dostaje wartość i musi ją zwrócić, zmienioną lub nie. W motywie filtr `excerpt_length` skraca zajawkę z 55 do 20 słów:

```php
function bajtownia_excerpt_length(): int {
	return 20;
}
add_filter( 'excerpt_length', 'bajtownia_excerpt_length' );
```

Filtr bez `return` zwróciłby `null`, więc WordPress straciłby filtrowaną wartość.

### 7.3. Co się stanie bez `wp_head()` lub `wp_footer()`?

Każde wywołanie usunięto na chwilę z motywu i sprawdzono stronę główną jako niezalogowany użytkownik:

| Wariant | `<title>` | `main.css` | `main.js` |
|---|---|---|---|
| Oba wywołania | jest | jest | jest |
| Bez `wp_head()` | brak | brak | brak |
| Bez `wp_footer()` | jest | jest | brak |

**Bez `wp_head()`** strona traci tytuł i cały wygląd. Znika też `main.js`, choć jest ładowany w stopce: `wp_head()` uruchamia akcję `wp_enqueue_scripts`, w której motyw dodaje oba pliki. W `debug.log` pojawia się przy tym komunikat „Deprecated” o funkcji `the_block_template_skip_link`, którą WordPress normalnie wyłącza w trakcie `wp_head()`.

![Strona bez wp_head()](lab2/zrzuty/lab2_bez_wp_head.png)

**Bez `wp_footer()`** wygląd zostaje, ale znikają skrypty ze stopki. Przycisk menu na telefonie nie działa, więc menu jest stale rozwinięte. Query Monitor nie pokazuje wyników: w pasku zostaje sam napis bez czasu i liczby zapytań. Sam pasek administratora nadal się wyświetla, bo WordPress rysuje go już przy `wp_body_open()`.

![Strona bez wp_footer(): w pasku brak danych Query Monitora](lab2/zrzuty/lab2_bez_wp_footer.png)

### 7.4. Po co jest `wp_reset_postdata()`?

Metoda `the_post()` własnego zapytania podmienia globalną zmienną `$post`, z której korzystają `get_the_ID()` czy `get_the_title()`. Funkcja `wp_reset_postdata()` przywraca wpis z głównego zapytania. Dla sprawdzenia za pętlą „Z bloga” wypisano bieżący wpis:

| Wariant | Wynik za pętlą |
|---|---|
| Z `wp_reset_postdata()` | ID 4: Strona główna |
| Bez `wp_reset_postdata()` | ID 21: Jak dobrać zasilacz do komputera |

Bez tego wywołania dalszy kod strony działa na ostatnim wpisie z pętli. Mógłby więc pokazać zły tytuł albo pola ACF innego wpisu. Błąd jest trudny do zauważenia, bo PHP nie zgłasza ostrzeżenia.

## 8. Makiety sklepu

Pomarańczowa przerywana ramka oznacza elementy strony głównej, które klient będzie edytował przez pola ACF: baner, zalety i polecane produkty. Kategorie i wpisy pobierają się automatycznie.

![Makieta: strona główna](lab2/makiety/1-strona-glowna.png)

![Makieta: kategoria produktów](lab2/makiety/2-kategoria.png)

![Makieta: karta produktu](lab2/makiety/3-karta-produktu.png)

![Makieta: koszyk](lab2/makiety/4-koszyk.png)

## 9. Problemy i rozwiązania

- **WP-CLI poza terminalem Local.** Polecenie `wp rewrite structure` uruchamia drugi proces PHP, który nie dostał rozszerzenia `mysqli`, i kończyło się błędem. Strukturę odnośników `/%postname%/` ustawiono więc przez opcję `permalink_structure`, a reguły odświeżono poleceniem `wp rewrite flush`.
- **Bloki ACF.** Zainstalowana darmowa wersja ACF nie zawiera funkcji `acf_register_block_type()`; własne bloki są w wersji PRO. Przed pracą nad blokami trzeba wybrać ACF PRO albo Secure Custom Fields, darmowy fork z obsługą bloków.

## 10. Wnioski

Tryb debugowania i Query Monitor od początku pokazują błędy oraz użyte szablony. Nazwa pliku decyduje o tym, który widok obsłuży szablon, a `index.php` zabezpiecza pozostałe przypadki. Doświadczenia z rozdziału 7 pokazują, że `wp_head()`, `wp_footer()` i `wp_reset_postdata()` są konieczne, choć ich brak nie zatrzymuje strony błędem krytycznym. Repozytorium zawiera tylko kod zespołu, więc treści z bazy danych trzeba odtwarzać osobno. Następny krok to pola i bloki ACF w miejscach zaznaczonych na makiecie.
