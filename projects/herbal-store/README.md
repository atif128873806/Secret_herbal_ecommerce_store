# Secret Herbals Store

Laravel 13 storefront and single-admin panel for Secret Herbals by Shazia Saeed: original
warm botanical theme and SVG illustration system, catalog/cart, Cash on Delivery checkout,
customer accounts/order history, cosmetic skin-analysis quiz, admin operations/dashboard
charts, policy/contact pages, SEO routes, transactional emails, and password reset.

## Local setup

Requirements: PHP 8.3+, Composer, Node.js, npm, and SQLite support.

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan admin:create admin@example.test   # prompts for a password (12+ characters)
php artisan serve
```

Open the URL printed by `php artisan serve` (normally `http://127.0.0.1:8000`). The admin
panel is at `/admin` (single admin account created with `php artisan admin:create`; add
`--update` to update an existing user); there is no default committed password. Customers
can reset a forgotten password from `/forgot-password`; the admin can use the same flow from
`/admin/login`. Reset links expire and are single-use, and auth/reset routes are throttled.

## Store settings and launch configuration

Sign in at `/admin/settings` to configure:

- **Delivery charges:** delivery fee (PKR) and optional free-delivery threshold (order
  product subtotal at or above which delivery is free; `0` disables). Existing orders keep
  the fee they were placed with.
- **Order notifications:** new-order alert email. When blank, new-order alerts fall back to
  `MAIL_ADMIN_ADDRESS` (see `config/mail.php`), then `MAIL_FROM_ADDRESS`.
- **Store contact & policy details:** public contact email, phone, WhatsApp number (with
  country code), support hours, business address, and delivery areas. These populate the
  Contact/policy pages, footer help column, order emails, and optional WhatsApp help button;
  blank fields are hidden. Pending contact details show a "being finalised" note.

Transactional email (new-order admin alert, customer order confirmation, customer
status-update emails, and password-reset links) is sent **synchronously**; failures are
logged as warnings and never block COD checkout or admin order actions. No queue worker is
required at this stage. Local `.env` defaults to `MAIL_MAILER=log`; configure SMTP
credentials (`MAIL_MAILER=smtp`, host/port/username/password, verified from address) and set
`APP_URL` to the public HTTPS domain before launch. `.env.example` also documents the
production baseline (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `SESSION_SECURE_COOKIE`,
`LOG_LEVEL=warning`) and the `Asia/Karachi` timezone.

`/robots.txt` and `/sitemap.xml` are generated dynamically from `APP_URL`, public routes,
and active products only. The storefront layout emits per-page title, description,
canonical, Open Graph/Twitter tags, and home/product JSON-LD (no fabricated ratings); cart,
checkout, account, auth, and quiz-result pages are `noindex, nofollow`. The default social
image is `public/images/brand/secret-herbals-og.png`. Montserrat is self-hosted via
`@fontsource/montserrat` and bundled by Vite; no Google Fonts request is made.

## Admin maintenance commands

```bash
php artisan admin:clear-lockout admin@example.test       # after too many failed sign-ins
php artisan admin:disable-two-factor admin@example.test  # lost authenticator device
php artisan store:backup                                 # database + uploads to storage/backups
```

Daily backups (02:30) run only if the server has this cron entry:
`* * * * * php /path/to/artisan schedule:run`. They stay on the same server, so copy them
elsewhere as well. Backups contain customer data.

## Launch prerequisites

The 18 seeded products and quiz questions are labeled demo catalog content, and all product/
story/press artwork is original SVG demo illustration. Before launch, supply and verify:

- Approved Herbal product data, prices, descriptions, claims, and approved photography.
- Owner/legal confirmation of the COD-aligned draft policy pages (contact, FAQ, shipping &
  delivery, returns & refunds, privacy, terms), contact channels, delivery areas, and
  business hours, then enter them in `/admin/settings`.
- Live SMTP/mail provider credentials and verified sender domain; test real order emails and
  password-reset delivery.
- Production hosting/environment configuration, HTTPS, and public `APP_URL`.

Checkout is Cash on Delivery only: guests or signed-in customers can order and customers can
view their own order history; payment/delivery statuses are updated manually in the admin
panel. No payment gateway, courier API, SMS/WhatsApp automation, live newsletter/social
integration, stock tracking, or public order-tracking page is connected. Business timezone
defaults to `Asia/Karachi` (`APP_TIMEZONE`).

## Checks

```sh
php artisan test
npm run build
```
