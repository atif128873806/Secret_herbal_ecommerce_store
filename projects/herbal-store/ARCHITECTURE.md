# Application architecture

- Laravel 13 MVC application with Blade views and Vite compiled CSS/JavaScript.
- `Product` belongs to `Category` and has many `ProductImage` records (one primary + gallery;
  seeded demo products resolve SVG paths from `products/<slug>.svg`). Product image helper
  `imageUrl()` keeps seeded paths working alongside uploaded files on the public disk
  (`public/storage` symlink; uploads under `uploads/products` / `uploads/categories`).
- Storefront: `StorefrontController` (home, catalog server-side search/category/concern/sort/
  pagination, product detail with category + gallery), `CartController` → `CartService`
  (session cart of product IDs/quantities), `CheckoutController` + `OrderService` (COD order
  creation, delivery fee snapshot from `Setting::deliveryFeeFor($subtotal)`, guest or
  authenticated customer), customer `AuthController`/`AccountController` (session auth, own
  order history, order confirmation ownership check), `QuizController` (active questions/
  options, stores submission and answers, category-based recommendations with not-medical
  disclaimer), and `PageController` (`/contact`, `/faq`, `/shipping-delivery`,
  `/returns-refunds`, `/privacy-policy`, `/terms-of-service` COD-aligned draft pages using
  `Setting::contact()`, `Setting::whatsappUrl()`, delivery fee and free-delivery threshold;
  shared `_contact-channels` partial). The storefront layout adds footer/mobile Help links,
  a "Need a hand?" footer column backed by admin settings, a slim legal row, and an optional
  fixed WhatsApp help button (`whatsapp-fab`) when a WhatsApp number is configured; the
  footer reserves 72px bottom clearance so the button never covers legal links.
- Commerce data model: `customers` (linked to `users` when registered; shared phone allowed
  across distinct customers/accounts), `orders` (statuses `pending/confirmed/packed/
  dispatched/delivered/cancelled`; delivery `pending/out_for_delivery/delivered/failed/
  cancelled`; payment `unpaid/paid`; order-number, delivery fee/date, courier/tracking,
  internal notes, timestamps), `order_items` (product snapshot name/slug/price so history
  survives catalog edits/deletes), `order_status_histories` (type + from/to status + note +
  admin user), `settings`, `quiz_questions`/`quiz_options`/`quiz_submissions`/`quiz_answers`.
- Settings (`Setting` model key/value rows): `delivery_fee`, `free_delivery_threshold`
  (subtotal at/above which delivery is free; `0` disables), contact keys
  (`store_contact_email`, `store_phone`, `store_whatsapp`, `store_address`, `store_hours`,
  `delivery_areas`), and `admin_notification_email`. Helpers: `deliveryFee()`,
  `freeDeliveryThreshold()`, `deliveryFeeFor(int $subtotal)`, `contact()`,
  `adminNotificationEmail()` (admin setting → `mail.admin_address` → `mail.from.address`),
  and `whatsappUrl()` (`https://wa.me/<digits>` when the number has at least 8 digits).
  `Admin\SettingsController` validates/persists all fields; `CheckoutController`,
  `CartController`, and `OrderService` use `deliveryFeeFor()` so the cart shows an estimated
  delivery fee/free-delivery progress and each order stores the fee that applied when placed.
- `OrderService` constructor injects `OrderNotifier`; after the create-order DB transaction
  commits it sends notifications, and `applyAction()` notifies after allowed customer
  transitions. `OrderNotifier` emails `OrderPlacedMail` to the admin alert address (when
  set), `OrderConfirmationMail` to the customer's email (when provided), and
  `OrderStatusUpdatedMail` for customer-facing actions (`confirm`, `pack`, `dispatch`,
  `deliver`, `fail_delivery`, `cancel`, `mark_paid`). Sends are synchronous
  `Mail::to()->send()` calls wrapped per-message in try/catch + `Log::warning`, so a mail
  outage or missing SMTP config never fails COD checkout or admin actions and no queue
  worker is required yet. Email views live in `resources/views/emails/orders/`.
- Password recovery: `AuthController` implements forgot-password email, reset form, and
  reset submission using Laravel's shared password broker for customers and the single admin
  (non-enumerating status message; single-use expiring tokens; `PasswordReset` event). The
  branded `App\Notifications\ResetPasswordNotification` is wired through
  `User::sendPasswordResetNotification()`; successful reset redirects customers to `login`
  and admins to `admin.login`. Routes are throttled (`throttle:6,1`).
