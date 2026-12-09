<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 60;

    private function loginThrottleKey(Request $request): string
    {
        return 'api-login:' . Str::transliterate(Str::lower((string) $request->input('email'))) . '|' . $request->ip();
    }

    /**
     * Otentikasi dan pembuatan token API
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $throttleKey = $this->loginThrottleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $detik = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'sukses'      => false,
                'pesan'       => "Terlalu banyak percobaan login yang gagal. Silakan coba lagi dalam {$detik} detik.",
                'retry_after' => $detik,
            ], 429, ['Retry-After' => $detik]);
        }

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

            return response()->json([
                'sukses' => false,
                'pesan'  => 'Email atau kata sandi salah.',
            ], 422);
        }

        RateLimiter::clear($throttleKey);
        $token = $user->createToken('api_token')->plainTextToken;

        return response()->json([
            'sukses' => true,
            'pesan'  => 'Login berhasil.',
            'data'   => [
                'token' => $token,
                'user'  => new UserResource($user),
            ],
        ]);
    }

    /**
     * Registrasi pengguna baru via API
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'nama.required'      => 'Nama lengkap wajib diisi.',
            'email.required'     => 'Email wajib diisi.',
            'email.email'        => 'Format email tidak valid.',
            'email.unique'       => 'Email sudah terdaftar.',
            'password.required'  => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min'       => 'Kata sandi minimal 8 karakter.',
        ]);

        $user = User::create($data);
        $token = $user->createToken('api_token')->plainTextToken;

        return response()->json([
            'sukses' => true,
            'pesan'  => 'Registrasi berhasil.',
            'data'   => [
                'token' => $token,
                'user'  => new UserResource($user),
            ],
        ], 201);
    }

    /**
     * Ambil data pengguna saat ini
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'sukses' => true,
            'data'   => new UserResource($request->user()),
        ]);
    }

    /**
     * Cabut token / logout
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user) {
            // Cabut token yang sedang dipakai jika ada
            if (method_exists($user, 'currentAccessToken') && $user->currentAccessToken()) {
                $user->currentAccessToken()->delete();
            }
        }

        return response()->json([
            'sukses' => true,
            'pesan'  => 'Berhasil keluar.',
        ]);
    }
}
