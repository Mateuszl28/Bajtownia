"""Buduje PDF sprawozdania z pliku Markdown.

Użycie:  python Sprawozdanie_build.py [plik.md]
Wymaga:  markdown, pymupdf, Google Chrome lub Microsoft Edge.

Bloki <!--ekran--> ... <!--/ekran--> zamieniane są na rysunki: pierwszy
obrazek w bloku to zrzut, reszta to opis pod nim.
"""
import html
import re
import subprocess
import sys
import tempfile
from pathlib import Path

import markdown
import pymupdf

ROOT = Path(__file__).resolve().parent
SRC = Path(sys.argv[1]) if len(sys.argv) > 1 else ROOT / "Sprawozdanie_CMS_lab1-4.md"
OUT = SRC.with_suffix(".pdf")
BROWSERS = [
    r"C:\Program Files\Google\Chrome\Application\chrome.exe",
    r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe",
]
FOOTER_FONT = r"C:\Windows\Fonts\segoeui.ttf"

CSS = r"""
@page { size: A4; margin: 18mm 17mm 20mm 17mm; }
@page cover { margin: 0; }
* { box-sizing: border-box; }
html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
body { font-family: "Segoe UI", system-ui, sans-serif; font-size: 10pt; line-height: 1.55;
       color: #1e293b; margin: 0; }
:root { --navy: #0f1b33; --green: #2fbf71; --soft: #f1f5f9; --line: #dbe2ea; }

/* ---------- okładka ---------- */
.cover { page: cover; height: 297mm; width: 210mm; background: var(--navy); color: #e2e8f0;
         padding: 22mm 20mm; display: flex; flex-direction: column; break-after: page;
         overflow: hidden; position: relative; }
.cover::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 4mm;
                background: linear-gradient(90deg, var(--green), #38bdf8); }
.cover .brand { font-weight: 700; font-size: 13pt; color: #fff; }
.cover .brand b { color: var(--green); font-family: Consolas, monospace; margin-right: 2mm; }
.cover .mid { margin-top: auto; margin-bottom: auto; }
.cover .kicker { color: var(--green); letter-spacing: .18em; font-size: 9pt; font-weight: 600;
                 text-transform: uppercase; }
.cover h1 { font-size: 30pt; line-height: 1.15; color: #fff; margin: 4mm 0 5mm; }
.cover .sub { font-size: 14pt; color: #cbd5e1; }
.cover table.meta { width: 100%; border-collapse: collapse; font-size: 9.5pt; margin: 0; }
.cover table.meta td { padding: 2.4mm 0; border-top: 1px solid rgba(255,255,255,.14);
                       vertical-align: top; color: #e2e8f0; background: none; }
.cover table.meta td:first-child { width: 32mm; color: var(--green); font-weight: 600; }
.cover table.meta a { color: #e2e8f0; }
.cover table.meta code { background: rgba(255,255,255,.1); color: #fff; }

/* ---------- spis treści ---------- */
.toc { break-after: page; }
.toc h2 { border: 0; }
.toc ol { list-style: none; padding: 0; margin: 0; }
.toc li { display: block; align-items: baseline; gap: 2mm; padding: 1.3mm 0; }
.toc li.l3 { padding-left: 9mm; font-size: 9pt; color: #475569; padding-top: .6mm; padding-bottom: .6mm; }
.toc li.l2 { font-weight: 600; margin-top: 1.5mm; }
.toc a.row { display: flex; align-items: baseline; gap: 2mm; color: inherit; text-decoration: none; }
.toc .n { color: var(--green); min-width: 8mm; font-weight: 700; }
.toc li.l3 .n { color: #64748b; font-weight: 400; min-width: 9mm; }
.toc .dots { flex: 1; border-bottom: 1px dotted #94a3b8; transform: translateY(-1mm); }
.toc .p { min-width: 6mm; text-align: right; font-variant-numeric: tabular-nums; }

/* ---------- treść ---------- */
h2 { font-size: 15pt; color: var(--navy); margin: 9mm 0 4mm; padding-bottom: 2mm;
     border-bottom: 2px solid var(--green); display: flex; align-items: center; gap: 3mm; }
h2 .num { background: var(--navy); color: #fff; border-radius: 1.5mm; font-size: 10.5pt;
          padding: .6mm 2.6mm; }
h2.chapter { break-before: page; margin-top: 0; }
h3 { font-size: 12pt; color: var(--navy); margin: 7mm 0 2.5mm; }
h4 { font-size: 10.5pt; color: var(--navy); margin: 5mm 0 2mm; }
h3 .num, h4 .num { color: var(--green); margin-right: 2mm; }
p { margin: 0 0 2.6mm; }
a { color: #0f766e; }
ul { padding-left: 5mm; margin: 0 0 3mm; }
li { margin-bottom: 1.6mm; }
code { font-family: Consolas, "Cascadia Mono", monospace; font-size: 8.6pt; background: #ecfdf3;
       color: #065f46; padding: .2mm 1.1mm; border-radius: 1mm; overflow-wrap: anywhere; }
pre { background: var(--navy); color: #e2e8f0; padding: 3.5mm 4.5mm; border-radius: 2mm;
      border-left: 3px solid var(--green); font-size: 8.4pt; line-height: 1.5;
      white-space: pre-wrap; break-inside: avoid; margin: 2mm 0 4mm; }
pre code { background: none; color: inherit; padding: 0; font-size: inherit; }
table { width: 100%; border-collapse: collapse; margin: 2mm 0 4.5mm; font-size: 8.8pt; }
thead { display: table-header-group; }
tr { break-inside: avoid; }
th { background: var(--navy); color: #fff; text-align: left; font-weight: 600; padding: 2mm 2.4mm; }
th code { background: rgba(255,255,255,.14); color: #fff; }
td { padding: 1.8mm 2.4mm; border-bottom: 1px solid var(--line); vertical-align: top; }
tbody tr:nth-child(even) td { background: #f8fafc; }

/* trzymaj nagłówek z następnym elementem */
.keep { break-inside: avoid; }
h2, h3, h4 { break-after: avoid; }

/* ---------- rysunki ---------- */
figure { margin: 4mm 0 6mm; break-inside: avoid; }
figure .shot { background: var(--soft); border: 1px solid var(--line); border-radius: 2mm;
               padding: 3mm; text-align: center; }
figure img { max-width: 100%; max-height: 92mm; display: block; margin: 0 auto;
             border-radius: 1mm; box-shadow: 0 .5mm 2mm rgba(15,27,51,.18); }
figure.tall img { max-height: 100mm; }
figcaption { margin-top: 2.4mm; font-size: 8.8pt; color: #475569; }
figcaption .lbl { color: var(--green); font-weight: 700; text-transform: uppercase;
                  letter-spacing: .1em; font-size: 7.8pt; margin-right: 1.5mm; }
figcaption .t { font-weight: 600; color: var(--navy); }
figure .desc { margin-top: 2mm; font-size: 9pt; padding-left: 3mm; border-left: 2px solid var(--green); }
figure .desc p:last-child { margin-bottom: 0; }
"""

