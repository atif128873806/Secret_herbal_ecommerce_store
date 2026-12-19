# Client brief

New online store for the user's Herbal brand. The user selected Laravel/PHP and asked to use
the linked Figma design as the visual source. Initial scope includes the home page, product
listing and browsing interactions, product details, and a working cart. The user asked to use
labeled Figma demo products and explicitly deferred checkout/payment. Real Herbal product data,
payments, fulfillment, and deployment remain outside this phase.
# User addendum — 2026-10-19

Recreate the complete Figma homepage in detail, from small components through full sections.
Use every homepage image supplied in the Figma design and include slider animation,
interactions, visual effects, and straightforward navigation. The site remains a new Herbal
Laravel/PHP project using the previously approved demo catalog and cart-only scope.

# User addendum — 2026-10-20

The user supplied the “Secret Herbals by Shazia Saeed” logo and approved the proposed botanical
heritage palette: forest green `#234936`, deep forest `#183A2B`, antique gold `#C79A4A`, soft
gold `#F2E8D4`, pale sage `#E8EEE6` / `#F2F5EF`, charcoal `#171614`, warm ivory `#F7F4ED`, and
charcoal text `#25231F`. Apply the logo and theme in the existing storefront without changing
the approved Figma composition or checkout scope.

# User addendum — 2026-12-16

The user supplied a color-theme reference screenshot (`references/theme-reference-2026-12-16.png`)
and asked to check/apply its palette and optionally create a logo related to the current one.
The reference is used only as palette and mood inspiration (no other brand's logo, wording,
layout, or assets), and the new warm botanical theme and original vector crest are recorded in
HERB-DEC-007 / HERB-009. The Figma page structure, Montserrat typography, and cart-only scope
are unchanged.

# User addendum — 2026-12-16 (artwork)

The user retired the Figma design as a visual source and asked to replace every banner and
other picture with new artwork related to the warm botanical theme. All storefront imagery
is now original SVG illustration in the forest/terracotta/cream palette, with demo labels
kept until approved Herbal photography and product data arrive (HERB-DEC-008/009, HERB-010).

# User addendum — 2026-12-16 (header, footer, orange accent)

The user asked to match the reference screenshot's header and footer and to bring its warm
orange color into other suitable sections. The storefront now uses a single forest header
(Secret Herbals lockup left, uppercase nav centered, search panel and cart with orange count
badge right) and a cream trust strip above the forest footer (brand lockup, link columns,
newsletter field, social icons, copyright), adapted with Secret Herbals copy and original
assets only. The warm orange/terracotta accent is applied to the quiz banner, cart badge,
newsletter button, eyebrows, stars, and other accent details (HERB-DEC-010, HERB-011).

# User addendum — 2026-12-16 (admin panel study)

The user asked for a proper Laravel backend and admin panel covering sales analysis and sales
management, today's sales, today's deliveries and delivered/pending delivery tracking, order
management from storefront orders, product upload with images/descriptions/edit, category
management, a diagnosis/analysis module (wording appears to mean skin/hair type — to confirm),
and customer order history ("which user ordered what"). Before any coding, the user asked for
a study document recording planned functionality. Created `ADMIN_PANEL_STUDY.md` (scope study
only; no admin code written yet). Open decisions are listed in section 9 of that document.

# User addendum — 2026-12-17 (dashboard charts)

The user noted the admin dashboard currently showed only text/number cards and asked to add
graphs using an external charting library so sales, deliveries, and other dashboard metrics
can be visualized from real database data. Implemented with Chart.js (HERB-013,
HERB-DEC-012, SRC-USER-010): real-data trend, order-status and delivery-status doughnuts,
and top-products bars with accessible names, count lists, data-table fallback, and empty
states.

# User addendum — 2026-12-20 (launch readiness)

The user approved the proposed Launch Readiness recommendation verbatim: "sure i like your
reccomendation go ahead". Scope: COD-aligned contact, FAQ, shipping & delivery, returns &
refunds, privacy, and terms pages; dynamic SEO metadata plus `/robots.txt` and
`/sitemap.xml`; admin-managed contact/WhatsApp details, delivery areas, free-delivery
threshold, and order-alert email; order notification emails (admin alert, customer
confirmation, customer status updates) with failure logging that never blocks checkout;
branded customer/admin password reset; public-form rate limits; self-hosted Montserrat
fonts; dependency security updates; and a printable admin packing slip. Nonfunctional demo
newsletter/social placeholders were removed (HERB-014, HERB-DEC-013, SRC-USER-011). Owner
must still confirm policy/contact details and supply approved catalog data/photos, live
SMTP credentials, and production hosting before launch.
