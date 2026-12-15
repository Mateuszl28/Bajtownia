# Sprawozdanie: sklep internetowy Bajtownia, zajęcia 1–4

**Autor:** Mateusz Łagocki
**Projekt:** sklep internetowy **Bajtownia** (branża IT: sprzęt i akcesoria komputerowe)
**Repozytorium:** https://github.com/Mateuszl28/Bajtownia (foldery `lab1`–`lab4`, tagi `lab1`–`lab4`)
**Środowisko:** LocalWP, WordPress 7.2, PHP 8.2.29, nginx 1.26.1, MySQL 8.4.0, Secure Custom Fields 6.9.11, WooCommerce 11.3.2

## 1. Cel i wynik

Na zajęciach 1 przygotowano lokalne środowisko WordPress, repozytorium z kodem zespołu oraz szkielet motywu i dwóch pluginów. Na zajęciach 2 motyw dostał komplet szablonów, menu, obszar widgetów i listę ostatnich wpisów na stronie głównej.

<!--ekran-->

![Strona główna z sekcją „Z bloga” i widgetami w stopce](lab2/zrzuty/lab2_strona_glowna.png)

Strona działa pod adresem `http://bajtownia.local` na autorskim motywie, bez page buildera i bez motywu nadrzędnego. Obsługuje stronę główną, wpisy, strony, listy wpisów, wyszukiwanie i błąd 404.

Pod nagłówkiem z nazwą sklepu i menu głównym jest sekcja „Z bloga” z trzema ostatnimi wpisami, pobieranymi osobnym `WP_Query`. Stopka zawiera obszar widgetów `footer-1` (tekst „O sklepie” i wyszukiwarkę) oraz menu w stopce.

<!--/ekran-->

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

<!--ekran-->

![Lista wtyczek: WooCommerce zainstalowany, ale nieaktywny](lab1/zrzuty/lab1_pluginy.png)

Zainstalowano Query Monitor 4.2.0 i ACF 6.8.13.1. WooCommerce 11.3.2 pozostaje wyłączony do zajęć 3. Usunięto przykładowy wpis i stronę, a pluginów Hello Dolly i Akismet ta instalacja nie zawierała.

Query Monitor pokazuje użyty szablon, zapytania do bazy i błędy PHP, a ACF obsługuje pola własne. WooCommerce jest gotowy do włączenia, gdy motyw dostanie szablony sklepu.

<!--/ekran-->

## 4. Repozytorium

Plik `.gitignore` najpierw ignoruje wszystko (`/*`), a potem dopuszcza wybrane katalogi: motyw, dwa pluginy zespołu, foldery zajęć i README. Rdzeń WordPressa, cudze pluginy i przesłane obrazy nie trafiają do Gita, bo zespół ich nie pisze i aktualizują się osobno. Ignorowane są też logi, `vendor/`, `node_modules/` oraz pliki z kluczami i danymi logowania.

| Katalog | Zawartość |
|---|---|
| `themes/`, `plugins/` | aktualny kod, z którego korzysta strona |
| `lab1/` … `lab4/` | stan kodu po danych zajęciach (`kod/`) oraz zrzuty ekranu |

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

Szablony escapują wartości funkcjami `esc_html()`, `esc_url()` i `esc_attr()`, a teksty interfejsu przechodzą przez funkcje tłumaczeń z domeną `bajtownia`.

<!--ekran-->

![Widok na telefonie z rozwiniętym menu](lab1/zrzuty/lab1_telefon.png)

Widok o szerokości 390 px. Na wąskim ekranie menu zwija się pod przycisk z atrybutem `aria-expanded`, który skrypt `main.js` przełącza po kliknięciu. Bez JavaScriptu menu pozostaje widoczne, więc nawigacja działa zawsze. Strona nie przewija się w poziomie.

<!--/ekran-->

<!--ekran-->

![Pojedynczy wpis: data, autor, kategoria i nawigacja](lab2/zrzuty/lab2_wpis.png)

Szablon `single.php` wyświetla pełną treść wpisu. Pod tytułem funkcja `bajtownia_entry_meta()` wypisuje datę, autora i kategorie, a pod treścią są odnośniki do poprzedniego i następnego wpisu. Wszystkie wartości przechodzą przez funkcje `esc_*`.

<!--/ekran-->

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

<!--ekran-->

![Strona główna: front-page.php, a karta wpisu content.php użyta 3 razy](lab2/zrzuty/lab2_qm_glowna.png)

Panel „Template” w Query Monitorze dla strony głównej. WordPress wybrał `front-page.php`, bo ten plik stoi pierwszy w hierarchii strony głównej. Część `template-parts/content.php` została użyta 3 razy: raz dla każdej karty w sekcji „Z bloga”.

<!--/ekran-->

<!--ekran-->

![Wpis: single.php](lab2/zrzuty/lab2_qm_wpis.png)

Dla pojedynczego wpisu WordPress sprawdził najpierw pliki `single-post-{slug}.php` i `single-post.php`. Motyw ich nie ma, więc Query Monitor pokazuje wybrany `single.php`.

<!--/ekran-->

<!--ekran-->

![Nieistniejący adres: 404.php](lab2/zrzuty/lab2_qm_404.png)

