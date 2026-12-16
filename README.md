# 🛒 TifawinSouk v2

A Laravel e-commerce / souk (marketplace) application in progress, built with Laravel 12, Blade, Tailwind CSS, Livewire, and a Filament admin panel. It models three roles — **Admin**, **Supplier**, and **Client** — around categories, products, carts, and orders: administrators manage users, categories, and products, while a client can turn the contents of their cart into an order, list their orders with totals in dirhams (DH), and cancel an order they own.

> **Honest scope:** this is a work in progress, not a finished shop. There is currently **no public storefront / product catalogue page, no cart UI or cart routes, no checkout or payment flow, and no REST API** in the code. Product management exists through the Filament panel, category management through Blade pages, and order placement is implemented in the client order controller (cart → order) even though no view currently posts to it. Known gaps are listed under [Troubleshooting](#troubleshooting) and noted where they occur below.

---

## 📋 Table of Contents

-   [Overview](#overview)
-   [Key Features](#key-features)
-   [Technologies Used](#technologies-used)
-   [Architecture & Data Model](#architecture--data-model)
-   [Project Structure](#project-structure)
-   [Getting Started](#getting-started)
-   [Routes](#routes)
-   [Verification](#verification)
-   [Testing](#testing)
-   [Troubleshooting](#troubleshooting)
-   [Author](#author)
-   [License](#license)

---

## <div id="overview">🎯 Overview</div>

TifawinSouk v2 is the second iteration of a souk/marketplace project. The domain is deliberately simple and relational: a **role** groups **users**, a **category** groups **products**, a client owns one **cart** and many **orders**, and both carts and orders are linked to products through pivot tables that carry quantities (and, for orders, the price at the time of purchase, so totals stay correct if a product price changes later).

**Main objectives:**

-   Separate the three actors of a souk — Admin, Supplier, Client — with a `roles` table and role-checking middleware.
-   Give administrators two management surfaces: a Filament panel at `/admin` (users/people, categories, products) and Blade pages for categories and users.
-   Let a client convert their cart into an order in a single database transaction that snapshots prices, decrements stock, and empties the cart.
-   Protect each client's orders so only the owner can view or cancel them (`OwnsOrder` middleware).
-   Keep authentication standard and complete via Laravel Breeze (register, login, password reset, email verification, profile).

Design diagrams (ERD, class diagram, use-case diagram) are kept in `assets/diagrammes/` (`ERD.png`, `class.png`, `use_case.png`).

---

## <div id="key-features">🛠 Key Features</div>

**1. Authentication & Profile (Laravel Breeze)**

-   Registration with `name`, `email`, `phone`, `address`, and confirmed password (`RegisteredUserController`); new self-registered users are created with `role_id = 2`.
-   Login / logout, forgot-password and reset-password flows, email verification (signed, throttled links), and password confirmation (`routes/auth.php`).
-   Profile page to update name/email (changing the email resets `email_verified_at`), change password, and delete the account after password confirmation (`ProfileController`).
-   Authenticated, verified dashboard at `/dashboard`.

**2. Roles & Access Control**

-   `roles` table seeded with `Admin` (id 1), `Supplier` (id 2), and `Client` (id 3) by `RoleSeeder`.
-   `admin` middleware alias (`AdminMiddleware`): only users whose role name is `Admin` pass; everyone else gets `403`. It guards the Blade admin routes (`/admin/orders`, `/admin/users`).
-   `owns.order` middleware alias (`OwnsOrder`): aborts with `403` ("This is not your order!") when the order in the URL does not belong to the signed-in client.
-   Seeded development accounts for an admin and a client (`UsersTableSeeder`, idempotent `updateOrCreate`) — see [Getting Started](#getting-started).

**3. Filament Admin Panel (`/admin`)**

-   Filament panel (`AdminPanelProvider`, id `admin`, path `admin`, amber primary color, own login page) with the default dashboard, account widget, and Filament info widget, plus a custom `AdminDashboard` widget that loads all users.
-   **Categories resource** (`Category` model): form with required `title` and `description`; table with `id`, `title`, `description`; list/create/edit pages.
-   **Products resource** (`Product` model): form with name, description, numeric price, numeric stock, a category select populated from the `categories` table, and a required image upload; table with `id`, `name`, `stock`; list/create/edit pages.
-   **People / Users resources** (`User` model): form with name, email, password, phone, role select (Admin/Supplier/Client), and address; tables listing users; list/create/edit (and view for Users) pages.
-   Note: the panel shares the `/admin` prefix with the Blade admin routes below, and the product form uploads to a field named `image` while the model/database column is `image_path` — see [Troubleshooting](#troubleshooting).

**4. Category Management (Blade)**

-   List, create, edit, and delete categories through `CategoryController` and the `admin/categories/*` Blade views, with validation (`title` required, max 255; `description` nullable).
-   As currently routed, these category routes are **not** behind the `auth`/`admin` middleware — see [Routes](#routes).

**5. User Management (Blade, Admin Only)**

-   Admin-only user list (rendered through the dashboard view), create form, and detail/edit pages (`UserController`, `admin/users/*` views). Creating a user maps the submitted role name to `role_id` 1/2/3 and hashes the password.
-   The `update` and `destroy` actions of `UserController` are currently empty stubs, and `store` redirects to a route name (`admin.index`) that is not defined — see [Troubleshooting](#troubleshooting).

**6. Client Orders**

-   `GET /client/orders`: the signed-in client's own orders, newest first, paginated by 10, with date, total in DH (`Order::total()` sums `quantity × price_at_purchase` over the pivot), and a details link (`client/orders/index.blade.php`).
-   `POST /client/orders`: places an order from the client's cart inside a DB transaction — creates the order, attaches each cart product with its quantity and current price as `price_at_purchase`, decrements each product's `stock`, then detaches all products from the cart. `StoreOrderRequest` authorizes signed-in users and validates each quantity as an integer between 1 and the product's available stock.
-   `GET /client/orders/{order}` and `DELETE /client/orders/{order}` (owner-only via `owns.order`): show one order, or cancel it by detaching its products and deleting it. The show view (`client/orders/show.blade.php`) is currently only a placeholder, and cancelling does not restore stock.
-   There is no cart page or "add to cart" route yet, so the cart must be populated outside the UI (e.g. Tinker) before an order can be placed.

**7. Admin Orders (Controller Only)**

-   `Admin\OrderController` lists all orders with their client and products (newest first, paginated by 15) and shows a single order, behind `auth` + `admin` middleware.
-   The Blade views it returns (`admin.orders.index`, `admin.orders.show`) do not exist yet, so these pages currently error — see [Troubleshooting](#troubleshooting).

**8. Data Model Extras**

-   `supplier_products` pivot table linking supplier users to products (migration only — no Eloquent model or relation uses it yet).
-   Database-backed sessions, cache, and queue (per `.env.example`), with the corresponding `sessions`, `cache`, and `jobs` tables created by migrations.

---

## <div id="technologies-used">💻 Technologies Used</div>

Exact version constraints as declared in `composer.json` and `package.json`:

**Backend (Composer)**

-   **PHP**: `^8.2`
-   **Laravel Framework**: `^12.0`
-   **Laravel Breeze**: `^2.3` (authentication scaffolding)
-   **Filament**: `^5.0` (admin panel)
-   **Livewire**: `^4.0` (loaded in the app layout via `@livewireStyles` / `@livewireScripts`)
-   **WireUI**: `^2.5` (installed and configured in `config/wireui.php`; Tailwind scans its Blade views)
-   **Laravel Tinker**: `^2.10.1`
-   **MySQL**: default connection in `.env.example` (`DB_CONNECTION=mysql`, database `tifawinsouk_v2`); SQLite is also configured in `config/database.php` and is used in-memory for tests

**Frontend (npm)**

-   **Vite**: `^7.0.7` with **laravel-vite-plugin** `^2.0.0` (inputs: `resources/css/app.css`, `resources/js/app.js`)
-   **Tailwind CSS**: `^3.1.0` with **@tailwindcss/forms** `^0.5.2`, **@tailwindcss/vite** `^4.0.0`, **PostCSS** `^8.4.31`, **Autoprefixer** `^10.4.2`
-   **Alpine.js**: `^3.15.8`
-   **Axios**: `^1.11.0`
-   **Concurrently**: `^9.0.1` (used by the `composer dev` script)

**Development & Testing (Composer `require-dev`)**

-   **Pest**: `^4.3` with **pest-plugin-laravel** `^4.0`
-   **Laravel Pint**: `^1.24` (code style)
-   **Laravel Pail**: `^1.2.2` (log tailing, used by `composer dev`)
-   **Laravel Sail**: `^1.41`
-   **barryvdh/laravel-ide-helper**: `^3.6` (the generated `_ide_helper.php` is committed)
-   **Faker**: `^1.23`, **Mockery**: `^1.6`, **Collision**: `^8.6`

---

## <div id="architecture--data-model">🏗 Architecture & Data Model</div>

**Layers (standard Laravel MVC + Filament):**

-   **Routing** — `routes/web.php` (welcome, dashboard, profile, categories, client orders, admin orders/users) and `routes/auth.php` (Breeze auth), wired in `bootstrap/app.php` together with the `admin` and `owns.order` middleware aliases and the `/up` health endpoint. There is no `routes/api.php`.
-   **Controllers** — `app/Http/Controllers/` (`CategoryController`, `UserController`, `ProfileController`, `Auth/*` from Breeze), split by actor for orders: `Client\OrderController` and `Admin\OrderController`. `AdminController` exists but is not routed.
-   **Form requests** — `StoreOrderRequest` (stock-aware quantity validation), `ProfileUpdateRequest`, `Auth\LoginRequest`.
-   **Middleware** — `AdminMiddleware` (role name must be `Admin`), `OwnsOrder` (order ownership).
-   **Models** — Eloquent models in `app/Models/` (below); no service/repository layer.
-   **Views** — Blade templates in `resources/views/` (Breeze layouts/components, `admin/categories`, `admin/users`, `client/orders`), plus published Filament panel views under `resources/views/vendor/filament-panels/`.
-   **Admin panel** — Filament resources, pages, schemas, tables, and widgets in `app/Filament/`, registered by `app/Providers/Filament/AdminPanelProvider.php` (listed in `bootstrap/providers.php`).
-   **Database** — migrations, seeders, and one factory in `database/`; a helper `sql/database.sql` containing only `CREATE DATABASE IF NOT EXISTS tifawinsouk_v2;`.

**Models, tables, and relations:**

| Model | Table | Key columns (migration) | Relations in code |
| --- | --- | --- | --- |
| `Role` | `roles` | `name` | `users()` hasMany `User` |
| `User` | `users` | `name`, unique `email`, `email_verified_at`, `password`, `phone`, `role_id` FK → `roles` (cascade delete), `address`, `remember_token` | `role()` belongsTo `Role`; `cart()` hasOne `Cart`; `orders()` hasMany `Order` via `client_id` |
| `Category` | `categories` | `title`, nullable `description` | `products()` hasMany `Product` |
| `Product` | `products` | `name`, `description`, `price` decimal(8,2), `stock`, `image_path`, `categorie_id` FK → `categories` (cascade delete) | `categorie()` belongsTo `Category`; `orderProducts()` belongsToMany `Order` via `order_products`; `cartProducts()` belongsToMany `Cart` via `cart_products` |
| `Cart` | `carts` | `client_id` FK → `users` (cascade delete) | `user()` belongsTo `User`; `products()` belongsToMany `Product` via `cart_products` with pivot `quantity` |
| `Order` | `orders` | `client_id` FK → `users` (restrict delete) | `client()` belongsTo `User` via `client_id`; `products()` belongsToMany `Product` via `order_products` with pivot `quantity`, `price_at_purchase`; `total()` helper |

**Pivot / supporting tables:**

-   `cart_products` — `cart_id`, `product_id` (both cascade delete), unsigned `quantity` (default 1), timestamps.
-   `order_products` — `order_id` (cascade delete), `product_id` (restrict delete), unsigned `quantity` (default 1), `price_at_purchase` decimal, `created_at` only.
-   `supplier_products` — `supplier_id` FK → `users`, `product_id` FK → `products` (both cascade delete); no model/relation yet. (Its migration's `down()` drops `product_suppliers`, a different name.)
-   `password_reset_tokens`, `sessions`, `cache`, `jobs` — Laravel infrastructure tables.

**Notes on naming:** the category foreign key is spelled `categorie_id` (French) on `products`, and `Product::categorie()` relies on Laravel's convention for that name. `Cart::user()` and `User::cart()` use the default `user_id` foreign key while the `carts` table actually has `client_id`, so those two relations do not match the schema as written — the order flow uses `$user->cart()` and will need that key aligned (e.g. `hasOne(Cart::class, 'client_id')`) to work against the migrated table.

---

## <div id="project-structure">📁 Project Structure</div>

```
📦 TifawinSouk-v2
├── app/
│   ├── Filament/
│   │   ├── Resources/            # Categories, People, Products, Users (+ legacy UserResource)
│   │   └── Widgets/AdminDashboard.php
│   ├── Http/
│   │   ├── Controllers/          # Category, User, Profile, AdminController, Auth/* (Breeze)
│   │   │   ├── Admin/OrderController.php
│   │   │   └── Client/OrderController.php
│   │   ├── Middleware/           # AdminMiddleware, OwnsOrder
│   │   └── Requests/             # StoreOrderRequest, ProfileUpdateRequest, Auth/LoginRequest
│   ├── Models/                   # Cart, Category, Order, Product, Role, User
│   ├── Providers/Filament/AdminPanelProvider.php
│   └── View/Components/          # AppLayout, GuestLayout
├── assets/diagrammes/            # ERD.png, class.png, use_case.png
├── bootstrap/                    # app.php (routing + middleware aliases), providers.php
├── config/                       # Laravel config + wireui.php
├── database/
│   ├── factories/UserFactory.php
│   ├── migrations/               # roles, users, categories, products, supplier_products,
│   │                             # carts, cart_products, orders, order_products, cache, jobs
│   └── seeders/                  # DatabaseSeeder, RoleSeeder, UsersTableSeeder
├── public/                       # index.php, published Filament css/js/fonts
├── resources/
│   ├── css/app.css               # Tailwind directives
│   ├── js/                       # app.js (Alpine), bootstrap.js (Axios)
│   └── views/                    # auth, profile, dashboard, welcome, admin/*, client/orders/*
├── routes/                       # web.php, auth.php, console.php (no api.php)
├── sql/database.sql              # CREATE DATABASE tifawinsouk_v2
├── storage/                      # app, framework, logs
├── tests/                        # Pest: Feature (Auth, Profile, Example), Unit (Example)
├── .env.example
├── composer.json / composer.lock
├── package.json / package-lock.json
├── phpunit.xml
├── tailwind.config.js
└── vite.config.js
```

---

## <div id="getting-started">🚀 Getting Started</div>

These steps take a fresh clone to a running app using only this README.

### Prerequisites

-   **PHP `^8.2`** (as required by `composer.json`) with the extensions Laravel 12 needs, including `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, and `curl`. Check with `php -v` and `php -m`.
-   **Composer 2** — check with `composer --version`.
-   **MySQL** (or MariaDB) server running locally, with a user allowed to create/use a database. `.env.example` defaults to host `127.0.0.1`, port `3306`, database `tifawinsouk_v2`, username `root`.
-   **Node.js + npm** for the Vite/Tailwind build. `package.json` does not pin an `engines` version; Vite 7 requires Node `20.19+` or `22.12+`, so use a current Node LTS. Check with `node -v` and `npm -v`.
-   **Git**.

### 1. Clone and install PHP dependencies

```bash
git clone https://github.com/Sami-Regragui-Work/TifawinSouk-v2.git
cd TifawinSouk-v2
composer install
```

`composer install` also runs `php artisan filament:upgrade` via the `post-autoload-dump` script, which publishes/refreshes the Filament assets under `public/`.

### 2. Create your `.env` file

```bash
cp .env.example .env
```

(On Windows PowerShell: `Copy-Item .env.example .env`.)

Then edit `.env` and set at least the following. Use your own local values — never commit real credentials:

```dotenv
APP_NAME=TifawinSouk
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tifawinsouk_v2
DB_USERNAME=your_mysql_username
DB_PASSWORD=your_mysql_password
```

The rest of `.env.example` can stay as-is for local development: sessions, cache, and queue use the `database` driver (their tables are created by the migrations), mail uses the `log` driver, and the filesystem disk is `local`.

### 3. Generate the application key

```bash
php artisan key:generate
```

This fills `APP_KEY` in your `.env`. Do not share or commit that key.

### 4. Create the database

Create the empty database named in `DB_DATABASE` before migrating, for example with the MySQL client:

```sql
CREATE DATABASE IF NOT EXISTS tifawinsouk_v2;
```

The same statement is kept in `sql/database.sql` if you prefer importing that file. No tables need to be created by hand — migrations do that.

### 5. Run migrations and seeders

```bash
php artisan migrate --seed
```

This creates all tables and runs `DatabaseSeeder`, which calls `RoleSeeder` (Admin / Supplier / Client) and `UsersTableSeeder` (one seeded admin account and one seeded client account; the exact emails and the development password are defined in `database/seeders/UsersTableSeeder.php` — read them there, log in, and change the password immediately; never use these seeded credentials outside local development).

Seeding the roles is not optional for a usable app: `users.role_id` is a required foreign key, and registration hardcodes `role_id = 2`, so the `roles` rows must exist before anyone registers.

To start over from an empty database at any time:

```bash
php artisan migrate:fresh --seed
```

### 6. Link public storage

```bash
php artisan storage:link
```

This creates the `public/storage` symlink so uploaded files (e.g. product images from the Filament panel) are web-accessible.

### 7. Install and build frontend assets

```bash
npm install
npm run build
```

For active frontend development instead, run `npm run dev` in a second terminal (Vite dev server with hot reload) and leave it running while you work.

### 8. Run the application

```bash
php artisan serve
```

Then open **http://127.0.0.1:8000** (the default `php artisan serve` host/port). Useful entry points:

-   `http://127.0.0.1:8000/` — welcome page
-   `http://127.0.0.1:8000/register` and `/login` — Breeze auth
-   `http://127.0.0.1:8000/dashboard` — authenticated dashboard
-   `http://127.0.0.1:8000/admin` — Filament admin panel (its own login)
-   `http://127.0.0.1:8000/categories` — Blade category list
-   `http://127.0.0.1:8000/client/orders` — signed-in client's orders
-   `http://127.0.0.1:8000/up` — Laravel health endpoint

**Alternative — all-in-one dev command:** `composer dev` runs the web server, queue listener, Pail log tail, and Vite together via Concurrently. **Shortcut:** `composer setup` runs `composer install`, copies `.env.example` to `.env` if missing, generates the key, migrates (without seeding), and builds assets — if you use it, still edit the `DB_*` values in `.env`, create the database first, and run `php artisan db:seed` afterwards.

No queue worker is required just to browse the app locally; run `php artisan queue:listen` only if you start dispatching queued jobs.

---

## <div id="routes">🧭 Routes</div>

Web routes only — there is **no API** (`routes/api.php` does not exist and `bootstrap/app.php` registers only web, console, and the `/up` health route). Run `php artisan route:list` for the authoritative list.

**Public / general**

| Method | URI | Name | Notes |
| --- | --- | --- | --- |
| GET | `/` | — | Welcome view |
| GET | `/up` | — | Health check |
| GET | `/dashboard` | `dashboard` | `auth` + `verified` |
| GET/PATCH/DELETE | `/profile` | `profile.edit` / `profile.update` / `profile.destroy` | `auth` |

**Authentication (Breeze, `routes/auth.php`)**

| Method | URI | Name |
| --- | --- | --- |
| GET/POST | `/register` | `register` |
| GET/POST | `/login` | `login` |
| POST | `/logout` | `logout` |
| GET/POST | `/forgot-password` | `password.request` / `password.email` |
| GET | `/reset-password/{token}` | `password.reset` |
| POST | `/reset-password` | `password.store` |
| GET | `/verify-email` | `verification.notice` |
| GET | `/verify-email/{id}/{hash}` | `verification.verify` (signed, throttled) |
| POST | `/email/verification-notification` | `verification.send` (throttled) |
| GET/POST | `/confirm-password` | `password.confirm` |
| PUT | `/password` | `password.update` |

**Categories (Blade, currently no auth middleware)**

| Method | URI | Name |
| --- | --- | --- |
| GET | `/categories` | — |
| GET | `/categories/create` | — |
| POST | `/categories/store` | `categories.store` |
| GET | `/categories/{id}/edit` | `categories.edit` |
| POST | `/categories/{id}/update` | `categories.update` |
| POST | `/categories/{id}/destroy` | `categories.destroy` |

**Client orders (`auth`, owner-only on `{order}`)**

| Method | URI | Name |
| --- | --- | --- |
| GET | `/client/orders` | `client.orders.index` |
| POST | `/client/orders` | `client.orders.store` |
| GET | `/client/orders/{order}` | `client.orders.show` |
| DELETE | `/client/orders/{order}` | `client.orders.destroy` |

**Admin (`auth` + `admin` middleware)**

| Method | URI | Name | Notes |
| --- | --- | --- | --- |
| GET | `/admin/orders` | `admin.orders.index` | View `admin.orders.index` missing |
| GET | `/admin/orders/{order}` | `admin.orders.show` | View `admin.orders.show` missing |
| GET | `/admin/users` | `admin.users.index` | |
| GET/POST | `/admin/users/create` | `admin.users.create` / `admin.users.store` | |
| GET | `/admin/users/{user}` | `admin.users.show` | |
| GET/PUT | `/admin/users/edit/{user}` | `admin.users.edit` / `admin.users.update` | `update` is an empty stub |

**Filament panel:** everything under `/admin` registered by `AdminPanelProvider` (panel login at `/admin/login`, dashboard, and the Categories / Products / People / Users resources with list, create, and edit pages). Because the Blade admin routes above also live under `/admin`, check `php artisan route:list` if a URL behaves unexpectedly.

Note: `routes/web.php` currently registers `/dashboard`, the `/profile` group, and `require routes/auth.php` twice; the duplicates are harmless but worth cleaning up.

---

## <div id="verification">✅ Verification</div>

After [Getting Started](#getting-started), confirm the install works:

1.  **Health & home:** open `http://127.0.0.1:8000/up` (should report the app is up) and `http://127.0.0.1:8000/` (welcome page renders with styles — if it is unstyled, assets were not built; run `npm run build`).
2.  **Database:** `php artisan migrate:status` shows every migration as `Ran`, and the `roles` table contains Admin, Supplier, Client (check via `php artisan tinker` → `\App\Models\Role::all()`).
3.  **Routes:** `php artisan route:list` lists the routes in the tables above, including the Filament panel routes.
4.  **Auth:** register a new account at `/register` (phone and address are required), confirm you land on `/dashboard`, then log out and back in at `/login`. Also log in once with the seeded admin account from `UsersTableSeeder` and change its password.
5.  **Categories:** visit `/categories`, add a category, edit it, and delete it.
6.  **Filament panel:** open `http://127.0.0.1:8000/admin`, sign in, and check the Categories, Products, and People/Users resources list without errors; create a category and a product from the panel.
7.  **Client orders:** sign in as the seeded client and open `/client/orders` — with no orders yet it shows the empty state ("No orders yet!"). Placing an order additionally requires a cart row with products, which currently has to be created manually (e.g. in Tinker) since there is no cart UI yet.
8.  **Tests:** run the test suite as described next.

---

## <div id="testing">🧪 Testing</div>

Tests use **Pest 4** (`pestphp/pest ^4.3`, `pest-plugin-laravel ^4.0`) on top of PHPUnit, configured by `phpunit.xml` to run against an in-memory SQLite database (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) with array cache/session/mail drivers — your MySQL database is not touched.

```bash
php artisan test
# or
composer test
```

`composer test` clears the config cache first, then runs `php artisan test`.

**What is covered today** (the stock Breeze suite — there are no domain tests yet for categories, products, carts, orders, middleware, or Filament):

-   `tests/Feature/Auth/` — login screen/authentication/logout, registration, email verification, password confirmation, password reset, password update.
-   `tests/Feature/ProfileTest.php` — profile display, update, email-verification status on email change, account deletion.
-   `tests/Feature/ExampleTest.php` and `tests/Unit/ExampleTest.php` — example tests.

Heads-up: `database/factories/UserFactory.php` does not set the required `phone`, `address`, or `role_id` columns, so factory-created users in tests will fail against the current `users` migration until the factory (or the tests) is updated and roles are seeded. Treat a red suite on a fresh clone as a known gap to fix, not a broken install.

---

## <div id="troubleshooting">🛠 Troubleshooting</div>

-   **`No application encryption key has been specified`** — you skipped step 3: run `php artisan key:generate`, then `php artisan config:clear`.
-   **`SQLSTATE[HY000] [2002] Connection refused` / `Access denied` / `Unknown database`** — MySQL is not running, the `DB_*` values in `.env` do not match your server, or the database does not exist yet. Create it (`CREATE DATABASE IF NOT EXISTS tifawinsouk_v2;`), fix `.env`, and run `php artisan config:clear` before retrying `php artisan migrate --seed`.
-   **Registration or seeding fails on `role_id` foreign key** — roles were not seeded. Run `php artisan db:seed` (or `php artisan migrate:fresh --seed`); registration hardcodes `role_id = 2`, so the Supplier role row must exist.
-   **Unstyled pages / `Vite manifest not found`** — frontend assets are not built. Run `npm install && npm run build`, or keep `npm run dev` running during development.
-   **Filament panel looks broken or assets 404** — refresh the published assets with `php artisan filament:upgrade` (also run automatically by `composer install`), then hard-refresh the browser.
-   **Uploaded images return 404** — run `php artisan storage:link` so `public/storage` points at `storage/app/public`.
-   **Permission errors writing to `storage/` or `bootstrap/cache/`** (Linux/macOS) — make those directories writable by your user/web server, e.g. `chmod -R ug+rw storage bootstrap/cache`.
-   **`/admin/orders` errors with "View [admin.orders.index] not found"** — expected for now: `Admin\OrderController` exists but its Blade views were never created. The Filament panel at `/admin` is the working admin surface.
-   **Client order details page is blank** — expected for now: `client/orders/show.blade.php` is a placeholder with no order markup yet.
-   **Placing an order fails / "no cart"** — there is no cart UI yet, and `User::cart()` / `Cart::user()` use the default `user_id` key while `carts` has `client_id`. Align the relation keys with the schema and create a cart with products (e.g. via Tinker) before testing `POST /client/orders`.
-   **Creating a product in Filament does not save its image (or errors)** — the form field is named `image` while the model fillable/database column is `image_path`; rename the `FileUpload` field to `image_path` to match.
-   **Admin user creation redirects to an error** — `UserController@store` redirects to the undefined route name `admin.index`; the user is still created. Point it at `admin.users.index`. Likewise `UserController@update`/`destroy` are empty stubs, so Blade user editing/deleting does nothing yet — use the Filament People/Users resources instead.
-   **Category pages are reachable while logged out** — as routed today, `/categories*` has no `auth`/`admin` middleware. Add it in `routes/web.php` before any public deployment.
-   **Tests fail creating users** — see the `UserFactory` note under [Testing](#testing): it omits required `phone`, `address`, and `role_id` values.
-   **Stale config after editing `.env`** — run `php artisan config:clear` (and `php artisan cache:clear` if needed).

---

## <div id="author">👤 Author</div>

Sami Regragui

---

## <div id="license">📄 License</div>

MIT, as declared in `composer.json` (`"license": "MIT"`). No separate `LICENSE` file is present in the repository yet.

---

**Tech stack:** PHP ^8.2 | Laravel ^12.0 | Filament ^5.0 | Livewire ^4.0 | Blade + Tailwind CSS ^3.1.0 + Alpine.js ^3.15.8 | Vite ^7.0.7 | MySQL
**Goal:** A role-based souk/marketplace — admins and suppliers manage categories and products, clients order from their cart — built step by step on standard Laravel foundations.
