<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Laravel\Socialite\Facades\Socialite;
use Inertia\Inertia;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request)
    {
        // Cegah fatal error jika kredensial Google OAuth belum dikonfigurasi di .env
        if (empty(config('services.google.client_id')) || empty(config('services.google.client_secret'))) {
            return redirect()->route('login')->withErrors([
                'email' => 'Fitur Masuk dengan Google belum aktif karena Google Client ID & Secret belum dikonfigurasi di file .env. Silakan masuk menggunakan Email dan Password akun Anda.'
            ]);
        }

        $intent = $request->query('intent', 'login');
        $request->session()->put('google_auth_intent', $intent);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect()->route('login')->withErrors([
                'email' => 'Gagal melakukan autentikasi dengan akun Google. Silakan coba lagi.'
            ]);
        }

        $googleEmail = $googleUser->getEmail();

        // Cari akun di database SI MALEO berdasarkan email Google
        $user = User::where('email', $googleEmail)->first();

        // JIKA AKUN SUDAH TERDAFTAR DI SISTEM:
        if ($user) {
            // Cek apakah akun aktif
            if (!$user->is_active) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Akun Anda (' . $googleEmail . ') dinonaktifkan oleh administrator. Silakan hubungi Administrator Sarpras.'
                ]);
            }

            // Tautkan google_id jika belum terhubung
            if (!$user->google_id) {
                $user->update(['google_id' => $googleUser->getId()]);
            }

            Auth::login($user);
            $request->session()->regenerate();
            return redirect()->route('dashboard');
        }

        // JIKA AKUN TIDAK TERDAFTAR DI SISTEM -> TOLAK LOGIN
        return redirect()->route('login')->withErrors([
            'email' => 'Akun Google (' . $googleEmail . ') belum terdaftar di sistem SI MALEO. Silakan hubungi Administrator Sarpras untuk pembuatan akun.'
        ]);
    }

    public function complete(Request $request)
    {
        $data = $request->session()->get('google_register_data');

        if (!$data) {
            return redirect()->route('register')->withErrors(['email' => 'Sesi pendaftaran habis, silakan ulangi.']);
        }

        return Inertia::render('Auth/RegisterComplete', [
            'email' => $data['email'],
            'name'  => $data['name'],
            'role'  => $data['role'] ?? 'guru', // Pre-select whatever was in session (if any)
        ]);
    }

    public function storeComplete(Request $request)
    {
        $data = $request->session()->get('google_register_data');

        if (!$data) {
            return redirect()->route('register')->withErrors(['email' => 'Sesi pendaftaran habis, silakan ulangi.']);
        }

        $request->validate([
            'name'     => 'required|string|max:255',
            'role'     => 'required|string|in:guru',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name'               => $request->name,
            'email'              => $data['email'],
            'google_id'          => $data['google_id'],
            'role'               => $request->role,
            'is_active'          => true,
            'email_verified_at'  => null,
            'password'           => Hash::make($request->password),
        ]);

        $request->session()->forget('google_register_data');

        OtpService::generateAndSendOtp($user);

        $request->session()->put('otp_user_id', $user->id);

        return redirect()->route('otp.verify');
    }
}
