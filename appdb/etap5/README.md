# APPDB, etap V: pulpit zarządczy, raport tygodniowy, analiza efektów

Kod: `plugins/bajtownia-ai/src/Analytics/`.

- `Demo.php` — dane demonstracyjne (SYMULOWANE): 8 tygodni zgłoszeń i sprzedaży w jednej opcji `bajtownia_ai_demo`; scenariusz: AI od tygodnia 4, Black Friday w tygodniu 6, opóźnienia kuriera w tygodniu 8. `wp bajtownia-ai demo generuj|usun`.
- `Metrics.php` — wskaźniki tygodniowe (dane rzeczywiste + demo): zgłoszenia wg kategorii i kanału, sentyment, czas obsługi, sprzedaż, koszt API, stany magazynowe. `wp bajtownia-ai metryki`.
- `Dashboard.php` — Bajtownia AI → Pulpit: kafelki, wykresy SVG, tabela danych, ROI, stany, archiwum raportów.
- `WeeklyReport.php` + `prompts/report-v1.md` — raport w poniedziałek 7:00 (HTML e-mailem); liczby liczy kod, model pisze komentarz, kod sprawdza każdą liczbę z komentarza. `wp bajtownia-ai raport --tydzien=2026-12-07 --out=raporty/raport.html`.
- `Assumptions.php` — założenia analizy (brak pomiarów w etapie I): obsługa ręczna 5–10 min (śr. ok. 6), 35 zł/h, 4 zł/USD, wdrożenie 40 h × 120 zł.

Stan: kod i weryfikacja liczb sprawdzone testowym dostawcą. Przykładowy raport z komentarzem modelu — po odnowieniu limitu Gemini API.
