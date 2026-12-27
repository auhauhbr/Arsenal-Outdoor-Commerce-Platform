<div align="center">
  <img src="public/mark.svg" width="124" alt="Arsenal mountain emblem">
  <h1>Arsenal</h1>
  <p><strong>Outdoor Commerce Platform</strong></p>
  <p>A multilingual storefront for outdoor equipment, apparel and sporting goods.</p>
  <p>
    <img src="https://img.shields.io/badge/Status-In%20development-FFC400?style=flat-square" alt="Status In development">
    <img src="https://img.shields.io/badge/Version-0.3.0-286347?style=flat-square" alt="Version 0.3.0">
    <img src="https://img.shields.io/badge/Languages-EN%20%C2%B7%20ES%20%C2%B7%20PT--BR-4169A1?style=flat-square" alt="Languages EN · ES · PT-BR">
  </p>
  <p>
    <a href="https://www.php.net/manual/en/"><img src="https://img.shields.io/badge/PHP-8.5-777BB4?style=flat-square&amp;logo=php&amp;logoColor=A9AEF2" alt="PHP 8.5"></a>
    <a href="https://laravel.com/docs/13.x"><img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&amp;logo=laravel&amp;logoColor=FF645A" alt="Laravel 13"></a>
    <a href="https://vuejs.org/guide/introduction.html"><img src="https://img.shields.io/badge/Vue.js-3-4FC08D?style=flat-square&amp;logo=vuedotjs&amp;logoColor=4FC08D" alt="Vue.js 3"></a>
    <a href="https://www.typescriptlang.org/docs/"><img src="https://img.shields.io/badge/TypeScript-6-3178C6?style=flat-square&amp;logo=typescript&amp;logoColor=65AFF5" alt="TypeScript 6"></a>
    <a href="https://www.postgresql.org/docs/18/"><img src="https://img.shields.io/badge/PostgreSQL-18-4169A1?style=flat-square&amp;logo=postgresql&amp;logoColor=88C4EE" alt="PostgreSQL 18"></a>
  </p>
  <p>
    <a href="https://inertiajs.com/docs/v3/getting-started/index"><img src="https://img.shields.io/badge/Inertia.js-3-9553E9?style=flat-square&amp;logo=inertia&amp;logoColor=B89AFF" alt="Inertia.js 3"></a>
    <a href="https://tailwindcss.com/docs/installation/using-vite"><img src="https://img.shields.io/badge/Tailwind%20CSS-4-06B6D4?style=flat-square&amp;logo=tailwindcss&amp;logoColor=06B6D4" alt="Tailwind CSS 4"></a>
    <a href="https://vite.dev/guide/"><img src="https://img.shields.io/badge/Vite-8-646CFF?style=flat-square&amp;logo=vite&amp;logoColor=A29BFF" alt="Vite 8"></a>
    <a href="https://docs.docker.com/compose/"><img src="https://img.shields.io/badge/Docker%20Compose-5.8-2496ED?style=flat-square&amp;logo=docker&amp;logoColor=58B6FF" alt="Docker Compose 5.8"></a>
    <a href="https://pestphp.com/docs/installation"><img src="https://img.shields.io/badge/Pest-4-F43F5E?style=flat-square&amp;logo=data%3Aimage%2Fsvg%2Bxml%3Bbase64%2CPHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCA1MTIgNTEyIj4KICAgIDxnIHRyYW5zZm9ybT0idHJhbnNsYXRlKDIwLjUgNDAuMSkgc2NhbGUoMS45NjI1KSI%2BCiAgICAgICAgPHBhdGggZmlsbD0iI2Y0M2Y1ZSIgZmlsbC1ydWxlPSJldmVub2RkIiBjbGlwLXJ1bGU9ImV2ZW5vZGQiIGQ9Ik0zNi44NDQgNjEuMTExIDUxLjAxNCAwSDI0MGwtMzIuNTk0IDE0MC41NTZIODEuNDE3TDYyLjk5NSAyMjBIMEwzMi41OTMgNzkuNDQ1aDEyNS45ODlsNC4yNTItMTguMzM0eiIvPgogICAgPC9nPgo8L3N2Zz4K" alt="Pest 4"></a>
  </p>
  <p>
    <a href="#overview">Overview</a> ·
    <a href="#storefront-experience">Storefront</a> ·
    <a href="#catalog-and-filtering">Catalog</a> ·
    <a href="#technology-stack">Stack</a> ·
    <a href="#application-architecture">Architecture</a> ·
    <a href="#database-design">Database</a> ·
    <a href="#getting-started">Getting started</a> ·
    <a href="#testing">Testing</a>
  </p>
