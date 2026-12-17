#!/usr/bin/env python3
"""Generate original SVG artwork for the Secret Herbals storefront."""
from html import escape
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent / 'public' / 'images'
FOREST = '#2d442d'; DEEP = '#1e3221'; ACCENT = '#ad5731'; ACCENT_DARK = '#8f4524'
ACCENT_SOFT = '#f4e3d2'; GOLD = '#dfa574'; SAGE = '#7d8a6c'; SAGE_SOFT = '#ede5d6'
WASH = '#f5eee3'; PAPER = '#faf4ec'; SURFACE = '#fffbf6'; CREAM = '#f7ecdc'; INK = '#272b22'
WOOD = '#c69a6c'; COFFEE = '#a9744c'; SAND = '#d9b998'
SERIF = "Georgia, 'Times New Roman', 'DejaVu Serif', serif"
SANS = "'Trebuchet MS', 'DejaVu Sans', Arial, sans-serif"


def write(path, content):
    p = ROOT / path
    p.parent.mkdir(parents=True, exist_ok=True)
    p.write_text(content)
    return p


def svg_open(w, h, extra=''):
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="{w}" height="{h}"{extra}>')


def leaf(x, y, rot, scale=1, fill=SAGE, opacity=1, stroke='none'):
    return (f'<path d="M0 0 C7 -9 21 -9 30 0 C21 9 7 9 0 0 Z" fill="{fill}" stroke="{stroke}" '
            f'opacity="{opacity}" transform="translate({x} {y}) rotate({rot}) scale({scale})"/>')


def sprig(x, y, rot=0, scale=1, color=SAGE, opacity=1, stem=True):
    parts = []
    if stem:
        parts.append(f'<path d="M0 0 C-9 -38 9 -88 0 -142" fill="none" stroke="{color}" '
                     f'stroke-width="3" stroke-linecap="round"/>')
    leaves = [(0, 22, -152, .95), (2, 46, -28, .9), (0, 70, -158, .85), (2, 94, -24, .8),
              (0, 116, -150, .72), (0, 136, -90, .62)]
    for lx, ly, lr, ls in leaves:
        parts.append(leaf(lx, ly, lr, ls, color))
    return (f'<g transform="translate({x} {y}) rotate({rot}) scale({scale})" opacity="{opacity}">'
            + ''.join(parts) + '</g>')


def label_block(cx, top, w, lines, bg=SURFACE, fg=INK, brand=ACCENT, line_h=12, brand_size=6.4):
    """Product label with brand kicker and wrapped product name."""
    n = len(lines)
    h = 18 + n * line_h + 4
    out = [f'<rect x="{cx - w / 2}" y="{top}" width="{w}" height="{h}" rx="5" fill="{bg}"/>']
    out.append(f'<text x="{cx}" y="{top + 11}" text-anchor="middle" fill="{brand}" '
               f'font-family="{SANS}" font-size="{brand_size}" font-weight="700" letter-spacing="1.1">SECRET HERBALS</text>')
    out.append(f'<line x1="{cx - 12}" y1="{top + 14.5}" x2="{cx + 12}" y2="{top + 14.5}" stroke="{brand}" stroke-width=".8" opacity=".6"/>')
    y = top + 26
    for i, ln in enumerate(lines):
        out.append(f'<text x="{cx}" y="{y}" text-anchor="middle" fill="{fg}" font-family="{SERIF}" '
                   f'font-size="10.5" font-weight="600">{escape(ln)}</text>')
        y += line_h
    return ''.join(out)


