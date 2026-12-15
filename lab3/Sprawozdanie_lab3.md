# Sprawozdanie 3: ACF, własne typy treści i bloki

**Autor:** Mateusz Łagocki
**Projekt:** sklep internetowy **Bajtownia** (branża IT: sprzęt i akcesoria komputerowe)
**Repozytorium:** https://github.com/Mateuszl28/Bajtownia (folder `lab3`, tag `lab3`)
**Środowisko:** LocalWP, WordPress 7.2, PHP 8.2.29, Secure Custom Fields 6.9.11

## 1. Wynik

Strona główna składa się wyłącznie z pięciu bloków motywu. Klient zmienia teksty, zdjęcie, zalety, opinie i pytania przez pola formularza, bez HTML i bez page buildera. Wygląd zależy od szablonów PHP i CSS w motywie.

![Strona główna: bloki Hero, Przewagi i Opinie klientów; dalej FAQ i Ostatnie wpisy (pełny zrzut: zrzuty/lab3_strona_glowna_cala.png)](zrzuty/lab3_strona_glowna.png)

## 2. Realizacja zadań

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

## 3. Własne typy treści

Typ **opinia** jest publiczny, ma archiwum `/opinie/` i adresy pojedynczych opinii. Tytuł wpisu to imię klienta, treść to opinia, a pola ACF przechowują ocenę 1–5, miasto i kupiony produkt.

Typ **faq** nie ma własnych adresów (`public` = `false`), bo pytania pokazuje tylko blok FAQ. Kolejność ustala pole „Kolejność” wpisu.

![Archiwum opinii /opinie/](zrzuty/lab3_opinie_archiwum.png)

![Pojedyncza opinia](zrzuty/lab3_opinia.png)

## 4. Bloki

Każdy blok to katalog z plikami `block.json`, `render.php` i `style.css`. Funkcja w `inc/blocks.php` rejestruje automatycznie każdy katalog z `blocks/`, a CSS bloku ładuje się tylko na stronach, na których blok występuje.

| Blok | Pola | Źródło treści |
|---|---|---|
| Hero | tytuł, opis, zdjęcie, przycisk | pola bloku |
| Przewagi | nagłówek, Repeater: ikona, tytuł, opis | pola bloku |
| Opinie klientów | nagłówek, liczba opinii | własne `WP_Query` po typie **opinia**, przewijana karuzela bez JavaScriptu |
| FAQ | nagłówek, wybrane pytania (puste = wszystkie) | typ **faq**; dane strukturalne FAQPage w JSON-LD |
| Ostatnie wpisy | nagłówek, liczba wpisów | `WP_Query` po wpisach, z `wp_reset_postdata()` |

Bez uzupełnionych pól blok pokazuje w edytorze podpowiedź, a na stronie nie wyświetla niczego.

![Edytor: blok Hero i jego pola w panelu bocznym](zrzuty/lab3_edytor_hero.png)

Filtr `allowed_block_types_all` zostawia w edytorze treści 10 bloków: Akapit, Nagłówek, Lista, Element listy, Obrazek i 5 bloków motywu. Edytor widgetów, który nie edytuje wpisu, zachowuje pełną listę, bo w stopce działa blok wyszukiwarki.

![Lista bloków w edytorze po filtrze](zrzuty/lab3_edytor_bloki.png)

## 5. Dane globalne

Strona opcji **Ustawienia sklepu** przechowuje dane wyświetlane na każdej stronie: pasek promocji nad nagłówkiem oraz kontakt i media społecznościowe w stopce. Pusta wartość ukrywa dany element. Numer telefonu trafia do linku `tel:` bez spacji, a adres e-mail jest kodowany funkcją `antispambot()`.

![Strona opcji „Ustawienia sklepu”](zrzuty/lab3_ustawienia.png)

## 6. Pytania do sprawozdania

### 6.1. Schemat grup pól

![Grupy pól: nazwa, typ, format zwracany i miejsce wyświetlania](zrzuty/lab3_schemat_pol.png)

Obrazek zwraca **ID**, więc `wp_get_attachment_image()` sam dodaje `srcset`, `sizes`, `alt` i wymiary. Link zwraca **tablicę** z adresem, tekstem i celem. Relacja w bloku FAQ zwraca **tablicę ID** wybranych pytań, a lista wyboru ikony zwraca **klucz**, z którego funkcja `bajtownia_icon()` wybiera gotowy kod SVG.

