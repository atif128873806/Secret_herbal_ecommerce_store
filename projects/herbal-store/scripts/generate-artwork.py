#!/usr/bin/env python3
"""Generate original SVG artwork for the Secret Herbals storefront.

Every scene is built from the same parts: a stone niche (arch), a ledge, glass and
ceramic packaging that stands on that ledge, and plants whose leaves follow the stem.
Run from anywhere: `python3 scripts/generate-artwork.py`.
"""
from html import escape
from math import atan2, degrees
from pathlib import Path

PROJECT = Path(__file__).resolve().parent.parent
ROOT = PROJECT / 'public' / 'images'
VIEWS = PROJECT / 'resources' / 'views' / 'partials' / 'art'

FOREST = '#2d442d'; DEEP = '#1e3221'; ACCENT = '#ad5731'
ACCENT_SOFT = '#f4e3d2'; GOLD = '#dfa574'; SAGE = '#7d8a6c'; SAGE_SOFT = '#ede5d6'
WASH = '#f5eee3'; SURFACE = '#fffbf6'; CREAM = '#f7ecdc'; INK = '#272b22'
WOOD = '#c69a6c'; COFFEE = '#a9744c'; SAND = '#d9b998'; AMBER = '#b9653c'
SHADE = '#2a1a0e'
SERIF = "Georgia, 'Times New Roman', 'DejaVu Serif', serif"
SANS = "'Montserrat', 'Trebuchet MS', 'DejaVu Sans', Arial, sans-serif"

# background, niche, ledge, plant colour
TONES = {
    'cream': (WASH, '#e5d9c4', '#ebe0ce', SAGE),
    'clay': (ACCENT_SOFT, '#e8cbb0', '#ecd5bf', ACCENT),
    'sage': ('#e4e7d9', '#cbd2ba', '#d6dbc8', '#5f7351'),
    'forest': (FOREST, '#3d5a3c', '#253a26', '#93a383'),
    'terracotta': ('#b4683c', '#c67f54', '#9c5530', '#f0c9a6'),
    'deep': (DEEP, '#2f4a30', '#17271a', '#7d8a6c'),
}

# Set while drawing the inline hero so its plants and packaging can be animated.
ANIMATED = False


def write(path, content):
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(content)


def defs():
    return (
        '<defs>'
        f'<linearGradient id="sh-cyl"><stop offset="0" stop-color="{SHADE}" stop-opacity=".3"/>'
        '<stop offset=".16" stop-color="#fff" stop-opacity=".28"/><stop offset=".3" stop-color="#fff" stop-opacity=".06"/>'
        f'<stop offset=".62" stop-color="{SHADE}" stop-opacity="0"/><stop offset="1" stop-color="{SHADE}" stop-opacity=".34"/></linearGradient>'
        f'<linearGradient id="sh-niche" x2="0" y2="1"><stop offset="0" stop-color="{SHADE}" stop-opacity=".2"/>'
        f'<stop offset=".55" stop-color="{SHADE}" stop-opacity=".03"/><stop offset="1" stop-color="#fff" stop-opacity=".16"/></linearGradient>'
        f'<radialGradient id="sh-drop"><stop offset="0" stop-color="{SHADE}" stop-opacity=".42"/>'
        f'<stop offset="1" stop-color="{SHADE}" stop-opacity="0"/></radialGradient></defs>'
    )


def svg_open(w, h, extra=''):
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="{w}" height="{h}"{extra}>{defs()}'


def anim(cls, index=0):
    return f' class="{cls}" style="--i:{index}"' if ANIMATED else ''


# --- plants ---------------------------------------------------------------

def bezier(t, pts=((0, 0), (-16, -52), (14, -104), (0, -160))):
    u = 1 - t
    k = (u ** 3, 3 * u * u * t, 3 * u * t * t, t ** 3)
    return tuple(sum(c * p[a] for c, p in zip(k, pts)) for a in (0, 1))


def plant(x, y, rot=0, scale=1, color=SAGE, opacity=1, kind='leaf'):
    """A stem rooted at x, y. Leaves are placed on the stem curve itself."""
    out = [f'<path d="M0 0 C-16 -52 14 -104 0 -160" fill="none" stroke="{color}" stroke-width="2.6" '
           f'stroke-linecap="round" pathLength="1"{anim("art-stem")}/>']
    count = {'leaf': 8, 'eucalyptus': 9, 'lavender': 11}[kind]
    for i in range(count):
        t = .16 + .8 * i / (count - 1)
        px, py = bezier(t)
        side = -1 if i % 2 else 1
        size = 1.15 - .55 * t
        if kind == 'leaf':
            shape = (f'<path d="M0 0 C8 -12 25 -12 38 0 C25 10 8 10 0 0 Z" fill="{color}"/>'
                     f'<path d="M4 0 H31" stroke="{SURFACE}" stroke-width=".9" opacity=".35"/>')
            angle = -34 if side > 0 else -146
        elif kind == 'eucalyptus':
            shape = f'<ellipse cx="14" cy="0" rx="14" ry="10.5" fill="{color}" opacity="{.78 + .22 * (i % 2)}"/>'
            angle = -24 if side > 0 else -156
        else:
            if t < .42:
                shape = f'<path d="M0 0 C8 -4 24 -4 34 0 C24 3 8 3 0 0 Z" fill="{color}"/>'
            else:
                shape = f'<ellipse cx="7" cy="0" rx="8" ry="5" fill="{color}"/>'
                size = 1.1
            angle = -42 if side > 0 else -138
        out.append(f'<g transform="translate({px:.1f} {py:.1f}) rotate({angle}) scale({size:.2f})"><g{anim("art-leaf", i)}>{shape}</g></g>')
    tip = '<path d="M0 0 C6 -8 18 -8 26 0 C18 7 6 7 0 0 Z" fill="%s"/>' % color
    out.append(f'<g transform="translate(0 -158) rotate(-90) scale(.8)"><g{anim("art-leaf", count)}>{tip}</g></g>')
    return f'<g transform="translate({x} {y}) rotate({rot}) scale({scale})" opacity="{opacity}">{"".join(out)}</g>'


# --- packaging ------------------------------------------------------------

def shaded(shape, fill):
    """Draw a shape in its colour, then again with cylindrical light and shade."""
    return shape.format(fill=fill) + shape.format(fill='url(#sh-cyl)')


def rect(x, y, w, h, r):
    return f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{r}" fill="{{fill}}"/>'


def fitted(text, x, y, size, width, family, fill, weight, spacing=0):
    """Text that can never spill over its label, whichever fallback font renders it."""
    estimate = len(text) * (size * .6 + spacing)
    fit = f' textLength="{width}" lengthAdjust="spacingAndGlyphs"' if estimate > width else ''
    gap = f' letter-spacing="{spacing}"' if spacing else ''
    return (f'<text x="{x}" y="{y}" text-anchor="middle" fill="{fill}" font-family="{family}" '
            f'font-size="{size}" font-weight="{weight}"{gap}{fit}>{escape(text)}</text>')


def label(cx, top, w, lines, bg=SURFACE, fg=INK, brand=ACCENT):
    h = 22 + len(lines) * 12.5
    out = [f'<rect x="{cx - w / 2}" y="{top}" width="{w}" height="{h}" rx="3" fill="{bg}"/>',
           f'<rect x="{cx - w / 2 + 2.5}" y="{top + 2.5}" width="{w - 5}" height="{h - 5}" rx="1.5" fill="none" stroke="{brand}" stroke-width=".6" opacity=".55"/>',
           fitted('SECRET HERBALS', cx, top + 12, 5, w - 16, SANS, brand, 700, .6),
           f'<path d="M{cx - 9} {top + 16} H{cx + 9}" stroke="{brand}" stroke-width=".7" opacity=".7"/>']
    for i, line in enumerate(lines):
        out.append(fitted(line, cx, top + 27.5 + i * 12.5, 10, w - 12, SERIF, fg, 600))
    return ''.join(out)


# y coordinate of the underside of each kind, so everything can stand on a surface
BASE = {'dropper': 330, 'oil': 332, 'pump': 330, 'jar': 336, 'scrub': 336, 'tube': 378,
        'soap': 342, 'mist': 342, 'box': 358, 'kit': 340, 'duo': 330}
HALF = {'dropper': 48, 'oil': 38, 'pump': 50, 'jar': 72, 'scrub': 72, 'tube': 30,
        'soap': 88, 'mist': 36, 'box': 72, 'kit': 92, 'duo': 96}


