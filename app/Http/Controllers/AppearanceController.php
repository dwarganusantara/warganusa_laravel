<?php

namespace App\Http\Controllers;

use App\Services\PublicContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class AppearanceController extends Controller
{
    public function edit(Request $request, PublicContent $content)
    {
        return view('admin.appearance', [
            'title' => 'Tampilan & Desain',
            'appearance' => $content->appearance(),
            'media' => DB::table('media')->orderByDesc('created_at')->orderByDesc('id')->get()->all(),
            'auth_user' => $request->user(),
            'unread_count' => DB::table('inquiries')->where('is_read', 0)->count(),
        ]);
    }

    public function update(Request $request)
    {
        $colors = array_keys(config('dwn.colors'));
        $slots = array_keys(config('dwn.slots'));
        $sources = array_keys(config('dwn.art'));
        $mediaRule = ['nullable', 'string', Rule::exists('media', 'path')];
        $rules = [
            'colors' => ['required', 'array:'.implode(',', $colors)],
            'art' => ['required', 'array:'.implode(',', $slots)],
            'logo' => $mediaRule,
            'leaves' => 'required|boolean',
        ];
        foreach ($colors as $color) {
            $rules["colors.{$color}"] = ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'];
        }
        foreach ($slots as $slot) {
            $rules["art.{$slot}"] = ['required', 'array:source,image,fit,x,y'];
            $rules["art.{$slot}.source"] = ['required', 'string', Rule::in($sources)];
            $rules["art.{$slot}.image"] = $mediaRule;
            $rules["art.{$slot}.fit"] = ['required', 'in:cover,contain'];
            $rules["art.{$slot}.x"] = 'required|integer|between:0,100';
            $rules["art.{$slot}.y"] = 'required|integer|between:0,100';
        }
        $input = $request->only('colors', 'art', 'logo', 'leaves');
        $check = Validator::make($input, $rules);
        if ($check->fails()) {
            return redirect()->to(app_url('admin/tampilan'), 303)->withErrors($check)->withInput($input);
        }
        $appearance = $check->validated() + ['logo' => null];
        DB::transaction(function () use ($request, $appearance) {
            DB::table('settings')->upsert([
                ['key' => 'appearance', 'value' => json_encode($appearance, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)],
            ], ['key'], ['value']);
            $this->audit($request, 'Memperbarui tampilan visual website');
        });

        return redirect()->to(app_url('admin/tampilan'), 303)->with('success',
            'Tampilan diterbitkan. Warna dan gambar baru sudah digunakan pada website.');
    }

    public function reset(Request $request)
    {
        DB::transaction(function () use ($request) {
            DB::table('settings')->where('key', 'appearance')->delete();
            $this->audit($request, 'Mengembalikan tampilan visual bawaan');
        });

        return redirect()->to(app_url('admin/tampilan'), 303)->with('success',
            'Tampilan kembali ke mockup bawaan. Konten, harga, dan media tetap tersimpan.');
    }

    private function audit(Request $request, string $action): void
    {
        $now = now()->toDateTimeString();
        DB::table('audit_logs')->insert([
            'user_id' => $request->user()->id, 'action' => $action, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
}
