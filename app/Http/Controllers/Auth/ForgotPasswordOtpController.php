<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetOtpMail;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class ForgotPasswordOtpController extends Controller
{
    public function showEmailForm()
    {
        return view('auth.passwords.email');
    }

    public function sendOtp(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'exists:users,email']]);
        $otp = (string) random_int(100000, 999999);

        PasswordResetOtp::query()->where('email', $data['email'])->delete();
        PasswordResetOtp::query()->create([
            'email' => $data['email'],
            'otp' => Hash::make($otp),
            'expires_at' => now()->addMinutes(10),
        ]);

        Mail::to($data['email'])->send(new PasswordResetOtpMail($otp));
        session(['password_reset_email' => $data['email']]);

        return redirect()->route('password.otp.form')->with('success', 'OTP sent to your email.');
    }

    public function showOtpForm()
    {
        if (!session('password_reset_email')) {
            return redirect()->route('password.request');
        }

        return view('auth.passwords.verify-otp', ['email' => session('password_reset_email')]);
    }

    public function verifyOtp(Request $request)
    {
        $data = $request->validate(['otp' => ['required', 'digits:6']]);
        $email = session('password_reset_email');

        $record = PasswordResetOtp::query()
            ->where('email', $email)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (!$record || $record->expires_at->isPast() || !Hash::check($data['otp'], $record->otp)) {
            return back()->withErrors(['otp' => 'Invalid or expired OTP.']);
        }

        $record->update(['verified_at' => now()]);
        session(['password_reset_otp_verified' => true]);

        return redirect()->route('password.reset.form')->with('success', 'OTP verified. Set your new password.');
    }

    public function showResetForm()
    {
        if (!session('password_reset_email') || !session('password_reset_otp_verified')) {
            return redirect()->route('password.request');
        }

        return view('auth.passwords.reset', ['email' => session('password_reset_email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $email = session('password_reset_email');
        if (!$email || !session('password_reset_otp_verified')) {
            return redirect()->route('password.request');
        }

        User::query()->where('email', $email)->update(['password' => $data['password']]);
        PasswordResetOtp::query()->where('email', $email)->delete();
        session()->forget(['password_reset_email', 'password_reset_otp_verified']);

        return redirect()->route('login')->with('success', 'Password changed successfully. Please login.');
    }
}
