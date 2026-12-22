# Herbal Store handoff

Current state only. History lives in git log and TASKS.md. Limit: 40 lines (see
workspace/MEMORY_MODEL.md).

- Goal: Laravel 13 Secret Herbals storefront with COD backend and admin panel (`HERB-012` to
  `HERB-015`), all on `main` and deployed to the preview.
- Storefront redesign, skin quiz, cart/checkout, client logo, shop menu/search, ingredients,
  story, FAQ, contact, and product pages (`HERB-016` to `HERB-024`) are on `main` (`79736e8`), pushed and deployed to the preview
  2026-12-22. Client approval is pending, including the flat logo and the ingredient text, which
  must match real labels. Rules in DESIGN.md, code in ARCHITECTURE.md.
- The Our story letter is a labelled sample until the client sends the text for Store settings.
- Product directions are labelled samples; sizes and full ingredient lists are blank until the client
  sends label text.
- Spacing pass (`HERB-025`) is on branch `tighter-spacing`: styles only, not merged, pushed, or
  deployed; awaiting user review.
- Contact details are still blank in Store settings; the contact page says so.
- Storefront: home, catalog, product detail/gallery, cart, COD checkout (guest + customer
  accounts, order history), cosmetic quiz, six policy/contact/FAQ pages, dynamic SEO meta +
  JSON-LD, `noindex` on private pages, self-hosted Montserrat, free-delivery progress/estimate,
  optional WhatsApp help button/FAB.
- Backend: migrations/models, `OrderService`, `CartService`, `OrderNotifier`, single-admin
  auth + password reset, route throttles, `PageController`, `SeoController` (`/robots.txt`,
  `/sitemap.xml`), admin CRUD/dashboard charts/deliveries/quiz/settings, printable packing
  slip (`/admin/orders/{order}/print`). Order emails send synchronously; per-message
  try/catch + `Log::warning` keeps COD checkout working if mail fails (no queue worker).
- Admin settings: delivery fee, free-delivery threshold (`0` disables), order-alert email
  (fallback `mail.admin_address` then `mail.from.address`), contact email/phone/WhatsApp/
  hours/address/delivery areas, story letter.
- Local state: DB migrated 2026-12-22 (6 orders, 18 products intact); pre-change copies
  in `storage/backups/` (latest `pre-product-details-20261222.sqlite`); no order-alert email set; `MAIL_MAILER=log`;
  timezone `Asia/Karachi`; server at `http://localhost:8000`.
- Last verified 2026-12-22: 166 tests pass; `npm run build` passes; headless Chromium pages and
  flows clean at 360-1920 (use one database copy per browser process; SQLite locks). Not
  tested: Safari, Firefox, real phones, preview admin sign-in, MySQL, live SMTP.
- Pint reports style issues in 10 older files the redesign did not touch.
- Four demo products carry the concern text "Demo video favorite" in the database; it shows on
  cards and in the concern filter. Change it in admin.
- Toolchain: PHP 8.5.8, Composer 2.11.4, Node 26.15.0; Laravel 13.48.0;
  `PATH=$HOME/.local/bin:$PATH`; validator `python3 tools/workspace.py validate`
  from workspace root (needs `tools/requirements.txt`).
- Temporary client preview: `https://secretherbal.vowlyn.com` on existing VPS
  `76.13.155.120` (shared with other untouched sites), app root `/var/www/secret-herbals`,
  Nginx site `/etc/nginx/sites-available/secret-herbals`, Let's Encrypt cert
  `secretherbal.vowlyn.com`, PHP 8.4-FPM `php8.4-fpm.sock`, SQLite + seeded demo catalog,
  `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `MAIL_MAILER=log`,
  `X-Robots-Tag: noindex, nofollow`; preview admin credentials shared only in chat.
  Daily `store:backup` runs from `/etc/cron.d/secret-herbals`; pre-deploy copies and
  deploy scripts with rollback in `/root/secret-herbals-backups/` (latest
  `deploy-79736e8.sh`, `20261222-pre-product/`). In deploy checks save a page before `grep -q`:
  piping curl into it fails at random under `pipefail`.
- Upload limits: `public/.user.ini` sets 5 MB per image and 15 MB per upload for this site only
  (PHP-FPM; `artisan serve` ignores it).
- Launch blockers: approved Herbal catalog data/photos (`HERB-TASK-004`); owner-confirmed
  contact/delivery areas and legal/policy terms (pages are COD-aligned drafts); live SMTP/
  provider credentials (`MAIL_MAILER=log` locally); production env/hosting and public
  `APP_URL`. No live payment gateway, courier/SMS/WhatsApp automation, newsletter/social,
  public tracking, or analytics.
- Next action: user reviews the tighter spacing, then merge and deploy; next design
  idea is the account and sign-in pages; collect the launch inputs above.
