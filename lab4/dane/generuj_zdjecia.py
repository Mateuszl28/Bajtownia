"""Generuje proste ilustracje produktów (1000x1000) i banery kategorii (1600x500)."""
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont, ImageFilter

OUT = Path(__file__).parent / "zdjecia"
OUT.mkdir(exist_ok=True)
NAVY, INK, MARK, ACC, SOFT = (20, 33, 61), (30, 48, 86), (92, 225, 165), (11, 110, 79), (243, 246, 250)
F = r"C:\Windows\Fonts\segoeuib.ttf"


def bg(w, h, top=(236, 241, 247), bottom=(214, 224, 236)):
    im = Image.new("RGB", (w, h))
    d = ImageDraw.Draw(im)
    for y in range(h):
        t = y / h
        d.line([(0, y), (w, y)], fill=tuple(int(a + (b - a) * t) for a, b in zip(top, bottom)))
    return im


def shadow(im, box, r=30):
    sh = Image.new("L", im.size, 0)
    ImageDraw.Draw(sh).rounded_rectangle(box, r, fill=110)
    sh = sh.filter(ImageFilter.GaussianBlur(28))
    im.paste((150, 165, 190), (0, 0), sh)


def laptop(d, im, c=NAVY):
    shadow(im, (200, 640, 800, 700))
    d.rounded_rectangle((250, 260, 750, 600), 22, fill=c)
    d.rounded_rectangle((272, 282, 728, 578), 10, fill=(13, 22, 41))
    for i, wdt in enumerate((260, 200, 300, 150)):
        d.rounded_rectangle((310, 320 + i * 50, 310 + wdt, 342 + i * 50), 8, fill=MARK if i == 0 else (60, 80, 120))
    d.polygon([(190, 610), (810, 610), (850, 660), (150, 660)], fill=(186, 196, 214))
    d.rounded_rectangle((150, 650, 850, 672), 10, fill=(150, 162, 184))
    d.rounded_rectangle((440, 612, 560, 624), 6, fill=(160, 172, 194))


def ssd(d, im):
    shadow(im, (220, 400, 800, 620))
    d.rounded_rectangle((180, 400, 820, 560), 14, fill=NAVY)
    d.rectangle((150, 430, 180, 530), fill=(200, 170, 70))
    for x in range(156, 178, 6):
        pass
    d.rounded_rectangle((260, 425, 420, 535), 8, fill=(40, 58, 96))
    d.rounded_rectangle((450, 425, 610, 535), 8, fill=(40, 58, 96))
    d.rounded_rectangle((640, 440, 740, 520), 8, fill=(50, 70, 110))
    d.ellipse((780, 465, 810, 495), fill=SOFT)
    d.text((275, 460), "NVMe", font=ImageFont.truetype(F, 40), fill=MARK)


def ram(d, im):
    shadow(im, (180, 420, 820, 640))
    for k, y in enumerate((330, 470)):
        d.rounded_rectangle((170, y, 830, y + 120), 10, fill=ACC if k else NAVY)
        for i in range(8):
            d.rounded_rectangle((200 + i * 78, y + 22, 260 + i * 78, y + 80), 5, fill=(13, 22, 41))
        for i in range(40):
            d.rectangle((180 + i * 16, y + 100, 188 + i * 16, y + 120), fill=(200, 170, 70))


def psu(d, im):
    shadow(im, (230, 300, 790, 760))
    d.rounded_rectangle((230, 260, 770, 720), 26, fill=NAVY)
    d.ellipse((330, 330, 670, 670), fill=(13, 22, 41))
    for r in range(150, 20, -26):
        d.ellipse((500 - r, 500 - r, 500 + r, 500 + r), outline=(60, 80, 120), width=6)
    d.ellipse((470, 470, 530, 530), fill=MARK)
    d.text((260, 280), "750W", font=ImageFont.truetype(F, 40), fill=MARK)


def gpu(d, im):
    shadow(im, (150, 420, 850, 660))
    d.rounded_rectangle((130, 360, 870, 620), 20, fill=NAVY)
    for cx in (300, 560):
        d.ellipse((cx - 105, 385, cx + 105, 595), fill=(13, 22, 41))
        for a in range(0, 360, 45):
            pass
        d.ellipse((cx - 75, 415, cx + 75, 565), outline=(60, 80, 120), width=10)
        d.ellipse((cx - 22, 468, cx + 22, 512), fill=MARK)
    d.rounded_rectangle((700, 400, 840, 580), 10, fill=(40, 58, 96))
    d.rectangle((200, 620, 700, 650), fill=(200, 170, 70))


def cpu(d, im):
    shadow(im, (260, 300, 760, 780))
    d.rounded_rectangle((270, 270, 730, 730), 26, fill=(186, 196, 214))
    d.rounded_rectangle((340, 340, 660, 660), 16, fill=NAVY)
    d.text((395, 455), "8C", font=ImageFont.truetype(F, 90), fill=MARK)
    for i in range(9):
        o = 300 + i * 50
        for box in ((o, 240, o + 14, 270), (o, 730, o + 14, 760), (240, o, 270, o + 14), (730, o, 760, o + 14)):
            d.rectangle(box, fill=(200, 170, 70))