MD_EXT = ["tables", "fenced_code", "sane_lists", "attr_list"]


def md(text: str) -> str:
    return markdown.markdown(text, extensions=MD_EXT)


def build_cover(lines: list[str]) -> tuple[str, str]:
    """Zwraca HTML okładki i tytuł; zjada nagłówek i linie **Pole:** z początku."""
    title = lines[0].lstrip("# ").strip()
    meta = []
    for ln in lines[1:]:
        m = re.match(r"\*\*(.+?):\*\*\s*(.*)", ln.strip())
        if m:
            meta.append((m.group(1), m.group(2)))
    rows = "".join(
        f"<tr><td>{html.escape(k)}</td><td>{md(v)[3:-4]}</td></tr>" for k, v in meta
    )
    rows += "<tr><td>Data</td><td>grudzień 2026</td></tr>"
    sub = title.split(":", 1)[-1].strip() if ":" in title else title
    cover = f"""
<section class="cover">
  <div class="brand"><b>&gt;_</b>Bajtownia</div>
  <div class="mid">
    <div class="kicker">Systemy zarządzania treścią (CMS)</div>
    <h1>Sprawozdanie z&nbsp;projektu</h1>
    <div class="sub">{html.escape(sub[:1].upper() + sub[1:])}</div>
  </div>
  <table class="meta">{rows}</table>
</section>"""
    return cover, title


