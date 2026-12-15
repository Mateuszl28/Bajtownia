"""Ponowne liczenie trafności zapisanych wyników względem aktualnych etykiet (bez wywołań API)."""
import json, sys
from pathlib import Path
d = json.load(open(Path(__file__).parent / 'emaile.json', encoding='utf-8'))
labels = {e['id']: e['etykiety'] for e in d['emaile']}
F = ['kategoria', 'priorytet', 'sentyment', 'jezyk']
for f in sys.argv[1:]:
    r = json.load(open(f, encoding='utf-8'))
    n = len(r['wyniki']); acc = {k: 0 for k in F}; allok = 0
    for w in r['wyniki']:
        w['oczekiwane'] = labels[w['id']]
        w['trafne'] = {k: w['model'].get(k) == labels[w['id']][k] for k in F}
        for k in F: acc[k] += w['trafne'][k]
        allok += all(w['trafne'].values())
    r['metryki']['trafnosc'] = {k: round(v / n, 3) for k, v in acc.items()}
    r['metryki']['wszystkie_pola'] = round(allok / n, 3)
    conf = {}
    for w in r['wyniki']:
        e, g = w['oczekiwane']['kategoria'], w['model'].get('kategoria', 'błąd')
        conf.setdefault(e, {}); conf[e][g] = conf[e].get(g, 0) + 1
    r['metryki']['macierz_kategorii'] = conf
    json.dump(r, open(f, 'w', encoding='utf-8'), ensure_ascii=False, indent=2)
    print(Path(f).stem, r['prompt'], r['metryki']['trafnosc'], r['metryki']['wszystkie_pola'], r['metryki']['tokeny_wejscie'])
