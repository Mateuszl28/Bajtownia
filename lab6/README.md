# Zajęcia 6: plugin z modelem językowym

Kod: `plugins/bajtownia-ai` (wersja 0.3.0), kopia w `kod/`.

- `src/Llm/LlmProvider.php` — interfejs; `GeminiProvider`, `OllamaProvider`, wybór w ustawieniach (`Factory`).
- `src/ProductWriter.php` + `assets/admin.js` — generator opisu, krótkiego opisu, meta description i tagów: REST `POST /wp-json/bajtownia-ai/v1/describe/{id}`, podgląd w metaboxie, zapis dopiero po zatwierdzeniu, kontrola liczb spoza danych produktu, meta description w `<head>`, akcja masowa „Generuj opisy AI” (Action Scheduler, propozycje w meta `_bjt_ai_proposal`).
- `src/Catalog.php` + prompt `prompts/chat-v3.md` — asystent zakupowy: model zwraca tylko ID z katalogu, karty produktów budowane z bazy.
- Limity: zapytania na IP, dzienny limit tokenów; dziennik ostatnich 100 zapytań w ustawieniach.
- Testy: `pytania_asystent.json` (10 pytań), `ataki_injection.json` (5 prób prompt injection) — uruchamiane `wp bajtownia-ai czat-test <plik> --wersja=v3 --out=wyniki/...`.

Stan: kod sprawdzony testowym dostawcą (bez API). Testy na żywym modelu, wyniki i zrzuty — po odnowieniu limitu Gemini API.