Dla adresu, który nie istnieje, zapytanie nie znalazło treści, więc `is_404()` zwraca prawdę i WordPress użył `404.php`. Serwer zwraca kod HTTP 404, a strona pokazuje komunikat i formularz wyszukiwania.

<!--/ekran-->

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

<!--ekran-->

![Strona bez wp_head()](lab2/zrzuty/lab2_bez_wp_head.png)

**Bez `wp_head()`** strona traci tytuł i cały wygląd. Znika też `main.js`, choć jest ładowany w stopce: `wp_head()` uruchamia akcję `wp_enqueue_scripts`, w której motyw dodaje oba pliki. W `debug.log` pojawia się przy tym komunikat „Deprecated” o funkcji `the_block_template_skip_link`, którą WordPress normalnie wyłącza w trakcie `wp_head()`.

<!--/ekran-->

<!--ekran-->

![Strona bez wp_footer(): w pasku brak danych Query Monitora](lab2/zrzuty/lab2_bez_wp_footer.png)

**Bez `wp_footer()`** wygląd zostaje, ale znikają skrypty ze stopki. Przycisk menu na telefonie nie działa, więc menu jest stale rozwinięte. Query Monitor nie pokazuje wyników: w pasku zostaje sam napis bez czasu i liczby zapytań. Sam pasek administratora nadal się wyświetla, bo WordPress rysuje go już przy `wp_body_open()`.

<!--/ekran-->

### 7.4. Po co jest `wp_reset_postdata()`?

Metoda `the_post()` własnego zapytania podmienia globalną zmienną `$post`, z której korzystają `get_the_ID()` czy `get_the_title()`. Funkcja `wp_reset_postdata()` przywraca wpis z głównego zapytania. Dla sprawdzenia za pętlą „Z bloga” wypisano bieżący wpis:

| Wariant | Wynik za pętlą |
|---|---|
| Z `wp_reset_postdata()` | ID 4: Strona główna |
| Bez `wp_reset_postdata()` | ID 21: Jak dobrać zasilacz do komputera |

Bez tego wywołania dalszy kod strony działa na ostatnim wpisie z pętli. Mógłby więc pokazać zły tytuł albo pola ACF innego wpisu. Błąd jest trudny do zauważenia, bo PHP nie zgłasza ostrzeżenia.

## 8. Makiety sklepu

Pomarańczowa przerywana ramka oznacza elementy strony głównej, które klient będzie edytował przez pola ACF: baner, zalety i polecane produkty. Kategorie i wpisy pobierają się automatycznie.

<!--ekran-->

![Makieta: strona główna](lab2/makiety/1-strona-glowna.png)

Od góry: nagłówek z wyszukiwarką i koszykiem, baner (tytuł, opis, przycisk, zdjęcie), cztery zalety sklepu (dostawa, zwroty, gwarancja, doradztwo), kafelki kategorii, polecane produkty i sekcja „Z bloga” z 3 ostatnimi wpisami. Ramką „ACF” oznaczono baner, zalety i polecane produkty, czyli treści edytowane przez klienta.

<!--/ekran-->

<!--ekran-->

![Makieta: kategoria produktów](lab2/makiety/2-kategoria.png)

Lista produktów kategorii „Laptopy”: ścieżka nawigacji, filtry po lewej (cena, producent, pamięć RAM, dostępność), liczba produktów i sortowanie, siatka kart z ceną i przyciskiem „Do koszyka” oraz stronicowanie.

<!--/ekran-->

<!--ekran-->

![Makieta: karta produktu](lab2/makiety/3-karta-produktu.png)

Karta produktu: galeria zdjęć z miniaturami, nazwa, ocena z liczbą opinii, cena, wybór wariantu pamięci, stan magazynu, licznik ilości i przycisk „Dodaj do koszyka”. Niżej zakładki Opis, Specyfikacja i Opinie oraz podobne produkty.

<!--/ekran-->

<!--ekran-->

![Makieta: koszyk](lab2/makiety/4-koszyk.png)

Koszyk: lista produktów ze zmianą ilości i usuwaniem, pole kodu rabatowego oraz podsumowanie z wyborem dostawy (kurier albo paczkomat), kwotą razem i przyciskiem „Przejdź do kasy”.

<!--/ekran-->

## 9. Problemy i rozwiązania

- **WP-CLI poza terminalem Local.** Polecenie `wp rewrite structure` uruchamia drugi proces PHP, który nie dostał rozszerzenia `mysqli`, i kończyło się błędem. Strukturę odnośników `/%postname%/` ustawiono więc przez opcję `permalink_structure`, a reguły odświeżono poleceniem `wp rewrite flush`.
- **Bloki ACF.** Zainstalowana darmowa wersja ACF nie zawiera funkcji `acf_register_block_type()`; własne bloki są w wersji PRO. Przed pracą nad blokami trzeba wybrać ACF PRO albo Secure Custom Fields, darmowy fork z obsługą bloków.

## 10. Zajęcia 3: ACF, własne typy treści i bloki

### 10.1. Cel i wynik

Strona główna składa się wyłącznie z pięciu bloków motywu. Klient zmienia teksty, zdjęcie, zalety, opinie i pytania przez pola formularza, bez HTML i bez page buildera. Wygląd zależy od szablonów PHP i CSS w motywie.

