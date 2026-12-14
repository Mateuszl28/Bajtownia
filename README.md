# Bajtownia

Sklep internetowy ze sprzętem i akcesoriami komputerowymi: autorski motyw WordPress i dwa własne pluginy. Projekt na zajęcia z CMS.

| Katalog | Zawartość |
|---|---|
| `themes/bajtownia/` | motyw napisany od zera (PHP, CSS, JS) |
| `plugins/bajtownia-sheets/` | integracja z Arkuszami Google (szkielet) |
| `plugins/bajtownia-ai/` | generator opisów i asystent zakupowy (szkielet) |
| `sprawozdanie/` | sprawozdania w PDF, ich źródła i zrzuty ekranu |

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
   wp plugin install query-monitor advanced-custom-fields --activate
   wp plugin install woocommerce
   wp theme activate bajtownia
   wp plugin activate bajtownia-sheets bajtownia-ai
   ```

Treści (strony, menu) są w bazie danych, więc nie przenoszą się przez Git.

## Zasady

- Małe commity z opisem: `feat: …`, `fix: …`, `docs: …`. Każdy commituje ze swojego konta.
- Po każdych zajęciach tag `labN`.
- Kluczy API i plików z danymi logowania nie commitujemy.
