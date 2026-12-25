<?php

namespace App\Http\Controllers;

use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.users', [
            'title' => 'Pengguna Admin',
            'auth_user' => $request->user(),
            'unread_count' => DB::table('inquiries')->where('is_read', 0)->count(),
            'users' => DB::table('users')->orderBy('id')->get(['id', 'name', 'email'])->all(),
        ]);
    }

    public function store(Request $request)
    {
        $validation = Validator::make($request->all(), $this->identityRules() + ['password' => $this->passwordRules()]);
        $redirect = $this->redirectUsers();
        $old = $request->only('name', 'email');
        if ($validation->fails()) {
            return $redirect->withErrors($validation)->withInput(array_filter($old, 'is_string'));
        }
        $data = $validation->validated();
        try {
            DB::transaction(function () use ($request, $data) {
                $now = now()->toDateTimeString();
                DB::table('users')->insert([
                    'name' => $data['name'], 'email' => $data['email'],
                    'password' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $this->audit($request, 'Menambah administrator: '.$data['email']);
            });
        } catch (UniqueConstraintViolationException) {
            return $redirect->withErrors(['email' => 'Email ini sudah dipakai administrator lain.'])->withInput($old);
        }

        return $redirect->with('success', 'Administrator berhasil ditambahkan.');
    }

    public function profile(Request $request)
    {
        $original = $request->only('name', 'email');
        $input = $original;
        if (is_string($input['email'] ?? null)) {
            $input['email'] = mb_strtolower($input['email']);
        }
        $validation = Validator::make($input, $this->identityRules((int) $request->user()->id));
        $redirect = $this->redirectUsers();
        if ($validation->fails()) {
            return $redirect->with('profile_errors', $validation->errors()->toArray())->withInput(array_filter($original, 'is_string'));
        }
        try {
            DB::transaction(function () use ($request, $validation) {
                DB::table('users')->where('id', $request->user()->id)
                    ->update($validation->validated() + ['updated_at' => now()->toDateTimeString()]);
                $this->audit($request, 'Memperbarui profil akun sendiri');
            });
        } catch (UniqueConstraintViolationException) {
            return $redirect->with('profile_errors', ['email' => ['Email ini sudah dipakai administrator lain.']])->withInput($original);
        }

        return $redirect->with('success', 'Profil akun diperbarui.');
    }

    public function password(Request $request)
    {
        $user = $request->user();
        $currentHash = $user->getAuthPassword();
        $validation = Validator::make($request->all(), [
            'current_password' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail) use ($currentHash) {
                if (is_string($value) && !password_verify($value, $currentHash)) {
                    $fail('Kata sandi saat ini tidak sesuai.');
                }
            }],
            'password' => $this->passwordRules(),
        ]);
        $redirect = $this->redirectUsers();
        if ($validation->fails()) {
            return $redirect->with('password_errors', $validation->errors()->toArray());
        }
        $newHash = password_hash($validation->validated()['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        $saved = DB::transaction(function () use ($request, $user, $currentHash, $newHash) {
            $updated = DB::table('users')->where('id', $user->id)->where('password', $currentHash)->update([
                'password' => $newHash, 'updated_at' => now()->toDateTimeString(),
            ]);
            if ($updated) {
                $this->audit($request, 'Mengubah kata sandi sendiri');
            }

            return (bool) $updated;
        });
        if (!$saved) {
            return $redirect->with('password_errors', ['current_password' => ['Kata sandi saat ini tidak sesuai.']]);
        }
        $user->refresh();
        $request->session()->regenerate(true);
        $request->session()->put('admin_password_fingerprint', hash('sha256', $newHash));

        return $redirect->with('success', 'Kata sandi berhasil diperbarui. Gunakan kata sandi baru saat login berikutnya.');
    }

    private function identityRules(?int $except = null): array
    {
        $unique = Rule::unique('users', 'email');
        if ($except !== null) {
            $unique->ignore($except);
        }

        return ['name' => 'required|string|max:100', 'email' => ['required', 'string', 'email', 'max:150', $unique]];
    }

    private function passwordRules(): array
    {
        return [
            'bail', 'required', 'string', 'confirmed', Password::min(12)->mixedCase()->numbers(),
            function (string $attribute, mixed $value, Closure $fail) {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('Kata sandi harus berukuran maksimal 72 byte dan tidak boleh memuat karakter NUL.');
                }
            },
        ];
    }

    private function redirectUsers()
    {
        return redirect()->to(app_url('admin/pengguna'), 303);
    }

    private function audit(Request $request, string $action): void
    {
        $now = now()->toDateTimeString();
        DB::table('audit_logs')->insert([
            'user_id' => $request->user()->id, 'action' => $action, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
}
