@extends('auth.master')
@section('title', 'Reset Password')
@section('content')
    <h3>Set new password</h3>
    <p class="subtitle">Create a new password for <strong>{{ $email }}</strong>.</p>

    <form action="{{ route('password.reset.submit') }}" method="post" novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="password">New Password <span class="text-danger">*</span></label>
            <div class="input-icon-group">
                <i class="bi bi-lock"></i>
                <input type="password" class="form-control" id="password" name="password" placeholder="Minimum 8 characters" required>
                <i class="bi bi-eye toggle-password" data-target="#password"></i>
            </div>
        </div>
        <div class="mb-4">
            <label class="form-label" for="passwordConfirmation">Confirm Password <span class="text-danger">*</span></label>
            <div class="input-icon-group">
                <i class="bi bi-lock-fill"></i>
                <input type="password" class="form-control" id="passwordConfirmation" name="password_confirmation" placeholder="Re-enter password" required>
                <i class="bi bi-eye toggle-password" data-target="#passwordConfirmation"></i>
            </div>
        </div>
        <button type="submit" class="btn btn-brand w-100 py-2"><i class="bi bi-key me-1"></i> Change Password</button>
    </form>
@endsection