<!--ekran-->

![Strona główna: bloki Hero, Przewagi i Opinie klientów; dalej FAQ i Ostatnie wpisy ](lab3/zrzuty/lab3_strona_glowna.png)

Górna część strony głównej: pasek promocji z „Ustawień sklepu”, blok **Hero** (tytuł, opis, zdjęcie, przycisk), blok **Przewagi** z ikonami z pola Repeater i początek bloku **Opinie klientów**. Niżej są bloki **FAQ** i **Ostatnie wpisy**. Pełny zrzut jest w pliku `lab3/zrzuty/lab3_strona_glowna_cala.png`.

<!--/ekran-->

### 10.2. Realizacja zadań

| Zadanie | Realizacja | Plik |
|---|---|---|
| Pola w repozytorium | 7 grup pól jako pliki JSON, synchronizacja sprawdzona na pustej bazie | `acf-json/` |
| Min. 4 bloki ACF | Hero, Przewagi, Opinie klientów, FAQ, Ostatnie wpisy | `blocks/*/`, `inc/blocks.php` |
| Strona główna tylko z bloków | `front-page.php` wyświetla wyłącznie treść strony, czyli bloki | `front-page.php` |
| CPT z polami, archiwum i widokiem | typ **opinia** (`/opinie/`) z polami ocena, miasto, produkt; dodatkowo typ **faq** dla bloku FAQ | `inc/post-types.php`, `archive-opinia.php`, `single-opinia.php` |
| Ograniczona lista bloków | filtr `allowed_block_types_all`: 5 bloków motywu i 5 podstawowych | `inc/blocks.php` |
| Dane globalne w stopce | strona opcji **Ustawienia sklepu**: pasek promocji, telefon, e-mail, adres, Facebook, Instagram, YouTube | `inc/options.php`, `template-parts/footer-contact.php` |
| Escapowanie, brak `the_field()` | `get_field()` i funkcje `esc_*`; `grep the_field` zwraca 0 wyników | wszystkie szablony |
| Commit i tag | tag `lab3` | GitHub |

**Wtyczka pól.** Bloki (`"acf"` w `block.json`) są w Advanced Custom Fields funkcją wersji PRO. Darmowe ACF 6.8 nie ma funkcji `acf_register_block_type()`, więc bloki by się nie wyświetliły. Użyto **Secure Custom Fields** z katalogu WordPress.org: to darmowy fork ACF z tym samym API (`get_field()`, Local JSON), który zawiera bloki, pole Repeater i strony opcji. Kod motywu działa też z ACF PRO.

### 10.3. Własne typy treści

Typ **opinia** jest publiczny, ma archiwum `/opinie/` i adresy pojedynczych opinii. Tytuł wpisu to imię klienta, treść to opinia, a pola ACF przechowują ocenę 1–5, miasto i kupiony produkt.

Typ **faq** nie ma własnych adresów (`public` = `false`), bo pytania pokazuje tylko blok FAQ. Kolejność ustala pole „Kolejność” wpisu.

<!--ekran-->

![Archiwum opinii /opinie/](lab3/zrzuty/lab3_opinie_archiwum.png)

Szablon `archive-opinia.php` pod adresem `/opinie/` wyświetla opinie jako karty: gwiazdki z pola ocena, treść, imię klienta, miasto i kupiony produkt. Kartę rysuje `template-parts/content-opinia.php`, ten sam plik co w bloku Opinie klientów.

<!--/ekran-->

<!--ekran-->

![Pojedyncza opinia](lab3/zrzuty/lab3_opinia.png)

Szablon `single-opinia.php` pokazuje jedną opinię pod własnym adresem, np. `/opinie/anna/`, razem z oceną, miastem i produktem oraz odnośnikiem do wszystkich opinii.

<!--/ekran-->

### 10.4. Bloki

Każdy blok to katalog z plikami `block.json`, `render.php` i `style.css`. Funkcja w `inc/blocks.php` rejestruje automatycznie każdy katalog z `blocks/`, a CSS bloku ładuje się tylko na stronach, na których blok występuje.

| Blok | Pola | Źródło treści |
|---|---|---|
| Hero | tytuł, opis, zdjęcie, przycisk | pola bloku |
| Przewagi | nagłówek, Repeater: ikona, tytuł, opis | pola bloku |
| Opinie klientów | nagłówek, liczba opinii | własne `WP_Query` po typie **opinia**, przewijana karuzela bez JavaScriptu |
| FAQ | nagłówek, wybrane pytania (puste = wszystkie) | typ **faq**; dane strukturalne FAQPage w JSON-LD |
| Ostatnie wpisy | nagłówek, liczba wpisów | `WP_Query` po wpisach, z `wp_reset_postdata()` |

<!--ekran-->

![Edytor: blok Hero i jego pola w panelu bocznym](lab3/zrzuty/lab3_edytor_hero.png)

Po zaznaczeniu bloku Hero panel boczny pokazuje jego pola: Tytuł (wymagany), Opis, Zdjęcie i Przycisk. Podgląd w edytorze korzysta z tego samego `render.php` co strona, więc klient od razu widzi efekt. Bez uzupełnionych pól blok pokazuje w edytorze podpowiedź, a na stronie nie wyświetla niczego.

<!--/ekran-->

