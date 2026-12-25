<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class RequireAdminSession
{
    public static function valid(Request $request): bool
    {
        $user = $request->user();
        if (!$user) {
            return false;
        }
        if (hash_equals(hash('sha256', $user->getAuthPassword()), (string) $request->session()->get('admin_password_fingerprint'))) {
            return true;
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return false;
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (self::valid($request)) {
            return $next($request);
        }
        if ($request->isMethod('GET')) {
            $request->session()->put('admin_intended_path', $request->path().($request->getQueryString() ? '?'.$request->getQueryString() : ''));
        }

        return redirect()->to(app_url('admin/login'), $request->isMethodSafe() ? 302 : 303);
    }
}
