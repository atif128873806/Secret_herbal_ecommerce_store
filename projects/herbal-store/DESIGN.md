# Design direction

Audience: shoppers looking for skincare and personal-care products. The primary tasks are
finding a product and adding it to a cart.

Use the Secret Herbals identity with the warm botanical palette (HERB-DEC-007): forest
`#2D442D` for primary actions and headings, deep forest `#1E3221` for header, footer, and
dark bands, terracotta-orange `#B4683C` for accents (eyebrows, stars, badges, quiz banner), soft
terracotta `#F4E3D2` for pills and highlights, olive-sage `#7D8A6C` with beige washes
`#EDE5D6` / `#F5EEE3`, charcoal `#1F241C`, ink `#272B22`, muted `#6B6557`, border `#DED3C1`,
warm cream paper `#FAF4EC`, and surface `#FFFBF6`. The global header follows the reference
screenshot's single-bar composition (HERB-DEC-010): a forest-green header with the original
horizontal Secret Herbals lockup (`public/images/brand/secret-herbals-lockup.svg`) on the
left, uppercase navigation centered, and search + cart icons with an orange count badge on
the right, collapsing to a logo, search, cart, and menu on smaller screens. The stacked
crest `public/images/brand/secret-herbals-logo.svg` remains available for brand use. Above
the forest footer sits a cream four-item trust strip; the footer itself contains the lockup
and copyright, link columns, a newsletter field with a demo status message, social icons,
and a slim demo-preview legal row. The reference's warm orange/terracotta is applied to the
quiz banner, cart badge, newsletter arrow, eyebrows, stars, and other accent details. Keep
surfaces soft and readable with subtle shadows, rounded corners, and Montserrat typography.

All storefront imagery is an original SVG illustration system generated locally by
`scripts/generate-artwork.py` (HERB-DEC-009), replacing the retired Figma artwork: a split
botanical hero with a product still life, category tiles, deal cards, story/review product
tiles, static video posters, catalog collection banner and promo cards, trust icons,
original sample press wordmarks, and 18 product-packaging illustrations. Keep these
illustrations in the forest/terracotta/cream palette so banners and product cards stay
cohesive. The artwork is schematic demo imagery, not approved Herbal product photography.

The brand lockup is Secret Herbals by Shazia Saeed. Product names, prices, reviews, results,
press names, trust claims, and offers remain clearly labeled development demos; a visible
demo-preview notice separates them from approved Herbal data. Do not present sample stories,
counts, or reviews as verified Herbal claims. No third-party Jenpharm navigation links are
carried into the app.

Homepage order: split hero, demo notice, category tiles, product carousel with filters,
innovation carousel, results cards, orange skin-analysis banner, review carousel, sample
bundles and sets, video-poster favorites, brand quote, press-name marquee, and the global
trust strip + multi-column forest footer (shared by every page). The catalog uses a wide collection banner, toolbar filters/search/sort, a four-column
product grid with promo cards, and pagination; product detail and cart pages use the same
illustration cards. Carousel arrows, touch scrolling, filter tabs, search, mobile menu,
product links, and cart forms stay usable at desktop, tablet, and mobile widths. Review and
video cards are labeled samples; video play opens a static-preview explanation because no
video files were supplied.

Checkout, customer auth/account, and quiz pages extend the same warm botanical system:
cream paper background, `#FFFBF6` form cards with border `#DED3C1` and soft radii, forest
primary buttons, terracotta eyebrow accents, Montserrat body text at readable sizes, clear
validation summaries next to fields, and accessible labels/legends. The product detail
gallery shows the main illustration plus thumbnails; checkout displays item lines, subtotal,
the dynamic delivery fee, COD-only notice, and total; quiz result cards show recommendations
with the "not a medical diagnosis" disclaimer; the account page lists the signed-in
customer's own orders.

Admin panel (`resources/views/admin`, `resources/css/admin.css`, `resources/js/admin.js`):
desktop-first professional operations dashboard using the same forest sidebar and cream
content surfaces, with a compact top bar and a slide-in mobile sidebar (Menu button,
`aria-expanded`, focus move into nav, Escape/backdrop close). On desktop the top bar also has
an icon button (panel-left collapse/expand) that collapses the sidebar to an 84px icon rail
showing section dividers, one functional icon per link (text visually hidden for assistive
tech, with `title` tooltips), the crest mark, and an icon sign-out button; the state persists
in `localStorage` and the button exposes `aria-controls`, `aria-expanded`, and a dynamic
label/title. Every link also shows its icon when expanded. Tables are horizontally
scrollable on narrow screens without body overflow; dashboard cards present Today at a
glance (6 cards in 3 columns desktop, 2 tablet, 1 mobile), selected-period sales, order-status and
delivery-status doughnut charts with count lists, top products as a horizontal bar chart with a
compact table, and a sales-trend bar/line chart (net sales + orders, daily/weekly/monthly depending
on range) with a collapsible data table. Charts use the forest/terracotta palette, labeled axes,
hover tooltips, and canvas `aria-label` summaries; empty periods show text empty states instead of
empty canvases. Status badges use distinct tinted pill styles for
order/delivery/payment states; forms use visible labels, hints, validation alert lists,
datalists/selects, and primary forest buttons. Text sizes stay readable (base 15–16px,
tables 14px, labels 13–14px) with no decorative effects or invented analytics; every module
maps to an approved workflow (dashboard, orders, deliveries, products, categories,
customers, quiz questions/submissions, delivery settings).
