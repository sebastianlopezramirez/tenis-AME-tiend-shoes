"""
AMÉ SHOW ROOM — Genera los recursos de marca del tema (Spec 002 · T05, D4, D5).

Uso (desde packages/Ame/Theme):   python tools/generar_recursos_marca.py
                                  python tools/generar_recursos_marca.py panel   (solo el logo del panel, Spec 003)
Requiere: Python 3 + Pillow (solo en la máquina de desarrollo; no es dependencia de la tienda).
Salida:   src/Resources/assets/images/*  y  src/Resources/assets/fonts/*
Después:  php artisan vendor:publish --tag=ame-theme-assets --force
"""
import re
import sys
import urllib.request
from pathlib import Path

from PIL import Image

BASE = Path(__file__).resolve().parent.parent
SOURCE_LOGO = BASE / 'tools' / 'fuentes' / 'logo-ame.jpeg'
SOURCE_LOGO_LIGHT = BASE / 'tools' / 'fuentes' / 'logo-ame-fondo-claro.png'  # black letters, for white backgrounds
IMAGES = BASE / 'src' / 'Resources' / 'assets' / 'images'
FONTS = BASE / 'src' / 'Resources' / 'assets' / 'fonts'

BLACK_LEVEL = 14   # JPEG noise below this brightness becomes pure black (#000, D5)
CROP_LEVEL = 40    # brightness that counts as "logo" when finding its edges
PADDING = 0.04     # air around the logo, as a share of its height


def clean_black(img):
    """Turn the almost-black JPEG background into pure #000 so no box shows on the black header."""
    gray = img.convert('L')
    mask = gray.point(lambda v: 255 if v > BLACK_LEVEL else 0)
    black = Image.new('RGB', img.size, (0, 0, 0))
    return Image.composite(img, black, mask)


def crop_to_logo(img):
    box = img.convert('L').point(lambda v: 255 if v > CROP_LEVEL else 0).getbbox()
    left, top, right, bottom = box
    pad = round((bottom - top) * PADDING)
    return img.crop((max(left - pad, 0), max(top - pad, 0),
                     min(right + pad, img.width), min(bottom + pad, img.height)))


def save_pair(img, name):
    img.save(IMAGES / f'{name}.webp', 'WEBP', quality=82, method=6)
    img.quantize(colors=64, method=Image.Quantize.MEDIANCUT).save(IMAGES / f'{name}.png', optimize=True)


def logos(logo):
    header = logo.resize((round(logo.width * 92 / logo.height), 92), Image.Resampling.LANCZOS)
    save_pair(header, 'logo-ame-92')

    hero = logo.resize((560, round(logo.height * 560 / logo.width)), Image.Resampling.LANCZOS)
    save_pair(hero, 'logo-ame-560')