</div>

[![Arsenal home page in Spanish with the seasonal campaign, department navigation and featured gear](docs/screenshots/home.webp)](docs/screenshots/home.webp)

## Overview

Arsenal is a Laravel monolith with a Vue storefront. Visitors can browse outdoor gear, narrow a search by product attributes and open a product page without losing their filters. Inertia connects the interface to Laravel routes, and PostgreSQL stores the catalog, translations and category rules.

**Development version 0.3.0** provides a browse-only demonstration catalog with 12 products, 7 brands and 8 categories. Prices are illustrative and denominated in USD. The application does not accept orders or process payments.

## Features

| Area | Available in 0.3.0 |
| --- | --- |
| Storefront | Responsive navigation, illustrated departments, featured collections and quick product previews |
| Discovery | Search by product name, brand, category or SKU, with faceted filters and live result counts |
| Navigation | Shareable filter URLs, six sorting options, server-side pagination and a mobile filter drawer |
| Product pages | Localized descriptions, image enlargement, specifications and related products |
| Catalog model | Hierarchical categories, configurable attributes, ordered images and publication rules |
| Languages | English, Spanish and Brazilian Portuguese with a persistent language preference |

## Storefront Experience

The home page pairs a horizontal strip of illustrated categories with product shelves. Visitors can switch between featured gear and new arrivals, or open a department directly. The header keeps search and navigation accessible while scrolling.

[![Spanish department highlights for camping, fishing and footwear](docs/screenshots/departments.webp)](docs/screenshots/departments.webp)

*Department highlights link to the corresponding catalog sections.*

The campsite collection brings products from several categories together. Each card shows the brand, localized name and any applicable discount. Quick view opens a summary without leaving the shelf.

[![Campsite essentials shelf with a tumbler, lantern, chair, cooler and tent](docs/screenshots/storefront.webp)](docs/screenshots/storefront.webp)

*The screenshots throughout this page show the Spanish interface. Select any screenshot to open it at full resolution.*

## Catalog and Filtering

[![Coolers category with illustrated navigation, a selected category filter and one matching product](docs/screenshots/catalog.webp)](docs/screenshots/catalog.webp)

Laravel validates the search terms, filters, sort order and page size. PostgreSQL applies them before returning a page of products. Each category determines which attributes can appear as filters.

- **OR within a group.** Selecting Ironwood and North Fork includes products from either brand.
- **AND across groups.** Adding the material Steel narrows those brands to two seeded products, the Ironwood Pioneer Camp Lantern and the North Fork Creekside Insulated Tumbler.
- **Distinct counts.** Each option counts unique products that satisfy the other groups. When calculating brand counts, the query keeps the material restriction and ignores the current brand selection.

The example above corresponds to this English catalog URL.

```text
/en/catalog?filters[brand][]=ironwood&filters[brand][]=north-fork&filters[material][]=steel
```

A single category can also appear in the path, as in `/es/catalog/coolers`. The URL preserves the selection on reload and browser navigation. Changing a filter returns to page one.

Results can be sorted by featured position, newest publication, name in either direction or displayed price in either direction. Product ID breaks ties. Pages contain up to 12, 24 or 36 products.

## Product Details

[![Spanish product page for the Ozark Field folding canvas chair with its image, SKU and discounted price](docs/screenshots/product.webp)](docs/screenshots/product.webp)

Each localized product URL uses a stable slug, such as `/es/products/chair`. The page shows the brand, SKU, illustrative price and description. The catalog breadcrumb restores the previous selection when a visitor arrives from a filtered listing.

Each seeded product has **one photograph**. Visitors can enlarge it and press Escape to close the viewer. When a product has more images, the gallery enables thumbnails and arrow-key navigation. Long descriptions expand on demand.

[![Spanish Pioneer Camp Lantern specifications showing steel, green, 550 grams and the waterproof rating](docs/screenshots/specifications.webp)](docs/screenshots/specifications.webp)

*The Pioneer Camp Lantern illustrates how category rules determine specification order and units.*

The product page reads each configured attribute and matches it to the product's stored value. Missing values are omitted. A Boolean value of false remains visible as a localized answer. Up to four other visible products from the same category appear below the specifications.

## Technology Stack

