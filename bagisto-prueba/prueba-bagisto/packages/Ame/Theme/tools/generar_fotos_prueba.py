"""
AMÉ SHOW ROOM — fotos de PRUEBA para desarrollo (Spec 002 · T24, Fase 7).

Dibuja un tenis genérico (sin marca, sin logo) sobre fondo crema, con la etiqueta "FOTO DE PRUEBA",
y le agrega grano fino para que el JPG pese como una foto real de celular (~200 KB a 1200 px).
Sirve para ver las tarjetas y la ficha con foto y para medir el LCP mientras llegan las fotos de Filo.
NUNCA se publica en producción.

Uso:  python generar_fotos_prueba.py <carpeta_salida>
Sale: prueba-hombre.jpg (tenis blanco) y prueba-mujer.jpg (tenis rojo con detalles verdes).
"""
import random
import sys
from pathlib import Path

from PIL import Image, ImageDraw, ImageFilter, ImageFont

SIZE = 1200
CREAM_TOP, CREAM_BOTTOM = (247, 241, 231), (226, 215, 197)


def font(size):
    for name in ("arialbd.ttf", "DejaVuSans-Bold.ttf"):
        try:
            return ImageFont.truetype(name, size)
        except OSError:
            continue
    return ImageFont.load_default()


def background():
    img = Image.new("RGB", (SIZE, SIZE))
    px = img.load()
    for y in range(SIZE):
        t = y / (SIZE - 1)
        row = tuple(round(a + (b - a) * t) for a, b in zip(CREAM_TOP, CREAM_BOTTOM))
        for x in range(SIZE):
            px[x, y] = row
    return img


def sneaker(img, upper, sole, accent, lace):
    d = ImageDraw.Draw(img)
    # Floor shadow, blurred so it looks photographic.
    shadow = Image.new("L", (SIZE, SIZE), 0)
    ImageDraw.Draw(shadow).ellipse((170, 800, 1050, 900), fill=120)
    img.paste((150, 138, 120), (0, 0), shadow.filter(ImageFilter.GaussianBlur(28)))

    # Sole (midsole + outsole).
    d.rounded_rectangle((180, 700, 1040, 800), radius=46, fill=sole)
    d.rounded_rectangle((180, 770, 1040, 815), radius=22, fill=tuple(max(c - 40, 0) for c in sole))

    # Upper: heel, quarter, vamp and toe box.
    d.polygon([(200, 705), (215, 470), (300, 400), (470, 420), (600, 470), (760, 560),
               (930, 600), (1030, 650), (1040, 705)], fill=upper)
    d.ellipse((860, 580, 1045, 715), fill=upper)                       # toe box
    d.polygon([(215, 470), (300, 400), (330, 410), (250, 520)], fill=accent)  # heel tab
    d.polygon([(420, 640), (620, 520), (820, 600), (700, 690)], fill=accent)  # side panel (no logo)
    d.line([(230, 690), (1010, 690)], fill=tuple(max(c - 25, 0) for c in upper), width=4)  # stitching

    # Collar and laces.
    d.ellipse((260, 395, 470, 470), fill=(60, 52, 44))
    for i in range(6):
        x = 520 + i * 55
        y = 470 + i * 26
        d.line([(x - 30, y - 10), (x + 30, y + 22)], fill=lace, width=9)
        d.line([(x - 30, y + 22), (x + 30, y - 10)], fill=lace, width=9)


def label(img, text):
    d = ImageDraw.Draw(img)
    d.rounded_rectangle((60, 60, 520, 150), radius=20, fill=(196, 25, 31))
    d.text((90, 78), "FOTO DE PRUEBA", font=font(46), fill=(255, 255, 255))
    d.text((60, 1080), text, font=font(40), fill=(113, 103, 91))


def grain(img, amount):
    """Fine noise like a phone camera sensor: it is what gives a real photo its weight."""
    rnd = random.Random(7)
    noise = Image.new("L", (SIZE, SIZE))
    noise.putdata([128 + rnd.randint(-amount, amount) for _ in range(SIZE * SIZE)])
    return Image.merge("RGB", [Image.blend(band, noise, 0.10) for band in img.split()])


def build(path, upper, sole, accent, lace, text):
    img = background()
    sneaker(img, upper, sole, accent, lace)
    img = img.filter(ImageFilter.GaussianBlur(1.2))  # soften the edges like a lens
    label(img, text)
    img = grain(img, 60)
    img.save(path, "JPEG", quality=86, optimize=True, progressive=True)
    print(f"{path.name}: {SIZE}x{SIZE}, {path.stat().st_size // 1024} KB")


if __name__ == "__main__":
    out = Path(sys.argv[1] if len(sys.argv) > 1 else ".")
    out.mkdir(parents=True, exist_ok=True)
    build(out / "prueba-hombre.jpg", (246, 246, 242), (235, 232, 224), (222, 222, 216), (250, 250, 250),
          "Tenis de prueba · Hombre")
    build(out / "prueba-mujer.jpg", (196, 40, 46), (240, 236, 226), (34, 120, 72), (250, 246, 238),
          "Tenis de prueba · Mujer")
