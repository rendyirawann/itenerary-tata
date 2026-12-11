<?php

use App\Http\Middleware\BlockSuspiciousRequests;
use App\Http\Middleware\CheckMaintenanceMode;
use App\Http\Middleware\ProtectAgainstSpam;
use App\Http\Middleware\SanitizeInput;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetRobotsTag;
use App\Support\ErrorMessage;
use Cog\Laravel\Ban\Http\Middleware\ForbidBannedUser;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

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
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'forbid-banned-user' => ForbidBannedUser::class,
            'antispam' => ProtectAgainstSpam::class,
        ]);

        // Berjalan di SEMUA request (termasuk halaman error): header keamanan,
        // X-Robots-Tag, lalu penjaga signature URL.
        $middleware->prepend([
            SecurityHeaders::class,
            SetRobotsTag::class,
            BlockSuspiciousRequests::class,
        ]);

        $middleware->web(append: [
            // Memutus sesi lain saat password berubah ("logout perangkat lain").
            AuthenticateSession::class,
            SanitizeInput::class,
            CheckMaintenanceMode::class,
            'throttle:web',
        ]);

        $middleware->api(prepend: [
            SanitizeInput::class,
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

        // ID dari URL yang formatnya salah (mis. /admin/users/abc pada kolom
        // uuid/bigint) membuat PostgreSQL melempar 22P02/22003. Itu kesalahan
        // alamat, bukan kerusakan server, jadi tampilkan 404 alih-alih 500.
        $exceptions->map(fn (QueryException $e) => in_array((string) $e->getCode(), ['22P02', '22003'], true)
            ? new NotFoundHttpException('', $e)
            : $e);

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