FIG_RE = re.compile(r"<!--ekran-->(.*?)<!--/ekran-->", re.S)
IMG_RE = re.compile(r"!\[(.*?)\]\((.*?)\)")


def make_figures(body: str) -> str:
    counter = [0]

    def repl(m):
        inner = m.group(1).strip()
        im = IMG_RE.search(inner)
        if not im:
            return inner
        counter[0] += 1
        alt, src = im.group(1).strip(), im.group(2).strip()
        desc = md(IMG_RE.sub("", inner, count=1).strip())
        path = (ROOT / src).resolve()
        cls = ""
        try:
            from PIL import Image

            w, h = Image.open(path).size
            if h > w * 1.05:
                cls = " tall"
        except Exception:
            pass
        return (
            f'\n\n<figure class="fig{cls}"><div class="shot"><img src="{path.as_uri()}" alt="{html.escape(alt)}"></div>'
            f'<figcaption><span class="lbl">Rys. {counter[0]}</span><span class="t">{html.escape(alt)}</span></figcaption>'
            f'<div class="desc">{desc}</div></figure>\n\n'
        )

    return FIG_RE.sub(repl, body)


HEAD_RE = re.compile(r"<h([234])>(.*?)</h\1>", re.S)


def number_headings(body_html: str):
    """Nadaje id, wydziela numer do <span class=num>, zbiera spis treści."""
    toc = []
    idx = [0]

    def repl(m):
        level, inner = int(m.group(1)), m.group(2)
        idx[0] += 1
        hid = f"s{idx[0]}"
        num = ""
        mm = re.match(r"\s*(\d+(?:\.\d+)*)\.?\s+(.*)", inner, re.S)
        if mm:
            num, inner = mm.group(1), mm.group(2)
        if level <= 3:
            toc.append((level, num, inner, hid))
        cls = ""
        if level == 2 and idx[0] > 1 and num and num.isdigit():
            cls = ' class="chapter"' if num in CHAPTER_BREAKS else ""
        numhtml = f'<span class="num">{num}</span>' if num else ""
        return f'<h{level} id="{hid}"{cls}>{numhtml}<span class="ht">{inner}</span></h{level}>'

    return HEAD_RE.sub(repl, body_html), toc


# rozdziały zaczynające się od nowej strony
CHAPTER_BREAKS = {"10", "11"}


def keep_with_next(body_html: str) -> str:
    """Opakowuje nagłówek razem z następnym blokiem, by nie zostawał sam na dole strony."""
    pattern = re.compile(
        r"(<h[234][^>]*>.*?</h[234]>\s*)"
        r"((?:<h[34][^>]*>.*?</h[34]>\s*)?)"
        r"(<p>.*?</p>|<pre>.*?</pre>|<ul>.*?</ul>|<figure.*?</figure>)",
        re.S,
    )

    def repl(m):
        if "<figure" in m.group(3):
            return f'<div class="keep">{m.group(1)}{m.group(2)}{m.group(3)}</div>'
        return f'<div class="keep">{m.group(1)}{m.group(2)}{m.group(3)}</div>'

    return pattern.sub(repl, body_html)