### 6.2. ACF a page builder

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

### 6.3. Tekst `<script>alert(1)</script>` w tytule bloku Hero

W pole tytułu wpisano `<script>alert(1)</script>` i otwarto stronę główną w przeglądarce, licząc okna `alert`.

| Wariant szablonu | Kod HTML tytułu | Okna alert |
|---|---|---|
| `echo esc_html( $title )` | `<h1 class="hero__title">&lt;script&gt;alert(1)&lt;/script&gt;</h1>` | 0 |
| `echo $title` (test, cofnięty) | `<h1 class="hero__title"><script>alert(1)</script></h1>` | 1 |

![Z esc_html(): znacznik wyświetla się jako zwykły tekst](zrzuty/lab3_xss_z_esc.png)

**Dlaczego:** `esc_html()` zamienia znaki `<`, `>`, `&` i cudzysłowy na encje HTML. Przeglądarka dostaje tekst, a nie znacznik, więc nie uruchamia skryptu.

**Bez `esc_html()`** przeglądarka utworzyła element `<script>` i wykonała `alert(1)` u każdego odwiedzającego. To trwały atak XSS (stored XSS). Zamiast okna atakujący mógłby wykraść ciasteczka sesji administratora, podmienić link do płatności albo przekierować klientów na fałszywą stronę. Dlatego motyw escapuje każdą wartość tuż przy wyświetlaniu, niezależnie od jej źródła, i nie używa `the_field()`, które wyświetla wartość bez uwzględnienia kontekstu.

### 6.4. Po co jest Local JSON?

Definicje pól są domyślnie w bazie danych, a każda osoba w zespole ma własną bazę. Bez Local JSON pola utworzone przez jedną osobę nie dotarłyby do drugiej. Gdy w motywie jest katalog `acf-json/`, wtyczka zapisuje przy każdej zmianie grupy plik `group_….json`, który trafia do Git razem z kodem korzystającym z pól.

Sytuację drugiej osoby po `git pull` sprawdzono na bazie bez żadnej grupy pól. Wtyczka wczytała 7 plików i pokazała je jako „Sync available”, a jedno działanie masowe zapisało je w bazie:

![7 grup z plików JSON czeka na synchronizację](zrzuty/lab3_acf_sync_lista.png)

![Po synchronizacji: 7 grup w bazie](zrzuty/lab3_acf_sync_po.png)

**Dwie osoby zmieniają tę samą grupę.** Każda zapisuje grupę u siebie, więc obie zmieniają ten sam plik JSON, w tym znacznik czasu `modified`. Przy łączeniu zmian Git zgłosi konflikt w tym pliku. Trzeba go rozwiązać ręcznie: połączyć listy pól, zachować unikalne klucze `field_…` i ustawić nowszy `modified`, a potem każda osoba robi synchronizację. Jeśli ktoś przyjmie w całości jedną wersję, zmiany drugiej osoby znikną z pliku, a po kolejnej synchronizacji także z bazy. Zasady w zespole: jedna osoba zmienia daną grupę naraz, przed edycją pól `git pull` i synchronizacja, a plik grupy w osobnym, małym commicie.

## 7. Problemy i rozwiązania

- **Bloki w darmowym ACF.** Bloki są funkcją ACF PRO, więc motyw korzysta z Secure Custom Fields (rozdział 2).
- **Oceny w bloku Opinie.** Wewnątrz bloku `get_field( 'rating' )` czytało pola bloku zamiast pól opinii i każda opinia miała jedną gwiazdkę. Rozwiązanie: podanie ID wpisu, `get_field( 'rating', get_the_ID() )`.
- **Adres `/opinie/` po rejestracji typu treści** wymaga odświeżenia reguł adresów (`wp rewrite flush` albo zapis w *Ustawienia → Bezpośrednie odnośniki*).
- **Dane strukturalne FAQ.** Odpowiedzi trafiają do znacznika `<script>`, więc JSON jest kodowany z flagą `JSON_HEX_TAG`. Tekst odpowiedzi nie może wtedy zamknąć znacznika.

## 8. Wnioski

Podział „programista: wygląd, klient: treść” daje spójną i szybką stronę, ale bloki trzeba zaplanować z góry. Najważniejsze zasady to pola w repozytorium (Local JSON), escapowanie każdej wartości przy wyświetlaniu i krótka lista bloków w edytorze. Następny krok to WooCommerce w motywie i polecane produkty w bloku na stronie głównej.