def product_group(kind, glass=FOREST, cap=DEEP, lines=('Secret', 'Herbals'), label_bg=SURFACE,
                  label_fg=INK, brand=ACCENT, lid=WOOD, body=None, ink=INK, line_h=12, label_w=74):
    """Draw a product around local center x=200 with base at y=378."""
    g = []
    body = body or glass
    # glass highlight helper
    hl = lambda x, y, w, h: f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{w / 2}" fill="{SURFACE}" opacity=".22"/>'

    if kind == 'dropper':
        g.append(f'<rect x="152" y="178" width="96" height="152" rx="18" fill="{glass}"/>')
        g.append(hl(163, 192, 9, 118))
        g.append(f'<rect x="178" y="150" width="44" height="34" rx="8" fill="{cap}"/>')
        g.append(f'<rect x="172" y="122" width="56" height="32" rx="7" fill="{cap}"/>')
        g.append(f'<rect x="184" y="86" width="32" height="42" rx="16" fill="{ink}"/>')
        g.append(label_block(200, 206, label_w, lines, label_bg, label_fg, brand, line_h))
    elif kind == 'oil':
        g.append(f'<rect x="162" y="182" width="76" height="150" rx="14" fill="{glass}"/>')
        g.append(hl(171, 196, 8, 118))
        g.append(f'<rect x="180" y="152" width="40" height="34" rx="8" fill="{cap}"/>')
        g.append(f'<rect x="174" y="126" width="52" height="30" rx="7" fill="{cap}"/>')
        g.append(f'<rect x="186" y="92" width="28" height="38" rx="14" fill="{ink}"/>')
        g.append(label_block(200, 214, 62, lines, label_bg, label_fg, brand, line_h, brand_size=6))
    elif kind == 'pump':
        g.append(f'<rect x="150" y="176" width="100" height="154" rx="16" fill="{body}"/>')
        g.append(hl(162, 192, 10, 118))
        g.append(f'<rect x="180" y="146" width="40" height="34" rx="8" fill="{cap}"/>')
        g.append(f'<rect x="193" y="104" width="14" height="46" rx="4" fill="{cap}"/>')
        g.append(f'<path d="M193 104 H248 Q258 104 258 114 V116 H206 Q193 116 193 104 Z" fill="{cap}"/>')
        g.append(label_block(200, 208, 78, lines, label_bg, label_fg, brand, line_h))
    elif kind == 'jar':
        g.append(f'<rect x="128" y="224" width="144" height="112" rx="22" fill="{body}"/>')
        g.append(f'<rect x="122" y="188" width="156" height="44" rx="12" fill="{lid}"/>')
        g.append(f'<rect x="136" y="198" width="128" height="5" rx="2.5" fill="{SURFACE}" opacity=".25"/>')
        g.append(label_block(200, 248, 104, lines, label_bg, label_fg, brand, line_h))
    elif kind == 'scrub':
        g.append(f'<rect x="128" y="226" width="144" height="110" rx="24" fill="{body}"/>')
        for i in range(14):
            dx = 146 + (i * 37) % 112
            dy = 252 + (i * 23) % 68
            g.append(f'<circle cx="{dx}" cy="{dy}" r="2.2" fill="{COFFEE}" opacity=".35"/>')
        g.append(f'<rect x="122" y="190" width="156" height="42" rx="12" fill="{lid}"/>')
        g.append(label_block(200, 248, 104, lines, label_bg, label_fg, brand, line_h))
    elif kind == 'tube':
        g.append(f'<rect x="174" y="330" width="52" height="48" rx="9" fill="{cap}"/>')
        g.append(f'<path d="M148 332 L162 178 Q200 162 238 178 L252 332 Z" fill="{body}"/>')
        g.append(f'<rect x="162" y="164" width="76" height="16" rx="5" fill="{cap}" opacity=".85"/>')
        g.append(f'<path d="M162 180 L175 180 L166 330 L152 332 Z" fill="{SURFACE}" opacity=".28"/>')
        g.append(label_block(200, 204, 66, lines, label_bg, label_fg, brand, line_h, brand_size=6))
    elif kind == 'soap':
        g.append(f'<rect x="112" y="246" width="176" height="96" rx="30" fill="{body}"/>')
        g.append(f'<rect x="126" y="259" width="148" height="70" rx="23" fill="none" stroke="{SURFACE}" stroke-width="2" opacity=".45"/>')
        g.append(f'<g opacity=".85">{sprig(200, 316, 0, .28, SURFACE, 1)}</g>')
        g.append(f'<rect x="140" y="320" width="120" height="18" rx="9" fill="{label_bg}" opacity=".95"/>')
        g.append(f'<text x="200" y="332.5" text-anchor="middle" fill="{label_fg}" font-family="{SANS}" '
                 f'font-size="6.6" font-weight="700" letter-spacing="1.4">SECRET HERBALS</text>')
    elif kind == 'mist':
        g.append(f'<rect x="164" y="192" width="72" height="150" rx="16" fill="{body}"/>')
        g.append(hl(173, 206, 8, 116))
        g.append(f'<rect x="180" y="162" width="40" height="32" rx="7" fill="{cap}"/>')
        g.append(f'<rect x="189" y="140" width="22" height="24" rx="5" fill="{cap}"/>')
        g.append(f'<rect x="170" y="122" width="60" height="46" rx="9" fill="none" stroke="{cap}" stroke-width="4" opacity=".7"/>')
        g.append(label_block(200, 214, 60, lines, label_bg, label_fg, brand, line_h, brand_size=6))
    elif kind == 'box':
        g.append(f'<rect x="128" y="182" width="144" height="176" rx="12" fill="{body}"/>')
        g.append(f'<rect x="188" y="182" width="24" height="176" fill="{cap}"/>')
        g.append(f'<rect x="128" y="182" width="144" height="176" rx="12" fill="none" stroke="{cap}" stroke-width="2" opacity=".35"/>')
        g.append(label_block(200, 232, 100, lines, label_bg, label_fg, brand, line_h))
    elif kind == 'kit':
        g.append(f'<rect x="112" y="188" width="176" height="152" rx="14" fill="{body}"/>')
        g.append(f'<rect x="188" y="188" width="24" height="152" fill="{cap}"/>')
        g.append(label_block(200, 206, 112, lines, label_bg, label_fg, brand, line_h))
        g.append(f'<g transform="translate(-96 96) scale(.72)">{product_group("jar", glass=ACCENT, cap=DEEP, lid=WOOD, lines=("Travel", "Jar"), line_h=11)}</g>')
        g.append(f'<g transform="translate(44 58) scale(.62)">{product_group("dropper", glass=FOREST, cap=DEEP, lines=("Mini", "Serum"), line_h=11)}</g>')
    elif kind == 'duo':
        g.append(f'<g transform="translate(-92 32) scale(.72)">{product_group("pump", body=ACCENT, cap=DEEP, lines=("Brighten", "Wash"), line_h=11)}</g>')
        g.append(f'<g transform="translate(46 18) scale(.7)">{product_group("dropper", glass=FOREST, cap=DEEP, lines=("Glow", "Serum"), line_h=11)}</g>')
    return ''.join(g)


