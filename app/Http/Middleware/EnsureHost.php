<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chỉ cho MC (đã đăng nhập bằng mật khẩu trong .env: HOST_PASSWORD) truy cập.
 */
class EnsureHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get('is_host')) {
            if ($request->expectsJson()) {
                abort(401, 'Chưa đăng nhập');
            }

            return redirect('/login');
        }

        return $next($request);
    }
}
