<?php

namespace App\Http\Controllers;

use App\Services\ImageMetadata;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Throwable;

final class MediaController extends Controller
{
    private const EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function index(Request $request)
    {
        return view('admin.media', [
            'title' => 'Media & Galeri',
            'items' => DB::table('media')->orderByDesc('created_at')->orderByDesc('id')->get()->all(),
            'auth_user' => $request->user(),
            'unread_count' => DB::table('inquiries')->where('is_read', 0)->count(),
        ]);
    }

    public function store(Request $request, ImageMetadata $metadata)
    {
        $file = $request->file('image');
        $validation = Validator::make(['image' => $file], [
            'image' => ['bail', 'required', 'image', 'mimetypes:image/jpeg,image/png,image/webp',
                'max:4096', 'dimensions:max_width=6000,max_height=6000'],
        ], [
            'image.required' => 'Gambar wajib diisi.',
            'image.image' => 'Gambar harus berupa gambar.',
            'image.mimetypes' => 'Gambar harus berupa berkas berjenis: jpg, jpeg, png, webp.',
            'image.max' => 'Gambar maksimal 4096 KB.',
            'image.dimensions' => 'Dimensi Gambar terlalu besar.',
        ]);
        $redirect = redirect()->to(app_url('admin/media'), 303);
        if ($validation->fails()) {
            return $redirect->withErrors($validation);
        }
        $mime = $file->getMimeType();
        $filename = bin2hex(random_bytes(20)).'.'.self::EXTENSIONS[$mime];
        $path = 'media/'.$filename;
        $destination = public_path('storage/'.$path);
        try {
            $file->move(public_path('storage/media'), $filename);
            $metadata->strip_file($destination, $mime);
            DB::transaction(function () use ($request, $file, $path) {
                $now = now()->toDateTimeString();
                DB::table('media')->insert([
                    'name' => mb_substr($file->getClientOriginalName(), 0, 200), 'path' => $path,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('audit_logs')->insert([
                    'user_id' => $request->user()->id, 'action' => 'Mengunggah media: '.$path,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            });
        } catch (Throwable $error) {
            File::delete($destination);
            report($error);

            return $redirect->withErrors(['image' => 'Gambar gagal disimpan ke server.']);
        }

        return $redirect->with('success', 'Gambar berhasil diunggah. Pilih gambar ini di editor konten.');
    }
}
