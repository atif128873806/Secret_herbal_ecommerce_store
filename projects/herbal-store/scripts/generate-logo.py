"""Draws the Secret Herbals logo files from the client's artwork.

The crown and SH monogram are traced from context/brand/secret-herbals-logo-source.png, which
shows the client's mark straight on. The lettering is Cinzel (SIL Open Font License), converted
to outlines so the SVG files need no font. Only needed when the logo itself changes:

    pip install fonttools brotli pillow     (rsvg-convert must be on the PATH)
    npm pack @fontsource/cinzel             (unpack it anywhere outside the project)
    python scripts/generate-logo.py <folder holding cinzel-latin-*.woff2>
"""

import io
import subprocess
import sys
from pathlib import Path

from fontTools.pens.boundsPen import BoundsPen
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.ttLib import TTFont
from PIL import Image

ROOT = Path(__file__).resolve().parent.parent
BRAND = ROOT / 'public/images/brand'
FOREST = '#2d442d'
TITLE = 'Secret Herbals by Shazia Saeed'

# Traced at four times the size of the source image. The mark spans x 65-1855, y -712-1783.
MARK = (65, -712, 1855, 1783)
LETTERS = (
    'M118 48H920V485H702V257H572L470 543 920 742V1780L65 965 108 832 372 942V988L702 1265V903L160 668 280 293Z'
    'M997 48H1225L1197 105V605H1440L1299 260V48H1790L1620 293 1855 955 1407 1405V1088L1510 988V815H1197V1510L1220 1553 997 1783Z'
)
CROWN = (
    'M316 735C270 620 200 490 128 392C215 490 285 540 335 540C395 540 425 470 408 270C470 400 560 495 622 495'
    'C700 495 775 340 804 150C833 340 905 495 985 495C1050 495 1130 400 1194 270C1178 470 1205 540 1268 540'
    'C1318 540 1385 490 1472 392C1400 490 1330 620 1284 735Z'
)
PEARLS = ((804, 107, 59), (398, 243, 50), (1201, 243, 50), (111, 364, 48), (1489, 364, 48))


GOLD = '<stop offset="0" stop-color="#f8e3a3"/><stop offset=".45" stop-color="#e3b450"/><stop offset="1" stop-color="#c98f2f"/>'
MARK_GOLD = f'<linearGradient id="mark-gold" gradientUnits="userSpaceOnUse" x1="0" y1="{MARK[1]}" x2="0" y2="{MARK[3]}">{GOLD}</linearGradient>'
TYPE_GOLD = f'<linearGradient id="type-gold" x1="0" y1="0" x2="0" y2="1">{GOLD}</linearGradient>'


def mark(x: float, y: float, height: float) -> str:
    left, top, _, bottom = MARK
    scale = height / (bottom - top)
    pearls = ''.join(f'<circle cx="{cx}" cy="{cy}" r="{r}"/>' for cx, cy, r in PEARLS)
    return (
        f'<g fill="url(#mark-gold)" transform="translate({x:g} {y:g}) scale({scale:.5f}) translate({-left} {-top})">'
        f'<path d="{LETTERS}"/><g transform="translate(160 -760)"><path d="{CROWN}"/>{pearls}</g></g>'
    )


def mark_width(height: float) -> float:
    left, top, right, bottom = MARK
    return height * (right - left) / (bottom - top)


class Lettering:
    def __init__(self, folder: Path, weight: int):
        self.font = TTFont(folder / f'cinzel-latin-{weight}-normal.woff2')
        self.glyphs = self.font.getGlyphSet()
        self.cmap = self.font.getBestCmap()
        self.cap = self._bounds('H')[3]

    def _bounds(self, letter: str) -> tuple:
        pen = BoundsPen(self.glyphs)
        self.glyphs[self.cmap[ord(letter)]].draw(pen)
        return pen.bounds

    def line(self, text: str, left: float, baseline: float, width: float, cap: float, fill: str) -> str:
        """Sets the text at a cap height, then spaces it so it fills the width edge to edge."""
        scale = cap / self.cap
        advances = [self.glyphs[self.cmap[ord(letter)]].width * scale for letter in text]
        lead = self._bounds(text[0])[0] * scale
        trail = advances[-1] - self._bounds(text[-1])[2] * scale
        gap = (width - (sum(advances) - lead - trail)) / (len(text) - 1)
        out, x = SVGPathPen(self.glyphs, ntos=lambda value: f'{value:.2f}'.rstrip('0').rstrip('.')), left - lead
        for letter, advance in zip(text, advances):
            self.glyphs[self.cmap[ord(letter)]].draw(TransformPen(out, (scale, 0, 0, -scale, x, baseline)))
            x += advance + gap
        print(f'{text}: letter gap {gap / cap:.2f} of the cap height')
        return f'<path fill="{fill}" d="{out.getCommands()}"/>'


