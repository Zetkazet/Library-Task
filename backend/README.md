# Catalog API (Backend)

REST API for a publishing company catalog — **Books, Authors, Publishers** — built with **Laravel 13** and protected by **JWT** authentication.

Built as the backend half of a full-stack case study; the companion frontend (Laravel Blade + Bootstrap) lives in [`../frontend`](../frontend).

## Features

| Requirement | Implementation |
|---|---|
| Framework | Laravel 13 (PHP 8.2+) |
| Auth | JWT via `tymon/jwt-auth` — register / login / logout / me |
| Authorization | Every CRUD route behind the `auth:api` (jwt) guard |
| Database | MySQL / MariaDB (works with PostgreSQL too via `.env`) |
| ORM | Eloquent |
| Migrations & seeders | `database/migrations`, `database/seeders` (demo users, publishers, authors, books) |
| Validation | Form requests (`app/Http/Requests`) with custom messages |
| Pagination, filtering, sorting | All list endpoints: `page`, `per_page`, `q`, `sort_by`, `sort_dir` (+ `author_id` / `publisher_id` filters on books) |
| API docs | Swagger UI via `darkaonline/l5-swagger` (OpenAPI annotations on controllers) |
| Error handling | Consistent JSON envelope for success **and** errors (`app/Support/ApiResponse`, `bootstrap/app.php`) |
| Testing | 24 PHPUnit feature tests (`vendor/bin/phpunit`, sqlite in-memory) |
| Deployment (optional) | `Dockerfile` + root `compose.yml` |

## Relationships

- One **Author** has many **Books** (`authors.id ← books.author_id`, one author → many books)
- One **Book** has exactly one **Publisher** (`books.publisher_id`, NOT NULL, restrict-on-delete → deleting a publisher/author that still has books returns `409`)

## Setup

Requirements: PHP ≥ 8.2 (with `pdo_mysql`), Composer, MySQL/MariaDB.

```bash
cd backend
composer install
cp .env.example .env

# point .env at your database, e.g.:
#   DB_CONNECTION=mysql  DB_HOST=127.0.0.1  DB_PORT=3306
#   DB_DATABASE=catalog_api  DB_USERNAME=***  DB_PASSWORD=***

php artisan key:generate
php artisan jwt:secret          # writes JWT_SECRET into .env
php artisan migrate --seed      # creates tables + demo data
php artisan serve               # http://127.0.0.1:8000
```

Demo accounts (password `password123`): `user@example.com`, `admin@example.com`, `editor@example.com`.

## API

Base URL: `http://127.0.0.1:8000/api`

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| POST | `/api/auth/register` | – | Register, returns JWT |
| POST | `/api/auth/login` | – | Login, returns JWT |
| POST | `/api/auth/logout` | ✔ | Blacklists the current token |
| GET | `/api/auth/me` | ✔ | Current user |
| GET/POST | `/api/publishers` | ✔ | List (paginated) / create |
| GET/PUT/DELETE | `/api/publishers/{id}` | ✔ | Show / update / delete |
| GET/POST | `/api/authors` | ✔ | List (paginated) / create |
| GET/PUT/DELETE | `/api/authors/{id}` | ✔ | Show / update / delete |
| GET/POST | `/api/books` | ✔ | List (paginated) / create |
| GET/PUT/DELETE | `/api/books/{id}` | ✔ | Show / update / delete |

List query parameters: `page`, `per_page` (1–100, default 10), `q` (search), `sort_by`, `sort_dir` (`asc`/`desc`); books additionally accept `author_id` and `publisher_id`.

Example:

```bash
TOKEN=*** -s -X POST http://127.0.0.1:8000/api/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"user@example.com","password":"***"}' | jq -r .data.token)

curl -s "http://127.0.0.1:8000/api/books?per_page=5&q=rumah" \
  -H "Authorization: Bearer $TOKEN" | jq
```

## Response format

Every response uses the same envelope:

```jsonc
// success
{ "success": true,  "message": "Books retrieved.", "data": [ ... ], "meta": { "current_page": 1, "per_page": 10, "total": 20, "total_pages": 2, "q": null, "sort_by": "title", "sort_dir": "asc" } }

// error
{ "success": false, "message": "The given data was invalid.", "errors": { "title": ["The title field is required."] } }
```

Status codes: `200/201` success · `401` unauthenticated/expired/blacklisted · `404` not found · `409` FK conflict on delete · `422` validation · `429` rate limited (auth endpoints) · `500` server error.

## API documentation (Swagger)

- UI: `http://127.0.0.1:8000/api/documentation` — use the **Authorize** button and paste the JWT.
- JSON: `http://127.0.0.1:8000/docs`
- Regenerate manually: `php artisan l5-swagger:generate` (auto-regenerates when `L5_SWAGGER_GENERATE_ALWAYS=true`).

Docs are generated from OpenAPI attributes on the controllers (`app/Http/Controllers/Api/*`) and `app/Swagger/ApiInfo.php`.

## Tests

```bash
vendor/bin/phpunit
```

24 feature tests cover auth (register/login/logout blacklist/me), CRUD flows for all three resources, validation, pagination/filtering/sorting, and FK-conflict deletes. They run against an in-memory sqlite database (configured in `phpunit.xml`), so no MySQL is needed to run them.

## Docker (optional)

From the repository root:

```bash
docker compose up --build
# API:      http://localhost:8000  (docs at /api/documentation)
# Frontend: http://localhost:9000
```

The backend container waits for MariaDB, generates key/secret, migrates and seeds automatically.

## Structure

```
backend/
├── app/
│   ├── Http/Controllers/Api/   # Auth + 3 resource controllers (with OpenAPI attrs)
│   ├── Http/Requests/          # Validation (form requests)
│   ├── Models/                 # User, Author, Book, Publisher (Eloquent)
│   ├── Support/                # ApiResponse envelope + ListQuery helpers
│   └── Swagger/ApiInfo.php     # Global OpenAPI info/security scheme
├── bootstrap/app.php           # Routing + JSON error rendering
├── database/
│   ├── factories/              # For tests
│   ├── migrations/             # users, publishers, authors, books
│   └── seeders/                # Demo users, publishers, authors, books
├── docker/entrypoint.sh        # Container bootstrap (migrate + seed on boot)
├── routes/api.php              # /api/auth/* + CRUD resources (auth:api)
├── storage/api-docs/           # Generated openapi json
└── tests/Feature/              # PHPUnit feature tests
```
