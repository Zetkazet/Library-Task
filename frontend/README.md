# Catalog Frontend

Web interface for the publishing catalog — **Books, Authors, Publishers** — built with **Laravel 13 (Blade)** and **Bootstrap 5**. It is a thin server-rendered shell; all data flows through the backend Catalog API (`../backend`) using `fetch` + JWT.

The companion backend (Laravel API, JWT, Swagger) lives in [`../backend`](../backend).

## Features

| Requirement | Implementation |
|---|---|
| Framework | Laravel 13 — Blade views, no SPA build step (Bootstrap via CDN) |
| Environment config | `CATALOG_API_BASE_URL` in `.env` → `config/catalog.php` → injected as `window.APP_CONFIG` |
| Authentication | Login/register through the backend API; JWT kept in `localStorage`; logout blacklists the token; 401 anywhere bounces to `/login` |
| CRUD interface | List + create/edit (Bootstrap modals) + delete for Authors, Books, Publishers |
| Validation | Client-side checks on every form; backend `422` field errors are mapped back onto the inputs (Bootstrap `is-invalid` + feedback text) |
| Filtering & pagination | Search, filters (author/publisher on Books), sort column/direction, per-page, numbered pagination — state mirrored in the URL query string |
| API integration | `fetch` wrapper in `public/js/api.js` (normalises the backend's JSON envelope) |
| State management | `Alpine.store('auth')` — one shared auth store (the Blade counterpart of Pinia/Vuex / Redux / Context) |
| UI library | Bootstrap 5.3 (CDN, no build step) |
| Error handling | Alert banners + inline field feedback; "cannot reach API" case handled too |
| Testing | PHPUnit feature tests for the rendered pages (`vendor/bin/phpunit`) |
| Deployment (optional) | `Dockerfile` + root `compose.yml` |

## Setup

Requirements: PHP ≥ 8.2, Composer. The frontend needs **no database** of its own (sessions/cache/queue are set to file/sync), only a reachable backend API.

```bash
cd frontend
composer install
cp .env.example .env
# set CATALOG_API_BASE_URL in .env if the API is not at http://127.0.0.1:8000/api

php artisan serve --port=9000   # http://127.0.0.1:9000
```

Start the backend first (`cd ../backend && php artisan serve`) and log in with a demo account: `user@example.com` / `password123` (or register your own).

## Pages

| Route | Purpose |
|---|---|
| `/login`, `/register` | JWT auth flows against the API |
| `/books` | Book list: title search, author & publisher filters, sorting, pagination; create/edit/delete via modal |
| `/authors` | Author list: name/email search, sorting, pagination; CRUD via modal |
| `/publishers` | Publisher list: name search, sorting, pagination; CRUD via modal |

Protected pages run a client-side guard (no token → `/login`); the API re-verifies the JWT on every request regardless.

## Structure

```
frontend/
├── config/catalog.php             # API base URL + swagger URL (env-driven)
├── public/js/
│   ├── api.js                     # fetch wrapper: JWT handling, envelope normalisation
│   ├── ui.js                      # escaping, alerts, field errors, pagination widget
│   ├── app.js                     # Alpine auth store, logout, page guard
│   ├── auth.js                    # login/register pages
│   ├── books.js / authors.js / publishers.js   # list + filter + CRUD per resource
├── resources/views/
│   ├── layouts/app.blade.php      # navbar, CDN assets, window.APP_CONFIG
│   ├── auth/login.blade.php, auth/register.blade.php
│   └── books/index.blade.php, authors/index.blade.php, publishers/index.blade.php
├── routes/web.php                 # the five pages above
└── tests/Feature/PageTest.php
```

## Tests

```bash
vendor/bin/phpunit
```

Covers the redirect, page rendering, and that each page carries the API config and its scripts.

## Docker (optional)

From the repository root:

```bash
docker compose up --build
# Frontend: http://localhost:9000  (API: http://localhost:8000)
```

`CATALOG_API_BASE_URL` is set in `compose.yml` to the host-published API port, since it is what the *browser* uses.
