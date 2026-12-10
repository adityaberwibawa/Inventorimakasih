<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $key = Str::lower((string) $request->input('email')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        $token = Auth::guard('api')->attempt($request->only('email', 'password'));

        if (! is_string($token)) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        RateLimiter::clear($key);

        return redirect()
            ->intended(route('barang.index'))
            ->withCookie(cookie(
                'jwt_token',
                $token,
                (int) config('jwt.ttl'),
                '/',
                null,
                app()->isProduction(),
                true,
                false,
                'lax',
            ));
    }

    public function destroy(): RedirectResponse
    {
        try {
            Auth::guard('api')->logout();
        } catch (\Throwable) {
            // Token sudah tidak valid; cookie tetap harus dibersihkan.
        }

        return redirect()->route('login')->withoutCookie('jwt_token');
    }
}
