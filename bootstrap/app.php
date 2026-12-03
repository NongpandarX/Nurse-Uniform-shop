<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // ยกเว้น /logout จาก CSRF เพื่อไม่ให้ขึ้น 419 Page Expired เมื่อ session หมดอายุหรือสลับแท็บ
        $middleware->validateCsrfTokens(except: [
            'logout',
        ]);

        // Register route middleware aliases (§4 Middleware Chain)
        $middleware->alias([
            'active.user'   => \App\Http\Middleware\EnsureActiveUser::class,
            'role'          => \App\Http\Middleware\EnsureRole::class,
            'branch.scope'  => \App\Http\Middleware\BranchScope::class,
            'device.bound'  => \App\Http\Middleware\EnsureDeviceBound::class,
            'shop.open'     => \App\Http\Middleware\EnsureShopOpen::class,
            'geofence'      => \App\Http\Middleware\EnsureWithinGeofence::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // จัดการ TokenMismatchException (419 Page Expired) ฝั่งเว็บให้ Redirect อย่างนุ่มนวล
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'เซสชันหมดอายุ กรุณารีเฟรชหน้าเว็บแล้วลองใหม่อีกครั้ง',
                ], 419);
            }

            if ($request->is('logout')) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login');
            }

            return redirect()->route('login')->with('error', 'หน้าเว็บหมดอายุ กรุณาเข้าสู่ระบบหรือทำรายการใหม่อีกครั้ง');
        });
    })->create();