<!--ekran-->

![Lista bloków w edytorze po filtrze](lab3/zrzuty/lab3_edytor_bloki.png)

Filtr `allowed_block_types_all` zostawia w edytorze treści 10 bloków: Akapit, Nagłówek, Lista, Element listy, Obrazek i 5 bloków motywu. Edytor widgetów, który nie edytuje wpisu, zachowuje pełną listę, bo w stopce działa blok wyszukiwarki.

<!--/ekran-->

### 10.5. Dane globalne

<!--ekran-->

![Strona opcji „Ustawienia sklepu”](lab3/zrzuty/lab3_ustawienia.png)

Strona opcji **Ustawienia sklepu** przechowuje dane wyświetlane na każdej stronie: pasek promocji nad nagłówkiem oraz kontakt i media społecznościowe w stopce. Pusta wartość ukrywa dany element. Numer telefonu trafia do linku `tel:` bez spacji, a adres e-mail jest kodowany funkcją `antispambot()`.

<!--/ekran-->

### 10.6. Pytania do sprawozdania

#### 10.6.1. Schemat grup pól

<!--ekran-->

![Grupy pól: nazwa, typ, format zwracany i miejsce wyświetlania](lab3/zrzuty/lab3_schemat_pol.png)

Siedem grup pól: pięć bloków, typ treści **opinia** i strona opcji. Zielony napis pod nazwą grupy mówi, gdzie grupa się pojawia, a gwiazdka oznacza pole wymagane.

Obrazek zwraca **ID**, więc `wp_get_attachment_image()` sam dodaje `srcset`, `sizes`, `alt` i wymiary. Link zwraca **tablicę** z adresem, tekstem i celem. Relacja w bloku FAQ zwraca **tablicę ID** wybranych pytań, a lista wyboru ikony zwraca **klucz**, z którego funkcja `bajtownia_icon()` wybiera gotowy kod SVG.

<!--/ekran-->

#### 10.6.2. ACF a page builder

| Perspektywa | ACF i bloki z szablonem PHP | Page builder |
|---|---|---|
| **Klient** | Wypełnia prosty formularz i nie może zepsuć układu. | Może zmienić kolor, odstęp i czcionkę w każdym miejscu. |
| | Wygląd zostaje spójny po latach, bo jest zapisany w kodzie. | Po roku zwykle widać różne marginesy i kolory na podstronach. |
| | Strona ładuje się szybciej: mniej HTML, CSS i skryptów. | Ciężki kod spowalnia stronę, zwłaszcza na telefonie. |
| | Nową sekcję musi dodać programista. | Nową sekcję klient złoży sam. |
| **Programista** | Szablony, style i pola (`acf-json`) są w Git, mają historię i przechodzą przegląd. | Układ i style są w bazie danych, trudno je wersjonować i porównywać. |
| | Treść jest oddzielona od wyglądu, więc można zmienić projekt bez przepisywania treści. | Treść jest wymieszana z ustawieniami wyglądu każdej sekcji. |
| | Pełna kontrola nad HTML: semantyka, dostępność, escapowanie. | Wygenerowany kod jest poza kontrolą programisty. |
| | Każdy blok trzeba zaprojektować i napisać, więc start trwa dłużej. | Gotowe widżety pozwalają zacząć bez kodu. |
| | Brak zależności od dostawcy: motyw i bloki należą do zespołu. | Po wyłączeniu buildera strony rozpadają się na shortcody. |

#### 10.6.3. Tekst `<script>alert(1)</script>` w tytule bloku Hero

W pole tytułu wpisano `<script>alert(1)</script>` i otwarto stronę główną w przeglądarce, licząc okna `alert`.

| Wariant szablonu | Kod HTML tytułu | Okna alert |
|---|---|---|
| `echo esc_html( $title )` | `<h1 class="hero__title">&lt;script&gt;alert(1)&lt;/script&gt;</h1>` | 0 |
| `echo $title` (test, cofnięty) | `<h1 class="hero__title"><script>alert(1)</script></h1>` | 1 |

<!--ekran-->

![Z esc_html(): znacznik wyświetla się jako zwykły tekst](lab3/zrzuty/lab3_xss_z_esc.png)

Tytuł bloku Hero zawiera tekst `<script>alert(1)</script>`. Szablon wypisuje go przez `esc_html()`, więc na stronie widać sam tekst znacznika, a przeglądarka nie otworzyła żadnego okna `alert`. W wariancie bez escapowania ten sam tytuł otworzył okno u każdego odwiedzającego.

<!--/ekran-->

**Dlaczego:** `esc_html()` zamienia znaki `<`, `>`, `&` i cudzysłowy na encje HTML. Przeglądarka dostaje tekst, a nie znacznik, więc nie uruchamia skryptu.

**Bez `esc_html()`** przeglądarka utworzyła element `<script>` i wykonała `alert(1)` u każdego odwiedzającego. To trwały atak XSS (stored XSS). Zamiast okna atakujący mógłby wykraść ciasteczka sesji administratora, podmienić link do płatności albo przekierować klientów na fałszywą stronę. Dlatego motyw escapuje każdą wartość tuż przy wyświetlaniu, niezależnie od jej źródła, i nie używa `the_field()`, które wyświetla wartość bez uwzględnienia kontekstu.