def arch_backdrop(color=SAGE_SOFT, opacity=1):
    return (f'<path d="M92 402 V236 A108 108 0 0 1 308 236 V402 Z" fill="{color}" opacity="{opacity}"/>'
            f'<ellipse cx="200" cy="380" rx="108" ry="13" fill="{DEEP}" opacity=".12"/>')


PRODUCTS = {
    'eternyx-advanced-retinol-serum': ('dropper', dict(glass='#b9653c', cap=DEEP, lines=('Eternyx', 'Retinol Serum'))),
    'meloryn-brightening-cream-capsules': ('jar', dict(body=ACCENT_SOFT, lid=WOOD, lines=('Meloryn', 'Cream Capsules'), label_w=98)),
    'spectra-block-aqua-fluid-spf-60': ('tube', dict(body=SURFACE, cap=ACCENT, label_bg=ACCENT_SOFT, lines=('Spectra Block', 'Aqua Fluid', 'SPF 60'))),
    'clarevo-anti-acne-soap': ('soap', dict(body=SAGE, label_bg=SURFACE, label_fg=DEEP)),
    'hajj-umrah-essentials-kit': ('kit', dict(body=SAGE_SOFT, cap=FOREST, label_bg=SURFACE, lines=('Hajj & Umrah', 'Essentials Kit'))),
    'dermive-oil-free-fragrance-free': ('pump', dict(body=FOREST, cap=DEEP, label_bg=SURFACE, lines=('Dermive', 'Oil-Free'))),
    'instant-glow-duo': ('duo', dict()),
    'maxdif-brightening-moisturizer': ('jar', dict(body=SURFACE, lid=FOREST, lines=('Maxdif', 'Brightening'), label_w=98)),
    'dermive-urea-economy-pack': ('box', dict(body=WOOD, cap=FOREST, label_bg=SURFACE, lines=('Dermive Urea', 'Economy Pack'), label_w=100)),
    'clarevo-salicylic-acid-facewash': ('pump', dict(body=ACCENT_SOFT, cap=FOREST, label_bg=SURFACE, lines=('Clarevo', 'Salicylic Wash'))),
    'brightening-coffee-soap': ('soap', dict(body=COFFEE, label_bg=SURFACE, label_fg=DEEP)),
    'anagrow-anti-frizz-hair-serum': ('dropper', dict(glass='#b08a4f', cap=DEEP, lines=('Anagrow', 'Anti-Frizz'), label_w=68)),
    'anagrow-rosemary-hair-oil': ('oil', dict(glass='#5f7351', cap=DEEP, lines=('Rosemary', 'Hair Oil'), label_w=58)),
    'brightening-coffee-scrub': ('scrub', dict(body=SAND, lid=COFFEE, lines=('Coffee Scrub', 'Brightening'), label_w=98)),
    'niaronic-serum-pore-minimizing': ('dropper', dict(glass='#c47b4a', cap=DEEP, lines=('NiaRonic', 'Pore Serum'))),
    'dermive-oil-free-moisturizer': ('pump', dict(body='#3f5f3f', cap=DEEP, label_bg=SURFACE, lines=('Dermive', 'Oil-Free Lotion'))),
    'mandelac-serum': ('dropper', dict(glass=ACCENT, cap=DEEP, lines=('MandelAC', 'Serum'))),
    'skin-rescue-mist': ('mist', dict(body=SAGE, cap=DEEP, label_bg=SURFACE, lines=('Skin Rescue', 'Mist'), label_w=60)),
}


def make_products():
    for slug, (kind, opts) in PRODUCTS.items():
        body = product_group(kind, **opts)
        svg = (svg_open(400, 440) + arch_backdrop()
               + sprig(74, 392, -14, .85, SAGE, .85)
               + sprig(330, 392, 16, .85, SAGE, .85)
               + f'<g>{body}</g></svg>')
        write(f'products/{slug}.svg', svg)


def make_hero():
    body = []
    body.append('<rect width="720" height="590" fill="%s"/>' % WASH)
    body.append(f'<path d="M96 590 V318 A264 264 0 0 1 624 318 V590 Z" fill="{SAGE_SOFT}"/>')
    body.append(f'<circle cx="576" cy="150" r="92" fill="{ACCENT_SOFT}"/>')
    body.append(f'<circle cx="126" cy="128" r="56" fill="{SURFACE}" opacity=".7"/>')
    body.append(sprig(92, 566, -18, 1.55, SAGE, .9))
    body.append(sprig(636, 556, 20, 1.45, FOREST, .75))
    body.append(f'<rect x="150" y="512" width="430" height="32" rx="16" fill="{SURFACE}" opacity=".95"/>')
    body.append(f'<rect x="196" y="486" width="320" height="34" rx="17" fill="{SAND}" opacity=".85"/>')
    body.append(f'<path d="M430 486 V590 H560 V470 Q500 442 430 486 Z" fill="{ACCENT}" opacity=".2"/>')
    # products in the still life
    body.append(f'<g transform="translate(-58 86) scale(.92)">{product_group("pump", body=FOREST, cap=DEEP, label_bg=SURFACE, lines=("Botanical", "Cleanser"))}</g>')
    body.append(f'<g transform="translate(176 76) scale(1.02)">{product_group("dropper", glass="#b9653c", cap=DEEP, lines=("Radiance", "Serum"))}</g>')
    body.append(f'<g transform="translate(-128 146) scale(.9)">{product_group("jar", body=ACCENT_SOFT, lid=WOOD, lines=("Daily", "Moisturizer"), label_w=96)}</g>')
    body.append(f'<g transform="translate(-246 266) scale(.56)">{product_group("soap", body=SAGE, label_bg=SURFACE, label_fg=DEEP)}</g>')
    body.append(f'<g opacity=".85">{leaf(360, 150, -40, 1.3, ACCENT)}</g>')
    body.append(f'<g opacity=".7">{leaf(330, 120, -90, 1.1, SAGE)}</g>')
    svg = svg_open(720, 590) + ''.join(body) + '</svg>'
    write('home/hero-botanical.svg', svg)


