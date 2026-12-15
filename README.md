# Bajtownia

Sklep internetowy ze sprzętem i akcesoriami komputerowymi: autorski motyw WordPress i dwa własne pluginy. Projekt na zajęcia z CMS.

**Autorzy:** Mateusz Łagocki, Yaroslav Pankevych

| Katalog | Zawartość |
|---|---|
| `Sprawozdanie_CMS_lab1-5.pdf` | wspólne sprawozdanie z zajęć 1–5 i etapów III–IV APPDB (źródło: `.md`, PDF budowany skryptem `Sprawozdanie_build.py`) |
| `lab1/`, `lab2/`, … | osobny folder na każde zajęcia: zrzuty, makiety i `kod/`, czyli stan motywu i pluginów po tych zajęciach |
| `themes/bajtownia/` | aktualna wersja motywu, używana przez stronę (PHP, CSS, JS) |
| `plugins/bajtownia-sheets/` | aktualna wersja integracji z Arkuszem Google (lab 5) |
| `plugins/bajtownia-ai/` | aktualna wersja pluginu AI: skrzynka i faktury (APPDB III), czatbot (APPDB IV), opisy produktów i asystent zakupowy (lab 6), pulpit i raport tygodniowy (APPDB V) |

Pracujemy w `themes/` i `plugins/`. Kopii w `labN/kod/` nie edytujemy.

## Uruchomienie u siebie

1. W LocalWP utwórz stronę **Bajtownia**: PHP 8.2+, nginx, MySQL 8.
2. Otwórz „Open site shell”. Repozytorium obejmuje katalog `wp-content`, który już istnieje, więc podłącz je tak:

   ```bash
   cd wp-content
   git init -b main
   git remote add origin https://github.com/Mateuszl28/Bajtownia.git
   git fetch origin
   git checkout -t origin/main
   ```

3. W `wp-config.php`, przed linią `/* That's all, stop editing! */`, ustaw poniższe stałe. Jeśli `WP_DEBUG` lub `WP_ENVIRONMENT_TYPE` są już zdefiniowane wyżej, usuń tamte linie.

   ```php
   define( 'WP_DEBUG', true );
   define( 'WP_DEBUG_LOG', true );
   define( 'WP_DEBUG_DISPLAY', true );
   define( 'SCRIPT_DEBUG', true );
   define( 'WP_ENVIRONMENT_TYPE', 'local' );
   ```

4. Zainstaluj pluginy i włącz motyw:

   ```bash
   wp plugin install query-monitor secure-custom-fields --activate
   wp plugin install woocommerce
   wp theme activate bajtownia
   wp plugin activate bajtownia-sheets bajtownia-ai
   ```

Treści (strony, menu, opinie) są w bazie danych, więc nie przenoszą się przez Git. Grupy pól są w `themes/bajtownia/acf-json/`: po `git pull` wejdź w *SCF → Field Groups* i zsynchronizuj grupy oznaczone „Sync available”.

Bloki wymagają wtyczki Secure Custom Fields (albo ACF PRO). Darmowe Advanced Custom Fields ich nie obsługuje.

## Zasady

- Małe commity z opisem: `feat: …`, `fix: …`, `docs: …`. Każdy commituje ze swojego konta.
- Po każdych zajęciach tag `labN`.
- Kluczy API i plików z danymi logowania nie commitujemy.
