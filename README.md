# Herbal ecommerce store

Laravel storefront for Secret Herbals, kept inside a file-based AI workspace that holds the
project's requirements, decisions, and agent instructions.

## Layout

| Path | Purpose |
| --- | --- |
| `projects/herbal-store/` | The Laravel 13 application and its project docs |
| `projects/example-project/` | Template used by `tools/workspace.py new` |
| `AGENTS.md`, `CLAUDE.md`, `GEMINI.md` | Agent entry contract and pointers |
| `workspace/` | Workflow, routing, policies, schemas, and registries |
| `skills/` | Skill guides loaded by agents on demand |
| `tools/` | Workspace validator and project scaffolding CLI |

## Run the store

See [projects/herbal-store/README.md](projects/herbal-store/README.md) for setup. In short:

```sh
cd projects/herbal-store
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm run build && php artisan serve
```

Product data, prices, reviews, and campaign imagery are demo content until approved Herbal
data is supplied. The cart stops before checkout; no payment provider is connected.

## Validate the workspace

```sh
python3 -m pip install -r tools/requirements.txt
python3 tools/workspace.py validate
python3 -m unittest discover -s tools -p 'test_*.py'
```