TILES = {
    'cleansers': (FOREST, 'pump', dict(body=CREAM, cap=SURFACE, label_bg=SURFACE, label_fg=DEEP, lines=('Botanical', 'Cleanser'))),
    'serums': (ACCENT, 'dropper', dict(glass=CREAM, cap=ACCENT_SOFT, label_bg=SURFACE, label_fg=INK, brand=ACCENT, lines=('Radiance', 'Serum'))),
    'sunblocks': (SAGE, 'tube', dict(body=CREAM, cap=SURFACE, label_bg=SURFACE, label_fg=INK, lines=('Daily', 'SPF 60'), line_h=11)),
    'moisturizers': (DEEP, 'jar', dict(body=CREAM, lid=GOLD, lines=('Daily', 'Moisturizer'), label_bg=SURFACE, label_fg=DEEP, label_w=98)),
}


def make_tiles():
    for name, (bg, kind, opts) in TILES.items():
        out = [svg_open(700, 246)]
        out.append(f'<rect width="700" height="246" fill="{bg}"/>')
        out.append(f'<circle cx="580" cy="60" r="150" fill="{SURFACE}" opacity=".08"/>')
        out.append(f'<circle cx="640" cy="210" r="90" fill="{SURFACE}" opacity=".07"/>')
        out.append(sprig(86, 250, -16, .9, CREAM, .28))
        out.append(sprig(650, 246, 16, .85, CREAM, .24))
        out.append(f'<g transform="translate(300 -118) scale(.82)">{product_group(kind, **opts)}</g>')
        out.append('</svg>')
        write(f'home/tiles/{name}.svg', ''.join(out))


def make_deals():
    deals = [
        ('deal-1.svg', FOREST, CREAM, GOLD, 'Bundle & Save', 'Curated sets for a complete ritual', 'pump',
         dict(body=ACCENT_SOFT, cap=CREAM, label_bg=SURFACE, label_fg=INK, lines=('The Daily', 'Ritual Set'), label_w=78)),
        ('deal-2.svg', ACCENT_SOFT, DEEP, ACCENT, 'The Glow Ritual', 'Serum, cream and a little patience', 'dropper',
         dict(glass=ACCENT, cap=DEEP, lines=('Radiance', 'Serum'), label_bg=SURFACE, label_fg=INK)),
        ('deal-3.svg', SAGE, SURFACE, CREAM, 'Little Luxuries', 'Botanical care for every day', 'jar',
         dict(body=CREAM, lid=FOREST, lines=('Daily', 'Moisturizer'), label_bg=SURFACE, label_fg=DEEP, label_w=98)),
    ]
    for fname, bg, fg, accent, title, sub, kind, opts in deals:
        out = [svg_open(640, 360)]
        out.append(f'<rect width="640" height="360" fill="{bg}"/>')
        out.append(f'<circle cx="540" cy="180" r="150" fill="{fg}" opacity=".08"/>')
        out.append(f'<path d="M412 360 V156 A118 118 0 0 1 648 156 V360 Z" fill="{fg}" opacity=".1"/>')
        out.append(sprig(72, 356, -14, 1.0, fg, .28))
        out.append(sprig(598, 352, 18, .95, fg, .28))
        out.append(f'<text x="48" y="128" fill="{accent}" font-family="{SANS}" font-size="13" font-weight="700" letter-spacing="3.5">DEMO OFFER PREVIEW</text>')
        out.append(f'<text x="48" y="182" fill="{fg}" font-family="{SERIF}" font-size="42" font-weight="600">{escape(title)}</text>')
        out.append(f'<text x="48" y="214" fill="{fg}" font-family="{SANS}" font-size="15" opacity=".88">{escape(sub)}</text>')
        out.append(f'<rect x="48" y="246" width="196" height="40" rx="10" fill="{accent}"/>')
        out.append(f'<text x="146" y="271" text-anchor="middle" fill="{bg if bg != SAGE else SURFACE}" font-family="{SANS}" font-size="12" font-weight="700">Browse demo collection</text>')
        out.append(f'<g transform="translate(282 34) scale(.76)">{product_group(kind, **opts)}</g>')
        out.append('</svg>')
        write(f'home/deals/{fname}', ''.join(out))