def pack(kind, body=FOREST, cap=DEEP, lines=('Secret', 'Herbals'), lid=WOOD, label_bg=SURFACE,
         label_fg=INK, brand=ACCENT, label_w=None):
    """Packaging drawn around x=200 with its underside at BASE[kind]."""
    lab = lambda top, w: label(200, top, label_w or w, lines, label_bg, label_fg, brand)
    if kind == 'dropper':
        return (shaded(rect(184, 86, 32, 46, 15), '#34302a') + shaded(rect(173, 124, 54, 30, 5), cap)
                + ''.join(f'<path d="M{x} 127 V151" stroke="{SURFACE}" stroke-width="1" opacity=".16"/>' for x in range(180, 224, 6))
                + shaded(rect(182, 152, 36, 24, 4), body)
                + shaded('<path d="M152 200 Q152 172 182 170 H218 Q248 172 248 200 V314 Q248 330 232 330 H168 Q152 330 152 314 Z" fill="{fill}"/>', body)
                + lab(212, 76))
    if kind == 'oil':
        return (shaded(rect(180, 98, 40, 34, 5), cap) + shaded(rect(187, 130, 26, 34, 4), body)
                + shaded('<path d="M162 216 Q162 184 187 160 H213 Q238 184 238 216 V318 Q238 332 224 332 H176 Q162 332 162 318 Z" fill="{fill}"/>', body)
                + lab(226, 64))
    if kind == 'pump':
        return (shaded(rect(194, 108, 12, 44, 3), cap)
                + f'<path d="M184 100 Q184 94 190 94 H238 Q256 95 258 114 L249 116 Q246 108 236 108 H190 Q184 108 184 102 Z" fill="{cap}"/>'
                + shaded(rect(178, 148, 44, 32, 6), cap)
                + shaded('<path d="M150 200 Q150 178 172 176 H228 Q250 178 250 200 V314 Q250 330 234 330 H166 Q150 330 150 314 Z" fill="{fill}"/>', body)
                + lab(214, 78))
    if kind in ('jar', 'scrub'):
        return (shaded('<path d="M128 228 H272 V312 Q272 336 248 336 H152 Q128 336 128 312 Z" fill="{fill}"/>', body)
                + shaded(rect(121, 188, 158, 44, 9), lid)
                + f'<path d="M123 224 H277" stroke="{SHADE}" stroke-width="1.4" opacity=".22"/>'
                + lab(247, 104))
    if kind == 'tube':
        return (shaded(rect(172, 334, 56, 44, 7), cap)
                + shaded('<path d="M170 338 L156 176 H244 L230 338 Z" fill="{fill}"/>', body)
                + shaded(rect(152, 160, 96, 18, 3), body)
                + f'<path d="M154 169 H246" stroke="{SHADE}" stroke-width="1" stroke-dasharray="2 3" opacity=".3"/>'
                + lab(200, 66))
    if kind == 'soap':
        return (shaded(rect(112, 250, 176, 92, 26), body)
                + f'<rect x="125" y="262" width="150" height="62" rx="18" fill="none" stroke="{SURFACE}" stroke-width="1.6" opacity=".5"/>'
                + plant(200, 318, 0, .3, SURFACE, .8)
                + f'<rect x="152" y="320" width="96" height="15" rx="3" fill="{label_bg}"/>'
                + fitted('SECRET HERBALS', 200, 330.4, 6.4, 80, SANS, brand, 700, 1))
    if kind == 'mist':
        return (shaded(rect(176, 118, 48, 58, 9), cap) + shaded(rect(182, 172, 36, 22, 4), body)
                + shaded('<path d="M164 216 Q164 192 184 190 H216 Q236 192 236 216 V328 Q236 342 222 342 H178 Q164 342 164 328 Z" fill="{fill}"/>', body)
                + lab(226, 62))
    if kind == 'box':
        return (shaded(rect(128, 182, 144, 176, 5), body)
                + f'<rect x="190" y="182" width="20" height="176" fill="{cap}"/>'
                + f'<path d="M128 206 H272" stroke="{SHADE}" stroke-width="1.2" opacity=".25"/>' + lab(240, 104))
    if kind == 'kit':
        return (stand('dropper', 158, 258, .8, body=FOREST, lines=('Mini', 'Serum'))
                + stand('tube', 246, 300, .78, body=SURFACE, cap=ACCENT, lines=('Travel', 'SPF'), label_bg=ACCENT_SOFT)
                + shaded(rect(108, 236, 184, 104, 6), body)
                + f'<rect x="108" y="236" width="184" height="20" rx="6" fill="{SHADE}" opacity=".1"/>'
                + f'<rect x="190" y="236" width="20" height="104" fill="{cap}"/>' + lab(266, 112))
    if kind == 'duo':
        return (stand('pump', 148, 330, .96, body=ACCENT, lines=('Brighten', 'Wash'))
                + stand('dropper', 256, 330, .92, body=FOREST, lines=('Glow', 'Serum')))
    raise ValueError(kind)


def stand(kind, x, y, scale, **opts):
    return (f'<g transform="translate({x - 200 * scale:.1f} {y - BASE[kind] * scale:.1f}) scale({scale})">'
            f'{pack(kind, **opts)}</g>')


def placed(kind, x, y, scale, index=0, **opts):
    """Packaging on a surface, with its contact shadow."""
    rx = HALF[kind] * scale * 1.35
    shadow = f'<ellipse cx="{x + rx * .08:.1f}" cy="{y}" rx="{rx:.1f}" ry="{max(7, rx * .13):.1f}" fill="url(#sh-drop)"/>'
    return f'<g{anim("art-pack", index)}>{shadow}{stand(kind, x, y, scale, **opts)}</g>'


# --- architecture ---------------------------------------------------------

def arch_path(cx, base, half, top):
    return f'M{cx - half} {base} V{top + half} A{half} {half} 0 0 1 {cx + half} {top + half} V{base} Z'


def niche(cx, base, half, top, color):
    d = arch_path(cx, base, half, top)
    trim = arch_path(cx, base, half + 11, top - 11)
    return (f'<path d="{trim}" fill="none" stroke="{color}" stroke-width="1.6"/>'
            f'<path d="{d}" fill="{color}"/><path d="{d}" fill="url(#sh-niche)"/>')


def plinth(cx, top, half, base, color):
    ry = max(5, half * .1)
    return (shaded(f'<path d="M{cx - half} {top} V{base} H{cx + half} V{top} Z" fill="{{fill}}"/>', color)
            + f'<ellipse cx="{cx}" cy="{top}" rx="{half}" ry="{ry}" fill="{color}"/>'
            + f'<ellipse cx="{cx}" cy="{top}" rx="{half}" ry="{ry}" fill="#fff" opacity=".28"/>')


def scene(w, h, tone, kind, opts, scale, plants=('leaf', 'eucalyptus'), cx=None, arch=True):
    """One product standing on the ledge of a niche, plants rooted either side."""
    bg, inner, ledge, green = TONES[tone]
    cx = cx or w / 2
    floor = round(h * .85)
    half = round(min(w, h) * .3)
    size = h / 440
    out = [svg_open(w, h), f'<rect width="{w}" height="{h}" fill="{bg}"/>']
    if arch:
        out.append(niche(cx, floor, half, round(h * .13), inner))
    out.append(plant(cx - half * 1.22, floor + 6, -9, 1.12 * size, green, .85, plants[0]))
    out.append(plant(cx + half * 1.24, floor + 6, 10, .92 * size, green, .72, plants[1]))
    out.append(f'<rect y="{floor}" width="{w}" height="{h - floor}" fill="{ledge}"/>')
    out.append(f'<path d="M0 {floor} H{w}" stroke="#fff" stroke-width="1.6" opacity=".35"/>')
    out.append(placed(kind, cx, floor + round(h * .055), scale, **opts))
    out.append('</svg>')
    return ''.join(out)


SCALE = {'dropper': 1.2, 'oil': 1.22, 'pump': 1.2, 'jar': 1.3, 'scrub': 1.3, 'tube': 1.2,
         'soap': 1.18, 'mist': 1.26, 'box': 1.22, 'kit': 1.04, 'duo': 1.12}

PRODUCTS = {
    'eternyx-advanced-retinol-serum': ('clay', 'dropper', dict(body=AMBER, lines=('Eternyx', 'Retinol Serum')), ('leaf', 'lavender')),
    'meloryn-brightening-cream-capsules': ('forest', 'jar', dict(body=ACCENT_SOFT, lines=('Meloryn', 'Cream Capsules')), ('eucalyptus', 'leaf')),
    'spectra-block-aqua-fluid-spf-60': ('sage', 'tube', dict(body=SURFACE, cap=ACCENT, label_bg=ACCENT_SOFT, lines=('Spectra Block', 'Aqua Fluid', 'SPF 60')), ('leaf', 'eucalyptus')),
    'clarevo-anti-acne-soap': ('cream', 'soap', dict(body=SAGE), ('lavender', 'leaf')),
    'hajj-umrah-essentials-kit': ('sage', 'kit', dict(body=SAND, cap=FOREST, lines=('Hajj & Umrah', 'Essentials Kit')), ('leaf', 'eucalyptus')),
    'dermive-oil-free-fragrance-free': ('cream', 'pump', dict(body=FOREST, lines=('Dermive', 'Oil-Free')), ('eucalyptus', 'leaf')),
    'instant-glow-duo': ('clay', 'duo', dict(), ('leaf', 'lavender')),
    'maxdif-brightening-moisturizer': ('terracotta', 'jar', dict(body=SURFACE, lid=FOREST, lines=('Maxdif', 'Brightening')), ('leaf', 'eucalyptus')),
    'dermive-urea-economy-pack': ('cream', 'box', dict(body=WOOD, cap=FOREST, lines=('Dermive Urea', 'Economy Pack')), ('eucalyptus', 'lavender')),
    'clarevo-salicylic-acid-facewash': ('forest', 'pump', dict(body=ACCENT_SOFT, cap=WOOD, lines=('Clarevo', 'Salicylic Wash')), ('leaf', 'eucalyptus')),
    'brightening-coffee-soap': ('clay', 'soap', dict(body=COFFEE), ('eucalyptus', 'leaf')),
    'anagrow-anti-frizz-hair-serum': ('sage', 'dropper', dict(body='#b08a4f', lines=('Anagrow', 'Anti-Frizz')), ('lavender', 'leaf')),
    'anagrow-rosemary-hair-oil': ('cream', 'oil', dict(body='#5f7351', cap=WOOD, lines=('Rosemary', 'Hair Oil')), ('lavender', 'lavender')),
    'brightening-coffee-scrub': ('sage', 'scrub', dict(body=SAND, lid=COFFEE, lines=('Coffee Scrub', 'Brightening')), ('leaf', 'eucalyptus')),
    'niaronic-serum-pore-minimizing': ('terracotta', 'dropper', dict(body=FOREST, cap=WOOD, lines=('NiaRonic', 'Pore Serum')), ('eucalyptus', 'leaf')),
    'dermive-oil-free-moisturizer': ('clay', 'pump', dict(body='#3f5f3f', lines=('Dermive', 'Oil-Free Lotion')), ('leaf', 'eucalyptus')),
    'mandelac-serum': ('cream', 'dropper', dict(body=ACCENT, lines=('MandelAC', 'Serum')), ('leaf', 'lavender')),
    'skin-rescue-mist': ('terracotta', 'mist', dict(body='#dfe4d2', cap=FOREST, lines=('Skin Rescue', 'Mist')), ('eucalyptus', 'leaf')),
}


def make_products():
    for slug, (tone, kind, opts, plants) in PRODUCTS.items():
        write(ROOT / f'products/{slug}.svg', scene(400, 440, tone, kind, opts, SCALE[kind], plants))


# --- home page ------------------------------------------------------------