<p align="center">
  <a href="https://www.php.net/manual/en/"><img src="https://cdn.jsdelivr.net/gh/devicons/devicon@v2.18.0/icons/php/php-original.svg" width="44" height="44" alt="PHP"></a>
  <a href="https://laravel.com/docs/13.x"><img src="https://cdn.jsdelivr.net/gh/devicons/devicon@v2.18.0/icons/laravel/laravel-original.svg" width="44" height="44" alt="Laravel"></a>
  <a href="https://vuejs.org/guide/introduction.html"><img src="https://cdn.jsdelivr.net/gh/devicons/devicon@v2.18.0/icons/vuejs/vuejs-original.svg" width="44" height="44" alt="Vue.js"></a>
  <a href="https://www.typescriptlang.org/docs/"><img src="https://cdn.jsdelivr.net/gh/devicons/devicon@v2.18.0/icons/typescript/typescript-original.svg" width="44" height="44" alt="TypeScript"></a>
  <a href="https://www.postgresql.org/docs/18/"><img src="https://cdn.jsdelivr.net/gh/devicons/devicon@v2.18.0/icons/postgresql/postgresql-original.svg" width="44" height="44" alt="PostgreSQL"></a>
  <a href="https://inertiajs.com/docs/v3/getting-started/index"><img src="https://cdn.jsdelivr.net/gh/devicons/devicon@v2.18.0/icons/inertiajs/inertiajs-original.svg" width="44" height="44" alt="Inertia.js"></a>
  <a href="https://tailwindcss.com/docs/installation/using-vite"><img src="https://cdn.jsdelivr.net/gh/devicons/devicon@v2.18.0/icons/tailwindcss/tailwindcss-original.svg" width="44" height="44" alt="Tailwind CSS"></a>
  <a href="https://vite.dev/guide/"><img src="https://cdn.jsdelivr.net/gh/devicons/devicon@v2.18.0/icons/vitejs/vitejs-original.svg" width="44" height="44" alt="Vite"></a>
  <a href="https://docs.docker.com/compose/"><img src="https://cdn.jsdelivr.net/gh/devicons/devicon@v2.18.0/icons/docker/docker-original.svg" width="44" height="44" alt="Docker Compose"></a>
  <a href="https://pestphp.com/docs/installation"><img src="https://pestphp.com/www/favicon.svg" width="44" height="44" alt="Pest"></a>
</p>

