<?php

use App\Http\Middleware\AkunAktif;
use App\Http\Middleware\BukanSendiri;
use App\Http\Middleware\HeaderAman;
use App\Http\Middleware\Izin;
use App\Http\Middleware\Pratinjau;
use App\Support\Ditolak;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [AkunAktif::class, HeaderAman::class, Pratinjau::class]);
        $middleware->alias(['pengelola' => BukanSendiri::class, 'izin' => Izin::class]);
        $middleware->redirectGuestsTo('/masuk');
        $middleware->redirectUsersTo('/');
        // Diisi alamat reverse proxy (misalnya Nginx atau Caddy) agar HTTPS dan IP pengunjung terbaca benar.
        if ($proxy = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxy === '*' ? '*' : array_map(trim(...), explode(',', $proxy)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([Ditolak::class, InvalidFormatException::class]);
        $exceptions->map(InvalidFormatException::class, fn () => new Ditolak('Tanggal tidak valid.'));
        $exceptions->render(fn (Ditolak $e, Request $r) => $r->expectsJson() ? response()->json(['message' => $e->getMessage()], 422) : back(fallback: '/')->withInput()->with('galat', $e->getMessage()));
    })->create();