#### 10.6.4. Po co jest Local JSON?

Definicje pól są domyślnie w bazie danych, a każda osoba w zespole ma własną bazę. Bez Local JSON pola utworzone przez jedną osobę nie dotarłyby do drugiej. Gdy w motywie jest katalog `acf-json/`, wtyczka zapisuje przy każdej zmianie grupy plik `group_….json`, który trafia do Git razem z kodem korzystającym z pól.

<!--ekran-->

![7 grup z plików JSON czeka na synchronizację](lab3/zrzuty/lab3_acf_sync_lista.png)

Stan drugiej osoby po `git pull`: baza nie ma żadnej grupy pól, ale wtyczka wczytała 7 plików z `acf-json/` i oznaczyła je jako „Sync available”. Wystarczy zaznaczyć grupy i wybrać działanie masowe synchronizacji.

<!--/ekran-->

<!--ekran-->

![Po synchronizacji: 7 grup w bazie](lab3/zrzuty/lab3_acf_sync_po.png)

Po działaniu masowym wtyczka potwierdziła synchronizację 7 grup pól i na liście nie zostało nic do zsynchronizowania. Pola, bloki i strona opcji działają od razu, bez ręcznego odtwarzania pól.

<!--/ekran-->

**Dwie osoby zmieniają tę samą grupę.** Każda zapisuje grupę u siebie, więc obie zmieniają ten sam plik JSON, w tym znacznik czasu `modified`. Przy łączeniu zmian Git zgłosi konflikt w tym pliku. Trzeba go rozwiązać ręcznie: połączyć listy pól, zachować unikalne klucze `field_…` i ustawić nowszy `modified`, a potem każda osoba robi synchronizację. Jeśli ktoś przyjmie w całości jedną wersję, zmiany drugiej osoby znikną z pliku, a po kolejnej synchronizacji także z bazy. Zasady w zespole: jedna osoba zmienia daną grupę naraz, przed edycją pól `git pull` i synchronizacja, a plik grupy w osobnym, małym commicie.

### 10.7. Problemy i rozwiązania

- **Bloki w darmowym ACF.** Bloki są funkcją ACF PRO, więc motyw korzysta z Secure Custom Fields (rozdział 10.2).
- **Oceny w bloku Opinie.** Wewnątrz bloku `get_field( 'rating' )` czytało pola bloku zamiast pól opinii i każda opinia miała jedną gwiazdkę. Rozwiązanie: podanie ID wpisu, `get_field( 'rating', get_the_ID() )`.
- **Adres `/opinie/` po rejestracji typu treści** wymaga odświeżenia reguł adresów (`wp rewrite flush` albo zapis w *Ustawienia → Bezpośrednie odnośniki*).
- **Dane strukturalne FAQ.** Odpowiedzi trafiają do znacznika `<script>`, więc JSON jest kodowany z flagą `JSON_HEX_TAG`. Tekst odpowiedzi nie może wtedy zamknąć znacznika.

## 11. Zajęcia 4: WooCommerce w autorskim motywie

### 11.1. Cel i wynik

Klient przechodzi całą ścieżkę zakupową w wyglądzie motywu Bajtownia: listę produktów, kartę produktu, koszyk i zamówienie. Motyw dopasowuje WooCommerce głównie hookami, a nadpisuje tylko jeden szablon. Produkty mają dodatkowe pola ACF wyświetlane w osobnej zakładce, a kategorie mają baner z pól ACF.

<!--ekran-->

![Kategoria „Peryferia” po dodaniu produktu z listy: licznik koszyka w nagłówku pokazuje 1](lab4/zrzuty/lab4_ajax_dodano.png)

Baner kategorii pochodzi z pól ACF termu: obraz i tekst. Znaczek „Nowość” mają produkty dodane w ciągu ostatnich 30 dni, a czerwony znaczek „Promocja!” dodaje WooCommerce. Kliknięcie „Dodaj do koszyka” na liście wysyła żądanie AJAX i zmienia licznik w nagłówku bez przeładowania strony.

<!--/ekran-->

### 11.2. Realizacja zadań