def make_results():
    stories = [
        ('story-1.svg', SAGE_SOFT, FOREST, 'jar', dict(body=SURFACE, lid=WOOD, lines=('Gentle', 'Moisturizer'), label_w=98)),
        ('story-2.svg', ACCENT_SOFT, ACCENT, 'dropper', dict(glass='#b9653c', cap=DEEP, lines=('Calming', 'Serum'))),
        ('story-3.svg', WASH, DEEP, 'pump', dict(body=FOREST, cap=DEEP, lines=('Botanical', 'Cleanser'))),
        ('story-4.svg', SAGE_SOFT, SAGE, 'soap', dict(body=COFFEE, label_bg=SURFACE, label_fg=DEEP)),
    ]
    for fname, bg, leaf_c, kind, opts in stories:
        out = [svg_open(435, 441)]
        out.append(f'<rect width="435" height="441" fill="{bg}"/>')
        out.append(f'<path d="M68 441 V254 A150 150 0 0 1 368 254 V441 Z" fill="{SURFACE}" opacity=".55"/>')
        out.append(f'<circle cx="352" cy="84" r="58" fill="{leaf_c}" opacity=".14"/>')
        out.append(sprig(52, 432, -14, .95, leaf_c, .5))
        out.append(sprig(388, 428, 16, .9, leaf_c, .42))
        out.append(f'<g transform="translate(18 40) scale(.98)">{product_group(kind, **opts)}</g>')
        out.append('</svg>')
        write(f'home/results/{fname}', ''.join(out))


def make_reviews():
    data = [
        ('review-01.svg', WASH, SAGE, 'jar', dict(body=ACCENT_SOFT, lid=WOOD, lines=('Daily', 'Moisturizer'), label_w=98)),
        ('review-02.svg', SAGE_SOFT, FOREST, 'dropper', dict(glass='#b9653c', cap=DEEP, lines=('Radiance', 'Serum'))),
        ('review-03.svg', ACCENT_SOFT, ACCENT, 'mist', dict(body=FOREST, cap=DEEP, lines=('Skin Rescue', 'Mist'), label_w=58)),
        ('review-04.svg', SAGE, SURFACE, 'pump', dict(body=ACCENT_SOFT, cap=FOREST, lines=('Botanical', 'Cleanser'))),
    ]
    for fname, bg, leaf_c, kind, opts in data:
        out = [svg_open(350, 350)]
        out.append(f'<rect width="350" height="350" fill="{bg}"/>')
        out.append(f'<path d="M56 350 V196 A119 119 0 0 1 294 196 V350 Z" fill="{SURFACE}" opacity=".5"/>')
        out.append(f'<circle cx="288" cy="64" r="44" fill="{leaf_c}" opacity=".16"/>')
        out.append(sprig(40, 344, -16, .78, leaf_c, .55))
        out.append(sprig(312, 340, 18, .74, leaf_c, .45))
        out.append(f'<g transform="translate(-25 18) scale(.86)">{product_group(kind, **opts)}</g>')
        out.append('</svg>')
        write(f'home/reviews/{fname}', ''.join(out))


def make_video_posters():
    posters = [
        ('poster-01.svg', DEEP, CREAM, GOLD, ACCENT_SOFT, 'pump', dict(body=ACCENT_SOFT, cap=CREAM, label_bg=SURFACE, label_fg=INK, lines=('Botanical', 'Cleanser'))),
        ('poster-02.svg', ACCENT, CREAM, ACCENT_SOFT, SURFACE, 'dropper', dict(glass=FOREST, cap=DEEP, lines=('Radiance', 'Serum'), label_bg=SURFACE, label_fg=INK)),
        ('poster-03.svg', SAGE_SOFT, DEEP, ACCENT, FOREST, 'mist', dict(body=FOREST, cap=DEEP, lines=('Skin Rescue', 'Mist'), label_w=58)),
        ('poster-04.svg', SAGE, CREAM, GOLD, SURFACE, 'jar', dict(body=SURFACE, lid=WOOD, lines=('Daily', 'Moisturizer'), label_w=98)),
    ]
    for fname, bg, fg, accent, arch, kind, opts in posters:
        out = [svg_open(292, 519)]
        out.append(f'<rect width="292" height="519" fill="{bg}"/>')
        out.append(f'<path d="M46 519 V256 A100 100 0 0 1 246 256 V519 Z" fill="{arch}" opacity=".55"/>')
        out.append(f'<circle cx="236" cy="90" r="64" fill="{fg}" opacity=".12"/>')
        out.append(sprig(36, 512, -15, 1.05, fg, .35))
        out.append(sprig(258, 508, 18, .95, fg, .28))
        out.append(f'<circle cx="146" cy="64" r="25" fill="none" stroke="{accent}" stroke-width="2"/>')
        out.append(f'<path d="M36 64 H121 M171 64 H256" stroke="{accent}" stroke-width="1.2" opacity=".6"/>')
        out.append(f'<text x="146" y="69" text-anchor="middle" fill="{accent}" font-family="{SERIF}" font-size="15" font-weight="600">SH</text>')
        out.append(f'<g transform="translate(-28 96) scale(.8)">{product_group(kind, **opts)}</g>')
        out.append(f'<text x="146" y="494" text-anchor="middle" fill="{fg}" font-family="{SANS}" font-size="9" font-weight="700" letter-spacing="2.6" opacity=".85">SECRET HERBALS · DEMO POSTER</text>')
        out.append('</svg>')
        write(f'home/videos/{fname}', ''.join(out))


