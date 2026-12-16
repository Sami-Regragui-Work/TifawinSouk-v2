# 🛒 TifawinSouk v2

A Laravel e-commerce / souk (marketplace) application built with Laravel 12, Blade, Tailwind CSS, Livewire, and a Filament admin panel. It models three roles — **Admin**, **Supplier**, and **Client** — around categories, products, carts, and orders.

A visitor can browse and search the public storefront; a signed-in client can fill a cart and check out (cash on delivery — there is no payment gateway), list their orders with totals in dirhams (DH), view an order's lines, and cancel an order they own (stock is restored). Administrators manage users, categories, and products through the Filament panel and Blade admin pages, and can inspect every order.

> **Honest scope:** checkout creates an order with snapshotted prices and decrements stock; payment is cash on delivery only. There is **no online payment, no order-status workflow (pending/shipped/delivered), no supplier-facing UI, and no REST API**. See [Known gaps](#known-gaps).

---

## 📋 Table of Contents

- [Overview](#overview)
- [Key Features](#key-features)
- [Technologies Used](#technologies-used)
- [Architecture & Data Model](#architecture--data-model)
- [Getting Started](#getting-started)
- [Routes](#routes)
- [Testing](#testing)
- [Known gaps](#known-gaps)
- [Author](#author)
- [License](#license)

---

## <div id="overview">🎯 Overview</div>

TifawinSouk v2 is the second iteration of a souk/marketplace project. The domain is deliberately simple and relational: a **role** groups **users**, a **category** groups **products**, a client owns one **cart** and many **orders**, and both carts and orders are linked to products through pivot tables that carry quantities (and, for orders, the price at the time of purchase, so totals stay correct if a product price changes later).

Design diagrams (ERD, class diagram, use-case diagram) are kept in `assets/diagrammes/` (`ERD.png`, `class.png`, `use_case.png`).

## <div id="key-features">🛠 Key Features</div>

**1. Public storefront**

- `/` and `/products` list the catalogue with search (`?q=`) and category filter (`?category=`), pagination, price in DH, and stock state.
- `/products/{product}` shows the product detail with a quantity picker.
- Guests can browse; adding to the cart requires login.

**2. Cart & checkout (client)**

- One cart per client (unique `carts.client_id`), one row per product in the cart (unique pivot pair).
- Add / update quantity / remove, always validated against current stock.
- Checkout (`POST /client/orders`) runs in one transaction: it re-checks stock under row locks, snapshots `price_at_purchase`, decrements stock, and empties the cart. An empty cart or insufficient stock creates no order.
- My Orders list, order detail, and cancellation (restores stock). `OwnsOrder` middleware returns `403` for orders belonging to someone else.

**3. Authentication & roles (Laravel Breeze)**

- Register (name, email, phone, address, confirmed password), login/logout, password reset, email verification, profile. Self-registered users get the **Client** role and an empty cart.
- Roles seeded: `Admin`, `Supplier`, `Client`. The `admin` middleware guards the Blade admin pages; only admins can enter the Filament panel (`User::canAccessPanel`).

**4. Administration**

- Filament panel at `/admin`: users/people, categories, products (with image upload to the `public` disk).
- Blade pages: category CRUD at `/categories` (admin-only), users at `/admin/users`, orders at `/admin/orders` (list + detail with client contact info).
- A small demo catalogue (spices, oils & honey, crafts) is seeded so the storefront is not empty.

## <div id="technologies-used">🧰 Technologies Used</div>

- PHP 8.2+ (the locked dependencies currently resolve to packages requiring PHP 8.4), Laravel 12, Laravel Breeze
- Blade + Tailwind CSS 3 + Alpine.js, built with Vite
- Livewire 4, Filament 5, WireUI
- MySQL by default (`.env.example`); SQLite works for local development and is used by the test suite
- Pest 4 for tests

## <div id="architecture--data-model">🏗 Architecture & Data Model</div>

| Table | Notes |
|---|---|
| `roles` | Admin / Supplier / Client |
| `users` | `role_id` FK, plus `phone` and `address` (both required) |
| `categories` | `title`, `description` |
| `products` | `name`, `description`, `price`, `stock`, nullable `image_path`, `categorie_id` FK (spelling kept from the original schema) |
| `product_suppliers` | product ↔ supplier link (schema only, no UI yet) |
| `carts` | one per client (`client_id` unique) |
| `cart_products` | pivot with `quantity`, unique per (cart, product) |
| `orders` | `client_id` FK |
| `order_products` | pivot with `quantity` and `price_at_purchase` snapshot |

Key code: `Shop\ProductController` (storefront), `Client\CartController`, `Client\OrderController` (checkout/cancel), `Admin\OrderController`, `CategoryController`, `UserController`, middleware `AdminMiddleware` / `OwnsOrder`.

## <div id="getting-started">🚀 Getting Started</div>

```bash
composer install
cp .env.example .env        # then set DB_* for your database
php artisan key:generate
php artisan migrate --seed
php artisan storage:link    # for product images uploaded via Filament
npm install
npm run build               # or: npm run dev
php artisan serve
```

For a quick SQLite setup instead of MySQL: set `DB_CONNECTION=sqlite` in `.env` and `touch database/database.sqlite` before migrating.

Seeded development accounts (change or remove them outside local development):

| Role | Email | Password |
|---|---|---|
| Admin | `admin@admin.com` | `pass` |
| Client | `client@client.com` | `pass` |

## <div id="routes">🧭 Routes</div>

| Method & path | Who | Purpose |
|---|---|---|
| `GET /`, `GET /products`, `GET /products/{product}` | public | Storefront, search/filter, product detail |
| `GET /client/cart` | client | Cart |
| `POST/PATCH/DELETE /client/cart/{product}` | client | Add / update quantity / remove |
| `GET /client/orders`, `GET /client/orders/{order}` | owner | My orders, order detail |
| `POST /client/orders` | client | Checkout (cart → order, cash on delivery) |
| `DELETE /client/orders/{order}` | owner | Cancel order, restore stock |
| `GET /dashboard`, `/profile` | signed-in | Dashboard, profile |
| `GET /admin` | admin | Filament panel (users, categories, products) |
| `GET /admin/orders`, `GET /admin/orders/{order}` | admin | All orders |
| `/admin/users…` | admin | Blade user management |
| `/categories…` | admin | Blade category management |
| `/login`, `/register`, … | guest | Breeze auth (`routes/auth.php`) |

## <div id="testing">✅ Testing</div>

```bash
php artisan test
```

The suite (34 tests) covers Breeze auth/profile plus the storefront, cart stock limits, checkout (snapshot price, stock decrement, empty-cart and oversell guards), order cancellation restoring stock, owner-only order access, admin-only category management, and Client-role registration. Tests run on in-memory SQLite and do not need a Vite build (`withoutVite()`).

## <div id="known-gaps">⚠️ Known gaps</div>

- No online payment; checkout is cash on delivery and orders have no status workflow.
- Supplier role exists in the schema (`product_suppliers`) but has no UI or permissions of its own.
- Filament has both a "People" and a "Users" resource over the same `users` table (kept from the original project).
- No REST API, no email notifications on order placement, no product reviews/ratings.
- Category/product names are not unique in the schema (seeders use `firstOrCreate`/`updateOrCreate` by name/title).

## <div id="author">👤 Author</div>

Sami Regragui — [Sami-Regragui-Work](https://github.com/Sami-Regragui-Work)

## <div id="license">📄 License</div>

MIT (see `composer.json`).
