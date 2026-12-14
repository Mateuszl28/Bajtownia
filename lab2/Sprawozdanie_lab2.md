# Sprawozdanie 2: architektura WordPressa i motyw od zera

**Autor:** Mateusz Łagocki
**Projekt:** sklep internetowy **Bajtownia** (branża IT: sprzęt i akcesoria komputerowe)
**Repozytorium:** https://github.com/Mateuszl28/Bajtownia (folder `lab2`, tag `lab2`)
**Środowisko:** LocalWP, WordPress 7.2, PHP 8.2.29, nginx 1.26.1, MySQL 8.4.0

## 1. Wynik

Motyw Bajtownia wyświetla stronę główną, wpisy, strony, listy wpisów i błąd 404 bez gotowego szablonu. Strona główna pokazuje 3 ostatnie wpisy pobrane własnym zapytaniem.

![Strona główna z sekcją „Z bloga” i widgetami w stopce](zrzuty/lab2_strona_glowna.png)

## 2. Realizacja zadań

| Zadanie | Realizacja | Plik |
|---|---|---|
| Środowisko i `.gitignore` | `WP_DEBUG`, Query Monitor, repozytorium obejmuje `wp-content` | `.gitignore`, `README.md` |
| Aktywny motyw z miniaturą | obraz 1200×900 px | `style.css`, `screenshot.png` |
| Menu główne i menu w stopce | dwie lokalizacje: `primary` i `footer` | `inc/setup.php` |
| Obszar widgetów | `footer-1`; w stopce są tekst o sklepie i wyszukiwarka | `inc/widgets.php`, `footer.php` |
| 3 ostatnie wpisy | osobne `WP_Query` z `no_found_rows` | `front-page.php` |
| Pojedynczy wpis | pełna treść, data, autor, kategorie | `single.php`, `inc/template-tags.php` |
| Strona i błąd 404 | `page.php`; komunikat i `get_search_form()` | `page.php`, `404.php` |
| Treści testowe | 10 wpisów z `wp post generate` i 3 wpisy z treścią | baza danych |
| Makiety 4 widoków | rozdział 4 | `lab2/makiety/` |

![Pojedynczy wpis: data, autor, kategoria i nawigacja](zrzuty/lab2_wpis.png)

Sprawdzono stronę główną, listę wpisów i jej drugą stronę, stronę, wpis, kategorię, wyszukiwanie oraz nieistniejący adres. Nie pojawiły się ostrzeżenia PHP, a `debug.log` był pusty.

## 3. Pytania do sprawozdania

### 3.1. Który szablon wybrał WordPress?

| Widok | Wybrany plik | Dlaczego |
|---|---|---|
| Strona główna | `front-page.php` | Ten plik stoi pierwszy w hierarchii strony głównej i istnieje w motywie. |
| Wpis | `single.php` | WordPress szuka najpierw plików dla konkretnego wpisu i typu (`single-post-….php`, `single-post.php`). Motyw ich nie ma, więc wygrywa `single.php`. |
| Nieistniejący adres | `404.php` | Zapytanie nie znalazło treści, więc `is_404()` zwraca prawdę. Bez tego pliku zadziałałby `index.php`. |

![Strona główna: front-page.php, a karta wpisu content.php użyta 3 razy](zrzuty/lab2_qm_glowna.png)

![Wpis: single.php](zrzuty/lab2_qm_wpis.png)

![Nieistniejący adres: 404.php](zrzuty/lab2_qm_404.png)

### 3.2. Czym różni się akcja od filtra?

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

### 3.3. Co się stanie bez `wp_head()` lub `wp_footer()`?

Każde wywołanie usunięto na chwilę z motywu i sprawdzono stronę główną jako niezalogowany użytkownik:

| Wariant | `<title>` | `main.css` | `main.js` |
|---|---|---|---|
| Oba wywołania | jest | jest | jest |
| Bez `wp_head()` | brak | brak | brak |
| Bez `wp_footer()` | jest | jest | brak |

**Bez `wp_head()`** strona traci tytuł i cały wygląd. Znika też `main.js`, choć jest ładowany w stopce: `wp_head()` uruchamia akcję `wp_enqueue_scripts`, w której motyw dodaje oba pliki. W `debug.log` pojawia się przy tym komunikat „Deprecated” o funkcji `the_block_template_skip_link`, którą WordPress normalnie wyłącza w trakcie `wp_head()`.

![Strona bez wp_head()](zrzuty/lab2_bez_wp_head.png)

**Bez `wp_footer()`** wygląd zostaje, ale znikają skrypty ze stopki. Przycisk menu na telefonie nie działa, więc menu jest stale rozwinięte. Query Monitor nie pokazuje wyników: w pasku zostaje sam napis bez czasu i liczby zapytań. Sam pasek administratora nadal się wyświetla, bo WordPress rysuje go już przy `wp_body_open()`.

![Strona bez wp_footer(): w pasku brak danych Query Monitora](zrzuty/lab2_bez_wp_footer.png)

### 3.4. Po co jest `wp_reset_postdata()`?

Metoda `the_post()` własnego zapytania podmienia globalną zmienną `$post`, z której korzystają `get_the_ID()` czy `get_the_title()`. Funkcja `wp_reset_postdata()` przywraca wpis z głównego zapytania. Dla sprawdzenia za pętlą „Z bloga” wypisano bieżący wpis:

| Wariant | Wynik za pętlą |
|---|---|
| Z `wp_reset_postdata()` | ID 4: Strona główna |
| Bez `wp_reset_postdata()` | ID 21: Jak dobrać zasilacz do komputera |

Bez tego wywołania dalszy kod strony działa na ostatnim wpisie z pętli. Mógłby więc pokazać zły tytuł albo pola ACF innego wpisu. Błąd jest trudny do zauważenia, bo PHP nie zgłasza ostrzeżenia.

## 4. Makiety sklepu

Pomarańczowa przerywana ramka oznacza elementy strony głównej, które klient będzie edytował przez pola ACF: baner, zalety i polecane produkty. Kategorie i wpisy pobierają się automatycznie.

![Makieta: strona główna](makiety/1-strona-glowna.png)

![Makieta: kategoria produktów](makiety/2-kategoria.png)

![Makieta: karta produktu](makiety/3-karta-produktu.png)

![Makieta: koszyk](makiety/4-koszyk.png)

## 5. Wnioski

Nazwa pliku decyduje o tym, który widok obsłuży szablon, a `index.php` zabezpiecza pozostałe przypadki. Doświadczenia z rozdziału 3 pokazują, że `wp_head()`, `wp_footer()` i `wp_reset_postdata()` są konieczne, choć ich brak nie zatrzymuje strony błędem krytycznym. Następny krok to pola i bloki ACF w miejscach zaznaczonych na makiecie.