def make_catalog():
    # Wide collection banner
    out = [svg_open(1340, 300)]
    out.append(f'<rect width="1340" height="300" fill="{DEEP}"/>')
    out.append(f'<circle cx="1120" cy="150" r="250" fill="{SURFACE}" opacity=".06"/>')
    out.append(f'<path d="M900 300 V128 A132 132 0 0 1 1164 128 V300 Z" fill="{SURFACE}" opacity=".08"/>')
    out.append(sprig(96, 292, -14, 1.02, CREAM, .22))
    out.append(sprig(1254, 286, 18, 1.0, CREAM, .2))
    out.append(f'<text x="150" y="102" fill="{GOLD}" font-family="{SANS}" font-size="15" font-weight="700" letter-spacing="4">DEMO CATALOG PREVIEW</text>')
    out.append(f'<text x="150" y="166" fill="{CREAM}" font-family="{SERIF}" font-size="56" font-weight="600">The Secret Herbals Collection</text>')
    out.append(f'<text x="150" y="206" fill="{CREAM}" font-family="{SANS}" font-size="19" opacity=".86">Botanical-inspired care for everyday skin and hair rituals.</text>')
    out.append(f'<rect x="150" y="228" width="214" height="42" rx="11" fill="{ACCENT}"/>')
    out.append(f'<text x="257" y="254" text-anchor="middle" fill="{SURFACE}" font-family="{SANS}" font-size="13.5" font-weight="700">Explore the collection</text>')
    out.append(f'<g transform="translate(900 18) scale(.7)">{product_group("dropper", glass="#b9653c", cap=DEEP, lines=("Radiance", "Serum"), label_bg=SURFACE, label_fg=INK)}</g>')
    out.append(f'<g transform="translate(1010 60) scale(.62)">{product_group("jar", body=ACCENT_SOFT, lid=WOOD, lines=("Daily", "Moisturizer"), label_w=98)}</g>')
    out.append('</svg>')
    write('catalog/collection-banner.svg', ''.join(out))

    # Promo card 1: ritual set
    out = [svg_open(330, 623)]
    out.append(f'<rect width="330" height="623" fill="{FOREST}"/>')
    out.append(f'<circle cx="165" cy="450" r="150" fill="{CREAM}" opacity=".08"/>')
    out.append(sprig(44, 590, -14, .95, CREAM, .22))
    out.append(sprig(290, 588, 18, .9, CREAM, .2))
    out.append(f'<text x="165" y="64" text-anchor="middle" fill="{GOLD}" font-family="{SANS}" font-size="11" font-weight="700" letter-spacing="3">DEMO BUNDLE PREVIEW</text>')
    out.append(f'<text x="165" y="112" text-anchor="middle" fill="{CREAM}" font-family="{SERIF}" font-size="34" font-weight="600">The Daily</text>')
    out.append(f'<text x="165" y="150" text-anchor="middle" fill="{CREAM}" font-family="{SERIF}" font-size="34" font-weight="600">Ritual Set</text>')
    out.append(f'<text x="165" y="184" text-anchor="middle" fill="{CREAM}" font-family="{SANS}" font-size="12.5" opacity=".85">Cleanse · Treat · Moisturize</text>')
    out.append(f'<g transform="translate(-25 196) scale(.60)">{product_group("pump", body=ACCENT_SOFT, cap=CREAM, label_bg=SURFACE, label_fg=INK, lines=("Botanical", "Cleanser"))}</g>')
    out.append(f'<g transform="translate(96 170) scale(.55)">{product_group("dropper", glass="#b9653c", cap=DEEP, lines=("Radiance", "Serum"), label_bg=SURFACE, label_fg=INK)}</g>')
    out.append(f'<g transform="translate(42 302) scale(.60)">{product_group("jar", body=ACCENT_SOFT, lid=WOOD, lines=("Daily", "Moisturizer"), label_w=98)}</g>')
    out.append(f'<text x="165" y="590" text-anchor="middle" fill="{CREAM}" font-family="{SANS}" font-size="10.5" letter-spacing=".6" opacity=".75">Sample artwork · no promotion is active</text>')
    out.append('</svg>')
    write('catalog/ritual-set-promo.svg', ''.join(out))

    # Promo card 2: gift preview
    out = [svg_open(330, 623)]
    out.append(f'<rect width="330" height="623" fill="{ACCENT_SOFT}"/>')
    out.append(f'<circle cx="165" cy="440" r="150" fill="{SURFACE}" opacity=".55"/>')
    out.append(sprig(44, 588, -14, .95, ACCENT, .4))
    out.append(sprig(290, 584, 18, .9, FOREST, .35))
    out.append(f'<text x="165" y="64" text-anchor="middle" fill="{ACCENT}" font-family="{SANS}" font-size="11" font-weight="700" letter-spacing="3">DEMO GIFT PREVIEW</text>')
    out.append(f'<text x="165" y="112" text-anchor="middle" fill="{DEEP}" font-family="{SERIF}" font-size="34" font-weight="600">A Little</text>')
    out.append(f'<text x="165" y="150" text-anchor="middle" fill="{DEEP}" font-family="{SERIF}" font-size="34" font-weight="600">Extra Care</text>')
    out.append(f'<text x="165" y="184" text-anchor="middle" fill="{INK}" font-family="{SANS}" font-size="12.5" opacity=".8">A sample gift-wrap concept</text>')
    out.append(f'<g transform="translate(-48 214) scale(.70)">{product_group("jar", body=SURFACE, lid=WOOD, lines=("Daily", "Moisturizer"), label_w=98)}</g>')
    out.append(f'<g transform="translate(148 214) scale(.48)">{product_group("oil", glass=FOREST, cap=DEEP, lines=("Rosemary", "Hair Oil"), label_w=58)}</g>')
    out.append(f'<g transform="translate(98 342) scale(.46)">{product_group("soap", body=COFFEE, label_bg=SURFACE, label_fg=DEEP)}</g>')
    out.append(f'<text x="165" y="590" text-anchor="middle" fill="{INK}" font-family="{SANS}" font-size="10.5" letter-spacing=".6" opacity=".7">Sample artwork · no promotion is active</text>')
    out.append('</svg>')
    write('catalog/gift-preview-promo.svg', ''.join(out))