def hero_scene():
    _, inner, _, _ = TONES['cream']
    out = [f'<g{anim("art-sun")}><circle cx="676" cy="196" r="128" fill="#eec7a2" opacity=".6"/></g>',
           niche(440, 640, 268, 62, inner),
           plant(150, 652, -9, 2.55, '#5f7351', .95, 'leaf'),
           plant(236, 652, 5, 1.7, SAGE, .6, 'eucalyptus'),
           plant(756, 652, 9, 2.3, FOREST, .92, 'eucalyptus'),
           plant(660, 652, -3, 1.75, SAGE, .55, 'leaf'),
           # The ledge runs past the canvas so the page can carry it behind the hero copy.
           '<rect x="-2400" y="640" width="5700" height="80" fill="#dccbb2"/><path d="M-2400 640 H3300" stroke="#fff" stroke-width="2" opacity=".5"/>',
           plinth(440, 556, 118, 662, '#e9dcc8'), plinth(286, 604, 92, 670, '#d9b998'), plinth(596, 592, 104, 668, '#cf9a72'),
           placed('dropper', 440, 558, 1.5, 1, body=AMBER, lines=('Radiance', 'Serum')),
           placed('pump', 286, 606, 1.3, 0, body=FOREST, lines=('Botanical', 'Cleanser')),
           placed('jar', 598, 594, 1.12, 2, body=SURFACE, lines=('Daily', 'Moisturizer')),
           placed('soap', 408, 694, .74, 3, body=SAGE),
           placed('oil', 742, 688, .86, 4, body='#5f7351', cap=WOOD, lines=('Rosemary', 'Hair Oil'))]
    return ''.join(out)


def make_hero():
    global ANIMATED
    write(ROOT / 'home/hero-botanical.svg',
          svg_open(900, 720) + f'<rect width="900" height="720" fill="{SAGE_SOFT}"/>' + hero_scene() + '</svg>')
    ANIMATED = True
    write(VIEWS / 'hero-scene.blade.php',
          '{{-- Generated by scripts/generate-artwork.py. Edit the generator, not this file. --}}\n'
          '<svg class="hero-scene" viewBox="0 0 900 720" role="img" aria-label="Illustration of Secret Herbals bottles and a jar standing in a stone niche between growing plants">'
          + defs() + hero_scene() + '</svg>')
    ANIMATED = False


def make_ritual_tiles():
    tiles = {
        'cleansers': ('forest', 'pump', dict(body=CREAM, cap=WOOD, lines=('Botanical', 'Cleanser')), 1.2, ('leaf', 'eucalyptus')),
        'serums': ('terracotta', 'dropper', dict(body=FOREST, cap=DEEP, lines=('Radiance', 'Serum')), 1.2, ('eucalyptus', 'leaf')),
        'moisturizers': ('sage', 'jar', dict(body=SURFACE, lid=FOREST, lines=('Daily', 'Moisturizer')), 1.2, ('leaf', 'lavender')),
        'sunblocks': ('clay', 'tube', dict(body=SURFACE, cap=ACCENT, lines=('Daily', 'SPF 60')), 1.16, ('lavender', 'eucalyptus')),
    }
    for name, (tone, kind, opts, scale, plants) in tiles.items():
        write(ROOT / f'home/tiles/{name}.svg', scene(360, 480, tone, kind, opts, scale, plants, arch=False))


def make_deals():
    # Copy sits in HTML on top of these, so each keeps one side or the top clear.
    bg, inner, ledge, green = TONES['forest']
    out = [svg_open(900, 720), f'<rect width="900" height="720" fill="{bg}"/>', niche(610, 620, 236, 150, inner),
           plant(330, 630, -10, 1.9, green, .8, 'leaf'), plant(846, 630, 9, 2.2, green, .7, 'eucalyptus'),
           f'<rect y="616" width="900" height="104" fill="{ledge}"/>',
           placed('pump', 494, 652, 1.36, body=ACCENT_SOFT, cap=WOOD, lines=('Botanical', 'Cleanser')),
           placed('dropper', 632, 646, 1.5, body=AMBER, lines=('Radiance', 'Serum')),
           placed('jar', 770, 668, 1.02, body=SURFACE, lines=('Daily', 'Moisturizer')), '</svg>']
    write(ROOT / 'home/deals/deal-1.svg', ''.join(out))
    for name, tone, kind, opts, scale, plants in (
        ('deal-2', 'clay', 'dropper', dict(body=ACCENT, lines=('Radiance', 'Serum')), .98, ('leaf', 'lavender')),
        ('deal-3', 'sage', 'jar', dict(body=SURFACE, lid=FOREST, lines=('Daily', 'Moisturizer')), 1.05, ('eucalyptus', 'leaf')),
    ):
        write(ROOT / f'home/deals/{name}.svg', scene(720, 360, tone, kind, opts, scale, plants, cx=540))


def make_results():
    for i, (tone, kind, opts, plants) in enumerate((
        ('sage', 'dropper', dict(body=ACCENT, lines=('MandelAC', 'Serum')), ('leaf', 'eucalyptus')),
        ('clay', 'jar', dict(body=SURFACE, lid=FOREST, lines=('Maxdif', 'Brightening')), ('lavender', 'leaf')),
        ('cream', 'oil', dict(body='#5f7351', cap=WOOD, lines=('Rosemary', 'Hair Oil')), ('lavender', 'lavender')),
        ('forest', 'jar', dict(body=ACCENT_SOFT, lines=('Maxdif', 'Cream')), ('eucalyptus', 'leaf')),
    ), 1):
        write(ROOT / f'home/results/story-{i}.svg', scene(522, 441, tone, kind, opts, SCALE[kind], plants))


def make_reviews():
    data = (
        ('cream', 'jar', dict(body=ACCENT_SOFT, lines=('Daily', 'Moisturizer'))),
        ('clay', 'dropper', dict(body=AMBER, lines=('Radiance', 'Serum'))),
        ('sage', 'mist', dict(body=FOREST, lines=('Skin Rescue', 'Mist'))),
        ('forest', 'pump', dict(body=ACCENT_SOFT, cap=WOOD, lines=('Botanical', 'Cleanser'))),
        ('terracotta', 'soap', dict(body='#a5b08f')),
        ('cream', 'oil', dict(body='#5f7351', cap=WOOD, lines=('Rosemary', 'Hair Oil'))),
        ('sage', 'tube', dict(body=SURFACE, cap=ACCENT, label_bg=ACCENT_SOFT, lines=('Daily', 'SPF 60'))),
        ('clay', 'scrub', dict(body=SAND, lid=COFFEE, lines=('Coffee', 'Scrub'))),
    )
    for i, (tone, kind, opts) in enumerate(data, 1):
        write(ROOT / f'home/reviews/review-{i:02d}.svg', scene(350, 350, tone, kind, opts, SCALE[kind] * .8))


def make_video_posters():
    """Kept for when real videos are supplied; the storefront does not show them yet."""
    for i, (tone, kind, opts) in enumerate((
        ('deep', 'pump', dict(body=ACCENT_SOFT, cap=WOOD, lines=('Botanical', 'Cleanser'))),
        ('terracotta', 'dropper', dict(body=FOREST, lines=('Radiance', 'Serum'))),
        ('cream', 'mist', dict(body=FOREST, lines=('Skin Rescue', 'Mist'))),
        ('sage', 'jar', dict(body=SURFACE, lines=('Daily', 'Moisturizer'))),
    ), 1):
        write(ROOT / f'home/videos/poster-{i:02d}.svg', scene(292, 519, tone, kind, opts, 1.05))


# --- skin analysis --------------------------------------------------------

def big_leaf(cx, base, height, color, rot=0, extra=''):
    """One large upright leaf with a midrib and veins; `extra` is drawn on the blade."""
    h = height
    w = height * .34
    veins = ''.join(f'<path d="M0 {-h * t:.0f} Q{side * w * .45:.0f} {-h * (t + .06):.0f} {side * w * .72 * (1 - abs(t - .4)):.0f} {-h * (t + .15):.0f}"/>'
                    for t in (.2, .34, .48, .62) for side in (-1, 1))
    blade = f'M0 0 C{w * 1.3:.0f} {-h * .2:.0f} {w * 1.15:.0f} {-h * .72:.0f} 0 {-h} C{-w * 1.15:.0f} {-h * .72:.0f} {-w * 1.3:.0f} {-h * .2:.0f} 0 0 Z'
    return (f'<g transform="translate({cx} {base}) rotate({rot})"><path d="M0 0 V34" stroke="{color}" stroke-width="7" stroke-linecap="round"/>'
            f'<path d="{blade}" fill="{color}"/><path d="{blade}" fill="url(#sh-cyl)" opacity=".5"/>'
            f'<g fill="none" stroke="{SURFACE}" stroke-width="2.4" stroke-linecap="round" opacity=".42"><path d="M0 0 V{-h * .9:.0f}"/>{veins}</g>{extra}</g>')


def droplet(cx, base, h, color):
    r = h * .34
    d = (f'M{cx} {base - h} C{cx + r * .5:.0f} {base - h * .7:.0f} {cx + r:.0f} {base - r * 1.5:.0f} {cx + r:.0f} {base - r:.0f} '
         f'A{r:.0f} {r:.0f} 0 0 1 {cx - r:.0f} {base - r:.0f} C{cx - r:.0f} {base - r * 1.5:.0f} {cx - r * .5:.0f} {base - h * .7:.0f} {cx} {base - h} Z')
    return (f'<path d="{d}" fill="{color}"/><path d="{d}" fill="url(#sh-cyl)" opacity=".7"/>'
            f'<path d="M{cx - r * .55:.0f} {base - r * 1.25:.0f} A{r * .62:.0f} {r * .62:.0f} 0 0 0 {cx - r * .1:.0f} {base - r * .42:.0f}" '
            'fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" opacity=".7"/>')


def ground_shadow(cx, y, rx):
    return f'<ellipse cx="{cx}" cy="{y}" rx="{rx}" ry="{max(7, rx * .13):.0f}" fill="url(#sh-drop)"/>'


def chamomile(cx, cy, r, foot, color):
    petals = ''.join(f'<ellipse cx="0" cy="{-r * .68:.1f}" rx="{r * .2:.1f}" ry="{r * .36:.1f}" fill="{SURFACE}" transform="rotate({a})"/>'
                     for a in range(0, 360, 30))
    return (f'<path d="M{cx} {cy} Q{cx + 8} {(cy + foot) / 2} {cx} {foot}" fill="none" stroke="{color}" stroke-width="4" stroke-linecap="round"/>'
            f'<g transform="translate({cx} {cy})">{petals}<circle r="{r * .36:.1f}" fill="#dfa03c"/><circle r="{r * .36:.1f}" fill="url(#sh-cyl)" opacity=".6"/></g>')