- Rate limits: named limiters in `AppServiceProvider`, one counter per form. Do not use inline
  `throttle:6,1`: those share one counter per visitor. `App\Support\LoginLockout` adds a
  15-minute lock after 10 failed sign-ins per email.
- Security: global `SecurityHeaders` middleware sends the CSP; inline scripts need
  `nonce="{{ Vite::cspNonce() }}"` and inline event handlers are blocked. `authenticateSessions()`
  signs out other sessions on a password change. Admin two-factor lives in
  `App\Support\TwoFactor`. Admins cannot sign in through the customer form.
- Orders: status changes are compare-and-set updates inside a transaction (SQLite ignores
  `lockForUpdate`) and mail goes out after commit. `orders.checkout_token` makes checkout
  idempotent. `products.stock_quantity` null means untracked; `order_items.stock_deducted`
  records what to return on cancel. `Product::scopeActive()`/`isVisible()` also respect hidden
  categories.
- Operations: `AuditLog::record()` feeds `/admin/activity` (never pass contact details or
  secrets); `OrderAlertsController` feeds the topbar badge; `store:backup` is scheduled daily
  at 02:30 and needs the server's `schedule:run` cron plus the PHP zip extension.
- `defer()` must be imported as `use function Illuminate\Support\defer;` because PHP builds
  with Swoole define a global function of that name.
- Menu and search: `Category::forMenu()` feeds the shop menu and search chips (types without
  visible products are left out; the picture is the category upload, else its leading product).
  `ProductSearch` is the only product search: the catalog page and `/search/suggestions`
  (server-rendered fragment, limiter `search`) both use it. `search.js` must keep sending
  `X-Requested-With`, otherwise Laravel stores the fragment as the page for `back()`.
- Ingredients: `Ingredient` links to products through `ingredient_product`;
  `Ingredient::forStorefront()` leaves out any without a visible product. The home section is plain
  `<details name>` with inline SVG from `partials/art/ingredients/`; to add a drawing, extend
  `INGREDIENTS` in `scripts/generate-artwork.py` and `Ingredient::ILLUSTRATIONS`. A fresh deploy
  needs `migrate` and then `db:seed --class=IngredientSeeder`, which does nothing if any exist.
- Our story: `PageController::story`, `pages/story.blade.php`, `css/storefront/story.css`,
  `js/storefront/story.js` (sets `--grown` on scroll). The letter is the `story_note` setting; no
  migration is needed. Drawings come from `make_story()` in `scripts/generate-artwork.py`.
- FAQ and contact: `pages/faq.blade.php` holds the questions (`data-also` adds unseen search words;
  each `id` is a link that opens the question), `js/storefront/faq.js`, `css/storefront/help.css`.
  Keep answers in step with the shipping and returns pages. Drawings come from `make_help()`.
- Product page: `partials/product/{guide,shelf}.blade.php`, `css/storefront/product.css`.
  `RoutineBuilder::shelfFor()` picks the neighbours. `how_to_use` is one step per line. A fresh
  deploy needs `migrate` and `db:seed --class=ProductDirectionsSeeder`, which fills only blank demo
  products.
