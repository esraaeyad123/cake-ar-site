<?php

use App\Http\Middleware\SetCakeLocale;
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
        // لغة الصفحات (عربي / إنجليزي)
        $middleware->web(append: [SetCakeLocale::class]);
        // البحث بالصورة ينطلب من jomacake.com (موقع ثاني)، فما فيه توكن CSRF
        $middleware->validateCsrfTokens(except: ['shop/image-search']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