def svg(width: float, height: float, body: str, defs: str) -> str:
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {width:g} {height:g}" width="{width:g}" height="{height:g}" '
        f'role="img" aria-label="{TITLE}"><defs>{defs}</defs>{body}</svg>\n'
    )


def png(source: str, width: int) -> Image.Image:
    data = subprocess.run(['rsvg-convert', '-w', str(width)], input=source.encode(), capture_output=True, check=True).stdout
    return Image.open(io.BytesIO(data)).convert('RGBA')


def main(fonts: Path) -> None:
    bold, medium = Lettering(fonts, 700), Lettering(fonts, 600)

    # Side by side, for the header, the admin menu and the packing slip.
    size = 108
    left = mark_width(size) + 18
    width = 280 - left - 2
    lockup = svg(280, 112, mark(2, 2, size)
        + bold.line('SECRET', left, 41, width, 29, 'url(#type-gold)')
        + bold.line('HERBALS', left, 73, width, 24.5, 'url(#type-gold)')
        + medium.line('BY SHAZIA SAEED', left, 96, width, 12.5, '#f3d58c'),
        MARK_GOLD + TYPE_GOLD)

    # Stacked like the client's artwork, for the footer, sign-in pages and share image.
    def stacked_body(dy: float = 0) -> str:
        return (mark((400 - mark_width(250)) / 2, 6 + dy, 250)
            + bold.line('SECRET HERBALS', 6, 304 + dy, 388, 29.5, 'url(#type-gold)')
            + medium.line('BY SHAZIA SAEED', 62, 335 + dy, 276, 18, '#f3d58c'))
    stacked = svg(400, 344, stacked_body(), MARK_GOLD + TYPE_GOLD)

    emblem = svg(round(mark_width(240)) + 8, 248, mark(4, 4, 240), MARK_GOLD)

    # Browser tab and phone icon: the mark on a forest tile.
    def tile(padding: float, radius: float) -> str:
        height = 64 - padding * 2
        return svg(64, 64, f'<rect width="64" height="64" rx="{radius:g}" fill="{FOREST}"/>'
            + mark((64 - mark_width(height)) / 2, padding, height), MARK_GOLD)

    share = svg(1200, 630, f'<rect width="1200" height="630" fill="{FOREST}"/>'
        '<path d="M300 630V315a300 300 0 0 1 600 0v315" fill="#263a27"/>'
        f'<g transform="translate(330 92) scale(1.35)">{stacked_body()}</g>',
        MARK_GOLD + TYPE_GOLD)

    for name, source in {'secret-herbals-lockup': lockup, 'secret-herbals-logo': stacked,
                         'secret-herbals-mark': emblem, 'favicon': tile(4, 14)}.items():
        (BRAND / f'{name}.svg').write_text(source)
    png(share, 1200).convert('RGB').save(BRAND / 'secret-herbals-og.png', optimize=True)
    png(tile(9, 0), 180).convert('RGB').save(BRAND / 'apple-touch-icon.png', optimize=True)
    # The crown turns to mush below 32 pixels, so the smallest icon keeps only the letters.
    letters = svg(64, 64, f'<rect width="64" height="64" rx="10" fill="{FOREST}"/>'
        f'<g fill="#f0cd78" transform="translate(4 3) scale(.0325) translate(-100 -20)"><path d="{LETTERS}"/></g>', '')
    icons = [png(tile(3, 12), 48), png(tile(2, 12), 32), png(letters, 16)]
    icons[0].save(ROOT / 'public/favicon.ico', sizes=[(48, 48), (32, 32), (16, 16)], append_images=icons[1:])


if __name__ == '__main__':
    main(Path(sys.argv[1]))
