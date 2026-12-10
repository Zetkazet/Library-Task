# Catalog Platform — Full-Stack Case Study

A digital platform for a publishing company to manage its catalog of **Books, Authors, and Publishers**:

- **[`backend/`](backend)** — Laravel 13 REST API: JWT auth, Eloquent/MySQL, migrations + seeders, full CRUD, validation, pagination/filtering/sorting, Swagger docs, consistent JSON envelope, 24 PHPUnit feature tests, Dockerfile.
- **[`frontend/`](frontend)** — Laravel 13 Blade app with Bootstrap 5: login/register via the API (JWT in localStorage), CRUD screens for all three resources, client + server validation feedback, filters & pagination, Alpine store for auth state, Dockerfile.
- **[`compose.yml`](compose.yml)** — optional one-command local stack (MariaDB + API + frontend).

Each app has its own README with setup, run instructions and structure.

## Quick start (local, no Docker)

Requirements: PHP ≥ 8.2, Composer, MySQL/MariaDB, Node not required (Bootstrap/Alpine via CDN).

```bash
# 1) Database (once)
mysql -uroot -p -e "CREATE DATABASE catalog_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2) Backend API  → http://127.0.0.1:8000
cd backend
composer install
cp .env.example .env        # set DB_DATABASE/DB_USERNAME/DB_PASSWORD
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan serve

# 3) Frontend     → http://127.0.0.1:9000
cd ../frontend
composer install
cp .env.example .env        # CATALOG_API_BASE_URL defaults to http://127.0.0.1:8000/api
php artisan serve --port=9000
```

Log in with `user@example.com` / `password123` (seeded demo users; `admin@` and `editor@` too).

### Quick start (Docker)

```bash
docker compose up --build
# API:      http://localhost:8000   (Swagger UI: http://localhost:8000/api/documentation)
# Frontend: http://localhost:9000
```

## What to look at

| Deliverable | Where |
|---|---|
| Backend README + `.env.example` + run instructions | `backend/README.md`, `backend/.env.example` |
| Migrations & seeders | `backend/database/migrations`, `backend/database/seeders` |
| Swagger API docs | `http://localhost:8000/api/documentation` (JSON at `/docs`), generated from OpenAPI attributes |
| Backend tests | `backend/tests/Feature` — `vendor/bin/phpunit` (24 tests) |
| Frontend README + `.env.example` | `frontend/README.md`, `frontend/.env.example` |
| Frontend tests | `frontend/tests/Feature/PageTest.php` |
| Docker (optional) | `compose.yml`, `backend/Dockerfile`, `frontend/Dockerfile` |

## ERD (as implemented)

```
users            publishers           authors
                        \               / 1
                         \             /
                          books ──────┘
                          │  author_id  → authors.id   (one author, many books)
                          └  publisher_id → publishers.id (one book, exactly one publisher; NOT NULL, restrict-on-delete)
```

Deleting a publisher or author that still has books returns `409` with a friendly message.

## API surface (summary)

```
POST   /api/auth/register        POST /api/auth/login       → JWT
POST   /api/auth/logout          GET  /api/auth/me          (auth:api)
CRUD   /api/publishers           CRUD /api/authors          CRUD /api/books   (auth:api)
       list params: page, per_page, q, sort_by, sort_dir (+ author_id / publisher_id on books)
```

Full details in `backend/README.md` and the Swagger UI.
