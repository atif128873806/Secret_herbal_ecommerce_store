# Herbal Store

Laravel storefront using the supplied Figma Home Page and ALL Products compositions.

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
php artisan admin:create admin@example.test 'choose-a-strong-password'
php artisan serve
```

Open the URL printed by `php artisan serve` (normally `http://127.0.0.1:8000`). The admin
panel is at `/admin` (single admin account created with `php artisan admin:create`; add
`--update` to update an existing user); there is no default committed password.

The 18 seeded products and quiz questions are labeled demo catalog content. Replace their
identities, images, descriptions, ratings, and prices with approved Herbal data before
launch. Checkout is Cash on Delivery only: guests can order, customers can register/login
and view their own order history, and payment/delivery statuses are updated manually in the
admin panel. No payment gateway or courier API is connected. Business timezone defaults to
`Asia/Karachi` (`APP_TIMEZONE`).

## Checks

```sh
php artisan test
npm run build
```
