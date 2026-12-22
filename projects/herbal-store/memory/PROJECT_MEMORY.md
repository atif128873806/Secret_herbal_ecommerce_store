# Durable project summary

- Brand is "Secret Herbals by Shazia Saeed" with the refreshed warm forest/terracotta/cream
  palette and original SVG crest (HERB-DEC-007, SRC-USER-006; supersedes HERB-DEC-005 palette/logo usage).
- All catalog products, prices, reviews, results, press names, trust claims, and artwork are
  demo content, not verified Herbal facts (HERB-005, SRC-USER-003). All imagery is original SVG
  illustration in the warm botanical palette (HERB-DEC-009); approved product photography is
  still pending.
- Commerce scope is Cash on Delivery only (HERB-012, HERB-DEC-011): guest and customer-account
  checkout, own order history, single admin (`is_admin`), manual payment/delivery statuses,
  `Asia/Karachi` timezone, cancelled orders excluded from sales, cosmetic (not medical)
  recommendation quiz, active/inactive product availability (no stock quantities), no public
  order-tracking page, and no payment gateway/courier API.
- Launch Readiness pass (HERB-014, HERB-DEC-013, SRC-USER-011, 2026-12-20): COD-aligned
  contact/FAQ/shipping/returns/privacy/terms pages, dynamic SEO metadata + JSON-LD + noindex
  on private pages, dynamic `/robots.txt` and `/sitemap.xml`, admin settings for delivery fee,
  free-delivery threshold, contact/WhatsApp/delivery areas and order-alert email, synchronous
  order emails with failure logging (no queue worker), branded customer/admin password reset,
  route throttles, self-hosted Montserrat fonts via `@fontsource`, and a printable admin
  packing slip. Demo newsletter/social placeholders were removed.
- Policy/contact pages are COD-aligned drafts; owner must confirm legal/policy terms, contact
  details, delivery areas, approved catalog data/photos, live SMTP credentials, and production
  hosting/`APP_URL` before launch. Local `.env` uses `MAIL_MAILER=log`.
- Product records point to `products/<slug>.svg`; review and video poster assets are numbered.
  Regenerate all storefront artwork with `python3 scripts/generate-artwork.py` when the palette
  or product slugs change.
- Backend hardening (HERB-015, HERB-DEC-014, 2026-12-22): optional per-product stock, order
  editing before packing, CSV export, activity log, new-order badge, customer anonymisation,
  opt-in admin two-factor, and daily backups. This supersedes "no stock quantities" above.
