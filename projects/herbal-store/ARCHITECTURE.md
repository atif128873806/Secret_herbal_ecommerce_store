# Application architecture

- Laravel 13 MVC application with Blade views and Vite compiled CSS/JavaScript.
- `Product` is the catalog model. Search, filtering, sorting, and pagination run on the
  server through Eloquent queries. SQLite is the local database default.
- `CartController` stores only product IDs and integer quantities in the Laravel session.
  The cart view resolves active products and computes its subtotal using integer PKR values.
- Cart validation caps quantity and rejects inactive/missing products. There is no checkout,
  payment, stock reservation, or order persistence in this phase.
- Seeded product records are demos. Replace the seeder with approved Herbal product data
  before production. No third-party store platform or payment service is connected.
- Product images live under `public/images`; Figma URLs are never used at runtime.

## Development tooling

- `.opencode/` is project-local OpenCode configuration, not application code. It contains ECC
  skills, commands, subagents, instructions, and the ECC V2 plugin plus the Impeccable skill.
- OpenCode discovers `.opencode/skills`, `.opencode/commands`, and `.opencode/plugins`
  automatically; `.opencode/opencode.jsonc` registers only instructions and agent mappings.
- The ECC tools require `zod`, declared in `.opencode/package.json` and installed into
  `.opencode/node_modules` (git-ignored) with `npm install --prefix .opencode`.
- This tooling does not affect Laravel runtime behavior or the deployed application. Keep
  project and workspace rules authoritative over ECC's generic engineering guidance.