Versions reflect the development environment. See [Getting Started](#getting-started) for installation requirements.

| Technology | Version | Role in the application |
| --- | --- | --- |
| [PHP](https://www.php.net/manual/en/) | 8.5 | Application runtime |
| [Laravel](https://laravel.com/docs/13.x) | 13 | Routing, validation, Eloquent models and migrations |
| [Vue.js](https://vuejs.org/guide/introduction.html) | 3 | Composition API pages and reusable components |
| [TypeScript](https://www.typescriptlang.org/docs/) | 6 | Types for page data, filters and component interfaces |
| [PostgreSQL](https://www.postgresql.org/docs/18/) | 18 | Relational data, translations, integrity constraints and faceted queries |
| [Inertia.js](https://inertiajs.com/docs/v3/getting-started/index) | 3 | Laravel responses and Vue page navigation |
| [Tailwind CSS](https://tailwindcss.com/docs/installation/using-vite) | 4 | Utility styles alongside custom CSS properties |
| [Vite](https://vite.dev/guide/) | 8 | Development server and production bundles, including local Oswald fonts |
| [Docker Compose](https://docs.docker.com/compose/) | 5.8 | Separate development and test database services |
| [Pest](https://pestphp.com/docs/installation) | 4 | Feature and database tests |

## Application Architecture

Laravel routes each public URL. The initial request returns the HTML shell and page data. Subsequent Inertia visits update the Vue page using responses from the same routes.

```mermaid
flowchart TD
    UI["Browser · Vue components"] -->|Inertia visit| Routes["Laravel routes and locale middleware"]
    Routes -->|Home and product pages| Controllers["Laravel controllers"]
    Routes -->|Catalog| Request["CatalogRequest validation"] --> Controllers
    Controllers -->|Catalog parameters| Query["CatalogQuery"]
    Controllers -->|Shelves and product details| Models["Eloquent models"]
    Query --> Models
    Query -->|Facet counts| DB[(PostgreSQL)]
    Models --> DB
    Controllers -->|Page props| Response["Inertia response"]
    Response --> UI
```

[CatalogQuery](app/CatalogQuery.php) builds the filtered listing and option counts. The [Product model](app/Models/Product.php) defines public visibility and shapes card and detail data. Controllers load the required relationships in batches so that rendering more cards does not require a separate query for each one.

## Database Design

The catalog uses eight tables. The diagrams show selected columns and the keys that connect them. The Laravel user, session, cache and job tables are outside the catalog model.

### Products and departments

```mermaid
erDiagram
    categories |o--o{ categories : parents
    brands ||--o{ products : supplies
    categories ||--o{ products : groups
    products ||--o{ product_images : has

    brands {
        bigint id PK
        varchar slug UK
        varchar name
        boolean active
    }
    categories {
        bigint id PK
        bigint parent_id FK
        varchar slug UK
        jsonb name
        boolean active
    }
    products {
        bigint id PK
        bigint brand_id FK
        bigint category_id FK
        varchar sku UK
        varchar slug UK
        jsonb name
        integer price_cents
        integer display_cents
        varchar status
    }
    product_images {
        bigint id PK
        bigint product_id FK
        varchar path
        jsonb alt
        integer position
    }
```

### Attribute configuration and values

```mermaid
erDiagram
    categories ||--o{ category_attributes : configures
    attributes ||--o{ category_attributes : defines
    attributes ||--o{ attribute_options : offers
    products ||--o{ product_attribute_values : has
    category_attributes ||--o{ product_attribute_values : permits
    attributes ||--o{ product_attribute_values : types
    attribute_options |o--o{ product_attribute_values : selects

    categories {
        bigint id PK
    }
    products {
        bigint id PK
        bigint category_id FK
    }
    attributes {
        bigint id PK
        varchar slug UK
        varchar type
        varchar unit
    }
    attribute_options {
        bigint id PK
        bigint attribute_id FK
        varchar type FK
        varchar slug
        jsonb name
    }
    category_attributes {
        bigint category_id PK, FK
        bigint attribute_id PK, FK
        boolean required
        boolean filterable
        boolean comparable
        integer position
    }
    product_attribute_values {
        bigint id PK
        bigint product_id FK
        bigint category_id FK
        bigint attribute_id FK
        varchar type FK
        bigint option_id FK
        boolean boolean_value
        numeric number_value
        jsonb text_value
    }
```

| Table | Responsibility |
| --- | --- |
| `brands` | Brand names, unique slugs and active state |
| `categories` | Optional parent, translated content, imagery and display order |
| `products` | SKU, slug, brand, category, translated content, prices and publication state |
| `product_images` | Local image paths, translated alternative text and display positions |
| `attributes` | Reusable select, Boolean, numeric and text definitions with optional units |
| `attribute_options` | Translated choices for select attributes |
| `category_attributes` | Category-specific requirements, filter and comparison flags, and sort positions |
| `product_attribute_values` | One typed value per product and attribute |

## Database Integrity

### PostgreSQL constraints and queries

- **Keys and relationships.** Foreign keys link products to brands and categories. SKUs and product slugs are unique. A product cannot reuse an image position or path.
- **Valid specifications.** Composite foreign keys verify that the value belongs to the product's category, that the category permits the attribute and that any selected option belongs to that attribute. Type checks require exactly one matching value column.
- **Prices.** Optional prices use nonnegative integer cents. PostgreSQL calculates `display_cents` from the original price and percentage discount. Price filters and sorting use this generated value.
- **Translations.** JSONB stores localized names, descriptions, alternative text and textual values. Shared identifiers and relationships remain relational.
- **Publication.** The database accepts `draft`, `published` and `archived`. Published rows require an English name and a publication timestamp.
- **Query support.** Composite indexes cover category and brand lookups by status. Partial indexes support featured, date and price ordering for published products. The [catalog_facets view](database/migrations/2026_12_26_000002_create_catalog_facets.php) exposes category, brand and filterable attribute values in a common format.

### Application rules

PostgreSQL rejects a category that directly references itself. The [Category model](app/Models/Category.php) also checks ancestors before changing a parent to prevent indirect cycles.

The publication method checks readiness inside a transaction and locks the product row. Public queries require an active brand, an active category hierarchy, an image, an English name and all mandatory attributes. The product must be published and its publication time must have arrived. Hidden products return HTTP 404 on direct visits.

The [catalog seeder](database/seeders/CatalogSeeder.php) uses a transaction and upserts so repeated runs do not duplicate the demonstration records.

## Internationalization

| Language | Home | Catalog | Example product |
| --- | --- | --- | --- |
| English | `/en` | `/en/catalog` | `/en/products/lantern` |
| Spanish | `/es` | `/es/catalog` | `/es/products/lantern` |
| Brazilian Portuguese | `/pt-br` | `/pt-br/catalog` | `/pt-br/products/lantern` |

The root route redirects to the language saved in a cookie, defaulting to English. Switching languages replaces the locale prefix while keeping the current path and query string. The Brazilian Portuguese path maps to the `pt-BR` translation key.

[Interface strings](resources/js/i18n.ts) and localized catalog fields fall back to English. The browser formats prices and measurements for the selected locale. Prices remain in USD.

## Getting Started

### Prerequisites

- PHP with the extensions required by Composer and PostgreSQL support through `pdo_pgsql`. The root package declares PHP `^8.3`, but the locked Symfony dependencies require at least **PHP 8.4.1**. PHP 8.5 was used for development.
- Composer 2, Node.js and npm. Vite 8 declares Node.js `^20.19.0 || >=22.12.0`. Development used Node.js 26 and npm 12.
- Docker with the Compose plugin and support for `docker compose up --wait`. The application runs on the host. Compose supplies PostgreSQL.

### Local setup

Obtain a copy of the source and open a terminal in the project root. For a fresh checkout, install the locked dependencies and create a local environment file.

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

Keep an existing `.env` if you already have one. The example selects `pgsql` on `127.0.0.1:5438`. Compose and Laravel read the development database settings from this file. Use a dedicated local database and check the connection settings before running migrations.

```bash
docker compose up -d --wait postgres
./bin/php artisan migrate --seed
npm run build
./bin/php artisan serve --host=127.0.0.1 --port=8011
```

Open the [storefront](http://127.0.0.1:8011/en), [catalog](http://127.0.0.1:8011/en/catalog) or [sample product](http://127.0.0.1:8011/en/products/lantern).

For frontend development, keep Laravel running and start Vite in a second terminal.

```bash
npm run dev
```

### PostgreSQL driver

The [bin/php wrapper](bin/php) uses the installed PHP runtime. If `pdo_pgsql` is already enabled, plain `php` works in place of `./bin/php`. The wrapper can also load an existing extension from PHP's extension directory.

Automatic package retrieval requires a compatible `pacman` system with a matching `php-pgsql` package, plus Bash, curl, tar and sha256sum. The wrapper checks the package digest against the local package index and caches the module under `storage/framework/cache/`. On other systems, enable the native PostgreSQL driver for your PHP CLI.

| Local service | Host port | Purpose |
| --- | --- | --- |
| Laravel | 8011 | Storefront and catalog |
| PostgreSQL `postgres` | 5438 | Persistent development data |
| PostgreSQL `postgres-test` | 5439 | Isolated test data in memory |

## Testing

Start the dedicated test service before running Pest. The test harness checks the environment, database name and port before migrating the test schema. Each test runs in a database transaction.

```bash
docker compose up -d --wait postgres-test
./bin/php artisan test
npm run typecheck
npm run build
vendor/bin/pint --test
```

The [feature tests](tests/Feature) cover locale selection, public visibility, relational constraints, repeatable seeding, facet counts, ordering, pagination, invalid parameters and product details. The last validation of development version 0.3.0 passed **70 tests with 617 assertions**.

## Project Structure

```text
app/
  CatalogQuery.php          Catalog selection, counts and pagination
  Http/                     Controllers, locale middleware and request validation
  Models/                   Eloquent relationships and publication rules
bin/php                     Project-local PHP launcher
compose.yaml                Development and test PostgreSQL services
database/
  factories/                Test data builders
  migrations/               Tables, constraints, indexes and facet view
  seeders/                  Multilingual demonstration data
docs/screenshots/           Storefront screenshots
public/images/              Local department, campaign and product images
resources/
  css/                      Design tokens and responsive styles
  js/components/            Shared storefront components
  js/pages/                 Home, catalog and product pages
  js/i18n.ts                Interface translations and currency formatting
  views/                    Inertia HTML shell
routes/web.php              Localized public routes
tests/Feature/              Application and database tests
```

## Roadmap

The following capabilities are planned for future development.

- Product comparison using category-specific attributes
- Staff authentication and administrative audit logs
- Management of products, categories, attributes and product images
- A demonstration shopping cart for ordinary outdoor goods
