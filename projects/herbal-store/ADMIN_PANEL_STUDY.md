# Admin panel and backend study

**Status:** approved and implemented (decisions recorded as `HERB-DEC-011` / `HERB-012`; see section 9 note) — original study snapshot preserved below for provenance
**Date:** 2026-12-16 (study); implementation completed 2026-12-17
**Source:** `SRC-USER-009` (user request to plan backend and admin before coding)
**Companion documents:** `PROJECT.md`, `REQUIREMENTS.md`, `DECISIONS.md`, `ARCHITECTURE.md`,
`DESIGN.md`

This file records what an admin panel and its supporting backend should contain, what already
exists, what is missing, and what must be decided before implementation starts. Items marked
**Confirm** are notes from the pre-approval study; the user approved the scope and answered
section 9 on 2026-12-17 (recorded in `DECISIONS.md` HERB-DEC-011 and summarized at the end of
section 9).

**Implementation note (2026-12-17):** The plan below was built in Laravel 13/Blade/SQLite
with single-admin auth, COD checkout (guest + customer accounts), orders/deliveries/history,
product/category CRUD with uploads, quiz questions/submissions, customers, settings, and
tests/browser verification. Sections 1–8 remain the pre-coding snapshot; see
`ARCHITECTURE.md`, `DESIGN.md`, `TASKS.md` (HERB-TASK-018), and `memory/HANDOFF.md` for the
implemented state.

**Launch Readiness update (2026-12-20):** Transactional order emails (admin alert,
customer confirmation, customer status updates), branded customer/admin password reset,
store contact/WhatsApp/delivery-area/free-delivery settings, policy/contact pages,
SEO/robots/sitemap, and a printable packing slip were later approved in
`HERB-DEC-013`/`HERB-014` (`SRC-USER-011`). The out-of-scope list in section 10 remains
historical pre-approval context; automated SMS/WhatsApp, courier/payment integrations,
courier tracking, accounting/refund workflows, newsletter/social integrations, stock
tracking, and production deployment remain out of scope unless separately approved.

---

## 1. Current state (verified in code)

| Area | Current reality |
| --- | --- |
| Framework | Laravel 13, PHP 8.5, Blade, Vite CSS/JS, SQLite locally. |
| Storefront routes | `/` home, `/products` catalog with search/category/concern/sort/pagination, `/products/{slug}` detail, `/cart` session cart (add/update/remove). |
| Controllers | Only `StorefrontController` and `CartController`. |
| Models | `Product`, plus default unused `User` scaffolding. |
| Data | One `products` table with `category` and `concern` as plain strings, integer PKR `price`, `image_path`, `is_featured`, `is_active`, `is_demo`, `sort_order`. |
| Orders / checkout | **None.** Cart stops at a session cart; no order is saved, no checkout, no payment, no delivery address, no customer record. |
| Auth / admin | **None.** No admin login, no roles, no admin routes or views. |
| Categories | Not a table/entity; values come from distinct `products.category` strings (`Bundles`, `Cleansers`, `Hair Care`, `Kits`, `Moisturizers`, `Serums`, `Sunblocks`, `Toners`). |
| Diagnosis / quiz | Only a static "Find Your Perfect Match" banner linking to the catalog. No quiz, questions, answers, or stored results. |
| Stock / delivery | No stock quantity, no courier, no delivery status or timestamps. |
| Timezone | `config/app.php` is `UTC`; business-day reporting for "today" needs a store timezone (**recommend `Asia/Karachi`**). |
| Tests | 5 feature tests / 45 assertions covering storefront and cart only. |

**Important dependency:** an admin order list cannot exist until the storefront can actually
place an order. Product/category admin can be built independently, but orders, sales, delivery,
and customer tracking require a new checkout/order-capture flow (and the related decisions in
section 9).

---

## 2. Admin module map

