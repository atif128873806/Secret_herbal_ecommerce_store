# Herbal Store handoff

Current state only. History lives in git log and TASKS.md. Limit: 40 lines (see
workspace/MEMORY_MODEL.md).

- Goal: Laravel 13 Secret Herbals storefront + approved COD backend/admin panel
  (`HERB-012`, `HERB-DEC-011`) plus dashboard charts (`HERB-013`, `HERB-DEC-012`).
  Scope: COD only; guest + customer checkout/order history; dynamic delivery fee;
  admin-set delivery dates; active/inactive products; primary + gallery images; single
  admin; `Asia/Karachi`; cancelled excluded from sales; cosmetic quiz; internal notes +
  status history; no public tracking page.
- Storefront: home, catalog, product detail with gallery/category, session cart, COD
  checkout + success, customer auth + "My orders", quiz + recommendations, original SVG
  artwork, forest/terracotta/cream theme (`HERB-DEC-007`..`011`).
- Backend: migrations/models for categories, product_images, customers, orders/items/
  history, settings, quiz; `OrderService`, `CartService`, `EnsureAdmin`, `admin:create`;
  admin controllers/views/CSS/JS under `app/Http/Controllers/Admin` and `resources/`.
- Dashboard charts: `chart.js` ^4.6.3; `resources/js/admin-charts.js` lazily imported by
  `admin.js` only when `#dashboard-chart-data` exists. `DashboardController` emits JSON for
  daily/weekly/monthly net-sales+orders trend, order/delivery status counts, and top
  products. Dashboard shows 4 theme-styled canvases (aria-label summaries, count lists,
  collapsible trend data table, empty states, reduced-motion respect, load-failure notice).
- Local state: migrations applied; `ProductSeeder` (8 categories, 18 demo products) and
  `QuizSeeder` seeded; `public/storage` linked; local admin exists (credentials shared only
  in chat, not committed); server runs at `http://localhost:8000` via systemd user service
  `herbal-store-serve.service` (PHP `$HOME/.local/bin/php`; `/usr/bin/php` lacks sqlite).
- Design: forest sidebar, cream surfaces, readable text, scrollable tables, slide-in mobile
  drawer; charts use forest/terracotta palette, labeled axes, tooltips. Desktop topbar has a
  panel-left icon toggle that collapses the sidebar to an 84px icon rail (per-link icons with
  accessible hidden labels and `title` tooltips, section dividers, crest mark, sign-out icon),
  remembers the choice in localStorage, and hides on ≤1024px where the mobile drawer stays
  unchanged. Demo products stay labeled; no fabricated analytics.
- Last verified 2026-12-17: `php artisan test` passes (5 files, 34 tests, 407 assertions);
  `npm run build` passes (`admin-charts` chunk ~198 kB / 68.6 kB gzip); headless Chrome
  verified dashboard charts and sidebar icon-rail toggle/persistence/nav clicks/brand swap and
  mobile drawer with no console errors/overflow at 1440/1024/768/390; workspace validator passes.
- Toolchain: PHP 8.5.8, Composer 2.11.4, Node 26.15.0; `PATH=$HOME/.local/bin:$PATH`.
  Validator: `/tmp/opencode/venv/bin/python tools/workspace.py validate` from the workspace root.
- Known gaps: approved Herbal catalog data/photography not supplied (`HERB-TASK-004`);
  artwork is demo illustration; no live payment, courier, SMS/email, newsletter/social, or
  production deploy; user plans to report other bugs.
- Next action: fix user-reported bugs as they arrive, or supply approved Herbal catalog
  data/images, then replace seeded demo data and run regression checks. All worktree
  changes are currently uncommitted.
