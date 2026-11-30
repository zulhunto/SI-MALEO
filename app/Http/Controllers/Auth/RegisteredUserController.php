<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view (disabled for public, handled via admin).
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('login')->with('status', 'Pendaftaran akun baru hanya dapat dilakukan melalui Administrator Sarpras.');
    }

    /**
     * Handle an incoming registration request (disabled for public).
     */
    public function store(Request $request): RedirectResponse
    {
        return redirect()->route('login')->with('status', 'Pendaftaran akun baru hanya dapat dilakukan melalui Administrator Sarpras.');
    }
}