def specimen(tone, art, plants=True, behind=''):
    """The picture for one quiz answer; `art` stands on the ledge at y=340."""
    bg, _, ledge, green = TONES[tone]
    if tone == 'cream':  # the page itself is cream, so the arch needs a deeper one
        bg, ledge = '#eadfcb', '#ddceb4'
    sides = plant(40, 346, -8, 1.0, green, .6, 'leaf') + plant(264, 346, 9, .85, green, .5, 'eucalyptus') if plants else ''
    return (svg_open(300, 400) + f'<rect width="300" height="400" fill="{bg}"/>{behind}{sides}'
            f'<rect y="340" width="300" height="60" fill="{ledge}"/><path d="M0 340 H300" stroke="#fff" stroke-width="1.6" opacity=".35"/>{art}</svg>')


def make_quiz():
    """One picture per answer. File names match the keys of QuizOption::ILLUSTRATIONS."""
    line = f'fill="none" stroke="{SHADE}" stroke-linecap="round" stroke-linejoin="round"'
    spots = ''.join(f'<circle cx="{x}" cy="{y}" r="{r}" fill="{AMBER}"/><circle cx="{x - r * .3:.1f}" cy="{y - r * .3:.1f}" r="{r * .3:.1f}" fill="#fff" opacity=".45"/>'
                    for x, y, r in ((-26, -70, 9), (22, -92, 12), (-14, -122, 7), (30, -138, 7), (-24, -158, 10), (10, -178, 6), (12, -52, 6)))
    cracks = (f'<g {line} stroke-width="2.6" opacity=".5"><path d="M-44 -76 L-28 -84 L-32 -98 L-14 -108"/><path d="M46 -112 L30 -120 L34 -136 L16 -146"/>'
              '<path d="M-30 -160 L-18 -152 L-10 -162"/><path d="M28 -62 L16 -70 L20 -82"/></g>')
    ground = (f'<g {line} stroke-width="2" opacity=".28"><path d="M20 372 L60 362 L84 378 L120 368"/><path d="M176 380 L210 366 L246 376 L286 362"/>'
              '<path d="M60 362 L66 346"/><path d="M210 366 L204 348"/></g>')
    rays = ''.join(f'<path d="M150 104 V{54 if a % 60 else 66}" transform="rotate({a} 150 200)"/>' for a in range(0, 360, 30))
    browns = ('#a9744c', '#8d5c38', '#b9835a', '#9a6841', '#c4926a', '#8d5c38', '#a9744c', '#b9835a', '#9a6841')
    strands = ''.join(f'<path d="M{92 + i * 13} 96 C{52 + i * 13} 170 {150 + i * 11} 236 {104 + i * 11} 352" stroke="{c}"/>' for i, c in enumerate(browns))
    comb = (shaded(rect(74, 70, 152, 40, 14), WOOD)
            + ''.join(f'<rect x="{x}" y="104" width="7" height="42" rx="3.5" fill="{WOOD}"/>' for x in range(82, 218, 14))
            + f'<path d="M90 84 H210" stroke="{SHADE}" stroke-width="1.6" opacity=".25"/>')
    stones = ''.join(f'<ellipse cx="{cx}" cy="{y}" rx="{rx}" ry="{ry}" fill="{c}"/><ellipse cx="{cx}" cy="{y}" rx="{rx}" ry="{ry}" fill="url(#sh-cyl)"/>'
                     for cx, y, rx, ry, c in ((150, 334, 84, 28, '#a8a08c'), (146, 284, 64, 25, '#c9b79a'), (154, 240, 48, 21, SAGE), (149, 204, 32, 16, '#d9b998')))
    two_tone = (f'<circle cx="150" cy="198" r="86" fill="#e9b98a"/><path d="M150 112 A86 86 0 0 0 150 284 Z" fill="#a58c73"/>'
                f'<g fill="{ACCENT}"><path d="M236 84 q3 15 18 18 q-15 3 -18 18 q-3 -15 -18 -18 q15 -3 18 -18 Z"/><path d="M260 140 q2 9 11 11 q-9 2 -11 11 q-2 -9 -11 -11 q9 -2 11 -11 Z"/></g>')
    stem = TONES['forest'][3]
    pictures = {
        'breakouts': specimen('sage', ground_shadow(150, 356, 60) + big_leaf(150, 322, 214, '#5f7351', 0, spots)),
        'dryness': specimen('clay', ground + ground_shadow(150, 356, 60) + big_leaf(150, 322, 214, '#c08a5a', 7, cracks), plants=False),
        'dullness': specimen('cream', '', behind=two_tone),
        'sun': specimen('terracotta', '', behind=f'<g stroke="{ACCENT_SOFT}" stroke-width="9" stroke-linecap="round">{rays}</g><circle cx="150" cy="200" r="74" fill="#f2c28c"/>'),
        'hair': specimen('forest', f'<g fill="none" stroke-width="12" stroke-linecap="round">{strands}</g>{comb}', plants=False),
        'oily': specimen('sage', ground_shadow(150, 360, 84) + droplet(92, 356, 104, '#d2a24c') + droplet(214, 358, 84, '#d2a24c') + droplet(152, 364, 186, '#e0b25c')),
        'sensitive': specimen('forest', chamomile(84, 214, 46, 352, stem) + chamomile(222, 236, 40, 352, stem) + chamomile(154, 140, 62, 352, stem), plants=False),
        'balanced': specimen('cream', ground_shadow(150, 360, 100) + stones),
        'leaf': specimen('sage', ground_shadow(150, 356, 60) + big_leaf(112, 326, 150, SAGE, -16) + big_leaf(190, 326, 150, SAGE, 16) + big_leaf(150, 322, 214, '#5f7351')),
        'cleanser': specimen('forest', placed('pump', 150, 362, 1.12, body=CREAM, cap=WOOD, lines=('Botanical', 'Cleanser'))),
        'moisturizer': specimen('sage', placed('jar', 150, 364, 1.12, body=SURFACE, lid=FOREST, lines=('Daily', 'Moisturizer'))),
        'serum': specimen('terracotta', placed('dropper', 150, 362, 1.12, body=FOREST, cap=DEEP, lines=('Radiance', 'Serum'))),
        'sunblock': specimen('clay', placed('tube', 150, 364, 1.08, body=SURFACE, cap=ACCENT, lines=('Daily', 'SPF 60'))),
        'hair-oil': specimen('clay', placed('oil', 150, 364, 1.14, body='#5f7351', cap=WOOD, lines=('Rosemary', 'Hair Oil'))),
        'set': specimen('cream', placed('pump', 90, 354, .84, body=FOREST, lines=('Botanical', 'Cleanser')) + placed('dropper', 212, 354, .84, body=AMBER, lines=('Radiance', 'Serum'))
                        + placed('jar', 150, 378, .56, body=SURFACE, lines=('Daily', 'Moisturizer'))),
    }
    for name, content in pictures.items():
        write(ROOT / f'quiz/{name}.svg', content)


# --- ingredients ----------------------------------------------------------

def curve_at(pts, t):
    """Point and direction (degrees) on a cubic curve."""
    x, y = bezier(t, pts)
    x2, y2 = bezier(min(1, t + .01), pts)
    x1, y1 = bezier(max(0, t - .01), pts)
    return x, y, degrees(atan2(y2 - y1, x2 - x1))


def stem(pts, color, width=4):
    (x0, y0), (x1, y1), (x2, y2), (x3, y3) = pts
    return (f'<path d="M{x0} {y0}C{x1} {y1} {x2} {y2} {x3} {y3}" fill="none" stroke="{color}" stroke-width="{width}" '
            f'stroke-linecap="round" pathLength="1"{anim("art-stem")}/>')


def grown(x, y, rot, scale, shape, index):
    """A leaf, flower or fruit that opens from the point where it is attached."""
    return f'<g transform="translate({x:.0f} {y:.0f}) rotate({rot:.0f}) scale({scale:.2f})"><g{anim("art-leaf", index)}>{shape}</g></g>'


def blade(length, width, color, vein=SURFACE):
    w = width / 2
    return (f'<path d="M0 0C{length * .25:.0f} {-w * 1.3:.0f} {length * .7:.0f} {-w * 1.1:.0f} {length} 0C{length * .7:.0f} {w * 1.1:.0f} {length * .25:.0f} {w * 1.3:.0f} 0 0Z" fill="{color}"/>'
            f'<path d="M{length * .06:.0f} 0H{length * .86:.0f}" stroke="{vein}" stroke-width="1.4" stroke-linecap="round" opacity=".4"/>')


