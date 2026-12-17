# Herbal Store

## Outcome

Build a new Herbal branded, responsive online storefront and its supporting admin panel in
Laravel/PHP, using the original botanical theme and original SVG illustration system.

## Actors and workflows

- Shopper: browse the home page and catalog, search and filter products, inspect a product
  with its gallery, use the skin/hair recommendation quiz, add items to a session cart,
  check out with Cash on Delivery as a guest or register/login, and view their own order
  history under "My orders".
- Store operator (single admin account): sign in at `/admin`; view today's sales, orders,
  and delivery overview plus period sales analysis; manage orders (confirm, pack, dispatch,
  deliver, fail/retry delivery, mark paid/unpaid, cancel, delivery details, internal notes,
  history); track today's deliveries and pending/delivered/failed orders; CRUD products
  (primary + gallery image uploads, descriptions, pricing, category, active/inactive) and
  categories; view customer records and their order history; manage quiz questions/options
  and review submissions; configure the delivery fee and delivery settings.

## Stack

Laravel 13, PHP 8.5, Blade, CSS and small vanilla JavaScript interactions; SQLite locally;
Vite for production assets; `Asia/Karachi` business timezone. Checkout is Cash on Delivery
only; no live payment gateway or courier API is connected.

## Scope boundary

Storefront demo products remain clearly labeled demo content until approved Herbal catalog
data and photography are supplied; artwork is original SVG illustration. Approved backend/
admin scope is recorded in `REQUIREMENTS.md` (HERB-012), `DECISIONS.md` (HERB-DEC-011), and
`ADMIN_PANEL_STUDY.md`. Public order tracking, stock quantities, online payments, courier
integrations, and deployment are out of scope unless separately approved.
