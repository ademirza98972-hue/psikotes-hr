<?php

use App\Http\Middleware\CekIzin;
use App\Console\Commands\PurgeSoftDeletes;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Portal terpisah: tamu di halaman admin ke /admin/login, selain itu ke /login
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*') ? route('login.admin') : route('login'));
        $middleware->redirectUsersTo(fn () => in_array(Auth::user()?->tipe_akun, ['kandidat', 'karyawan'], true)
            ? route('peserta.dashboard')
            : route('admin.dashboard'));

        $middleware->alias([
            'izin'              => CekIzin::class,
            'paksa-ganti-password' => \App\Http\Middleware\PaksaGantiPassword::class,
        ]);
    })
    ->withSchedule(function ($schedule): void {
        $schedule->command(PurgeSoftDeletes::class)
            ->dailyAt('03:00')
            ->withoutOverlapping();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
