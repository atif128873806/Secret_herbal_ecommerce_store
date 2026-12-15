# Decisions

| ID | Status | Decision | Rationale / source |
| --- | --- | --- | --- |
| HERB-DEC-001 | approved | Create a separate Laravel 13/PHP app under `projects/herbal-store`; preserve the workspace files. | User clarified this is a new project and selected Laravel/PHP, 2026-10-18. |
| HERB-DEC-002 | approved | Replace visible Jenpharm branding with Herbal and use the supplied Figma visual design. | User clarification and request, 2026-10-18. |
| HERB-DEC-003 | approved | Seed clearly labeled demo products and stop at a functional session cart; no payment integration. | User answers, 2026-10-18. |
| HERB-DEC-004 | approved | Use Blade/CSS/vanilla JS and SQLite locally. | Proportional implementation choice for the explicitly selected Laravel stack; reversible. |
| HERB-DEC-005 | approved | Use the user-supplied “Secret Herbals by Shazia Saeed” logo and the approved botanical-heritage palette: forest, antique gold, sage, charcoal, and warm ivory. Use a deep-forest header with warm-ivory/gold controls and transparent logo artwork; retain the warm-ivory nav. | User supplied the brand lockup, accepted the palette, asked to replace the black header, and requested removal of the logo's black background, 2026-10-20. The original upload is preserved; the site uses a transparent PNG derivative. |
| HERB-DEC-006 | approved | Install ECC 2.2.3 and Impeccable 4.3.1 as project-local OpenCode tooling under `.opencode/`; use ECC's OpenCode 2.x plugin instead of its OpenCode 1.x npm plugin, and keep project/workspace rules authoritative over ECC's generic instructions. | User selected the full ECC OpenCode plugin. Compatibility testing showed `ecc-universal@2.2.3` fails on OpenCode 2.2.6 with a missing legacy `@opencode-ai/plugin` package; the migrated V2 plugin loads. Impeccable's CLI does not support OpenCode, so its skill is copied manually. |