def rosemary():
    needle = {c: f'<path d="M0 0C10 -5 34 -6 46 -1C34 4 10 4 0 0Z" fill="{c}"/>' for c in ('#4d6a49', '#5f7d57', '#35523a')}
    flower = '<g fill="#cfc6dc"><ellipse cx="9" cy="-5" rx="8" ry="4.6" transform="rotate(-28)"/><ellipse cx="9" cy="5" rx="8" ry="4.6" transform="rotate(28)"/></g><circle cx="5" r="2.6" fill="#8d7fa6"/>'
    out = []
    for pts, color, size, start in ((((120, 470), (96, 380), (92, 290), (128, 196)), '#35523a', .86, 4),
                                    (((302, 470), (330, 390), (326, 300), (286, 214)), '#4d6a49', .9, 3),
                                    (((210, 474), (190, 350), (232, 230), (208, 96)), '#5f7d57', 1.12, 0)):
        out.append(stem(pts, '#6b5a43', 5 * size))
        for i in range(17):
            t = .14 + .86 * i / 16
            x, y, along = curve_at(pts, t)
            for side in (-1, 1):
                out.append(grown(x, y, along + side * (52 - 26 * t), size * (1.12 - .5 * t), needle[color], start + i // 2))
            if i in (8, 10, 13):
                out.append(grown(x, y, along + (70 if i % 2 else -70), size * 1.15, flower, start + 9))
    return ''.join(out)


def coffee():
    cherry = shaded('<circle cx="17" cy="0" r="16" fill="{fill}"/>', '#a8432a') + '<circle cx="31" cy="0" r="3" fill="#6d2616"/><circle cx="11" cy="-6" r="3.4" fill="#fff" opacity=".45"/>'
    unripe = shaded('<circle cx="15" cy="0" r="14" fill="{fill}"/>', '#c98a3c') + '<circle cx="27" cy="0" r="2.6" fill="#7a4d1c"/>'
    pts = ((96, 470), (112, 330), (176, 196), (330, 118))
    out = [stem(pts, '#6b4a30', 7)]
    for i, t in enumerate((.2, .4, .6, .8)):
        x, y, along = curve_at(pts, t)
        out += [grown(x, y, along - 62, 1.1 - t * .25, blade(132, 56, '#3d5f3c'), i * 2), grown(x, y, along + 58, 1.1 - t * .25, blade(132, 56, '#527550'), i * 2 + 1)]
    x, y, along = curve_at(pts, 1)
    out.append(grown(x, y, along, .8, blade(116, 48, '#527550'), 8))
    for i, t in enumerate((.4, .6, .8)):
        x, y, _ = curve_at(pts, t)
        out += [grown(x, y, a, .95, cherry if a != 150 else unripe, 7 + i) for a in (150, 20, 62, 106)]
    bean = shaded('<ellipse rx="25" ry="17" fill="{fill}"/>', '#7b4a2b') + '<path d="M-22 3C-10 -9 8 10 22 -3" fill="none" stroke="#3c2110" stroke-width="3" stroke-linecap="round"/>'
    for i, (x, y, rot) in enumerate(((206, 484, -12), (262, 494, 16), (318, 482, -28), (238, 460, 24), (290, 463, -6))):
        out.append(grown(x + 3, y + 14, 0, 1, '<ellipse rx="27" ry="6" fill="url(#sh-drop)"/>', 10 + i) + grown(x, y, rot, 1, bean, 10 + i))
    return ''.join(out)


def willow():
    out = []
    catkin = ''.join(f'<ellipse cx="{8 + i * 6}" cy="{(-1) ** i * 3}" rx="6.4" ry="{7.4 - abs(i - 3) * .8:.1f}" fill="{"#e9cf8f" if i % 2 else "#d9b765"}"/>' for i in range(8))
    bough = ((440, 66), (330, 30), (170, 34), (54, 104))
    out.append(stem(bough, '#7a5b3d', 9))
    for n, (t, drop, sway) in enumerate(((.16, 330, 14), (.36, 400, -16), (.56, 352, 12), (.76, 384, -12), (.97, 270, 8))):
        x, y, _ = curve_at(bough, t)
        pts = ((round(x), round(y)), (round(x - sway), round(y + drop * .34)), (round(x + sway), round(y + drop * .68)), (round(x - sway * .6), round(y + drop)))
        out.append(stem(pts, '#8a9a5b', 3))
        steps = round(drop / 34)
        for i in range(steps):
            px, py, along = curve_at(pts, .1 + .9 * i / (steps - 1))
            side = -1 if (i + n) % 2 else 1
            shape = catkin if i % 5 == 2 else blade(78, 15, ('#6f8a55', '#8aa06a', '#587548')[(i + n) % 3])
            out.append(grown(px, py, along + side * 32, 1 - .2 * i / steps, shape, i + n))
    return ''.join(out)


def almond():
    petal = '<path d="M0 0C-17 -12 -17 -33 -5 -36C-2 -33 2 -33 5 -36C17 -33 17 -12 0 0Z" fill="#fbeae0" stroke="#e8bfa9" stroke-width="1"/>'
    blossom = ''.join(f'<g transform="rotate({a})">{petal}</g>' for a in range(0, 360, 72)) + '<circle r="7" fill="#b9565a"/>' + ''.join(
        f'<path d="M0 0V-15" stroke="#b9565a" stroke-width="1.3" transform="rotate({a})"/><circle cy="-16" r="2.2" fill="#dfa03c" transform="rotate({a})"/>' for a in range(18, 378, 45))
    bough = ((40, 452), (130, 390), (150, 220), (316, 92))
    twig = ((144, 300), (210, 290), (270, 262), (346, 262))
    out = [stem(bough, '#5b4232', 9), stem(twig, '#5b4232', 6)]
    for i, t in enumerate((.3, .5, .68, .84, 1)):
        x, y, along = curve_at(bough, t)
        out += [grown(x, y, along + s, .8, blade(98, 27, c), i + 2) for s, c in (((-48, '#6f8a55'), (44, '#587548')) if i % 2 else ((-38, '#587548'),))]
    x, y, along = curve_at(twig, .92)
    out += [grown(x, y, along + s, .8, blade(98, 27, '#6f8a55'), 7) for s in (-34, 30)]
    for i, (x, y, size) in enumerate(((92, 384, .92), (150, 296, 1.12), (196, 200, 1), (262, 134, 1.16), (326, 92, .84), (238, 280, .9), (330, 262, 1.1))):
        out.append(grown(x, y, i * 26, size, blossom, 4 + i))
    nut = (shaded('<path d="M-38 0C-34 -20 6 -28 42 0C6 28 -34 20 -38 0Z" fill="{fill}"/>', '#b87a45')
           + '<g fill="none" stroke="#7c4a22" stroke-width="1.5" stroke-linecap="round" opacity=".6"><path d="M-26 -6C-8 -14 12 -12 28 -3"/><path d="M-30 1C-8 -2 12 -1 32 1"/><path d="M-24 8C-8 13 10 12 26 5"/></g>')
    for i, (x, y, rot) in enumerate(((206, 486, -10), (296, 490, 12), (252, 462, -24))):
        out.append(grown(x + 2, y + 19, 0, 1, '<ellipse rx="42" ry="7" fill="url(#sh-drop)"/>', 10 + i) + grown(x, y, rot, 1, nut, 10 + i))
    return ''.join(out)


def carrot():
    """Roots below the soil line at y=300, leaves above it."""
    out = ['<path d="M0 300C90 286 160 308 240 298S370 292 420 302V540H0Z" fill="#7a5238"/><path d="M0 300C90 286 160 308 240 298S370 292 420 302" fill="none" stroke="#5e3d28" stroke-width="7"/>',
           ''.join(f'<ellipse cx="{x}" cy="{y}" rx="{r}" ry="{r * .7:.0f}" fill="{c}"/>' for x, y, r, c in (
               (40, 372, 9, '#96694a'), (148, 420, 6, '#96694a'), (72, 478, 12, '#684530'), (276, 456, 8, '#96694a'), (384, 398, 11, '#684530'), (340, 500, 7, '#96694a'), (150, 516, 9, '#684530'), (20, 440, 5, '#96694a')))]
    for n, (x, top, size, lean) in enumerate(((106, 304, .8, -5), (322, 302, .86, 6), (212, 298, 1.12, 0))):
        for k, (bend, rise) in enumerate(((-74, 170), (66, 186), (-6, 226))):
            pts = ((x, top), (x + bend * .1, round(top - rise * size * .4)), (x + bend * .5, round(top - rise * size * .72)), (round(x + bend * size), round(top - rise * size)))
            out.append(stem(pts, '#6f8a55', 3.6 * size))
            for i in range(9):
                t = .3 + .7 * i / 8
                px, py, along = curve_at(pts, t)
                ribs = ''.join(f'M{17 + j * 7} {11 - j * 2}L{8 + j * 7} 0L{17 + j * 7} {j * 2 - 11}' for j in range(4))
                frond = f'<path d="M0 0H36{ribs}" fill="none" stroke="{("#587548", "#6f8a55", "#486440")[(i + k) % 3]}" stroke-width="3.8" stroke-linecap="round"/>'
                for s in ((-1, 1) if i < 8 else (0,)):
                    out.append(grown(px, py, along + s * 46, size * (1.05 - .45 * t), frond, i + n))
        root = shaded('<path d="M-36 6C-34 -12 34 -12 36 6C38 60 14 128 2 186C0 192 -3 192 -4 186C-14 128 -38 60 -36 6Z" fill="{fill}"/>', '#dc7f35')
        rings = '<g fill="none" stroke="#a9551c" stroke-width="2.4" stroke-linecap="round" opacity=".65"><path d="M-33 34Q-22 39 -12 37"/><path d="M31 52Q20 58 8 55"/><path d="M-25 78Q-14 83 -6 81"/><path d="M19 98Q11 103 3 101"/><path d="M-13 124Q-6 128 0 126"/></g>'
        out.append(grown(x, top, lean, size, root + rings, n * 2))
    return ''.join(out)


def mortar():
    bowl = shaded('<path d="M92 318H328C326 398 290 442 252 454L262 486H158L168 454C130 442 94 398 92 318Z" fill="{fill}"/>', '#d9cbb3')
    return (ground_shadow(210, 490, 104)
            + '<g transform="translate(236 330) rotate(28)">' + shaded('<path d="M-13 -210C-15 -226 15 -226 13 -210L20 20H-20Z" fill="{fill}"/>', WOOD) + '</g>'
            + plant(150, 336, -24, 1.1, '#5f7351', 1, 'leaf') + plant(190, 336, -4, .95, SAGE, 1, 'eucalyptus')
            + bowl + '<ellipse cx="210" cy="318" rx="118" ry="19" fill="#c5b498"/><ellipse cx="210" cy="321" rx="102" ry="13" fill="#5f7351"/>'
            + '<path d="M92 318A118 19 0 0 0 328 318" fill="none" stroke="#efe5d3" stroke-width="7"/>')


# File name => tone, drawing, stands on a ledge. Names match Ingredient::ILLUSTRATIONS.
INGREDIENTS = {
    'rosemary': ('cream', rosemary, True),
    'coffee': ('clay', coffee, True),
    'willow': ('forest', willow, False),
    'almond': ('sage', almond, True),
    'carrot': ('cream', carrot, False),
    'mortar': ('sage', mortar, True),
}


def ingredient_scene(tone, draw, ledge_on):
    bg, _, ledge, _ = TONES[tone]
    if tone == 'cream':
        bg, ledge = '#eadfcb', '#d9c8ab'
    if tone == 'sage':  # the section behind is sage too
        bg, ledge = '#c4cdb2', '#b1bc9c'
    floor = f'<rect y="454" width="420" height="86" fill="{ledge}"/><path d="M0 454H420" stroke="#fff" stroke-width="1.6" opacity=".35"/>' if ledge_on else ''
    return f'<rect width="420" height="540" fill="{bg}"/><rect width="420" height="540" fill="url(#sh-niche)" opacity=".6"/>{floor}{draw()}'


def make_ingredients():
    """A picture file for each ingredient, and an inline copy whose plants can grow."""
    global ANIMATED
    note = '{{-- Generated by scripts/generate-artwork.py. Edit the generator, not this file. --}}\n'
    write(VIEWS / 'defs.blade.php', note + f'<svg class="art-defs" width="0" height="0" aria-hidden="true">{defs()}</svg>')
    for name, (tone, draw, ledge) in INGREDIENTS.items():
        write(ROOT / f'ingredients/{name}.svg', svg_open(420, 540) + ingredient_scene(tone, draw, ledge) + '</svg>')
        ANIMATED = True
        write(VIEWS / f'ingredients/{name}.blade.php',
              note + f'<svg viewBox="0 0 420 540" aria-hidden="true">{ingredient_scene(tone, draw, ledge)}</svg>')
        ANIMATED = False


# --- cart and checkout ----------------------------------------------------

def basket(cx, base, half, height):
    """An open woven basket standing on `base`."""
    top = base - height
    inset = half * .16
    body = f'M{cx - half} {top} H{cx + half} L{cx + half - inset:.0f} {base - 10} Q{cx + half - inset - 2:.0f} {base} {cx + half - inset - 14:.0f} {base} H{cx - half + inset + 14:.0f} Q{cx - half + inset + 2:.0f} {base} {cx - half + inset:.0f} {base - 10} Z'
    rows = ''.join(f'<path d="M{cx - half + inset * (i / 6):.0f} {top + 22 + i * (height - 34) / 5:.0f} H{cx + half - inset * (i / 6):.0f}"/>' for i in range(5))
    slats = ''.join(f'<path d="M{cx + x} {top + 6} L{cx + x * .86:.0f} {base - 6}"/>' for x in range(-round(half * .8), round(half * .9), round(half * .2)))
    return (ground_shadow(cx, base, half * 1.1)
            + f'<path d="M{cx - half * .82:.0f} {top} C{cx - half * .8:.0f} {top - half * 1.35:.0f} {cx + half * .8:.0f} {top - half * 1.35:.0f} {cx + half * .82:.0f} {top}" fill="none" stroke="{COFFEE}" stroke-width="11" stroke-linecap="round"/>'
            + f'<ellipse cx="{cx}" cy="{top}" rx="{half}" ry="{half * .14:.0f}" fill="#8a5b36"/>'
            + shaded(f'<path d="{body}" fill="{{fill}}"/>', WOOD)
            + f'<g fill="none" stroke="{SHADE}" stroke-width="2.4" opacity=".2">{rows}{slats}</g>'
            + shaded(rect(cx - half - 5, top - 8, half * 2 + 10, 18, 9), COFFEE))


def parcel(cx, base, w, h):
    """A kraft box tied with twine and a sprig."""
    x, y = cx - w / 2, base - h
    return (ground_shadow(cx, base, w * .66) + shaded(rect(x, y, w, h, 6), WOOD) + shaded(rect(x - 7, y - 20, w + 14, 42, 6), '#d3a97b')
            + f'<path d="M{cx} {y - 20} V{base}" stroke="{SURFACE}" stroke-width="6"/><path d="M{x} {y + h * .56} H{x + w}" stroke="{SURFACE}" stroke-width="6"/>'
            + plant(cx - 4, y - 14, -62, .62, '#5f7351', 1, 'leaf') + plant(cx + 4, y - 14, 58, .56, SAGE, 1, 'eucalyptus')
            + f'<g fill="none" stroke="{SURFACE}" stroke-width="5" stroke-linecap="round"><path d="M{cx} {y - 18} c-34 -34 -52 -6 0 0 c52 -6 34 -34 0 0"/></g>'
            + label(cx, base - h * .36, 104, ('With care',)))


def make_cart():
    out = [svg_open(560, 420), niche(280, 356, 132, 40, '#e0d3bc'), plant(96, 362, -8, 1.35, '#5f7351', .85, 'leaf'),
           plant(466, 362, 9, 1.2, SAGE, .75, 'eucalyptus'), '<rect x="24" y="356" width="512" height="10" rx="5" fill="#d8c8ad"/>',
           basket(280, 356, 92, 104), '</svg>']
    write(ROOT / 'cart/empty.svg', ''.join(out))

    bg, inner, ledge, green = TONES['forest']
    out = [svg_open(620, 760), f'<rect width="620" height="760" fill="{bg}"/>', niche(310, 640, 206, 90, inner),
           plant(72, 650, -8, 2.3, green, .8, 'leaf'), plant(556, 650, 8, 2.05, green, .7, 'eucalyptus'),
           f'<rect y="636" width="620" height="124" fill="{ledge}"/>', plinth(310, 588, 158, 676, '#c9a37c'), parcel(310, 592, 212, 176), '</svg>']
    write(ROOT / 'cart/parcel.svg', ''.join(out))


# --- catalog --------------------------------------------------------------

# --- our story ------------------------------------------------------------

def hanging(x, y, length, color, kind, index, spread=9):
    """A bunch of stems tied to the beam, heads down."""
    stems = ''.join(plant(0, 34, 180 + a, length / 160, color, .95 if a == 0 else .8, kind) for a in (-spread, spread, 0))
    sway = f' class="story-bunch" style="--i:{index}"'
    return (f'<g transform="translate({x} {y})"><g{sway}><path d="M0 0V34" stroke="#8b6a47" stroke-width="3"/>{stems}'
            f'<path d="M-9 28H9L7 44H-7Z" fill="{ACCENT}"/><path d="M-9 33H9M-8 38H8" stroke="{ACCENT_SOFT}" stroke-width="1.4" opacity=".6"/></g></g>')


def moved(x, y, scale, art):
    return f'<g transform="translate({x} {y}) scale({scale})">{art}</g>'


def story_bench():
    """A workbench under a beam of drying herbs. The middle stays readable when phones crop the sides."""
    beam = shaded('<rect x="-40" y="0" width="1680" height="26" fill="{fill}"/>', '#a9744c').replace('sh-cyl', 'sh-niche')
    bunches = ''.join(hanging(x, 22, length, color, kind, i) for i, (x, length, color, kind) in enumerate((
        (70, 250, '#5f7351', 'leaf'), (196, 190, '#8a7a9b', 'lavender'), (312, 226, SAGE, 'eucalyptus'),
        (1290, 230, '#5f7351', 'eucalyptus'), (1404, 184, '#8a7a9b', 'lavender'), (1526, 256, '#4d6a49', 'leaf'))))
    bench = ('<rect x="-40" y="624" width="1680" height="30" fill="#c69a6c"/><rect x="-40" y="624" width="1680" height="5" fill="#fff" opacity=".3"/>'
             '<rect x="-40" y="654" width="1680" height="70" fill="#a9744c"/><rect x="-40" y="654" width="1680" height="12" fill="#2a1a0e" opacity=".16"/>')
    return (beam + bunches + bench
            + moved(692, 252, .8, mortar())
            + placed('jar', 580, 640, 1.0, body=SURFACE, lines=('Daily', 'Moisturizer'))
            + placed('dropper', 1044, 638, 1.12, body=AMBER, lines=('Radiance', 'Serum'))
            + placed('pump', 420, 638, 1.16, body=FOREST, lines=('Botanical', 'Cleanser'))
            + placed('soap', 1190, 640, .86, body=SAGE)
            + placed('oil', 1306, 638, 1.0, body='#5f7351', cap=WOOD, lines=('Rosemary', 'Hair Oil'))
            + placed('scrub', 262, 640, .92, body=SAND, lid=COFFEE, lines=('Coffee Scrub', 'Brightening')))


def story_shelves():
    board = lambda y: f'<rect x="46" y="{y}" width="328" height="13" fill="#b98a5c"/><rect x="46" y="{y}" width="328" height="3" fill="#fff" opacity=".35"/><rect x="46" y="{y + 13}" width="328" height="8" fill="{SHADE}" opacity=".12"/>'
    tag = lambda x, y, n: f'<circle cx="{x}" cy="{y}" r="13" fill="{SURFACE}"/><text x="{x}" y="{y + 5}" text-anchor="middle" font-family="{SANS}" font-size="14" font-weight="700" fill="{FOREST}">{n}</text>'
    return (board(268) + board(470)
            + placed('pump', 134, 268, .84, body=FOREST, lines=('Botanical', 'Cleanser')) + placed('dropper', 280, 268, .84, body=AMBER, lines=('Radiance', 'Serum'))
            + placed('jar', 134, 470, .86, body=SURFACE, lines=('Daily', 'Moisturizer')) + placed('tube', 290, 470, .62, body=SURFACE, cap=ACCENT, lines=('Daily', 'SPF 60'))
            + tag(134, 300, 1) + tag(280, 300, 2) + tag(134, 502, 3) + tag(290, 502, 4))


def story_label():
    bough = ((-20, 96), (110, 40), (260, 40), (440, 110))
    out = [stem(bough, '#7a5b3d', 9)]
    for i, t in enumerate((.12, .28, .44, .72, .88)):
        x, y, along = curve_at(bough, t)
        out += [grown(x, y, along + s, .86, blade(96, 34, c), i) for s, c in ((-52, '#5f7d57'), (48, '#7f9a6b'))]
    lines = ''.join(f'<rect x="{x}" y="{y}" width="{w}" height="9" rx="4.5" fill="{FOREST}" opacity="{o}"/>'
                    for x, y, w, o in ((-70, 218, 140, .26), (-70, 240, 112, .26), (-70, 262, 128, .26), (-70, 284, 84, .26)))
    tag = ('<path d="M-104 74L-58 24H58L104 74V336H-104Z" fill="#2a1a0e" opacity=".14" transform="translate(8 10)"/>'
           f'<path d="M-104 74L-58 24H58L104 74V336H-104Z" fill="{SURFACE}"/><path d="M-94 78L-54 34H54L94 78V326H-94Z" fill="none" stroke="{ACCENT}" stroke-width="1.6" opacity=".55"/>'
           f'<circle cy="54" r="11" fill="#d6c4a6"/><circle cy="54" r="6" fill="#7a5b3d"/>{lines}'
           + moved(0, 196, .5, stem(((0, 0), (-10, -50), (10, -110), (0, -176)), '#5f7351', 6)
                   + ''.join(grown(*bezier(t, ((0, 0), (-10, -50), (10, -110), (0, -176))), a, 1 - t * .4, blade(84, 32, '#5f7351'), 0) for t in (.12, .36, .6, .82) for a in (-38, -142))))
    return ''.join(out) + f'<path d="M206 48C200 74 214 96 210 128" fill="none" stroke="#8b6a47" stroke-width="3"/><g transform="translate(210 74) rotate(3)">{tag}</g>'


def story_mirror():
    glass = '<ellipse cx="210" cy="232" rx="112" ry="146" fill="#dfe6d6"/>'
    return (ground_shadow(210, 492, 84) + plant(70, 470, -8, 1.7, '#5f7351', .9, 'leaf') + plant(356, 470, 8, 1.45, SAGE, .85, 'eucalyptus')
            + shaded('<path d="M202 370H218L222 470H198Z" fill="{fill}"/>', WOOD) + shaded('<path d="M140 470H280L292 492H128Z" fill="{fill}"/>', WOOD)
            + f'<ellipse cx="210" cy="232" rx="128" ry="162" fill="{WOOD}"/><ellipse cx="210" cy="232" rx="128" ry="162" fill="url(#sh-cyl)"/>{glass}'
            + '<clipPath id="sh-glass"><ellipse cx="210" cy="232" rx="112" ry="146"/></clipPath><g clip-path="url(#sh-glass)">'
            + '<circle cx="250" cy="196" r="66" fill="#f2c28c" opacity=".75"/>' + plant(150, 388, 6, 1.5, '#7f9a6b', .7, 'leaf') + plant(262, 392, -6, 1.1, SAGE, .55, 'eucalyptus')
            + '<path d="M120 60L60 420H128L212 60Z" fill="#fff" opacity=".28"/><path d="M236 60L160 420H178L254 60Z" fill="#fff" opacity=".2"/></g>')


def story_door():
    panel = arch_path(210, 470, 92, 118)
    pot = lambda x, s: moved(x, 482, s, shaded('<path d="M-30 -44H30L22 0H-22Z" fill="{fill}"/>', ACCENT) + '<rect x="-34" y="-52" width="68" height="12" rx="4" fill="#c67f54"/>')
    return (f'<path d="{arch_path(210, 470, 112, 98)}" fill="{SURFACE}"/><path d="{panel}" fill="{FOREST}"/><path d="{panel}" fill="url(#sh-niche)"/>'
            f'<path d="M210 118V470" stroke="{DEEP}" stroke-width="3"/><g fill="none" stroke="#55714f" stroke-width="3">'
            '<path d="M138 300H196V446H138ZM224 300H282V446H224Z"/><path d="M138 276V210A72 72 0 0 1 196 146V276ZM224 276V146A72 72 0 0 1 282 210V276Z"/></g>'
            f'<circle cx="222" cy="288" r="6" fill="{GOLD}"/><rect x="82" y="470" width="256" height="16" fill="#d8c3a2"/><rect x="82" y="470" width="256" height="4" fill="#fff" opacity=".5"/>'
            + plant(50, 440, -6, 1.25, '#5f7351', 1, 'leaf') + pot(50, 1) + plant(374, 440, 6, 1.05, SAGE, 1, 'eucalyptus') + pot(374, .92)
            + ground_shadow(214, 516, 66) + parcel(214, 516, 132, 96))


def make_story():
    """Scenes for the story page. The bench is inline so its hanging herbs can sway."""
    note = '{{-- Generated by scripts/generate-artwork.py. Edit the generator, not this file. --}}\n'
    write(VIEWS / 'story-bench.blade.php', note + '<svg class="story-bench" viewBox="0 0 1600 720" preserveAspectRatio="xMidYMax slice" aria-hidden="true">'
          + defs() + story_bench() + '</svg>')
    for name, tone, draw, ledge in (('routine', 'clay', story_shelves, False), ('label', 'sage', story_label, False),
                                    ('mirror', 'cream', story_mirror, True), ('door', 'clay', story_door, True)):
        write(ROOT / f'story/{name}.svg', svg_open(420, 540) + ingredient_scene(tone, draw, ledge) + '</svg>')


# --- help pages -----------------------------------------------------------

def bundle_of_notes():
    note = lambda x, y, r, c: (f'<g transform="translate({x} {y}) rotate({r})"><rect x="-62" y="-34" width="124" height="68" rx="5" fill="{c}"/>'
                               f'<rect x="-54" y="-26" width="108" height="52" rx="3" fill="none" stroke="{SURFACE}" stroke-width="2" opacity=".7"/><circle r="15" fill="{SURFACE}" opacity=".8"/>'
                               f'<path d="M0 9C-9 3 -9 -5 0 -11C9 -5 9 3 0 9Z" fill="{c}"/></g>')
    coin = lambda x, y: f'<ellipse cx="{x}" cy="{y + 5}" rx="23" ry="9" fill="#b07a34"/><ellipse cx="{x}" cy="{y}" rx="23" ry="9" fill="#e3ab4f"/><ellipse cx="{x}" cy="{y}" rx="15" ry="5.4" fill="none" stroke="#b07a34" stroke-width="1.6"/>'
    return (note(82, 78, -16, '#93a87f') + note(112, 84, 7, '#7d946b')
            + ''.join(coin(172, y) for y in (140, 129, 118, 107)) + ''.join(coin(42, y) for y in (142, 131)))


def opened_box():
    """A parcel opened again, with an arrow that turns back."""
    return (shaded('<path d="M52 70H168V168H52Z" fill="{fill}"/>', WOOD) + '<path d="M52 70H168L156 88H64Z" fill="#7a5238"/>'
            '<path d="M52 70L22 44L64 34L84 62Z" fill="#d3a97b"/><path d="M168 70L198 44L156 34L136 62Z" fill="#dcb68c"/>'
            + plant(110, 84, -10, .46, '#7f9a6b', 1, 'leaf') + plant(116, 84, 14, .4, SAGE, 1, 'eucalyptus')
            + f'<path d="M92 126A20 20 0 1 0 104 104" fill="none" stroke="{SURFACE}" stroke-width="6" stroke-linecap="round"/><path d="M110 92L94 105L112 116Z" fill="{SURFACE}"/>')


def telephone():
    """A desk telephone around x=0 standing on y=0. The handset is its own group so it can ring."""
    holes = ''.join(f'<circle cx="0" cy="-27" r="6" fill="{FOREST}" transform="rotate({a})"/>' for a in range(-150, 151, 30))
    handset = ('<path d="M-112 -146C-112 -188 -60 -196 0 -196S112 -188 112 -146C112 -132 104 -128 92 -128H74C62 -128 58 -136 58 -148C58 -160 40 -162 0 -162S-58 -160 -58 -148C-58 -136 -62 -128 -74 -128H-92C-104 -128 -112 -132 -112 -146Z" fill="{fill}"/>')
    return (ground_shadow(0, 0, 122)
            + shaded(rect(-46, -150, 18, 30, 5), DEEP) + shaded(rect(28, -150, 18, 30, 5), DEEP)
            + shaded('<path d="M-52 -128H52C74 -128 80 -104 88 -70L104 -16C106 -6 100 0 90 0H-90C-100 0 -106 -6 -104 -16L-88 -70C-80 -104 -74 -128 -52 -128Z" fill="{fill}"/>', FOREST)
            + f'<g transform="translate(0 -62)"><circle r="45" fill="{DEEP}"/><circle r="41" fill="{CREAM}"/>{holes}<circle r="14" fill="{GOLD}"/><circle r="14" fill="none" stroke="#b07a34" stroke-width="1.6"/></g>'
            + f'<g class="desk-handset">{shaded(handset, FOREST)}</g>')


def desk_scene():
    """A writing desk: telephone, a letter in its envelope, a potted plant."""
    letter = (f'<g class="desk-letter"><rect x="-72" y="-168" width="144" height="150" rx="4" fill="{SURFACE}"/>'
              + ''.join(f'<rect x="-52" y="{y}" width="{w}" height="7" rx="3.5" fill="{FOREST}" opacity=".24"/>' for y, w in ((-146, 60), (-126, 104), (-110, 92), (-94, 100))) + '</g>')
    envelope = (ground_shadow(0, 0, 104) + '<path d="M-94 -112L0 -176L94 -112V0H-94Z" fill="#c99b6b"/>' + letter
                + '<path d="M-94 -112L0 -44L94 -112V-6Q94 0 88 0H-88Q-94 0 -94 -6Z" fill="#e6c49a"/><path d="M-92 -3L-14 -56M92 -3L14 -56" stroke="#c99b6b" stroke-width="2.4"/>'
                + f'<circle cy="-44" r="17" fill="{ACCENT}"/><path d="M0 -33C-9 -39 -9 -49 0 -56C9 -49 9 -39 0 -33Z" fill="{ACCENT_SOFT}"/>')
    pot = shaded('<path d="M-46 -78H46L34 0H-34Z" fill="{fill}"/>', ACCENT) + shaded(rect(-52, -92, 104, 20, 6), '#c67f54')
    bubble = (f'<g transform="translate(214 318)"><g class="desk-bubble"><path d="M-62 -84H62Q86 -84 86 -60V-34Q86 -10 62 -10H-20L-46 16V-10H-62Q-86 -10 -86 -34V-60Q-86 -84 -62 -84Z" fill="{SURFACE}"/>'
              + ''.join(f'<circle cx="{x}" cy="-47" r="8" fill="{ACCENT}"/>' for x in (-28, 0, 28)) + '</g></g>')
    window = f'<path d="{arch_path(420, 470, 118, 96)}" fill="#f3e6cf"/><circle cx="452" cy="230" r="50" fill="#f2c28c" opacity=".8"/><path d="M420 96V470M302 300H538" stroke="{SURFACE}" stroke-width="9"/><path d="{arch_path(420, 470, 118, 96)}" fill="none" stroke="{SURFACE}" stroke-width="13"/>'
    return ('<rect width="600" height="680" fill="#d5b894"/><rect width="600" height="680" fill="url(#sh-niche)" opacity=".5"/>' + window
            + plant(526, 474, 6, 1.75, '#5f7351', 1, 'leaf') + plant(512, 474, -16, 1.35, SAGE, 1, 'eucalyptus') + moved(520, 552, 1, pot)
            + '<rect y="548" width="600" height="26" fill="#a9744c"/><rect y="548" width="600" height="5" fill="#fff" opacity=".3"/><rect y="574" width="600" height="106" fill="#8a5b36"/>'
            + f'<rect x="196" y="600" width="208" height="54" rx="5" fill="#a9744c"/><rect x="196" y="600" width="208" height="54" rx="5" fill="none" stroke="{SHADE}" stroke-width="2" opacity=".25"/><circle cx="300" cy="627" r="8" fill="{GOLD}"/>'
            + f'<g transform="translate(182 562) scale(1.08)">{telephone()}</g>' + moved(398, 566, .82, envelope) + bubble)


def make_help():
    """Small things that stand in the FAQ drawers, and the contact desk (inline so the phone can ring)."""
    items = {'ordering': bundle_of_notes(), 'delivery': parcel(110, 170, 128, 104), 'returns': opened_box(),
             'choosing': plant(64, 176, -9, .9, '#7f9a6b', 1, 'leaf') + plant(164, 176, 9, .82, SAGE, 1, 'eucalyptus') + stand('dropper', 112, 204, .74, body=AMBER, lines=('Radiance', 'Serum'))}
    for name, art in items.items():
        write(ROOT / f'help/{name}.svg', svg_open(220, 170) + art + '</svg>')
    note = '{{-- Generated by scripts/generate-artwork.py. Edit the generator, not this file. --}}\n'
    write(VIEWS / 'contact-desk.blade.php', note + '<svg class="contact-desk" viewBox="0 0 600 680" preserveAspectRatio="xMidYMax slice" aria-hidden="true">' + defs() + desk_scene() + '</svg>')


def make_catalog():
    bg, inner, ledge, green = TONES['deep']
    out = [svg_open(1340, 420), f'<rect width="1340" height="420" fill="{bg}"/>', niche(1010, 356, 150, 52, inner),
           plant(800, 362, -9, 1.5, green, .8, 'leaf'), plant(1212, 362, 9, 1.65, green, .75, 'eucalyptus'),
           plant(1290, 362, 6, 1.1, green, .5, 'leaf'),
           f'<rect y="354" width="1340" height="66" fill="{ledge}"/>',
           placed('pump', 916, 380, .92, body=ACCENT_SOFT, cap=WOOD, lines=('Botanical', 'Cleanser')),
           placed('dropper', 1012, 376, 1.02, body=AMBER, lines=('Radiance', 'Serum')),
           placed('jar', 1116, 384, .8, body=SURFACE, lines=('Daily', 'Moisturizer')), '</svg>']
    write(ROOT / 'catalog/collection-banner.svg', ''.join(out))

    bg, inner, ledge, green = TONES['forest']
    out = [svg_open(400, 640), f'<rect width="400" height="640" fill="{bg}"/>', niche(200, 560, 146, 250, inner),
           plant(38, 566, -6, 1.5, green, .8, 'eucalyptus'), plant(364, 566, 7, 1.35, green, .7, 'leaf'),
           f'<rect y="556" width="400" height="84" fill="{ledge}"/>',
           placed('pump', 124, 586, .86, body=ACCENT_SOFT, cap=WOOD, lines=('Botanical', 'Cleanser')),
           placed('dropper', 208, 580, .96, body=AMBER, lines=('Radiance', 'Serum')),
           placed('jar', 298, 592, .72, body=SURFACE, lines=('Daily', 'Moisturizer')), '</svg>']
    write(ROOT / 'catalog/ritual-set-promo.svg', ''.join(out))

    bg, inner, ledge, green = TONES['clay']
    out = [svg_open(400, 640), f'<rect width="400" height="640" fill="{bg}"/>', niche(200, 560, 146, 250, inner),
           plant(40, 566, -7, 1.35, ACCENT, .6, 'leaf'), plant(362, 566, 7, 1.5, FOREST, .65, 'lavender'),
           f'<rect y="556" width="400" height="84" fill="{ledge}"/>',
           placed('box', 158, 584, 1.0, body=SAND, cap=ACCENT, lines=('A Little', 'Extra Care')),
           placed('oil', 272, 584, .84, body=FOREST, cap=WOOD, lines=('Rosemary', 'Hair Oil')),
           placed('soap', 232, 616, .5, body=COFFEE), '</svg>']
    write(ROOT / 'catalog/gift-preview-promo.svg', ''.join(out))


def make_backgrounds():
    out = [svg_open(1440, 750), f'<rect width="1440" height="750" fill="{FOREST}"/>',
           f'<path d="{arch_path(250, 750, 300, 90)}" fill="{SURFACE}" opacity=".045"/>',
           f'<path d="{arch_path(250, 750, 268, 122)}" fill="none" stroke="{CREAM}" stroke-width="1.4" opacity=".16"/>',
           plant(70, 770, -8, 2.9, '#93a383', .28, 'leaf'), plant(420, 770, 8, 2.3, '#93a383', .22, 'eucalyptus'), '</svg>']
    write(ROOT / 'home/innovations/background.svg', ''.join(out))

    out = [svg_open(1600, 562), '<rect width="1600" height="562" fill="#a65a31"/>',
           f'<path d="{arch_path(1190, 562, 330, 60)}" fill="{SURFACE}" opacity=".07"/>',
           plant(800, 580, -9, 2.3, '#f0c9a6', .22, 'leaf'), plant(1560, 580, 8, 2.7, '#f0c9a6', .26, 'eucalyptus'), '</svg>']
    write(ROOT / 'home/quiz/background.svg', ''.join(out))

    out = [svg_open(620, 900), f'<rect width="620" height="900" fill="{FOREST}"/>', niche(310, 770, 214, 170, TONES['forest'][1]),
           plant(76, 780, -7, 2.6, '#93a383', .8, 'leaf'), plant(550, 780, 8, 2.3, '#93a383', .7, 'eucalyptus'),
           f'<rect y="766" width="620" height="134" fill="{TONES["forest"][2]}"/>', plinth(310, 716, 128, 800, '#c9a37c'),
           placed('dropper', 262, 718, 1.2, body=AMBER, lines=('Radiance', 'Serum')),
           placed('jar', 366, 722, .74, body=SURFACE, lines=('Daily', 'Moisturizer')), '</svg>']
    write(ROOT / 'account/niche.svg', ''.join(out))


def make_trust_icons():
    icons = {
        'trust-01.svg': f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 30 30" fill="none" stroke="{FOREST}" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
  <path d="M15 26 C9 22 5 17 5 11 C11 11 15 15 15 21 C15 15 19 11 25 11 C25 17 21 22 15 26 Z" fill="{ACCENT_SOFT}"/>
  <path d="M15 21 V26"/></svg>''',
        'trust-02.svg': f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 30 30" fill="none" stroke="{FOREST}" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
  <path d="M15 5 C11 10 7 13.5 7 18 A8 8 0 0 0 23 18 C23 13.5 19 10 15 5 Z" fill="{ACCENT_SOFT}"/>
  <path d="M11.5 18.5 A3.8 3.8 0 0 0 15 22"/></svg>''',
        'trust-03.svg': f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 30 30" fill="none" stroke="{FOREST}" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
  <rect x="7" y="11" width="16" height="13" rx="3.5" fill="{ACCENT_SOFT}"/>
  <rect x="5.5" y="7.5" width="19" height="5" rx="2"/>
  <path d="M12 16.5 H18"/></svg>''',
        'trust-04.svg': f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 30 30" fill="none" stroke="{FOREST}" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
  <path d="M15 25 C11 21 5 17 5 11.5 A5 5 0 0 1 15 9 A5 5 0 0 1 25 11.5 C25 17 19 21 15 25 Z" fill="{ACCENT_SOFT}"/>
  <path d="M15 12.5 V17"/></svg>''',
    }
    for name, content in icons.items():
        write(ROOT / f'home/trust/{name}', content)


def make_press_logos():
    logos = [
        ('botanical-journal.svg', 'Botanical', 'JOURNAL', 'serif'),
        ('glow-notes.svg', 'glow notes', '', 'sans'),
        ('ritual-weekly.svg', 'Ritual', 'WEEKLY', 'serif'),
        ('herbal-living.svg', 'HERBAL', 'LIVING', 'sans'),
        ('sage-co.svg', 'Sage & Co.', '', 'serif'),
        ('modern-apothecary.svg', 'MODERN', 'APOTHECARY', 'sans'),
        ('wellness-daily.svg', 'Wellness', 'DAILY', 'serif'),
        ('green-edit.svg', 'THE GREEN EDIT', '', 'sans'),
    ]
    for fname, main, sub, kind in logos:
        out = [svg_open(260, 80)]
        color = FOREST if kind == 'serif' else ACCENT
        if sub:
            out.append(f'<text x="130" y="38" text-anchor="middle" fill="{color}" font-family="{SERIF if kind == "serif" else SANS}" font-size="25" font-weight="600" letter-spacing="{0.4 if kind == "serif" else 2.4}">{escape(main)}</text>')
            out.append(f'<line x1="52" y1="50" x2="208" y2="50" stroke="{color}" stroke-width="1"/>')
            out.append(f'<text x="130" y="68" text-anchor="middle" fill="{color}" font-family="{SANS}" font-size="11" font-weight="700" letter-spacing="4">{escape(sub)}</text>')
        else:
            out.append(f'<text x="130" y="50" text-anchor="middle" fill="{color}" font-family="{SERIF if kind == "serif" else SANS}" font-size="{26 if kind == "serif" else 22}" font-weight="700" letter-spacing="{0.4 if kind == "serif" else 2}">{escape(main)}</text>')
            out.append(f'<circle cx="130" cy="66" r="3" fill="{GOLD}"/>')
        out.append('</svg>')
        write(ROOT / f'home/press/{fname}', ''.join(out))


if __name__ == '__main__':
    make_products()
    make_hero()
    make_ritual_tiles()
    make_deals()
    make_results()
    make_reviews()
    make_video_posters()
    make_quiz()
    make_ingredients()
    make_cart()
    make_story()
    make_help()
    make_catalog()
    make_backgrounds()
    make_trust_icons()
    make_press_logos()
    print('generated artwork under', ROOT)
