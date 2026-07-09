@extends('auth.master')
@section('title', 'Forgot Password')
@section('content')
    <h3>Forgot password</h3>
    <p class="subtitle">Enter your account email. We will send a secure OTP for password reset.</p>

    <form action="{{ route('password.otp.send') }}" method="post" novalidate>
        @csrf
        <div class="mb-4">
            <label class="form-label" for="resetEmail">Email <span class="text-danger">*</span></label>
            <div class="input-icon-group">
                <i class="bi bi-envelope"></i>
                <input type="email" class="form-control" id="resetEmail" name="email" value="{{ old('email') }}" placeholder="admin@pioneerdental.edu" required>
            </div>
        </div>
        <button type="submit" class="btn btn-brand w-100 py-2"><i class="bi bi-send me-1"></i> Send OTP</button>
        <a href="{{ route('login') }}" class="btn btn-outline-brand w-100 py-2 mt-2">Back to Login</a>
    </form>
@endsection
