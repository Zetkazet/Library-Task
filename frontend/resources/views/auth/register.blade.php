@extends('layouts.app')

@section('title', 'Register — Catalog')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Register</h1>

                <div id="auth-alert" class="alert d-none" role="alert"></div>

                <form id="register-form" novalidate>
                    <div class="mb-3">
                        <label class="form-label" for="reg-name">Name</label>
                        <input type="text" class="form-control" id="reg-name" name="name" autocomplete="name" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="reg-email">Email</label>
                        <input type="email" class="form-control" id="reg-email" name="email" autocomplete="email" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="reg-password">Password <span class="text-muted small">(min 8 chars)</span></label>
                        <input type="password" class="form-control" id="reg-password" name="password" autocomplete="new-password" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="reg-password-confirm">Confirm password</label>
                        <input type="password" class="form-control" id="reg-password-confirm" name="password_confirmation" autocomplete="new-password" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Create account</button>
                </form>

                <p class="text-center text-muted mt-3 mb-0 small">
                    Already registered? <a href="/login">Login</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="/js/auth.js"></script>
@endsection
