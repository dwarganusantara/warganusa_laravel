<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RequireAdminSession;
use App\Models\User;
use App\Services\PublicContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

final class AdminSessionController extends Controller
{
    private const DUMMY_HASH = '$2y$12$V6cDhWoT3fTN0FDAvJ8XXuoCCjvc72SlI.3Eq2DDd.GuHxEW2EnX.';

    public function create(Request $request)
    {
        return RequireAdminSession::valid($request) ? redirect()->to(app_url('admin')) : view('admin.pages.login');
    }

    public function store(Request $request)
    {
        if (RequireAdminSession::valid($request)) {
            return redirect()->to(app_url('admin'), 303);
        }
        $validator = Validator::make($request->only('email', 'password'), [
            'email' => 'required|string|max:150',
            'password' => 'required|string',
        ]);
        $email = $request->input('email');
        $back = redirect()->to(app_url('admin/login'), 303)->withInput(['email' => is_string($email) ? $email : '']);
        if ($validator->fails()) {
            return $back->withErrors($validator);
        }
        $input = $validator->validated();
        $field = filter_var($input['email'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::query()->where($field, $input['email'])->first();
        $key = 'admin-login:'.($user ? 'id:'.$user->id : 'name:'.hash('sha256', mb_strtolower($input['email'])));
        if (RateLimiter::tooManyAttempts($key, 10)) {
            Log::notice('LOGIN_LOCKED', ['ip' => $request->ip(), 'user_id' => $user?->id]);

            abort(429, 'Terlalu banyak percobaan masuk. Coba lagi beberapa saat.', ['Retry-After' => RateLimiter::availableIn($key)]);
        }
        $hash = $user?->getAuthPassword() ?? self::DUMMY_HASH;
        if (!password_verify($input['password'], $hash) || !$user) {
            RateLimiter::hit($key, 900);
            Log::notice('LOGIN_FAILED', ['ip' => $request->ip(), 'user_id' => $user?->id]);

            return $back->withErrors(['email' => 'Username/email atau kata sandi tidak cocok.']);
        }
        if (password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 12]) && strlen($input['password']) <= 72) {
            $updated = password_hash($input['password'], PASSWORD_BCRYPT, ['cost' => 12]);
            if (!DB::table('users')->where('id', $user->id)->where('password', $hash)->update(['password' => $updated])) {
                return $back->withErrors(['email' => 'Username/email atau kata sandi tidak cocok.']);
            }
            $hash = $updated;
            $user->refresh();
        }
        RateLimiter::clear($key);
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('admin_password_fingerprint', hash('sha256', $hash));
        $now = now()->toDateTimeString();
        DB::table('audit_logs')->insert(['user_id' => $user->id, 'action' => 'Masuk ke CMS', 'created_at' => $now, 'updated_at' => $now]);
        $destination = (string) $request->session()->pull('admin_intended_path', 'admin');

        return redirect()->to(app_url($destination), 303);
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to(app_url('admin/login'), 303);
    }

    public function dashboard(Request $request, PublicContent $content)
    {
        $items = $content->contents();
        $ofType = fn ($type) => array_values(array_filter($items, fn ($item) => $item->type === $type));
        $unread = DB::table('inquiries')->where('is_read', 0)->count();

        return view('admin.dashboard', [
            'title' => 'Dashboard',
            'auth_user' => $request->user(),
            'pages' => $ofType('page'),
            'products' => $ofType('product'),
            'promos' => $ofType('promo'),
            'inquiries' => DB::table('inquiries')->orderByDesc('created_at')->orderByDesc('id')->limit(5)->get()->all(),
            'unread' => $unread,
            'unread_count' => $unread,
            'total' => DB::table('inquiries')->count(),
            'mediaCount' => DB::table('media')->count(),
            'logs' => DB::table('audit_logs')->orderByDesc('created_at')->orderByDesc('id')->limit(6)->get()->all(),
        ]);
    }
}