- Pictures: the preview server lets browsers keep images for 30 days, so link shipped pictures
  with `PublicImage::url()` (adds a version from the file's content), never `asset()`. Pictures
  named in CSS carry a manual `?v=`; raise it when the file changes.
- SEO: `SeoController` serves dynamic `/robots.txt` (`text/plain`; disallows admin, cart,
  checkout, account, auth, and quiz result; includes `Sitemap:` from `APP_URL`) and
  `/sitemap.xml` (`application/xml`; controller prepends the XML declaration, view
  `seo/sitemap.blade.php` renders static public routes plus active products ordered by
  `sort_order`). `layouts/storefront.blade.php` builds title, description, canonical,
  Open Graph/Twitter tags, default OG image `public/images/brand/secret-herbals-og.png`,
  robots default, and a `@stack('head')` slot; pages override via `@section('title' /
  'meta_description' / 'canonical' / 'og_type' / 'og_image' / 'robots')`. Home emits
  `WebSite` + `Organization` JSON-LD; product pages emit `Product` JSON-LD (name, image,
  description, brand, offers in PKR, URL, SKU/slug) with no fabricated ratings; private
  pages (cart, checkout, success, account, auth, quiz result) are `noindex, nofollow`.
- Self-hosted typography and dependencies: Montserrat latin 400/500/600/700 is imported
  from `@fontsource/montserrat` in `resources/css/app.css` and `resources/css/admin.css`,
  so Vite emits local woff2/woff assets and layouts no longer call Google Fonts. Chart.js
  remains lazy-loaded for the admin dashboard only. Composer/npm lockfiles were refreshed
  and audit clean (Laravel 13.48).
- Storefront assets: `resources/css/app.css` only imports fonts and `resources/css/storefront/`
  (`base`, `components`, `chrome`, `home`, `shop`, `checkout`, `account`, `quiz`, `content`, `motion`);
  `resources/js/app.js` imports `resources/js/storefront/` (`header`, `cart`, `cart-page`, `checkout`, `carousel`,
  `product`, `quiz`, `motion`). `CartController::store()` answers JSON requests with
  `{added, message, count}` (409 when unavailable) and redirects otherwise.
  `partials/art/hero-scene.blade.php` is generated by `scripts/generate-artwork.py`; edit the
  script, not the partial.
- Cart page: `cart-page.js` sends each form in the background, one at a time, and swaps in the
  `[data-cart-page]` section from the server's own HTML, so there is no second template or JSON
  API. Any failure falls back to a normal form post. `CartController::suggestions()` picks four
  available products, kinds missing from the cart first. `partials/vine` is shared with the quiz.
- Skin quiz: `RoutineBuilder` turns a submission into morning/evening steps by category slug
  (cleansers, toners only when asked for, serums, moisturizers, sunblocks), choosing the
  in-stock product whose `concern` shares most words with the answers, then best sellers.
  Other recommended categories become extra rows; hair-only answers get no skin routine.
  `POST /skin-analysis/routine` adds chosen routine products once each through
  `CartService::add()`, which `CartController` also uses. `quiz_options.illustration` is a key
  of `QuizOption::ILLUSTRATIONS` (files in `public/images/quiz`), editable in admin.
- `OrderService::applyAction()` validates allowed status transitions per current state
  (confirm → pack → dispatch → deliver, fail/retry delivery, mark paid/unpaid, cancel where
  allowed) and records history rows inside DB transactions. `Setting::deliveryFeeFor()`
  supplies the dynamic checkout fee and free-delivery rule. Admin controllers under
  `app/Http/Controllers/Admin/` handle dashboard/period sales analysis (cancelled orders
  excluded from sales; `Asia/Karachi` today), orders (including a printable packing slip at
  `admin.orders.print` via `OrdersController::print` + `resources/views/admin/orders/
  print.blade.php`, with standalone print CSS and optional `?print=1` auto-print), deliveries
  views, products/categories with image upload + cleanup, customers, quiz questions/
  submissions, and store settings (delivery fee, free-delivery threshold, contact/WhatsApp/
  delivery areas, order-alert email). `DashboardController` also builds chart payloads
  (sales/order trend, order-status and delivery-status counts, top products) passed as JSON
  to Chart.js, which `resources/js/admin.js` imports lazily (`resources/js/admin-charts.js`)
  only when `#dashboard-chart-data` is present.
- Admin auth uses the existing `User` model with an `is_admin` flag, `EnsureAdmin`
  middleware (`admin` alias in `bootstrap/app.php`), session guard, CSRF, and a single-admin
  local creation command (`php artisan admin:create` or documented command in README).
  Customer and admin sessions share the guard but route middleware/controllers enforce
  admin/customer boundaries.
- No payment gateway, courier API, or public order tracking exists. COD and delivery statuses are updated manually by the admin. Timezone defaults to
  `Asia/Karachi` via `APP_TIMEZONE` (`config/app.php`).
- Seeded product/quiz records are demos. Replace catalog seed data with approved Herbal
  product data before production. No third-party store platform or payment service is
  connected. Product images live under `public/images` (seeded SVG demos) or
  `public/storage/uploads` (admin uploads); Figma URLs are never used at runtime.

## Development tooling

- No project-local agent tooling is committed. The `.opencode/` ECC/Impeccable setup from
  HERB-TASK-008 existed only on the previous machine and was never added to Git; it is not
  part of this repository. `.impeccable/config.json` keeps the Montserrat lint exception.
