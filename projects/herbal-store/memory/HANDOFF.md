# Herbal Store handoff

Current state only. History lives in git log and TASKS.md. Limit: 40 lines (see
workspace/MEMORY_MODEL.md).

- Goal: Laravel 13 Secret Herbals storefront from the Figma Home and ALL Products frames.
  Phase one stops at a session cart; no checkout or payment (HERB-004).
- State: implemented and browser-reviewed (home, catalog, product detail, cart, brand
  palette, transparent logo). Workspace cleaned and committed 2026-12-16.
- Demo content: products, prices, reviews, results, press logos, and campaign art are Figma
  samples, labeled in the UI. Do not present them as verified Herbal facts.
- Image paths are partly built at runtime (seeder `image_path`, slug-based innovation
  images, numbered review/video files). Check templates before deleting any image.
- Last verified: `php artisan test` (5 tests, 45 assertions), `npm run build`, and
  `composer validate` passed before 2026-12-16. NOT re-run since the cleanup (no PHP/Node
  on the new machine's editor sandbox). `python3 tools/workspace.py validate` passes.
- Known gaps: no mobile Figma frame (phone layouts are adaptations); no product-detail
  Figma frame; Vite warns about two runtime-resolved background-image URLs.
- Tooling: `.opencode/` (ECC/Impeccable) was never committed and is absent (HERB-DEC-006
  inactive). Montserrat lint exception is in `.impeccable/config.json`.
- Blockers: approved Herbal product data, prices, and photography (HERB-TASK-004).
- Next action: install PHP/Composer/Node, run `php artisan test` and `npm run build`, then
  wait for approved catalog data.
