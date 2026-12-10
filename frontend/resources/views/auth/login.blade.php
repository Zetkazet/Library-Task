@extends('layouts.app')

@section('title', 'Login — Catalog')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Login</h1>

                <div id="auth-alert" class="alert d-none" role="alert"></div>

                <form id="login-form" novalidate>
                    <div class="mb-3">
                        <label class="form-label" for="login-email">Email</label>
                        <input type="email" class="form-control" id="login-email" name="email" autocomplete="email" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="login-password">Password</label>
                        <input type="password" class="form-control" id="login-password" name="password" autocomplete="current-password" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Login</button>
                </form>

                <p class="text-center text-muted mt-3 mb-0 small">
                    No account yet? <a href="/register">Register</a>
                </p>
                <hr>
                <p class="text-muted small mb-0">
                    Demo account: <code>user@example.com</code> / <code>password123</code>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="/js/auth.js"></script>
@endsection
