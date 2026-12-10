<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Catalog')</title>

    {{-- Bootstrap (UI library) via CDN — no build step needed --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    {{-- API base URL from config/catalog.php (env: CATALOG_API_BASE_URL) --}}
    <script>window.APP_CONFIG = { apiBase: @json(config('catalog.api_base_url')) };</script>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="/books">📚 Catalog</a>
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('books.index') ? 'active' : '' }}" href="/books">Books</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('authors.index') ? 'active' : '' }}" href="/authors">Authors</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('publishers.index') ? 'active' : '' }}" href="/publishers">Publishers</a>
                </li>
            </ul>

            {{-- Auth state rendered from the Alpine store (see public/js/app.js) --}}
            <div x-data>
                <template x-if="$store.auth && $store.auth.isAuthed">
                    <div class="d-flex align-items-center gap-2">
                        <span class="navbar-text small" x-text="$store.auth.user ? $store.auth.user.name : ''"></span>
                        <button class="btn btn-outline-light btn-sm" @click="logout()">Logout</button>
                    </div>
                </template>
                <template x-if="$store.auth && !$store.auth.isAuthed">
                    <div class="d-flex gap-2">
                        <a href="/login" class="btn btn-outline-light btn-sm">Login</a>
                        <a href="/register" class="btn btn-outline-light btn-sm">Register</a>
                    </div>
                </template>
            </div>
        </div>
    </nav>

    <main class="container py-4">
        @yield('content')
    </main>

    <footer class="container pb-4">
        <p class="text-muted small mb-0">Catalog case study — Laravel API + Blade/Bootstrap frontend. API docs: <a href="{{ config('catalog.swagger_url') }}" target="_blank">Swagger UI</a></p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <script src="/js/api.js"></script>
    <script src="/js/ui.js"></script>
    <script src="/js/app.js"></script>
    @yield('scripts')
</body>
</html>
