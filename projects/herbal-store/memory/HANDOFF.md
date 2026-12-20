# Herbal Store handoff

Current state only. History lives in git log and TASKS.md. Limit: 40 lines (see
workspace/MEMORY_MODEL.md).

- Goal: Laravel 13 Secret Herbals storefront + COD backend/admin panel (`HERB-012`,
  `HERB-DEC-011`), dashboard charts (`HERB-013`, `HERB-DEC-012`), and approved Launch
  Readiness pass (`HERB-014`, `HERB-DEC-013`, `SRC-USER-011`).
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
  hours/address/delivery areas.
- Local state: DB has 6 existing orders; settings only `delivery_fee=400`; local mailer
  `MAIL_MAILER=log`; timezone `Asia/Karachi`; local admin exists (credentials only in chat);
  server runs at `http://localhost:8000` via `herbal-store-serve.service`.
- Last verified 2026-12-20: `php artisan test` passes (45 tests, 623 assertions);
  `npm run build` passes (local Montserrat font assets + `admin-charts` chunk); live routes
  incl. `/robots.txt` (valid `text/plain`) and `/sitemap.xml` (valid `application/xml`)
  return 200; headless Chrome 1440/390 checks of storefront/private pages, cart progress,
  admin settings and packing slip show no console errors or horizontal overflow; workspace
  validator passes.
- Toolchain: PHP 8.5.8, Composer 2.11.4, Node 26.15.0; Laravel 13.48.0;
  `PATH=$HOME/.local/bin:$PATH`; validator `/tmp/opencode/venv/bin/python
  tools/workspace.py validate` from workspace root.
- Temporary client preview: `https://secretherbal.vowlyn.com` on existing VPS
  `76.13.155.120` (shared with other untouched sites), app root `/var/www/secret-herbals`,
  Nginx site `/etc/nginx/sites-available/secret-herbals`, Let's Encrypt cert
  `secretherbal.vowlyn.com`, PHP 8.4-FPM `php8.4-fpm.sock`, SQLite + seeded demo catalog,
  `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `MAIL_MAILER=log`,
  `X-Robots-Tag: noindex, nofollow`; preview admin credentials shared only in chat.
  Deployed from local tree via rsync (not pushed).
- Launch blockers: approved Herbal catalog data/photos (`HERB-TASK-004`); owner-confirmed
  contact/delivery areas and legal/policy terms (pages are COD-aligned drafts); live SMTP/
  provider credentials (`MAIL_MAILER=log` locally); production env/hosting and public
  `APP_URL`. No live payment gateway, courier/SMS/WhatsApp automation, newsletter/social,
  stock tracking, public tracking, or analytics.
- Next action: share preview link with client, collect launch inputs above, or fix
  user-reported bugs; Launch Readiness work is committed on `main` (not pushed).