def make_backgrounds():
    # Innovation background: deep forest with subtle botanical line work
    out = [svg_open(1440, 750)]
    out.append('<defs><radialGradient id="g1" cx="78%" cy="24%" r="72%"><stop offset="0" stop-color="#3d5c3c"/><stop offset="1" stop-color="#1e3221"/></radialGradient></defs>')
    out.append('<rect width="1440" height="750" fill="url(#g1)"/>')
    out.append(f'<circle cx="1240" cy="140" r="240" fill="{ACCENT}" opacity=".16"/>')
    out.append(f'<circle cx="1220" cy="120" r="170" fill="none" stroke="{CREAM}" stroke-width="1.4" opacity=".18"/>')
    out.append(sprig(180, 760, -16, 2.6, CREAM, .12, stem=True))
    out.append(sprig(1330, 770, 18, 2.4, CREAM, .12, stem=True))
    out.append(sprig(760, 760, -4, 1.8, CREAM, .09, stem=True))
    out.append(f'<g fill="none" stroke="{CREAM}" stroke-width="1.2" opacity=".1">'
               f'<path d="M0 640 C260 560 460 680 720 600 C960 528 1180 610 1440 520"/>'
               f'<path d="M0 690 C280 620 500 730 760 650 C1000 580 1220 660 1440 580"/></g>')
    out.append('</svg>')
    write('home/innovations/background.svg', ''.join(out))

    # Quiz background: deep forest with large arch and botanical leaves
    out = [svg_open(1600, 562)]
    out.append('<defs><linearGradient id="g2" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1e3221"/><stop offset="1" stop-color="#2d442d"/></linearGradient></defs>')
    out.append('<rect width="1600" height="562" fill="url(#g2)"/>')
    out.append(f'<circle cx="1330" cy="140" r="210" fill="{ACCENT}" opacity=".22"/>')
    out.append(f'<path d="M1040 562 V250 A230 230 0 0 1 1500 250 V562 Z" fill="{CREAM}" opacity=".07"/>')
    out.append(f'<path d="M1080 562 V262 A190 190 0 0 1 1460 262 V562 Z" fill="none" stroke="{CREAM}" stroke-width="1.4" opacity=".18"/>')
    out.append(sprig(1560, 560, 18, 2.2, CREAM, .16))
    out.append(sprig(1000, 576, -18, 1.7, GOLD, .28))
    out.append(f'<circle cx="120" cy="440" r="170" fill="{ACCENT}" opacity=".1"/>')
    out.append('</svg>')
    write('home/quiz/background.svg', ''.join(out))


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
        write(f'home/trust/{name}', content)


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
        write(f'home/press/{fname}', ''.join(out))


def make_sticker():
    import math
    pts = []
    n = 28
    for i in range(n * 2):
        r = 148 if i % 2 == 0 else 132
        a = math.pi * i / n - math.pi / 2
        pts.append(f'{160 + r * math.cos(a):.1f},{160 + r * math.sin(a):.1f}')
    content = (svg_open(320, 320)
               + f'<polygon points="{" ".join(pts)}" fill="{ACCENT_SOFT}" stroke="{ACCENT}" stroke-width="4"/>'
               + f'<circle cx="160" cy="160" r="112" fill="none" stroke="{ACCENT}" stroke-width="1.5" opacity=".45"/>'
               + '</svg>')
    write('home/products/sale-sticker.svg', content)



def make_hero():
    """Wide 900x540 split-hero illustration: botanical still life on stone and linen."""
    out = [svg_open(900, 540)]
    out.append(f'<rect width="900" height="540" fill="{WASH}"/>')
    out.append(f'<circle cx="760" cy="108" r="136" fill="{ACCENT_SOFT}"/>')
    out.append(f'<circle cx="128" cy="96" r="74" fill="{SURFACE}" opacity=".75"/>')
    out.append(f'<path d="M210 540 V286 A240 240 0 0 1 690 286 V540 Z" fill="{SAGE_SOFT}"/>')
    out.append(f'<path d="M252 540 V296 A198 198 0 0 1 648 296 V540 Z" fill="none" stroke="{SAGE}" stroke-width="1.4" opacity=".45"/>')
    out.append(sprig(84, 528, -16, 1.55, SAGE, .9))
    out.append(sprig(824, 526, 18, 1.5, FOREST, .78))
    out.append(sprig(690, 520, -5, 1.05, SAGE, .55))
    out.append(f'<rect x="152" y="466" width="596" height="34" rx="17" fill="{SURFACE}" opacity=".96"/>')
    out.append(f'<rect x="206" y="444" width="488" height="34" rx="17" fill="{SAND}" opacity=".82"/>')
    out.append(f'<path d="M520 460 C600 430 700 448 760 492 L760 540 H480 Z" fill="{ACCENT}" opacity=".16"/>')
    out.append(f'<g transform="translate(152 62) scale(.98)">{product_group("pump", body=FOREST, cap=DEEP, label_bg=SURFACE, lines=("Botanical", "Cleanser"))}</g>')
    out.append(f'<g transform="translate(276 24) scale(1.08)">{product_group("dropper", glass="#b9653c", cap=DEEP, lines=("Radiance", "Serum"))}</g>')
    out.append(f'<g transform="translate(430 98) scale(.96)">{product_group("jar", body=ACCENT_SOFT, lid=WOOD, lines=("Daily", "Moisturizer"), label_w=96)}</g>')
    out.append(f'<g transform="translate(54 244) scale(.62)">{product_group("soap", body=SAGE, label_bg=SURFACE, label_fg=DEEP)}</g>')
    out.append(f'<g opacity=".88">{leaf(358, 152, -38, 1.2, ACCENT)}</g>')
    out.append(f'<g opacity=".72">{leaf(318, 118, -92, 1.05, SAGE)}</g>')
    out.append(f'<g opacity=".5">{leaf(752, 192, 26, 1.0, SAGE)}</g>')
    out.append('</svg>')
    write('home/hero-botanical.svg', ''.join(out))


