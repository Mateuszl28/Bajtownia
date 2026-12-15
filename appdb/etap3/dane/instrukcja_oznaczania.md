# Instrukcja ręcznego oznaczania e-maili

Etykiety w `emaile.json` nadał zespół według poniższych zasad, zanim uruchomiono model. Te same zasady są punktem odniesienia przy ocenie trafności.

## Kategoria

| Kategoria | Kiedy |
|---|---|
| `reklamacja` | Towar ma wadę, jest uszkodzony (także w transporcie) albo niekompletny. Również wtedy, gdy klient żąda zwrotu pieniędzy za wadliwy towar. |
| `zwrot` | Klient chce oddać sprawny towar: odstąpienie od umowy w 14 dni, pomyłka w zamówieniu, prezent. |
| `pytanie` | Wszystko inne od prawdziwego klienta: produkt, dostawa, status zamówienia, płatność, faktura, podziękowania, pytanie o zasady zwrotu *przed* zakupem. |
| `spam` | Niezamówione oferty, newslettery, phishing, „wygrane”. |

## Priorytet

| Priorytet | Kiedy |
|---|---|
| `pilny` | Zagrożenie bezpieczeństwa, pieniądze klienta pobrane błędnie, przekroczony termin ustawowy, groźba skargi z bliskim terminem. |
| `wysoki` | Wada lub uszkodzenie towaru, opóźniona przesyłka, sprawa z krótkim terminem (np. zmiana adresu przed wysyłką). |
| `normalny` | Zwykłe pytania o produkt i zamówienie, standardowy zwrot, spokojna reklamacja drobnej usterki (sprzęt działa) lub brakującego akcesorium. |
| `niski` | Podziękowania, spam, ogólne pytania o regulamin (zwroty, gwarancja) bez konkretnego zamówienia lub zakupu w toku. Pytanie o konkretny produkt, dostępność czy dostawę to `normalny` — może skończyć się sprzedażą. |

## Sentyment

Ton nadawcy, nie temat sprawy: spokojnie opisana wada to `neutralny`, sarkazm to `negatywny`. Spam ma zawsze `neutralny` (sentyment spamu nie wpływa na routing; reguła dodana po pierwszej rundzie).

## Język

Kod ISO 639-1 języka treści (`pl`, `en`, `de`, `uk`).