def channel_logo(logo):
    """Logo del canal de Bagisto (T25): sus correos lo fuerzan a 110 x 40 px, así que el lienzo tiene
    esa misma proporción (440 x 160, el doble del doble para pantallas nítidas) y el logo va centrado."""
    canvas = Image.new('RGB', (440, 160), (0, 0, 0))
    scale = min(400 / logo.width, 136 / logo.height)
    fitted = logo.resize((round(logo.width * scale), round(logo.height * scale)), Image.Resampling.LANCZOS)
    canvas.paste(fitted, ((440 - fitted.width) // 2, (160 - fitted.height) // 2))
    canvas.quantize(colors=64, method=Image.Quantize.MEDIANCUT).save(IMAGES / 'logo-canal.png', optimize=True)


def favicons(source):
    """Square icon: only the AMÉ letters (top part of the logo) centred on black."""
    letters = crop_to_logo(source.crop((0, 0, source.width, round(source.height * 0.56))))
    side = round(max(letters.size) * 1.12)
    square = Image.new('RGB', (side, side), (0, 0, 0))
    square.paste(letters, ((side - letters.width) // 2, (side - letters.height) // 2))

    square.resize((180, 180), Image.Resampling.LANCZOS).save(IMAGES / 'apple-touch-icon.png', optimize=True)
    square.resize((192, 192), Image.Resampling.LANCZOS).save(IMAGES / 'icon-192.png', optimize=True)
    square.save(IMAGES / 'favicon.ico', sizes=[(16, 16), (32, 32), (48, 48)])


PANEL_HEIGHT = 80   # Bagisto's admin header draws the logo 40 px tall (h-10): 2x for sharp screens
WHITE_LEVEL = 235   # a pixel this bright on every channel counts as background white


def admin_logo():
    """Logo del panel de administración (Spec 003 · T05, D3): letras negras para la cabecera blanca.

    EVERY white pixel becomes transparent: the white panel behind the drawing, the inside of A / O / R and
    the light texture of the letters. Checked in T05: only removing the white connected to the border left
    the inside of the "A" opaque white, a black triangle once the dark mode inverts it (D4). Making the
    texture transparent changes nothing visible: on the white header it shows white as before, and in
    dark mode the panel's gray (#111827) shows where the inverted white would have been black.
    """
    src = Image.open(SOURCE_LOGO_LIGHT).convert('RGBA')
    white = Image.new('RGBA', src.size, (255, 255, 255, 255))
    img = Image.alpha_composite(white, src)  # transparent corners → white first, then every white → clear
    px = img.load()
    w, h = img.size

    for y in range(h):
        for x in range(w):
            r, g, b, _ = px[x, y]
            if min(r, g, b) > WHITE_LEVEL:
                px[x, y] = (255, 255, 255, 0)

    # T07 (Sebastian): without the "Sneakers" line, unreadable at the 40 px of the header. The drawing has
    # 4 horizontal bands split by empty rows: accent of the É · AMÉ · SHOW ROOM · Sneakers. Keep the first 3.
    alpha_px = img.getchannel('A').load()
    bands, start = [], None
    for y in range(h + 1):
        has_ink = y < h and any(alpha_px[x, y] for x in range(w))
        if has_ink and start is None:
            start = y
        if not has_ink and start is not None:
            bands.append((start, y - 1))
            start = None
    if len(bands) != 4:
        raise SystemExit(f'logo-ame-fondo-claro.png: esperaba 4 franjas (tilde, AMÉ, SHOW ROOM, Sneakers) y hay {len(bands)}')
    img = img.crop((0, 0, w, bands[2][1] + 1))
    h = img.height

    left, top, right, bottom = img.getchannel('A').getbbox()
    pad = round((bottom - top) * PADDING)
    img = img.crop((max(left - pad, 0), max(top - pad, 0), min(right + pad, w), min(bottom + pad, h)))
    img = img.resize((round(img.width * PANEL_HEIGHT / img.height), PANEL_HEIGHT), Image.Resampling.LANCZOS)

    # Resizing blends edge pixels: make the nearly transparent ones fully transparent (clean corners).
    alpha = img.getchannel('A').point(lambda a: 0 if a < 8 else a)
    img.putalpha(alpha)
    img.quantize(colors=64, method=Image.Quantize.FASTOCTREE).save(IMAGES / 'logo-panel.png', optimize=True)


# Google Fonts serves woff2 only to modern browsers.
UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36'
FONT_FAMILIES = {
    'bebas-neue-latin.woff2': 'Bebas+Neue',
    'dm-sans-latin.woff2': 'DM+Sans:wght@400..700',  # one variable file covers 400, 500, 600 and 700
}


def fetch(url):
    return urllib.request.urlopen(urllib.request.Request(url, headers={'User-Agent': UA}), timeout=30).read()


def fonts():
    for file, family in FONT_FAMILIES.items():
        css = fetch(f'https://fonts.googleapis.com/css2?family={family}&display=swap').decode()
        # Each block starts with a comment naming its subset; "latin" covers á é í ó ú ñ ¿ ¡.
        latin = re.search(r'/\* latin \*/\s*@font-face\s*\{[^}]*?url\((https://[^)]+\.woff2)\)', css)
        (FONTS / file).write_bytes(fetch(latin.group(1)))


if __name__ == '__main__':
    IMAGES.mkdir(parents=True, exist_ok=True)
    FONTS.mkdir(parents=True, exist_ok=True)

    if sys.argv[1:] == ['panel']:
        admin_logo()
        f = IMAGES / 'logo-panel.png'
        print(f'{f.relative_to(BASE)}  {f.stat().st_size / 1024:.1f} KB')
        sys.exit(0)

    admin_logo()
    source = clean_black(Image.open(SOURCE_LOGO).convert('RGB'))
    logos(crop_to_logo(source))
    channel_logo(crop_to_logo(source))
    favicons(source)
    fonts()

    for folder in (IMAGES, FONTS):
        for f in sorted(folder.iterdir()):
            print(f'{f.relative_to(BASE)}  {f.stat().st_size / 1024:.1f} KB')