| # | Module | Operational question it answers | Core actions | Priority |
| --- | --- | --- | --- | --- |
| 1 | Admin auth | Who may enter the panel? | Login, logout, rate-limited attempts, role check, password change | P1 (foundation) |
| 2 | Overview / sales analysis | How much did we sell today, and what needs attention? | Today's sales count + amount, order status breakdown, today's deliveries (done vs pending), recent orders, period filter (today / 7 days / 30 days / custom), top-selling products | P1 |
| 3 | Orders / sales management | What did each customer order and what state is it in? | Searchable/filterable order list, order detail, line items, totals, status update, internal notes, timeline | P1 |
| 4 | Delivery management | What must go out today, and what has / has not been delivered? | Today's deliveries list, pending / out-for-delivery / delivered / failed filters, mark dispatched/delivered, delivery date, courier + tracking reference, address view | P1 |
| 5 | Product management | How do we add and maintain products? | Create/edit/delete (soft-delete/ archive recommended), multiple image upload with primary image, description, price, compare-at price, category, concern, active/featured, sort order, demo flag | P1 |
| 6 | Category management | Which product categories exist and how are they ordered? | Create/edit/reorder/activate/deactivate, slug, optional description/image | P1 |
| 7 | Customers / order history | Which customer ordered what? | Customer list derived from orders (or accounts if approved), order count, total spent, last order, customer detail with full order history | P2 (depends on checkout) |
| 8 | Skin-type diagnosis / analysis | What does a visitor's quiz result tell us and which products should we recommend? | Manage quiz questions/options and recommended products, view submissions and summaries, link to products | P2 (interpretation to confirm) |
| 9 | Store settings | What business defaults does the panel depend on? | Store timezone, currency (PKR), delivery fee, order tracking text, admin users | P1 minimal; keep small |

**Not proposed unless separately approved:** coupons, multi-warehouse inventory, refunds/payment
gateway, full accounting/tax invoices, marketing automation, courier API integrations, staff
permission matrices beyond a simple admin role.

---

## 3. Detailed module requirements

### 3.1 Admin authentication and authorization

- Dedicated admin area under `/admin` with its own named routes and Blade layout.
- Login page using email + password, hashed passwords, CSRF protection, session regeneration,
  logout, and login-attempt rate limiting.
- Roles: at minimum an `admin` role. A simple role column on `users` is recommended rather than
  a separate admin table, unless multiple staff roles are requested. **Confirm** whether staff
  accounts/roles are needed now.
- Seed the first admin through an artisan command or environment-provided credentials, never a
  hard-coded public password.
- All admin routes behind auth + role middleware; all mutations validated by Form Requests;
  authorization checks are server-side (not just hidden menu items).
- Password reset/email verification are **not** included unless requested; admin can be
  created/changed from CLI or a password-change screen.

### 3.2 Overview and sales analysis

Use real data from stored orders only; no invented charts or fixtures in the live panel.

- KPI cards: today's order count, today's sales amount (sum of placed/confirmed orders or paid
  orders — rule must be consistent and labelled), average order value, pending deliveries.
- "Today" is computed in the configured store timezone, not browser UTC.
- Date filters: today, last 7 days, last 30 days, or custom from/to.
- Order status summary: pending / confirmed / packed / dispatched / delivered / cancelled.
- Delivery summary: due today, delivered today, not yet delivered (pending dispatch,
  out for delivery, failed/unreachable).
- Top-selling products by quantity and sales amount for the selected period.
- Recent orders table with quick links to order detail.
- Empty states when there are no orders yet.
- **Confirm:** should cancelled orders be excluded from sales totals? Recommended rule: sales
  totals include all non-cancelled orders; show cancelled separately.

### 3.3 Orders / sales management

- Order list with search by order number, customer name, phone, email; filters by order status,
  delivery status, payment status, date range; newest first; pagination.
- Order detail page showing:
  - Order number, placed date/time, current statuses.
  - Customer name, phone, email (if provided), delivery address, city, notes.
  - Line items with product snapshot (name, unit price, quantity, line total) — preserve
    snapshot values even if the product is later edited or deleted.
  - Subtotal, delivery fee, total (integer PKR, stored as `unsignedInteger` to avoid float
    errors), payment method and payment status.
  - Status timeline/history with timestamp and acting admin.
- Allowed status changes with validation; prevent contradictory transitions (e.g. cannot mark
  delivered before dispatched unless explicitly allowed; cancelled orders should not be
  dispatched). Every status change is recorded.
- **Order capture prerequisite:** storefront checkout form that converts the session cart into
  an order inside a database transaction, re-validates product active status and current price
  from the database, clears the cart, and shows an order confirmation with the order number.
