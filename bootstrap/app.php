<?php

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
        $middleware->trustProxies(at: '*');
        // Tek giriş (dianorapanel.com). PANEL_LOGIN_URL boşsa (local) kontrol yapılmaz.
        $middleware->web(append: [
            \App\Http\Middleware\PanelOturumu::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, Request $request) {
            return redirect()->route('fatura.yukle')->with('hatalar', [
                'Yüklenen dosyaların toplam boyutu sunucu limitini (' . ini_get('post_max_size') . ') aşıyor. Daha az dosyayla tekrar deneyin.',
            ]);
        });
    })->create();
