<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class PreventDuplicateSubmission
{
    private const WRITE_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    private const EXCLUDED_ROUTES = [
        'login',
        'login.process',
        'registrasi',
        'registrasi.process',
        'logout',
        'kalkulasi.hitung',
        'api.login',
        'api.register',
        'api.logout',
        'api.kalkulasi.hitung',
    ];

    private const TOKEN_TTL_SECONDS = 300;
    private const PAYLOAD_LOCK_SECONDS = 5;

    /**
     * Mencegah pengiriman formulir ganda (duplicate form submission) baik melalui
     * token idempotensi maupun sidik jari payload sementara.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), self::WRITE_METHODS, true)) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        if ($routeName !== null && in_array($routeName, self::EXCLUDED_ROUTES, true)) {
            return $next($request);
        }

        $actor = $request->user()?->email
            ?? ($request->hasSession() ? $request->session()->getId() : null)
            ?? $request->ip();

        $routeKey = $routeName ?: $request->path();

        $submissionToken = trim((string) (
            $request->header('X-Idempotency-Key')
            ?? $request->input('_submission_token', '')
        ));

        $tokenCacheKey = null;
        if ($submissionToken !== '') {
            $tokenCacheKey = 'dup_token:' . sha1($actor . '|' . $routeKey . '|' . $submissionToken);

            if (! Cache::add($tokenCacheKey, true, self::TOKEN_TTL_SECONDS)) {
                return $this->duplicateResponse($request);
            }
        }

        $payload = $request->except(['_token', '_method', '_submission_token']);
        ksort($payload);

        $filesMeta = [];
        foreach ($request->allFiles() as $field => $file) {
            if ($file instanceof UploadedFile) {
                $filesMeta[$field] = $file->getClientOriginalName() . ':' . $file->getSize();
            }
        }
        ksort($filesMeta);

        $payloadCacheKey = 'dup_payload:' . sha1(
            $actor . '|' . $request->method() . '|' . $routeKey . '|' . json_encode($payload) . '|' . json_encode($filesMeta)
        );

        if (! Cache::add($payloadCacheKey, true, self::PAYLOAD_LOCK_SECONDS)) {
            return $this->duplicateResponse($request);
        }

        $response = $next($request);

        $hasSessionErrors = $request->hasSession() && $request->session()->has('errors');
        if ($response->getStatusCode() >= 400 || $hasSessionErrors) {
            if ($tokenCacheKey !== null) {
                Cache::forget($tokenCacheKey);
            }
            Cache::forget($payloadCacheKey);
        }

        return $response;
    }

    private function duplicateResponse(Request $request): Response
    {
        $pesan = 'Pengiriman formulir duplikat dicegah. Permintaan Anda sudah atau sedang diproses.';

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'sukses' => false,
                'pesan'  => $pesan,
            ], 409, ['X-Duplicate-Submission' => 'blocked']);
        }

        $fallback = $request->user()?->email === 'admin@gmail.com'
            ? route('admin.tips')
            : route('dashboard');

        return redirect()
            ->back(fallback: $fallback)
            ->with('error', $pesan)
            ->withHeaders(['X-Duplicate-Submission' => 'blocked']);
    }
}