- **Payment:** no payment gateway is connected. Minimum viable option is Cash on Delivery
  with `payment_status` (`unpaid` / `paid`) updated manually by admin. Online payment
  integration requires a provider decision and is **not** silently assumed.
- Optional customer-facing order tracking page (`/track` with order number + phone) — **Confirm**
  whether this is wanted in the first implementation.

### 3.4 Delivery management

Delivery is fulfilled manually by the store (no courier API integration assumed).

- Separate delivery/fulfillment state from order and payment state:
  - Order status: `pending`, `confirmed`, `packed`, `dispatched`, `delivered`, `cancelled`.
  - Delivery fields: `dispatch_date` / `dispatched_at`, `delivered_at`, `courier_name`
    (optional free text), `tracking_number` (optional free text), `delivery_notes`.
- "Today's deliveries" view:
  - Orders due to be delivered today (based on promise/delivery date if collected at checkout;
    otherwise orders dispatched today / pending dispatch).
  - Delivered today vs not delivered today.
  - Filters for pending, out for delivery, delivered, failed/unreachable, and date range.
  - Quick actions: mark dispatched, mark delivered, mark failed/unreachable, reschedule; each
    writes a timeline entry.
- Storefront checkout should collect full name, phone, complete address, city, and optional
  order notes. **Confirm** whether a delivery date/slot is selected by the customer or managed
  solely by admin.
- Delivery area/charges: either a flat delivery fee configured in settings or free delivery.
  **Confirm** fee/areas; do not invent shipping rules.

### 3.5 Product management

- List with thumbnail, name, category, price, active/featured state, stock (if approved),
  updated date; search by name/slug; filter by category and active state; sort by newest/name/
  price/sort order; pagination.
- Create/edit form:
  - Name (required), auto-generated unique slug with edit control.
  - Category (required relation), concern (optional, selectable/preset values).
  - Short description / full description (required).
  - Price in PKR (integer, >= 0), compare-at price (optional, must be greater than price when
    present).
  - Active and featured toggles, sort order, demo flag (default on for seeded demo items).
  - Status/stock quantity only if stock tracking is approved (**Confirm**).
- Image handling:
  - Primary product image upload (JPEG/PNG/WebP; recommended max 2–5 MB; validated MIME type
    and dimensions) plus optional gallery images (**Confirm** whether multiple images are
    needed now).
  - Store under a controlled public storage disk (e.g. `storage/app/public/products`) with
    `php artisan storage:link`; sanitized/random filenames, never trust original names; old
    uploaded image removed safely on replace/delete if unused.
  - Keep existing SVG demo images working; show a clear preview and fallback state when no
    image is uploaded.
  - Alt text field recommended for accessibility.
- Delete: prefer archive/deactivate with explicit delete confirmation; handle products that
  appear in existing orders without breaking order history (order items keep snapshots).
- Storefront automatically reflects active products, categories, and uploaded images; existing
  catalog filters/search/sort/pagination continue working.

### 3.6 Category management

- Replace free-text `products.category` with a `categories` table and `products.category_id`
  foreign key (nullable on delete: `restrict` or `nullOnDelete` — recommended `restrict` while
  products exist; archive instead of delete).
- Fields: name, unique slug, optional description, optional image, `is_active`, `sort_order`,
  timestamps.
- Initial migration seeds the existing category strings (`Bundles`, `Cleansers`, `Hair Care`,
  `Kits`, `Moisturizers`, `Serums`, `Sunblocks`, `Toners`) and links current products so no
  demo data is lost.
- Admin list shows product count, active state, sort order; create/edit/reorder/archive.
- Storefront filters and category tiles query active categories; preserve existing catalog
  URLs such as `/products?category=Bundles` (backward-compatible mapping by name/slug).
- **Confirm** whether categories need images/banners and per-category page descriptions.

### 3.7 Diagnosis / analysis ("artery type" request)

- The phrase in the request appears to refer to skin-type analysis/diagnosis (possibly also
  hair type). **This must be confirmed before building** because the storefront sells both skin
  and hair products and the request wording is ambiguous.
- Recommended safe interpretation: a **cosmetic skin/hair concern quiz** (not medical
  diagnosis) that asks a short set of questions, stores the answers anonymously or against an
  order/customer only if consented, shows a result with recommended active products, and lets
  admin:
  - manage questions/options and which products are recommended per result;
  - view submission list/details and result counts (e.g. how many visitors selected dry skin).
