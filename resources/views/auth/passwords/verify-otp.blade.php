@extends('auth.master')
@section('title', 'Verify OTP')
@section('content')
    <h3>Verify OTP</h3>
    <p class="subtitle">Enter the 6 digit OTP sent to <strong>{{ $email }}</strong>.</p>

    <form action="{{ route('password.otp.verify') }}" method="post" novalidate>
        @csrf
        <div class="mb-4">
            <label class="form-label" for="otp">OTP <span class="text-danger">*</span></label>
            <div class="input-icon-group">
                <i class="bi bi-shield-lock"></i>
                <input type="text" class="form-control" id="otp" name="otp" maxlength="6" placeholder="123456" required>
            </div>
        </div>
        <button type="submit" class="btn btn-brand w-100 py-2"><i class="bi bi-check2-circle me-1"></i> Verify OTP</button>
        <a href="{{ route('password.request') }}" class="btn btn-outline-brand w-100 py-2 mt-2">Use another email</a>
    </form>
@endsection
