<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class OtpController extends Controller
{
    /**
     * Show the OTP verification page.
     */
    public function show(Request $request): Response|RedirectResponse
    {
        if (!$request->session()->has('otp_user_id')) {
            return redirect()->route('register');
        }

        return Inertia::render('Auth/VerifyOtp', [
            'error'  => session('otp_error'),
            'status' => session('status'),
        ]);
    }

    /**
     * Verify the submitted OTP.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => 'required|string|size:4',
        ]);

        $userId = $request->session()->get('otp_user_id');

        if (!$userId) {
            return redirect()->route('register');
        }

        $user = User::findOrFail($userId);

        // Check expiry
        if (!$user->otp_expires_at || $user->otp_expires_at->isPast()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'otp' => 'Kode OTP telah kedaluwarsa. Silakan minta kode baru.',
            ]);
        }

        // Check hash
        if (!Hash::check($request->otp, $user->otp_code)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'otp' => 'Kode OTP salah. Silakan periksa kembali.',
            ]);
        }

        // Success: activate user, clean up, login
        $user->update([
            'email_verified_at' => now(),
            'otp_code'          => null,
            'otp_expires_at'    => null,
        ]);

        $request->session()->forget('otp_user_id');

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    /**
     * Resend a new OTP to the user.
     */
    public function resend(Request $request): RedirectResponse
    {
        // Support resend from login page (email provided) or from OTP page (session-based)
        if ($request->has('email')) {
            $request->validate(['email' => 'required|email|exists:user,email']);
            $user = User::where('email', $request->email)->first();

            // Only allow OTP resend for unverified Google accounts
            if (!$user || $user->email_verified_at !== null || !$user->google_id) {
                return redirect()->route('login');
            }

            OtpService::generateAndSendOtp($user);

            $request->session()->put('otp_user_id', $user->id);

            return redirect()->route('otp.verify')->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
        }

        // Session-based resend (from OTP page)
        $userId = $request->session()->get('otp_user_id');

        if (!$userId) {
            return redirect()->route('register');
        }

        $user = User::findOrFail($userId);

        OtpService::generateAndSendOtp($user);

        return redirect()->route('otp.verify')->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
    }
}