- Medical/health claims are out of scope; wording should say "guided product recommendation",
  not diagnosis or treatment.
- **Confirm:** skin type, hair type, or both; whether admin must edit questions or only view
  results; whether results should be tied to a customer/order or stay anonymous.

### 3.8 Customers and order tracking

- If guest checkout is used, create a customer record from the checkout contact details and
  link each order to it (or derive customers by phone/email). If customer accounts are
  approved, link users to orders.
- Admin customer list: name, phone/email, orders count, total spent, last order date.
- Customer detail: contact details, delivery addresses used, and complete order history with
  links to each order.
- Privacy: collect only what is needed to fulfil orders; no browsing/behaviour tracking, no
  sensitive data, no card data ever stored. Personal data access stays behind admin auth.
- **Confirm:** guest checkout only, or storefront customer registration/login as well?

---

## 4. Proposed data model (draft, not migrated)

| Table | Key fields | Notes |
| --- | --- | --- |
| `users` (existing) | add `role` enum/string default `customer` (or `is_admin`), keep name/email/password | Admin auth reuses Laravel auth; first admin via command/seeder. |
| `categories` | `id`, `name`, `slug` unique, `description` nullable, `image_path` nullable, `is_active`, `sort_order`, timestamps | New module. |
| `products` (existing) | add `category_id` FK, optional `stock_quantity`, `alt_text`; keep existing fields | Existing `category` string migrated to FK then retired or kept as fallback during transition. |
| `product_images` (if gallery approved) | `id`, `product_id`, `path`, `alt_text`, `sort_order`, `is_primary`, timestamps | Primary image can alternatively stay `products.image_path`. |
| `customers` (if guests) | `id`, `name`, `phone` unique, `email` nullable, timestamps | Or use `users` if accounts approved. |
| `orders` | `id`, `order_number` unique, `customer_id` nullable, snapshot customer name/phone/email/address/city, `subtotal`, `delivery_fee`, `total`, `payment_method`, `payment_status`, `order_status`, `delivery_status`, `courier_name`, `tracking_number`, `dispatched_at`, `delivered_at`, `notes`, timestamps | Monetary values integer PKR; statuses indexed for dashboards. |
| `order_items` | `id`, `order_id`, `product_id` nullable, `product_name`, `product_slug`, `unit_price`, `quantity`, `line_total` | Snapshot fields protect history when products change. |
| `order_status_histories` | `id`, `order_id`, `user_id` nullable, `type` (order/delivery/payment), `from`, `to`, `note`, timestamps | Timeline/audit of changes. |
| `quiz_questions` / `quiz_options` (if approved) | question text, type, order, active; option label, value, sort, recommended product/category mapping | Flexible quiz builder; keep simple for launch. |
| `quiz_submissions` / `quiz_answers` (if approved) | optional customer/order link, result summary, answers, timestamps | Privacy-reviewed. |
| `settings` (optional) | key/value store for timezone, delivery fee, store contact | Could instead use `config` constants if few settings; avoid overbuilding. |

**Indexes suggested:** `orders.order_number`, `orders.created_at`, `orders.order_status`,
`orders.delivery_status`, `orders.delivered_at`, `orders.customer_id`, `products.category_id`,
`products.is_active`, `categories.slug`.

**Transactions:** checkout order creation and cart clearing must run in one DB transaction;
line totals are computed server-side from current database prices, never from client input.

---

## 5. Admin panel UX, design, and accessibility

Keep the existing Secret Herbals visual identity, but adapt it for an operations tool:

- **Layout:** persistent left sidebar (Dashboard, Orders, Deliveries, Products, Categories,
  Customers, Diagnosis, Settings) with a compact top bar (page title, admin name, logout).
  Collapsible drawer navigation on mobile/tablet. Main content in readable cards/tables.
- **Palette/type:** forest `#2D442D` navigation, warm cream `#FAF4EC` background, white/cream
  surfaces, terracotta `#B4683C` primary actions and alerts, Montserrat typography. Body text
  at least 15–16px, table text at least 14px, high-contrast labels; no tiny muted copy.