| Zadanie | Realizacja | Plik |
|---|---|---|
| Konfiguracja WooCommerce | PLN (format `1 234,56 zł`), kraj Polska, strefa „Polska”: kurier 15 zł i darmowa dostawa od 200 zł, przelew bankowy i płatność przy odbiorze | `lab4/dane/konfiguracja.php` |
| Deklaracja wsparcia | `add_theme_support( 'woocommerce' )` z rozmiarami 600 i 900 px, zoom, lightbox i slider galerii | `inc/setup.php` |
| Min. 15 produktów, 3 kategorie, 1 wariantowy | 16 produktów: Laptopy (5), Podzespoły (6), Peryferia (5); Laptop Nexo Pro 14 w wariantach 16 GB i 32 GB RAM; każdy produkt i wariant ma SKU `BJT-…` | `lab4/dane/produkty.csv` |
| Obudowa stron sklepu | własny `<div class="container shop">`, bez domyślnego paska bocznego | `inc/woocommerce.php` |
| Karta produktu przez hooki | cena pod krótkim opisem; informacja o darmowej dostawie i czasie wysyłki nad przyciskiem | `inc/woocommerce.php` |
| Zakładka z polami ACF | „Specyfikacja i gwarancja”: producent, gwarancja, Repeater parametrów; pole „Czas realizacji” w podsumowaniu | `acf-json/group_bjt_produkt.json` |
| Baner kategorii | pola `baner` (obraz) i `baner_tekst` w grupie dla taksonomii `product_cat` | `acf-json/group_bjt_kategoria.json` |
| Znaczek „Nowość” | hook `woocommerce_before_shop_loop_item_title`, priorytet 9 | `inc/woocommerce.php` |
| Nadpisany szablon | `loop/no-products-found.php`: komunikat z linkami do kategorii | `woocommerce/loop/` |
| Mini-koszyk | licznik w nagłówku, fragmenty AJAX, `wc-cart-fragments` na każdej stronie | `header.php`, `inc/woocommerce.php` |
| Testowe zamówienie | zamówienia nr 177 (płatność przy odbiorze) i 179 (przelew, darmowa dostawa) | baza danych |
| Responsywność i Lighthouse | CSS od telefonu (`min-width`), elementy dotykowe min. 44 px, 2 poprawki po audycie | `assets/css/shop.css` |
| Commit i tag | tag `lab4` | GitHub |

**Import produktów.** Plik CSV ma kolumny ze wzoru WooCommerce i dodatkowe kolumny `Meta: …` z danymi do pól ACF. Skrypt `lab4/dane/import.php` uruchamia ten sam importer co *Produkty → Importuj*, a potem wgrywa zdjęcia, zapisuje pola ACF funkcją `update_field()` i ustawia banery kategorii. Część produktów ma datę starszą niż 30 dni, żeby było widać różnicę ze znaczkiem „Nowość”. Zdjęcia produktów to proste ilustracje 1000×1000 px wygenerowane skryptem `generuj_zdjecia.py`.

**Style WooCommerce.** Zespół zostawił domyślne style Woo i nadpisuje je w `assets/css/shop.css` kolorami, odstępami i siatką motywu. Formularze, komunikaty i tabela koszyka działają od razu, a całość wygląda jak reszta strony.

### 11.3. Karta produktu

Podsumowanie produktu składa się z funkcji podpiętych pod hook `woocommerce_single_product_summary`. Motyw przestawia cenę z priorytetu 10 na 25, czyli pod krótki opis. Klient najpierw czyta, co kupuje, a cenę widzi tuż nad wyborem wariantu i przyciskiem. Pod priorytetem 28 motyw dodaje informację o darmowej dostawie i czas wysyłki z pola ACF.

```php
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
add_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 25 );
add_action( 'woocommerce_single_product_summary', 'bajtownia_single_shipping_note', 28 );
```

<!--ekran-->

![Karta produktu wariantowego: cena pod opisem, darmowa dostawa i czas wysyłki nad przyciskiem](lab4/zrzuty/lab4_produkt_wariant.png)

Po wyborze wariantu „32 GB” WooCommerce pokazuje cenę 4 899 zł, stan magazynu i SKU wariantu `BJT-LAP-001-32`. Zielona informacja o darmowej dostawie i wiersz „Wysyłka: 24 h” pochodzą z hooka o priorytecie 28.

<!--/ekran-->

<!--ekran-->

![Zakładka „Specyfikacja i gwarancja” z pól ACF](lab4/zrzuty/lab4_zakladka_acf.png)

Filtr `woocommerce_product_tabs` dodaje zakładkę z priorytetem 15, czyli między „Opis” a „Informacje dodatkowe”. Tabela pokazuje producenta, gwarancję i wiersze pola Repeater „Specyfikacja”. Zakładka pojawia się tylko wtedy, gdy produkt ma wypełnione pola. Zakładkę opinii Woo usunięto, bo sklep zbiera opinie w typie treści **opinia** (rozdział 10.3).

<!--/ekran-->

### 11.4. Koszyk i zamówienie

Wysyłka działa w strefie „Polska”. Gdy koszyk przekracza 200 zł, filtr `woocommerce_package_rates` ukrywa płatnego kuriera, więc klient nie musi sam wybierać darmowej dostawy.

<!--ekran-->

![Koszyk na klasycznym shortcodzie [woocommerce_cart]](lab4/zrzuty/lab4_koszyk.png)

Koszyk ze zmianą ilości, polem kuponu i podsumowaniem. Wariant produktu jest widoczny w nazwie pozycji („Laptop Nexo Pro 14 - 32 GB”).

<!--/ekran-->

<!--ekran-->

![Zamówienie: darmowa dostawa i dwie metody płatności](lab4/zrzuty/lab4_zamowienie.png)

Dla kwoty 7 498 zł jedyną metodą wysyłki jest darmowa dostawa. Klient wybiera przelew bankowy albo płatność przy odbiorze.

<!--/ekran-->

<!--ekran-->

![Strona po złożeniu zamówienia testowego](lab4/zrzuty/lab4_zamowienie_przyjete.png)

Zamówienie nr 179 z płatnością przelewem: WooCommerce pokazuje numer zamówienia, dane do przelewu, pozycje i adresy. W panelu zamówienie ma status „W trakcie realizacji”. Wcześniejsze zamówienie nr 177 z płatnością przy odbiorze sprawdzało kuriera za 15 zł.

