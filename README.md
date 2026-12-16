# 🛒 TifawinSouk v2

A Laravel e-commerce / souk (marketplace) application built with Laravel 12, Blade, Tailwind CSS, Livewire, and a Filament admin panel. It models three roles — **Admin**, **Supplier**, and **Client** — around categories, products, carts, and orders.

A visitor can browse the public catalogue (category list, products by category with pagination, product detail, search by name); an administrator manages categories and products (CRUD, server-side validation, image upload) through the Filament panel and Blade admin pages. The schema also carries the v2 client extension — cart and orders with cash-on-delivery checkout — built on the carts/orders tables and client order pages already present in this iteration.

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

**1. Public catalogue**

- `/shop/categories` lists the categories, each linking to its products.
- `/` and `/products` list the catalogue with search (`?q=`) and category filter (`?category=`), simple pagination, price in DH, and stock state. The category list behind the filter is cached and invalidated whenever a category changes.
- `/products/{product}` shows the product detail.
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

- Filament panel at `/admin`: users/people, categories (title, slug, description), products (name, reference, description, price, stock, category, image upload to the `public` disk). Slug and reference are generated automatically when left empty; price and stock are validated (`>= 0`).
- Blade pages: category CRUD at `/categories` (admin-only, with success/error notifications), users at `/admin/users`, orders at `/admin/orders` (list + detail with client contact info).
- Categories and products use **soft deletes**: deleted records can be filtered and restored from the Filament panel.
- Seeders and factories populate roles, demo accounts, and a small demo catalogue (spices, oils & honey, crafts) so the catalogue is not empty.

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
| `categories` | `title`, unique `slug`, `description`, soft deletes |
| `products` | `name`, unique `reference`, `description`, `price`, `stock`, nullable `image_path`, `categorie_id` FK (spelling kept from the original schema), soft deletes |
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

Seeders create local development accounts (see `database/seeders/`); change or remove them outside local development.

## <div id="routes">🧭 Routes</div>

| Method & path | Who | Purpose |
|---|---|---|
| `GET /`, `GET /products`, `GET /products/{product}` | public | Catalogue, search/filter, product detail |
| `GET /shop/categories` | public | Category list |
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

The suite covers Breeze auth/profile plus the public catalogue (category list, search/filter, pagination), slug/reference generation, soft deletes and restore, category-list caching, cart stock limits, checkout (snapshot price, stock decrement, empty-cart and oversell guards), order cancellation restoring stock, owner-only order access, admin-only category management, and Client-role registration. Tests run on in-memory SQLite and do not need a Vite build (`withoutVite()`).

## <div id="known-gaps">⚠️ Known gaps</div>

- No online payment; checkout is cash on delivery and orders have no status workflow.
- Supplier role exists in the schema (`product_suppliers`) but has no UI or permissions of its own.
- Filament has both a "People" and a "Users" resource over the same `users` table (kept from the original project).
- Deleting a category soft-deletes it; its products stay in the catalogue without a visible category until it is restored.
- No REST API, no email notifications on order placement, no product reviews/ratings.
- Category/product names are not unique in the schema (seeders use `firstOrCreate`/`updateOrCreate` by name/title).

## <div id="author">👤 Author</div>

Sami Regragui — [Sami-Regragui-Work](https://github.com/Sami-Regragui-Work)

## <div id="license">📄 License</div>

MIT (see `composer.json`).