- **Accessibility (WCAG 2.2 AA target):**
  - Semantic landmarks, one `h1` per page, logical heading order.
  - Labels for every field, inline validation errors linked with `aria-describedby`, error
    summary on long forms, focus moved to first invalid field on failure.
  - Visible focus styles, keyboard-operable menus/dialogs/table actions, skip link.
  - Status changes announced via `aria-live` flash messages; success/error toasts or banners
    remain readable and dismissible.
  - Minimum 44px touch targets on primary actions; table rows usable on mobile via horizontal
    scroll or prioritized columns/card layout — no horizontal page overflow.
  - Statuses never conveyed by color alone: use text labels and badges.
  - Charts (if added) must have numeric table/accessible summaries; do not rely on color-only
    encoding.
- **States:** empty states ("No orders yet"), loading/pagination states, record not found,
  validation errors preserving input, permission denied, server error; confirmation dialogs
  for destructive actions (delete/archive/cancel) with clear consequence text.
- **Tables:** search, filter, reset filters, active filter chips, sortable where useful,
  pagination, and URL-persisted filter state so refresh/back keeps context.
- **Consistency:** shared Blade components for layout, page header, form fields, buttons,
  badges, table wrapper, empty state, confirmation modal, and pagination.

---

## 6. Security and data integrity checklist

- Admin auth + role guard on every admin route; no reliance on frontend hiding.
- CSRF on all forms, method spoofing via `@method`, POST-only mutations.
- Form Request validation for every create/update/status action; allowlisted status transitions.
- Upload validation: MIME + extension + size + image decode check, randomized filenames, files
  stored outside executable paths, no SVG uploads from untrusted users (or sanitized if used).
- Eloquent/query builder parameter binding; Blade output escaping; no raw user HTML.
- Order totals recalculated server-side; integer PKR arithmetic; never trust posted prices.
- Route model binding with scoped checks; policies for destructive actions.
- Login throttling; password hashing; session regeneration; secure cookies in production.
- Product delete/archive preserves historical order items via snapshots.
- Order/customer personal data accessible only to authenticated admins.
- Log admin mutations (status changes, product changes) with actor + timestamp; avoid logging
  secrets or full personal data.

---

## 7. Implementation phases and parallel sub-agent plan

Work splits cleanly only after schema/contracts are agreed. I (the main agent) will own the
shared schema, routes, layout shell, and final integration review; sub-agents can own isolated
modules once the contracts are frozen.

| Phase | Work | Can run in parallel | Deliverable / gate |
| --- | --- | --- | --- |
| 0 | Resolve open decisions in section 9; record final requirements/decisions | No | Approved scope |
| 1 | Foundations: migrations, models, factories, enums/status rules, admin auth/roles, admin layout shell + Blade components, timezone/settings | No (shared) | Migrations + login + shell tests pass |
| 2A | Catalog admin: categories CRUD + products CRUD with image upload; storefront integration for categories/uploaded images/category migration | Can parallelize with 2B after schema frozen | Admin catalog tests + storefront regression tests |
| 2B | Commerce backend: checkout/order placement, customers, order snapshots, status transitions, order confirmation | Can parallelize with 2A after schema frozen | Feature tests for order flow + forbidden transitions |
| 3A | Admin orders + delivery management views/actions | Can parallelize with 3B after Phase 2B merged | Order/delivery feature + browser checks |
| 3B | Admin dashboard/sales analytics (today, period filters, top products) | Can parallelize with 3A | Metric correctness tests with fixed dates/timezone |
| 4 | Diagnosis/quiz module (only if confirmed) | Parallelizable after Phase 1 | Quiz admin/storefront tests |
| 5 | Integration review: permissions, security, accessibility, responsive browser checks at 1440/1024/768/390, edge cases, docs/handoff update | No | All checks pass + diff review |

**Review/approval flow:** each sub-agent works on a scoped branch/task or isolated module,
returns changes + checks; main agent inspects diff, runs `php artisan test`, `npm run build`,
migration/rollback check, and browser verification, fixes issues, and only then marks the task
done. Sub-agents must not edit shared files (routes, layout, schema) concurrently; shared
contracts are frozen before parallel work starts.

---

## 8. Verification plan (to run during implementation)