<!--/ekran-->

### 11.5. Nadpisany szablon

Szablon `templates/loop/no-products-found.php` skopiowano do `themes/bajtownia/woocommerce/loop/no-products-found.php`. Zamiast samego komunikatu klient widzi podpowiedź, linki do kategorii i przycisk do wszystkich produktów, więc nie trafia w ślepy zaułek. Nagłówek kopii zachowuje `@version 7.8.0`. Dane, które pokazuje *WooCommerce → Status → Szablony*, odczytano też z punktu `wc/v3/system_status`:

| Plik w motywie | Wersja kopii | Wersja w WooCommerce 11.3.2 |
|---|---|---|
| `woocommerce/loop/no-products-found.php` | 7.8.0 | 7.8.0 |

<!--ekran-->

![Wyszukiwanie bez wyników: nadpisany szablon z linkami do kategorii](lab4/zrzuty/lab4_brak_produktow.png)

Wynik wyszukiwania „xyzzy” w produktach. Kategorie są pobierane funkcją `get_terms()` bez pustych kategorii i bez kategorii domyślnej.

<!--/ekran-->

### 11.6. Pytania do sprawozdania

#### 11.6.1. Nadpisane szablony i użyte hooki

| Hook lub szablon | Funkcja motywu | Dlaczego hook lub nadpisanie |
|---|---|---|
| `woocommerce_before_main_content` / `after_main_content` (`remove_action` 10, `add_action` 10) | własny kontener `.container.shop` | Zmienia się tylko opakowanie, treść sklepu zostaje oryginalna. |
| `woocommerce_sidebar` (`remove_action`) | — | Usunięcie elementu nie wymaga kopii szablonu. |
| `woocommerce_single_product_summary`: cena z 10 na 25 | `woocommerce_template_single_price` | Zmiana kolejności to zmiana priorytetu, bez kopiowania `content-single-product.php`. |
| `woocommerce_single_product_summary`, priorytet 28 | `bajtownia_single_shipping_note()` | Dodanie małego elementu w istniejącym miejscu. |
| filtr `woocommerce_product_tabs` | `bajtownia_product_tabs()` | Zakładki to tablica, filtr dodaje i usuwa pozycje. |
| `woocommerce_before_shop_loop_item_title`, priorytet 9 | `bajtownia_new_badge()` | Znaczek trafia przed znaczek promocji (priorytet 10). |
| `woocommerce_archive_description`, priorytet 5 | `bajtownia_category_banner()` | Baner nad opisem kategorii, bez kopii `archive-product.php`. |
| filtr `woocommerce_package_rates` | `bajtownia_hide_paid_shipping()` | Logika wysyłki nie dotyczy HTML, więc wystarczy filtr. |
| filtr `woocommerce_add_to_cart_fragments` | `bajtownia_cart_fragments()` | Woo sam podmienia wskazany fragment strony po AJAX. |
| filtry `loop_shop_columns`, `loop_shop_per_page` | 3 kolumny, 12 produktów | Ustawienia listy, nie HTML. |
| `wp_enqueue_scripts`, priorytet 20 | `shop.css`, `wc-cart-fragments` | Style ładowane po stylach Woo, które nadpisują. |
| szablon `loop/no-products-found.php` | nadpisanie | Zmienia się cały HTML komunikatu: lista kategorii i przycisk. Hookiem dałoby się tylko dopisać coś obok domyślnego komunikatu. |

Hooki są pierwszym wyborem, bo działają z każdą wersją szablonu. Nadpisanie to kopia pliku, którą trzeba porównywać z oryginałem przy każdej aktualizacji WooCommerce, dlatego motyw ma tylko jedną.

#### 11.6.2. Jak działa aktualizacja mini-koszyka?

1. Przycisk na liście ma klasę `ajax_add_to_cart`, bo w ustawieniach włączono przyciski AJAX w archiwach. Skrypt `add-to-cart.js` przechwytuje kliknięcie i nie przeładowuje strony.
2. Przeglądarka wysyła `POST /?wc-ajax=add_to_cart` z polami `product_id=160`, `product_sku=BJT-LAP-004` i `quantity=1` (zakładka Sieć w DevTools).
3. Serwer dodaje produkt do koszyka w sesji i uruchamia filtr `woocommerce_add_to_cart_fragments`. Odpowiedź to JSON z kluczami `fragments` i `cart_hash`. We fragmentach jest selektor `span.cart-count` z nowym HTML: `<span class="cart-count" aria-label="1 produkt w koszyku">1</span>`.
4. Skrypt zamienia każdy element pasujący do selektora na HTML z odpowiedzi i wywołuje zdarzenie `added_to_cart`. Przy przycisku pojawia się link „Zobacz koszyk”.
5. Skrypt `wc-cart-fragments` zapisuje fragmenty w `sessionStorage`. Na kolejnych stronach licznik bierze się z pamięci, a gdy `cart_hash` się nie zgadza, skrypt pobiera świeże fragmenty żądaniem `?wc-ajax=get_refreshed_fragments`. Dlatego motyw dołącza ten skrypt na każdej stronie: od WooCommerce 7.8 nie ładuje się on sam.

#### 11.6.3. Bloki czy shortcody w koszyku i zamówieniu?

