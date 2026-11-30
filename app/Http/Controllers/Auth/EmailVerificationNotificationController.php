<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }

    /**
     * Send a new email verification notification for unauthenticated users.
     * For Google accounts: use OTP. For manual accounts: link-based.
     */
    public function resendGuest(Request $request): RedirectResponse
    {
        $request->validate(['email' => 'required|email|exists:user,email']);

        $user = User::where('email', $request->email)->first();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('login')->with('status', 'Akun Anda sudah diverifikasi, silakan masuk.');
        }

        // Google-registered accounts use OTP verification
        if ($user->google_id) {
            OtpService::generateAndSendOtp($user);
            $request->session()->put('otp_user_id', $user->id);
            return redirect()->route('otp.verify')->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
        }

        // Manual accounts fall back to link
        $user->sendEmailVerificationNotification();

        return back()->with('status', 'Link verifikasi baru telah dikirim ke email Anda.');
    }
}