def toc_html(toc, pages=None) -> str:
    items = []
    for level, num, text, hid in toc:
        p = pages.get(hid, "") if pages else ""
        items.append(
            f'<li class="l{level}"><a class="row" href="#{hid}"><span class="n">{num}</span>'
            f'<span class="tt">{text}</span><span class="dots"></span><span class="p">{p}</span></a></li>'
        )
    return f'<section class="toc"><h2>Spis treści</h2><ol>{"".join(items)}</ol></section>'


def render(cover, toc_section, body, title) -> str:
    return f"""<!DOCTYPE html><html lang="pl"><head><meta charset="utf-8">
<title>{html.escape(title)}</title><style>{CSS}</style></head>
<body>{cover}{toc_section}<main>{body}</main></body></html>"""


def print_pdf(html_text: str, out: Path) -> None:
    browser = next((b for b in BROWSERS if Path(b).exists()), None)
    if not browser:
        sys.exit("Brak Chrome/Edge")
    with tempfile.TemporaryDirectory() as tmp:
        src = Path(tmp) / "doc.html"
        src.write_text(html_text, encoding="utf-8")
        subprocess.run(
            [browser, "--headless=new", "--disable-gpu", "--no-pdf-header-footer",
             "--allow-file-access-from-files", f"--user-data-dir={tmp}\\prof",
             f"--print-to-pdf={out}", src.as_uri()],
            check=True, capture_output=True, timeout=180,
        )


def heading_pages(pdf: Path, toc) -> dict:
    """Odczytuje strony docelowe linków ze spisu treści (#s1, #s2, ...)."""
    doc = pymupdf.open(pdf)
    pages = {}
    for i in range(1, min(4, doc.page_count)):
        for l in doc[i].get_links():
            dest = l.get("nameddest") or ""
            if dest.startswith("s") and l.get("page", -1) >= 0:
                pages[dest] = l["page"] + 1
    doc.close()
    return pages


def add_footer(pdf: Path, label: str) -> None:
    doc = pymupdf.open(pdf)
    n = doc.page_count
    for i, page in enumerate(doc):
        if i == 0:
            continue
        r = page.rect
        y = r.height - 10 * 2.835
        page.draw_line((17 * 2.835, y - 9), (r.width - 17 * 2.835, y - 9), color=(0.86, 0.89, 0.92), width=0.6)
        page.insert_text((17 * 2.835, y), label, fontsize=7.5, fontname="segoe",
                         fontfile=FOOTER_FONT, color=(0.4, 0.45, 0.52))
        txt = f"{i + 1} / {n}"
        w = pymupdf.get_text_length(txt, fontsize=7.5)
        page.insert_text((r.width - 17 * 2.835 - w, y), txt, fontsize=7.5, fontname="segoe",
                         fontfile=FOOTER_FONT, color=(0.4, 0.45, 0.52))
    doc.set_metadata({**doc.metadata, "title": label, "author": "Mateusz Łagocki"})
    tmp = pdf.with_suffix(".tmp.pdf")
    doc.save(tmp, garbage=3, deflate=True)
    doc.close()
    tmp.replace(pdf)


def main():
    text = SRC.read_text(encoding="utf-8")
    lines = text.splitlines()
    first_h2 = next(i for i, ln in enumerate(lines) if ln.startswith("## "))
    cover, title = build_cover(lines[:first_h2])
    body_md = make_figures("\n".join(lines[first_h2:]))
    body_html, toc = number_headings(md(body_md))
    body_html = keep_with_next(body_html)

    # 1. przebieg: ustalenie stron nagłówków, 2. przebieg: spis z numerami
    print_pdf(render(cover, toc_html(toc), body_html, title), OUT)
    pages = heading_pages(OUT, toc)
    print_pdf(render(cover, toc_html(toc, pages), body_html, title), OUT)

    m = re.search(r"zajęcia\s+([\d–-]+)", title)
    label = f"Bajtownia · Sprawozdanie CMS, zajęcia {m.group(1) if m else ''}".strip()
    add_footer(OUT, label)
    print(f"OK: {OUT} ({pymupdf.open(OUT).page_count} stron)")


if __name__ == "__main__":
    main()