- **Automated tests:** feature tests for admin auth/authorization (guest and non-admin
  forbidden), category/product CRUD + validation + image upload, order checkout transaction and
  total calculation, order status transitions and invalid transitions, delivery filters and
  "today" queries with frozen timezone, dashboard metrics with seeded orders, customer order
  history, quiz submission if included, storefront regression.
- **Manual/browser checks:** login, create product with image, create category, place a test
  order from storefront, find order in admin, advance dispatch → delivered, verify today's
  sales/delivery counts match; keyboard navigation, focus order, form error behavior,
  responsive screenshots at 1440 / 1024 / 768 / 390 with no horizontal overflow; readable text
  sizes verified via computed styles.
- **Build/quality:** `npm run build`, `php artisan test`, `php artisan route:list` sanity,
  migration fresh/rollback check on a copy of local DB, workspace validator. Never claim live
  payment/courier integration unless actually implemented.

---

## 9. Decisions needed before coding

1. **Diagnosis meaning:** did "artery type" mean **skin type**, **hair type**, or both? Should
   it be a simple product-recommendation quiz, and should admin edit questions or only view
   submissions/results? (Recommended: skin + hair concern quiz, admin manages questions, results
   not medical claims.)
2. **Order/payment method:** Cash on Delivery only for now, or online payment gateway? (No
   gateway is currently configured; COD + manual payment status is the smallest real flow.)
3. **Customer accounts:** guest checkout only (recommended for speed), or storefront
   registration/login plus customer accounts?
4. **Delivery rules:** customer selects a delivery date or admin sets it? Flat delivery fee
   amount, free delivery threshold, and delivery areas? Which cities/areas are served?
5. **Stock/inventory:** should products track stock quantity and prevent overselling, or is
   availability simply active/inactive for now?
6. **Product images:** one primary uploaded image or multiple gallery images? Should uploaded
   images replace SVG demo illustrations per product?
7. **Admin roles:** single admin account or multiple staff roles (e.g. admin + order handler)?
   How should the first admin account be created?
8. **Order management extras:** should admin be able to cancel orders? Customer-facing order
   tracking page (`/track`)? Internal notes? (Recommended: cancel + internal notes; tracking
   page optional.)
9. **Business timezone/sales rule:** confirm `Asia/Karachi`; confirm whether cancelled orders
   are excluded from sales totals (recommended: excluded, shown separately).

Recommended defaults if the user has no preference: COD-only guest checkout with customer
records stored from order contact details; flat PKR delivery fee in settings (value supplied by
user); single admin role; one primary image upload + optional gallery; no stock tracking in
first pass unless requested; quiz scoped as skin/hair recommendation tool; timezone
`Asia/Karachi`.

---

## 10. Out of scope unless separately approved

- Payment gateway integration (Stripe/JazzCash/Easypaisa/bank APIs) and automated payment
  verification.
- Courier API integration, live GPS tracking, automated SMS/WhatsApp/email notifications.
- Accounting, tax invoices, refunds, returns workflow beyond status flags.
- Multi-vendor/multi-warehouse inventory, coupons, loyalty programs, subscriptions.
- Customer behavioural analytics or third-party tracking scripts.
- Newsletter/social integrations (currently demo states on the storefront).
- Production deployment/hosting configuration.

---

**Recorded decisions (user approved the study and answered on 2026-12-17; HERB-DEC-011):**
1. Cosmetic skin/hair recommendation quiz (not medical); admin manages questions/options and
   views submissions.
2. Cash on Delivery only; payment status marked manually in admin.
3. Both guest checkout and customer registration/login with order history.
4. Delivery fee configurable dynamically in admin settings; delivery dates set by admin; no
   customer-facing order tracking page.
5. Products active/inactive only; no stock quantity tracking.
6. Product images: one primary image plus optional gallery uploads.
7. Single admin account; no staff roles/permissions matrix; created via local artisan
   command.
8. Timezone `Asia/Karachi`; cancelled orders excluded from sales totals (still listed in
   order status breakdown).
9. Admin can cancel orders, record internal notes, and view status history; delivery views
   track today's deliveries and delivered/pending/failed states.

**Next step (historical):** implementation followed the approved plan. See `TASKS.md`
HERB-TASK-018 for completion evidence and remaining limitations (no live payment/courier
integration; demo catalog data still awaiting approved Herbal content).