Zespół wybrał **klasyczne shortcody** `[woocommerce_cart]` i `[woocommerce_checkout]`. Działają w nich hooki PHP, np. filtr `woocommerce_package_rates`, i nadpisywanie szablonów, a wygląd ustawia ten sam `shop.css` co resztę sklepu. Bloki Cart i Checkout wyglądają nowocześnie, ale ich rozszerzanie wymaga JavaScriptu, a większość klasycznych hooków nie działa. Dodatkowo filtr `allowed_block_types_all` z zajęć 3 ogranicza listę bloków w edytorze, więc bloki koszyka trzeba by do niej dopisać.

#### 11.6.4. Lighthouse dla karty produktu

Audyt na telefonie (tryb mobile) dla strony `/produkt/laptop-nexo-air-13/`.

<!--ekran-->

![Wynik Lighthouse przed poprawkami i po nich](lab4/zrzuty/lab4_lighthouse.png)

Pełne raporty są w plikach `lab4/dane/lighthouse_przed.html` i `lighthouse_po.html`.

<!--/ekran-->

| Kategoria | Przed | Po |
|---|---|---|
| Performance | 89 | 90 |
| Accessibility | 97 | 100 |
| Best Practices | 79 | 79 |
| SEO | 92 | 100 |

**Poprawka 1: kontrast tekstu stanu magazynu.** Napis „6 w magazynie” miał domyślny kolor Woo `#958e09` na białym tle, czyli kontrast 3,4:1 przy wymaganych 4,5:1. Motyw ustawia kolor akcentu `#0b6e4f`, a dla braku towaru ciemną czerwień.

**Poprawka 2: meta description.** Strona nie miała opisu dla wyszukiwarek. Funkcja `bajtownia_meta_description()` w `inc/setup.php` wypisuje krótki opis produktu, zajawkę wpisu, opis kategorii albo opis strony, skrócone do 30 słów.

Wynik Best Practices obniża brak HTTPS i HTTP/2, czyli ustawienia lokalnego serwera LocalWP, a nie motywu. Duże zdjęcia nie są problemem: zdjęcia produktów mają 1000 px, a WordPress podaje w `srcset` mniejsze rozmiary. Baner kategorii ładuje się z `fetchpriority="high"`, bo jest największym elementem nad zgięciem strony.

<!--ekran-->

![Widok 375 px: karta produktu i kategoria](lab4/zrzuty/lab4_telefon.png)

Na telefonie w jednym rzędzie są logo, koszyk z ikoną i licznikiem oraz przycisk menu. Słowo „Koszyk” jest ukryte wizualnie, ale zostaje dla czytników ekranu. Przyciski i pola mają co najmniej 44 px wysokości, a strona nie przewija się w poziomie.

<!--/ekran-->

### 11.7. Problemy i rozwiązania

- **Import z WP-CLI tworzył puste produkty.** Automatyczne mapowanie kolumn kreatora porównuje nagłówki z ich polskimi tłumaczeniami, więc angielskie nagłówki ze wzoru nie pasowały. Skrypt podaje mapowanie kolumn jawnie.
- **Brak kategorii po imporcie.** Importer tworzy kategorie tylko dla użytkownika z uprawnieniem `manage_product_terms`, a WP-CLI domyślnie działa bez użytkownika. Rozwiązanie: `wp eval-file … --user=1`.
- **Tekst banera był szary.** Obraz z `opacity` tworzy własną warstwę i był rysowany nad tekstem. Tekst dostał `position: relative` i `z-index: 1`.
- **Odmiana liczebników.** Funkcja `_n()` bez pliku tłumaczeń zna dwie formy, więc wypisywała „24 miesięcy”. Funkcja `bajtownia_plural()` obsługuje trzy polskie formy: 1 miesiąc, 24 miesiące, 5 miesięcy.
- **Pasek promocji** mówił o darmowej dostawie od 300 zł, a strefa wysyłki ma próg 200 zł. Poprawiono tekst w *Ustawieniach sklepu*.

## 12. Wnioski

Tryb debugowania i Query Monitor od początku pokazują błędy oraz użyte szablony. Nazwa pliku decyduje o tym, który widok obsłuży szablon, a `index.php` zabezpiecza pozostałe przypadki. Doświadczenia z rozdziału 7 pokazują, że `wp_head()`, `wp_footer()` i `wp_reset_postdata()` są konieczne, choć ich brak nie zatrzymuje strony błędem krytycznym. Repozytorium zawiera tylko kod zespołu, więc treści z bazy danych trzeba odtwarzać osobno.

Podział „programista: wygląd, klient: treść” daje spójną i szybką stronę, ale bloki trzeba zaplanować z góry. Najważniejsze zasady to pola w repozytorium (Local JSON), escapowanie każdej wartości przy wyświetlaniu i krótka lista bloków w edytorze. WooCommerce (rozdział 11) udało się dopasować do motywu prawie wyłącznie hookami: jeden nadpisany szablon to jedna kopia do pilnowania przy aktualizacjach. Klasyczne shortcody koszyka i zamówienia zostawiają dostęp do hooków PHP, a audyt Lighthouse wskazał dwie drobne, ale realne poprawki. Następny krok to synchronizacja zamówień i produktów z Arkuszem Google po SKU.
