# Application architecture

- Laravel 13 MVC application with Blade views and Vite compiled CSS/JavaScript.
- `Product` belongs to `Category` and has many `ProductImage` records (one primary + gallery;
  seeded demo products resolve SVG paths from `products/<slug>.svg`). Product image helper
  `imageUrl()` keeps seeded paths working alongside uploaded files on the public disk
  (`public/storage` symlink; uploads under `uploads/products` / `uploads/categories`).
- Storefront: `StorefrontController` (home, catalog server-side search/category/concern/sort/
  pagination, product detail with category + gallery), `CartController` → `CartService`
  (session cart of product IDs/quantities), `CheckoutController` + `OrderService` (COD order
  creation, delivery fee snapshot from `Setting`, guest or authenticated customer), customer
  `AuthController`/`AccountController` (session auth, own order history, order confirmation
  ownership check), and `QuizController` (active questions/options, stores submission and
  answers, category-based recommendations with not-medical disclaimer).
- Commerce data model: `customers` (linked to `users` when registered; shared phone allowed
  across distinct customers/accounts), `orders` (statuses `pending/confirmed/packed/
  dispatched/delivered/cancelled`; delivery `pending/out_for_delivery/delivered/failed/
  cancelled`; payment `unpaid/paid`; order-number, delivery fee/date, courier/tracking,
  internal notes, timestamps), `order_items` (product snapshot name/slug/price so history
  survives catalog edits/deletes), `order_status_histories` (type + from/to status + note +
  admin user), `settings` (`delivery_fee`), `quiz_questions`/`quiz_options`/
  `quiz_submissions`/`quiz_answers`.
- `OrderService::applyAction()` validates allowed status transitions per current state
  (confirm → pack → dispatch → deliver, fail/retry delivery, mark paid/unpaid, cancel where
  allowed) and records history rows inside DB transactions. `Setting::deliveryFee()` supplies
  the dynamic checkout fee. Admin controllers under `app/Http/Controllers/Admin/` handle
  dashboard/period sales analysis (cancelled orders excluded from sales; `Asia/Karachi`
  today), orders, deliveries views, products/categories with image upload + cleanup,
  customers, quiz questions/submissions, and delivery settings. `DashboardController`
  also builds chart payloads (sales/order trend, order-status and delivery-status counts,
  top products) passed as JSON to Chart.js, which `resources/js/admin.js` imports lazily
  (`resources/js/admin-charts.js`) only when `#dashboard-chart-data` is present.
- Admin auth uses the existing `User` model with an `is_admin` flag, `EnsureAdmin`
  middleware (`admin` alias in `bootstrap/app.php`), session guard, CSRF, and a single-admin
  local creation command (`php artisan admin:create` or documented command in README).
  Customer and admin sessions share the guard but route middleware/controllers enforce
  admin/customer boundaries.
- No payment gateway, courier API, stock quantity reservation, or public order tracking
  exists. COD and delivery statuses are updated manually by the admin. Timezone defaults to
  `Asia/Karachi` via `APP_TIMEZONE` (`config/app.php`).
- Seeded product/quiz records are demos. Replace catalog seed data with approved Herbal
  product data before production. No third-party store platform or payment service is
  connected. Product images live under `public/images` (seeded SVG demos) or
  `public/storage/uploads` (admin uploads); Figma URLs are never used at runtime.

## Development tooling

- No project-local agent tooling is committed. The `.opencode/` ECC/Impeccable setup from
  HERB-TASK-008 existed only on the previous machine and was never added to Git; it is not
  part of this repository. `.impeccable/config.json` keeps the Montserrat lint exception.
