<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->prepend([
            \App\Http\Middleware\TrustEdgeForwardedHost::class,
            \App\Http\Middleware\EncryptedUrlMiddleware::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            '*/api/check-nik',
            'api/public/check-nik',
            'api/*',
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'module.enabled' => \App\Http\Middleware\EnsureModuleEnabled::class,
            'super_admin' => \App\Http\Middleware\EnsureSuperAdmin::class,
            'permission' => \App\Http\Middleware\CheckMenuPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // 1. Human-friendly Query & Database Exception Handling
        $exceptions->render(function (\Illuminate\Database\QueryException $e, Request $request) {
            \Illuminate\Support\Facades\Log::error('QueryException caught: ' . $e->getMessage(), [
                'sql' => $e->getSql(),
                'bindings' => $e->getBindings(),
            ]);

            $sqlState = $e->errorInfo[0] ?? null;
            $rawMsg = $e->getMessage();

            $userMessage = 'Terjadi kendala saat memproses data ke database. Silakan coba beberapa saat lagi.';

            if ($sqlState === '22001' || str_contains($rawMsg, 'right truncated') || str_contains($rawMsg, 'value too long')) {
                $userMessage = 'Teks yang Anda masukkan melebihi batas panjang karakter yang diizinkan. Silakan persingkat isian Anda.';
            } elseif ($sqlState === '23505' || str_contains($rawMsg, 'unique constraint') || str_contains($rawMsg, 'Duplicate entry')) {
                $userMessage = 'Data yang Anda masukkan sudah terdaftar di sistem (misal email, nomor registrasi, atau kode singkatan sudah digunakan pihak lain).';
            } elseif ($sqlState === '23503' || str_contains($rawMsg, 'foreign key constraint') || str_contains($rawMsg, 'is still referenced')) {
                $userMessage = 'Data tidak dapat dihapus karena masih terhubung dengan catatan lain yang aktif.';
            } elseif (str_contains($rawMsg, 'Connection refused') || str_contains($rawMsg, 'timed out') || str_contains($rawMsg, 'could not connect to server')) {
                $userMessage = 'Layanan database sedang sibuk atau mengalami gangguan sementara. Silakan coba kembali beberapa saat lagi.';
            }

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $userMessage,
                ], 422);
            }

            return back()->with('error', $userMessage);
        });

        // 2. Human-friendly File Upload Size Limit Exception
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, Request $request) {
            $msg = 'Ukuran berkas yang diunggah melebihi batas maksimal server. Silakan pilih berkas yang lebih kecil (maksimal 2MB).';
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 413);
            }
            return back()->with('error', $msg);
        });

        // 3. API Validation Exception (Uniform JSON response for Android/REST clients)
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->validator->errors()->first() ?? 'Data yang Anda masukkan belum sesuai format validasi.',
                    'errors' => $e->errors(),
                ], 422);
            }
        });

        // 4. Authentication Exception (401 / Session Not Found)
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi autentikasi telah berakhir atau tidak valid. Silakan login kembali.',
                ], 401);
            }
            return redirect()->guest(route('login'))->with('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.');
        });

        // 5. Rate Limiting / Too Many Requests (429)
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, Request $request) {
            $msg = 'Terlalu banyak permintaan dalam waktu singkat. Mohon tunggu beberapa saat sebelum mencoba kembali.';
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 429);
            }
            return back()->with('error', $msg);
        });

        // 6. Access Denied / Forbidden (403)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e, Request $request) {
            $msg = 'Anda tidak memiliki hak wewenang untuk mengakses halaman atau data ini.';
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            return inertia('Error', [
                'status' => 403,
                'message' => $msg,
            ])->toResponse($request)->setStatusCode(403);
        });

        // 7. Not Found (404)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, Request $request) {
            $msg = 'Data atau halaman yang Anda cari tidak ditemukan.';
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 404);
            }
            return inertia('Error', [
                'status' => 404,
                'message' => $msg,
            ])->toResponse($request)->setStatusCode(404);
        });

        // 8. General HTTP Exceptions (including 419 Page Expired & 503 Maintenance)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, Request $request) {
            $status = $e->getStatusCode();

            // 419 Token Expired (CSRF Mismatch)
            if ($status === 419) {
                if ($request->is('api/*') || $request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => 'Sesi Anda telah berakhir. Silakan login kembali.'], 419);
                }
                return redirect()->route('login')->with('error', 'Sesi Anda telah berakhir demi keamanan data. Silakan masuk kembali.');
            }

            if ($request->is('api/*') || $request->expectsJson()) {
                $messages = [
                    401 => 'Sesi autentikasi telah berakhir atau tidak valid. Silakan login kembali.',
                    403 => 'Anda tidak memiliki hak akses untuk fitur ini.',
                    404 => 'Data atau layanan yang diminta tidak ditemukan.',
                    429 => 'Terlalu banyak permintaan dalam waktu singkat. Mohon tunggu beberapa saat.',
                    500 => 'Terjadi gangguan internal server. Silakan coba kembali nanti.',
                    503 => 'Sistem sedang dalam pemeliharaan berkala.',
                ];
                return response()->json([
                    'success' => false,
                    'message' => $messages[$status] ?? ($e->getMessage() ?: 'Terjadi kendala pada permintaan Anda.'),
                ], $status);
            }

            if (in_array($status, [403, 404, 500, 503])) {
                return inertia('Error', [
                    'status' => $status,
                    'message' => $e->getMessage() ?: null,
                ])->toResponse($request)->setStatusCode($status);
            }
        });

        // 9. Unhandled Server Exceptions (500) in Production
        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($e instanceof \Illuminate\Validation\ValidationException ||
                $e instanceof \Illuminate\Auth\AuthenticationException ||
                $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                return null;
            }

            if (!config('app.debug')) {
                \Illuminate\Support\Facades\Log::error('Unhandled Server Exception: ' . $e->getMessage(), [
                    'exception' => get_class($e),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]);

                if ($request->is('api/*') || $request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Terjadi gangguan pada server. Silakan coba kembali beberapa saat lagi.',
                    ], 500);
                }

                return inertia('Error', [
                    'status' => 500,
                    'message' => 'Terjadi kendala teknis pada server. Tim kami sedang menanganinya.',
                ])->toResponse($request)->setStatusCode(500);
            }
        });
    })->create();

// Pada lingkungan Serverless (Vercel), gunakan /tmp/storage yang writable
if (getenv('VERCEL') || isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL'])) {
    $tmpStorage = '/tmp/storage';
    foreach ([
        "$tmpStorage/app/public",
        "$tmpStorage/app/private",
        "$tmpStorage/app/documents/ktp",
        "$tmpStorage/app/documents/kk",
        "$tmpStorage/framework/views",
        "$tmpStorage/framework/cache/data",
        "$tmpStorage/framework/sessions",
        "$tmpStorage/logs",
        '/tmp/views',
    ] as $dir) {
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }
    $app->useStoragePath($tmpStorage);
}

return $app;
