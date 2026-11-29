"""
AMÉ SHOW ROOM — Genera los recursos de marca del tema (Spec 002 · T05, D4, D5).

Uso (desde packages/Ame/Theme):   python tools/generar_recursos_marca.py
Requiere: Python 3 + Pillow (solo en la máquina de desarrollo; no es dependencia de la tienda).
Salida:   src/Resources/assets/images/*  y  src/Resources/assets/fonts/*
Después:  php artisan vendor:publish --tag=ame-theme-assets --force
"""
import re
import urllib.request
from pathlib import Path

from PIL import Image

BASE = Path(__file__).resolve().parent.parent
SOURCE_LOGO = BASE / 'tools' / 'fuentes' / 'logo-ame.jpeg'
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

    source = clean_black(Image.open(SOURCE_LOGO).convert('RGB'))
    logos(crop_to_logo(source))
    channel_logo(crop_to_logo(source))
    favicons(source)
    fonts()

    for folder in (IMAGES, FONTS):
        for f in sorted(folder.iterdir()):
            print(f'{f.relative_to(BASE)}  {f.stat().st_size / 1024:.1f} KB')
