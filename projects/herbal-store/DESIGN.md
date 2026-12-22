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
left, sentence-case navigation centered, and search + cart icons with an orange count badge on
the right, collapsing to a logo, search, cart, and menu on smaller screens. Above
the forest footer sits a cream four-item trust strip; the footer itself contains the stacked
logo and copyright, Shop/Explore/Help link columns, a "Need a hand?" help column with
admin-managed WhatsApp/email/phone links and an "All contact options" link, and a slim legal
row (demo-preview note + Returns & refunds, Privacy, Terms, Contact). When a WhatsApp number
is configured in admin settings, a fixed WhatsApp help button appears site-wide and the
footer reserves 72px bottom clearance so it never covers the legal links. The reference's
warm orange/terracotta is applied to the quiz banner, cart badge, eyebrows, stars, and other
accent details. Keep surfaces soft and readable with subtle shadows, rounded corners, and
Montserrat typography.

Typography is self-hosted Montserrat latin 400/500/600/700 loaded through
`@fontsource/montserrat` imports in both `resources/css/app.css` and
`resources/css/admin.css` (Vite emits local woff2/woff assets); no Google Fonts or external
font requests are used, and Montserrat remains the display/body face with the existing
system fallback stack.

All storefront imagery is an original SVG illustration system generated locally by
`scripts/generate-artwork.py` (HERB-DEC-009), replacing the retired Figma artwork: a split
botanical hero with a product still life, category tiles, deal cards, story/review product
tiles, static video posters, catalog collection banner and promo cards, trust icons,
original sample press wordmarks, and 18 product-packaging illustrations. Keep these
illustrations in the forest/terracotta/cream palette so banners and product cards stay
cohesive. The artwork is schematic demo imagery, not approved Herbal product photography.

The logo is the client's gold SH monogram with a five-point crown and "Secret Herbals by Shazia
Saeed" (HERB-DEC-018), drawn flat by `scripts/generate-logo.py`. Use `secret-herbals-lockup.svg`
in bars, `secret-herbals-logo.svg` (stacked) where there is height, and `secret-herbals-mark.svg`
below about 60px wide. The gold only reads on forest green or darker, so never place it straight
on cream or white; put a forest badge behind it. Gold belongs to the logo, not to the interface.

Shop menu and search (HERB-DEC-019): product types stand in the same arched niches as the rest of
the store, one row on desktop and three across on phones. Opened panels dim the page behind them,
and a click on the dimmed page closes them. Search opens with best sellers, so it is never empty.

Product names, prices, reviews, results,
press names, trust claims, and offers remain clearly labeled development demos; a visible
demo-preview notice separates them from approved Herbal data. Do not present sample stories,
counts, or reviews as verified Herbal claims. No third-party Jenpharm navigation links are
carried into the app.

Storefront direction, "apothecary niche" (HERB-DEC-015): products stand in arched niches and
plants grow as the page is read. Arches are the repeated structure (hero, ritual steps, product
art, stories); headings are plain sentences without small labels above them.

Homepage order: hero (inline animated still life + demo notice), four-step ritual linking to
categories, best-seller carousel with concern filters, quiz banner showing the first real quiz
question, ingredient cabinet, sample bundles, new arrivals (never repeats best sellers), sample customer stories,
sample reviews, brand quote, sample press marquee, trust strip, footer. The catalog has a
collection banner, category pills, a filter/search/sort toolbar and promo cards inside the
grid. Product detail has gallery thumbnails, a quantity stepper, delivery facts from store
settings, a filled related row, and a sticky buy bar on small screens. The quiz shows one
question at a time: each answer is an illustrated arch, and progress is a vine that opens
leaves and one flower per answered question. A tap moves on by itself; choosing with the
keyboard never does. The result is a morning panel and an evening panel of real products,
then a checklist that adds the routine to the cart. Its wording orders product types by
common use and never promises results. Sample stories and reviews stay labeled as samples. The old video section
was removed because no videos exist; its poster files are still generated but not displayed.

The ingredient cabinet (HERB-DEC-020) is a list where one item is open at a time and its plant
grows in the arch beside it; with everything closed the arch shows a mortar and pestle. On phones
the drawing sits inside the open item. Ingredient text says what something is, where the name
comes from, and how to use it carefully. It never promises a result.

The story page (HERB-DEC-021) is one plant: a workbench scene, then a stem that grows down the page
with the reader and never shrinks back, past four chapters marked seed, sprout, leaves, and flower.
On phones the stem runs down the left edge. The letter sits on forest green and is signed with the
SH seal. Do not add founding dates, numbers, or origin claims without the client's own words.

