<?php

use Illuminate\Contracts\Cache\LockTimeoutException;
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
        // Cấu hình chuyển hướng mặc định của Laravel:
        // - Khi chưa đăng nhập mà truy cập trang yêu cầu đăng nhập -> chuyển về /login
        // - Khi đã đăng nhập mà truy cập lại trang /login -> chuyển về /home
        $middleware->redirectTo(
            guests: '/login',
            users: '/home'
        );

        // Đăng ký alias middleware "role" và "active"
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'active' => \App\Http\Middleware\ActiveUserMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Xử lý an toàn lỗi chờ khóa session blocking (trước khi session khởi tạo)
        $exceptions->render(function (LockTimeoutException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Hệ thống đang xử lý yêu cầu trước đó của bạn. Vui lòng thử lại sau ít giây.',
                ], 423);
            }

            return response(
                '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Đang xử lý</title></head>'
                . '<body style="font-family:sans-serif;max-width:520px;margin:64px auto;padding:0 16px;">'
                . '<h2>Yêu cầu trước đó đang được xử lý</h2>'
                . '<p>Phiên làm việc của bạn đang xử lý một thao tác khác. Vui lòng thử lại sau vài giây.</p>'
                . '<p><a href="' . e(route('cart.index')) . '">Quay lại giỏ hàng</a></p>'
                . '</body></html>',
                423,
                ['Content-Type' => 'text/html; charset=UTF-8']
            );
        });
    })->create();
