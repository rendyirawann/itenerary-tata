<?php

use App\Support\ErrorMessage;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        channels: __DIR__ . '/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'forbid-banned-user' => \Cog\Laravel\Ban\Http\Middleware\ForbidBannedUser::class,
            'antispam' => \App\Http\Middleware\ProtectAgainstSpam::class,
        ]);

        // Berjalan di SEMUA request (termasuk halaman error): header keamanan,
        // X-Robots-Tag, lalu penjaga signature URL.
        $middleware->prepend([
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\SetRobotsTag::class,
            \App\Http\Middleware\BlockSuspiciousRequests::class,
        ]);

        $middleware->web(append: [
            // Memutus sesi lain saat password berubah ("logout perangkat lain").
            \Illuminate\Session\Middleware\AuthenticateSession::class,
            \App\Http\Middleware\SanitizeInput::class,
            \App\Http\Middleware\CheckMaintenanceMode::class,
            'throttle:web',
        ]);

        $middleware->api(prepend: [
            \App\Http\Middleware\SanitizeInput::class,
        ]);

        // CSRF berlaku untuk semua route stateful. Tambahkan path di sini HANYA
        // untuk webhook eksternal yang diverifikasi lewat signature.
        $middleware->validateCsrfTokens(except: []);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('trips.index'));

        // Proxy tepercaya dibaca dari config/trustedproxy.php (TRUSTED_PROXIES)
        // oleh middleware TrustProxies bawaan.
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // Akses ditolak dicatat sebagai event keamanan (tanpa data sensitif).
        // Memakai render() karena HttpException tidak pernah melewati report().
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request): null {
            Log::channel('security')->warning('Akses ditolak (403)', [
                'user_id' => $request->user()?->getKey(),
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);

            return null;
        });

        // Semua respon JSON memakai bentuk {status, message, errors?}.
        $exceptions->render(function (Throwable $e, Request $request): ?JsonResponse {
            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            if ($e instanceof ValidationException) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Masih ada data yang belum sesuai. Cek lagi ya.',
                    'errors' => $e->errors(),
                ], $e->status);
            }

            if ($e instanceof AuthenticationException) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Sesi berakhir. Silakan masuk lagi.',
                ], 401);
            }

            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
            $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

            return response()->json([
                'status' => 'error',
                'message' => ErrorMessage::for($status, $e, $headers),
            ], $status, $headers);
        });
    })->create();