The FAQ (HERB-DEC-022) is a wooden chest: each drawer shows an object and leads to its group of
questions. The contact page is a desk whose phone, letter, and speech bubble answer the matching
contact row. The same four drawings mark the same four topics on both pages.

On product pages (HERB-DEC-023) the routine shelf puts the current product in warm light and dims
its neighbours until they are pointed at. On phones each step gets its own short shelf. Directions
are numbered because order matters there.

Cart, checkout and confirmation share a three-step header. The cart changes in place, with Undo
after a removal; the free-delivery vine flowers when the order qualifies and appears only when a
threshold is set. The empty cart shows a basket illustration and best sellers. Checkout is one
page with three sections joined by a stem that fills as each is finished; mistakes are named
when a field is left. On phones the order summary folds to one line and the cart keeps a
checkout bar in reach. The confirmation has the one celebration in the flow (petals fall once)
and says what happens next.

Spacing (HERB-DEC-024): use `--section` (40 to 60 px) for section padding, `--gutter` (16 to 36 px)
for page sides, and `--page` for the widest content; do not write larger one-off values. The content
of one home section should fit a 1366x768 screen below the 68 px header. Headings stop at about
60 px on the home banner and 37 px for sections.

Motion rules: all animation is in `resources/css/storefront/motion.css` under
`prefers-reduced-motion: no-preference`. One large moment (the hero assembling), then quiet
scroll reveals, the ritual vine drawing itself, the order-confirmed check, and short feedback
on controls. The marquee has a pause button. Content is only hidden for a reveal once
JavaScript is running, so every page works without it. Add to cart updates the badge and shows
a message in place, and falls back to a normal form post.

Checkout, customer auth/account, and quiz pages extend the same warm botanical system:
cream paper background, `#FFFBF6` form cards with border `#DED3C1` and soft radii, forest
primary buttons, terracotta eyebrow accents, Montserrat body text at readable sizes, clear
validation summaries next to fields, and accessible labels/legends. The product detail
gallery shows the main illustration plus thumbnails; checkout displays item lines, subtotal,
the dynamic delivery fee, COD-only notice, and total; quiz result cards show recommendations
with the "not a medical diagnosis" disclaimer; the account page lists the signed-in
customer's own orders.

Policy, contact, and FAQ pages (`resources/views/pages/`, `.legal-page`, `.legal-card`,
`.legal-prose`, `.contact-layout`, `.faq-list`) reuse the cream paper storefront shell with a
page-heading eyebrow/title, readable prose cards, a contact-channel list (email/phone/
WhatsApp/address/hours; hidden when blank with a "being finalised" fallback), a forest
WhatsApp CTA whose link-button text stays white for contrast, and native `<details>` FAQ
items. The cart and checkout show the delivery fee alongside a free-delivery progress bar
(accessible `role="progressbar"`/`aria-valuetext`) and "add Rs. X more" / free-delivery
unlocked states when a threshold is configured. Login/register/forgot/reset pages link to
each other and carry noindex metadata.

Admin panel (`resources/views/admin`, `resources/css/admin.css`, `resources/js/admin.js`):
desktop-first professional operations dashboard using the same forest sidebar and cream
content surfaces, with a compact top bar and a slide-in mobile sidebar (Menu button,
`aria-expanded`, focus move into nav, Escape/backdrop close). On desktop the top bar also has
an icon button (panel-left collapse/expand) that collapses the sidebar to an 84px icon rail
showing section dividers, one functional icon per link (text visually hidden for assistive
tech, with `title` tooltips), the SH crown mark, and an icon sign-out button; the state persists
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
customers, quiz questions/submissions, store settings).

Admin settings (`resources/views/admin/settings/edit.blade.php`) are grouped into cards:
Delivery charges (delivery fee PKR + free-delivery threshold with hints that existing orders
keep their fee and 0 disables), Order notifications (new-order alert email with
`MAIL_ADMIN_ADDRESS`/mail-from fallback hint), Store contact & policy details (contact
email, phone, WhatsApp with country code, support hours, address, delivery areas), and
read-only Store rules (timezone). Field hints explain where each value appears and that
blank fields are hidden.

The packing slip (`resources/views/admin/orders/print.blade.php`) is a standalone white
print-oriented sheet: a forest badge behind the brand lockup for contrast, slip title and
order meta, "Deliver to" and "Fulfilment" cards, an items table matching order quantity/
price, totals and a highlighted "Collect on delivery" badge for the COD amount, customer
notes when present, and a contact footer. Screen-only Back/Print actions sit outside the
sheet and are hidden in `@media print`; optional `?print=1` opens the browser print dialog
on load.