def keyboard(d, im):
    shadow(im, (130, 420, 870, 680))
    d.rounded_rectangle((110, 360, 890, 640), 26, fill=NAVY)
    for row in range(4):
        for col in range(13):
            x, y = 140 + col * 56, 390 + row * 56
            d.rounded_rectangle((x, y, x + 46, y + 46), 7, fill=(40, 58, 96) if (row + col) % 7 else MARK)
    d.rounded_rectangle((300, 600 - 16, 700, 600 + 22), 8, fill=(40, 58, 96))


def mouse(d, im):
    shadow(im, (360, 300, 640, 780))
    d.rounded_rectangle((360, 240, 640, 740), 140, fill=NAVY)
    d.line((500, 250, 500, 430), fill=(13, 22, 41), width=8)
    d.rounded_rectangle((485, 300, 515, 370), 14, fill=MARK)
    d.line((370, 430, 630, 430), fill=(13, 22, 41), width=6)


def monitor(d, im):
    shadow(im, (180, 620, 820, 800))
    d.rounded_rectangle((140, 200, 860, 620), 18, fill=NAVY)
    d.rectangle((164, 224, 836, 590), fill=(13, 22, 41))
    d.polygon([(164, 590), (500, 300), (836, 590)], fill=(30, 60, 90))
    d.ellipse((640, 260, 740, 360), fill=MARK)
    d.rectangle((470, 620, 530, 730), fill=(150, 162, 184))
    d.rounded_rectangle((350, 720, 650, 760), 12, fill=(150, 162, 184))


def headset(d, im):
    shadow(im, (260, 560, 740, 760))
    d.arc((240, 220, 760, 740), 180, 360, fill=NAVY, width=48)
    for x in (220, 680):
        d.rounded_rectangle((x, 440, x + 100, 660), 40, fill=NAVY)
        d.rounded_rectangle((x + 20, 470, x + 80, 630), 26, fill=MARK if x == 220 else (40, 58, 96))
    d.line((270, 640, 380, 720), fill=NAVY, width=16)
    d.ellipse((370, 705, 410, 745), fill=MARK)


def webcam(d, im):
    shadow(im, (320, 620, 680, 760))
    d.rounded_rectangle((260, 330, 740, 560), 110, fill=NAVY)
    d.ellipse((410, 345, 590, 525), fill=(13, 22, 41))
    d.ellipse((450, 385, 550, 485), fill=(40, 80, 130))
    d.ellipse((475, 405, 505, 435), fill=SOFT)
    d.ellipse((650, 420, 676, 446), fill=MARK)
    d.rectangle((480, 560, 520, 640), fill=(150, 162, 184))
    d.rounded_rectangle((380, 630, 620, 670), 14, fill=(150, 162, 184))


def router(d, im):
    shadow(im, (220, 560, 780, 700))
    for x in (320, 500, 680):
        d.rounded_rectangle((x - 14, 230, x + 14, 520), 14, fill=NAVY)
    d.rounded_rectangle((200, 480, 800, 620), 30, fill=NAVY)
    for i in range(5):
        d.ellipse((290 + i * 70, 535, 314 + i * 70, 559), fill=MARK if i < 3 else (60, 80, 120))


DRAW = dict(laptop=laptop, ssd=ssd, ram=ram, psu=psu, gpu=gpu, cpu=cpu, keyboard=keyboard,
            mouse=mouse, monitor=monitor, headset=headset, webcam=webcam, router=router)

PRODUCTS = {
    "bjt-lap-001": ("laptop", None), "bjt-lap-002": ("laptop", (11, 110, 79)), "bjt-lap-003": ("laptop", (90, 30, 40)),
    "bjt-lap-004": ("laptop", (60, 70, 90)), "bjt-lap-005": ("laptop", (40, 90, 140)),
    "bjt-pod-001": ("ssd", None), "bjt-pod-002": ("ssd", None), "bjt-pod-003": ("ram", None), "bjt-pod-004": ("psu", None),
    "bjt-pod-005": ("gpu", None), "bjt-pod-006": ("cpu", None),
    "bjt-per-001": ("keyboard", None), "bjt-per-002": ("mouse", None), "bjt-per-003": ("monitor", None),
    "bjt-per-004": ("headset", None), "bjt-per-005": ("webcam", None),
}

for sku, (kind, color) in PRODUCTS.items():
    im = bg(1000, 1000)
    d = ImageDraw.Draw(im)
    if kind == "laptop" and color:
        laptop(d, im, color)
    else:
        DRAW[kind](d, im)
    im.save(OUT / f"{sku}.jpg", quality=86, optimize=True, progressive=True)

BANNERS = {"laptopy": ["laptop"], "podzespoly": ["ssd", "ram", "cpu"], "peryferia": ["keyboard", "mouse", "headset"]}
for slug, kinds in BANNERS.items():
    im = bg(1600, 500, (20, 33, 61), (11, 60, 60))
    for i, k in enumerate(kinds):
        tile = bg(1000, 1000, (20, 33, 61), (20, 33, 61))
        DRAW[k](ImageDraw.Draw(tile), tile)
        tile = tile.resize((420, 420))
        im.paste(tile, (1600 - 440 * (len(kinds) - i) + 20, 40))
    im.save(OUT / f"baner-{slug}.jpg", quality=86, optimize=True, progressive=True)
print("OK", len(list(OUT.glob("*.jpg"))))
