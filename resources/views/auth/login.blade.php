@extends('auth.master')
@section('title', 'Login')
@section('content')
    <h3>Welcome back</h3>
    <p class="subtitle">Sign in to the admin panel to manage academic content.</p>

    <form action="{{ route('login.submit') }}" method="post" novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="loginEmail">Email <span class="text-danger">*</span></label>
            <div class="input-icon-group">
                <i class="bi bi-envelope"></i>
                <input type="email" class="form-control" id="loginEmail" name="email" value="{{ old('email') }}" placeholder="admin@pioneerdental.edu" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="loginPassword">Password <span class="text-danger">*</span></label>
            <div class="input-icon-group">
                <i class="bi bi-lock"></i>
                <input type="password" class="form-control" id="loginPassword" name="password" placeholder="Enter your password" required>
                <i class="bi bi-eye toggle-password" data-target="#loginPassword"></i>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="rememberMe" name="remember">
                <label class="form-check-label small" for="rememberMe">Remember me</label>
            </div>
            <a href="{{ route('password.request') }}" class="small text-decoration-none">Forgot password?</a>
        </div>

        <button type="submit" class="btn btn-brand w-100 py-2">
            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
        </button>
    </form>

    <p class="text-center text-muted small mt-4 mb-0">&copy; 2026 Pioneer Dental College &amp; Hospital. All rights reserved.</p>
@endsection