def make_results():
    """Wide 522x441 story cards (matches 1.2 / 1 card crop)."""
    stories = [
        ('story-1.svg', SAGE_SOFT, FOREST, 'jar', dict(body=SURFACE, lid=WOOD, lines=('Gentle', 'Moisturizer'), label_w=98)),
        ('story-2.svg', ACCENT_SOFT, ACCENT, 'dropper', dict(glass='#b9653c', cap=DEEP, lines=('Calming', 'Serum'))),
        ('story-3.svg', WASH, DEEP, 'pump', dict(body=FOREST, cap=DEEP, lines=('Botanical', 'Cleanser'))),
        ('story-4.svg', SAGE_SOFT, SAGE, 'soap', dict(body=COFFEE, label_bg=SURFACE, label_fg=DEEP)),
    ]
    for fname, bg, leaf_c, kind, opts in stories:
        out = [svg_open(522, 441)]
        out.append(f'<rect width="522" height="441" fill="{bg}"/>')
        out.append(f'<path d="M132 441 V250 A150 150 0 0 1 432 250 V441 Z" fill="{SURFACE}" opacity=".55"/>')
        out.append(f'<path d="M162 441 V266 A120 120 0 0 1 402 266 V441 Z" fill="none" stroke="{leaf_c}" stroke-width="1.3" opacity=".3"/>')
        out.append(f'<circle cx="430" cy="88" r="66" fill="{leaf_c}" opacity=".14"/>')
        out.append(f'<circle cx="90" cy="76" r="36" fill="{SURFACE}" opacity=".5"/>')
        out.append(sprig(56, 432, -14, 1.0, leaf_c, .48))
        out.append(sprig(474, 428, 16, .95, leaf_c, .4))
        out.append(f'<g transform="translate(64 34) scale(1.0)">{product_group(kind, **opts)}</g>')
        out.append('</svg>')
        write(f'home/results/{fname}', ''.join(out))


def make_reviews():
    """Eight square sample review tiles, rotated across the review carousel."""
    data = [
        ('review-01.svg', WASH, SAGE, 'jar', dict(body=ACCENT_SOFT, lid=WOOD, lines=('Daily', 'Moisturizer'), label_w=98)),
        ('review-02.svg', SAGE_SOFT, FOREST, 'dropper', dict(glass='#b9653c', cap=DEEP, lines=('Radiance', 'Serum'))),
        ('review-03.svg', ACCENT_SOFT, ACCENT, 'mist', dict(body=FOREST, cap=DEEP, lines=('Skin Rescue', 'Mist'), label_w=58)),
        ('review-04.svg', SAGE, SURFACE, 'pump', dict(body=ACCENT_SOFT, cap=FOREST, lines=('Botanical', 'Cleanser'))),
        ('review-05.svg', SAGE_SOFT, ACCENT, 'soap', dict(body=SAGE, label_bg=SURFACE, label_fg=DEEP)),
        ('review-06.svg', WASH, FOREST, 'oil', dict(glass='#5f7351', cap=DEEP, lines=('Rosemary', 'Hair Oil'), label_w=58)),
        ('review-07.svg', ACCENT_SOFT, DEEP, 'tube', dict(body=SURFACE, cap=ACCENT, label_bg=ACCENT_SOFT, lines=('Daily', 'SPF 60'), line_h=11)),
        ('review-08.svg', SAGE_SOFT, DEEP, 'scrub', dict(body=SAND, lid=COFFEE, lines=('Coffee', 'Scrub'), label_w=98)),
    ]
    for fname, bg, leaf_c, kind, opts in data:
        out = [svg_open(350, 350)]
        out.append(f'<rect width="350" height="350" fill="{bg}"/>')
        out.append(f'<path d="M56 350 V196 A119 119 0 0 1 294 196 V350 Z" fill="{SURFACE}" opacity=".5"/>')
        out.append(f'<circle cx="288" cy="64" r="44" fill="{leaf_c}" opacity=".16"/>')
        out.append(sprig(40, 344, -16, .78, leaf_c, .55))
        out.append(sprig(312, 340, 18, .74, leaf_c, .45))
        out.append(f'<g transform="translate(-25 12) scale(.86)">{product_group(kind, **opts)}</g>')
        out.append('</svg>')
        write(f'home/reviews/{fname}', ''.join(out))


if __name__ == '__main__':
    make_products()
    make_hero()
    make_tiles()
    make_deals()
    make_results()
    make_reviews()
    make_video_posters()
    make_catalog()
    make_backgrounds()
    make_trust_icons()
    make_press_logos()
    make_sticker()
    print('generated assets under', ROOT)
