<?php

namespace App\Http\Controllers;

use App\Services\ImageMetadata;
use App\Services\PublicContent;
use App\Services\VideoMetadata;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

final class VideoDemoController extends Controller
{
    public function __construct(private readonly PublicContent $content, private readonly ImageMetadata $metadata) {}

    public function index(Request $request)
    {
        $videos = $this->videos()->orderBy('v.display_order')->orderByDesc('v.id')->get()->all();
        $counts = ['total' => count($videos), 'live' => 0, 'draft' => 0, 'inactive' => 0, 'scheduled' => 0];
        foreach ($videos as $video) {
            $state = VideoMetadata::state($video)[0];
            $counts[$state === 'ended' ? 'inactive' : $state]++;
        }

        return $this->render($request, 'video_demo', 'Video Demo', [
            'videos' => $videos, 'counts' => $counts, 'section' => video_section_settings($this->content->settings()),
        ]);
    }

    public function create(Request $request)
    {
        return $this->form($request, (object) [
            'id' => null, 'product_id' => null, 'title' => '', 'short_description' => '',
            'video_source' => 'upload_mp4', 'video_path' => null, 'youtube_video_id' => null,
            'duration_seconds' => null, 'poster_path' => null, 'demo_url' => null, 'display_order' => $this->nextOrder(),
            'publication_status' => 'draft', 'published_from' => null, 'published_until' => null,
            'updated_at' => null, 'product_url' => null,
        ]);
    }

    public function edit(Request $request, int $id)
    {
        return $this->form($request, $this->find($id));
    }

    private function form(Request $request, object $video)
    {
        return $this->render($request, 'video_demo_form', $video->id ? 'Edit Video Demo' : 'Tambah Video Demo', [
            'video' => $video, 'products' => DB::table('contents')->where('type', 'product')->orderBy('id')->get()->all(),
            'media' => DB::table('media')->orderByDesc('created_at')->orderByDesc('id')->get()->all(),
        ]);
    }

    public function store(Request $request)
    {
        return $this->save($request, null);
    }

    public function update(Request $request, int $id)
    {
        return $this->save($request, $this->find($id));
    }

    private function save(Request $request, ?object $video)
    {
        $this->ensureTable();
        $cfg = config('dwn.video_demo');
        $input = $request->all();
        $input['publication_status'] = match ($input['intent'] ?? null) {
            'draft' => 'draft', 'publish' => 'published', default => $input['publication_status'] ?? 'draft',
        };
        $input['display_order'] ??= $video->display_order ?? $this->nextOrder();
        $poster = $request->file('poster_file');
        $mp4 = ($input['video_source'] ?? null) === 'upload_mp4' ? $request->file('video_file') : null;
        $check = Validator::make($input, [
            'product_id' => ['required', 'integer', Rule::exists('contents', 'id')->where('type', 'product')],
            'title' => 'required|string|max:120', 'short_description' => 'nullable|string|max:180',
            'display_order' => 'required|integer|between:1,9999',
            'publication_status' => ['required', 'string', Rule::in(array_keys(VideoMetadata::STATUSES))],
            'video_source' => 'required|in:upload_mp4,youtube', 'youtube_url' => 'nullable|string|max:255',
            'video_file' => ($input['video_source'] ?? null) === 'upload_mp4'
                ? ['nullable', 'file', 'max:'.($cfg['max_video_mb'] * 1024), 'mimetypes:video/mp4,application/mp4,video/x-m4v'] : [],
            'poster_path' => $poster ? [] : ['nullable', 'string', Rule::exists('media', 'path')],
            'poster_file' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png,image/webp',
                'max:'.($cfg['max_poster_mb'] * 1024),
                'dimensions:min_width=200,min_height=300,max_width='.$cfg['max_poster_px'].',max_height='.$cfg['max_poster_px']],
            'demo_url' => 'nullable|url:https|max:255',
            'published_from' => 'nullable|date_format:Y-m-d\TH:i',
            'published_until' => 'nullable|date_format:Y-m-d\TH:i',
        ]);
        $back = redirect()->to(app_url($video ? 'admin/video-demo/'.$video->id.'/edit' : 'admin/video-demo/baru'), 303);
        if ($check->fails()) {
            return $back->withErrors($check)->withInput(array_filter($request->input(), 'is_scalar'));
        }
        $data = $check->validated();
        $youtube = $data['video_source'] === 'youtube';
        $youtubeId = $youtube ? (isset($data['youtube_url']) ? VideoMetadata::youtube_id($data['youtube_url'])
            : ($video?->video_source === 'youtube' ? $video->youtube_video_id : null)) : null;
        $errors = [];
        if ($youtube && isset($data['youtube_url']) && !$youtubeId) {
            $errors['youtube_url'] = 'Link YouTube tidak valid. Gunakan link youtube.com/watch, youtu.be, atau youtube.com/shorts.';
        }
        if ($mp4) {
            $head = (string) file_get_contents($mp4->getPathname(), false, null, 0, 12);
            if (strlen($head) < 12 || substr($head, 4, 4) !== 'ftyp' || substr($head, 8, 4) === 'qt  ') {
                $errors['video_file'] = 'Struktur berkas MP4 tidak valid.';
            }
        }
        $demo = $data['demo_url'] ?? null;
        if ($demo) {
            $host = strtolower((string) parse_url($demo, PHP_URL_HOST));
            $allowed = collect($cfg['demo_domains'])->contains(fn ($domain) => $host === $domain || str_ends_with($host, '.'.$domain));
            if (!$allowed || parse_url($demo, PHP_URL_USER) !== null || parse_url($demo, PHP_URL_PASS) !== null) {
                $errors['demo_url'] = 'Domain URL Coba Aplikasi tidak diizinkan. Gunakan domain: '.implode(', ', $cfg['demo_domains']).'.';
            }
        }
        $from = isset($data['published_from']) ? str_replace('T', ' ', $data['published_from']).':00' : null;
        $until = isset($data['published_until']) ? str_replace('T', ' ', $data['published_until']).':00' : null;
        if ($from && $until && $until <= $from) {
            $errors['published_until'] = 'Akhir tayang harus sesudah mulai tayang.';
        }
        $oldPath = $video?->video_path;
        $videoPath = !$youtube && $video?->video_source === 'upload_mp4' ? $oldPath : null;
        $posterPath = $poster ? null : ($data['poster_path'] ?? null);
        if (!$errors && $data['publication_status'] === 'published') {
            if (!($youtube ? $youtubeId : ($mp4 || $videoPath))) {
                $errors[$youtube ? 'youtube_url' : 'video_file'] = 'Video wajib diisi sebelum diterbitkan (upload MP4 atau link YouTube).';
            }
            if (!$poster && !$posterPath) {
                $errors['poster_file'] = 'Thumbnail/poster wajib diisi sebelum diterbitkan.';
            }
            if (!$demo && !trim((string) DB::table('contents')->where('id', $data['product_id'])->value('url'))) {
                $errors['demo_url'] = 'Produk ini belum punya URL demo. Isi URL tombol "Coba Aplikasi".';
            }
        }
        if ($errors) {
            return $back->withErrors($errors)->withInput(array_filter($request->input(), 'is_scalar'));
        }
        $stored = [];
        $posterName = null;
        try {
            $duration = $videoPath ? $video->duration_seconds : null;
            if ($mp4) {
                $name = bin2hex(random_bytes(20)).'.mp4';
                $videoPath = 'videos/'.$name;
                $stored[] = public_path('storage/'.$videoPath);
                $mp4->move(public_path('storage/videos'), $name);
                $duration = VideoMetadata::mp4_duration(end($stored));
            }
            if ($poster) {
                $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $mime = $poster->getMimeType();
                $name = bin2hex(random_bytes(20)).'.'.$extension[$mime];
                $posterName = mb_substr('Poster video - '.$poster->getClientOriginalName(), 0, 200);
                $posterPath = 'media/'.$name;
                $stored[] = public_path('storage/'.$posterPath);
                $poster->move(public_path('storage/media'), $name);
                $this->metadata->strip_file(end($stored), $mime);
            }
            $values = array_intersect_key($data, array_flip(['product_id', 'title', 'short_description', 'display_order', 'publication_status', 'video_source']));
            $values += [
                'short_description' => null, 'video_path' => $videoPath, 'youtube_video_id' => $youtubeId,
                'duration_seconds' => $duration, 'poster_path' => $posterPath, 'demo_url' => $demo,
                'published_from' => $from, 'published_until' => $until,
            ];
            $id = DB::transaction(function () use ($request, $video, $values, $posterName, $posterPath) {
                $now = now()->toDateTimeString();
                $user = $request->user()->id;
                if ($posterName !== null) {
                    DB::table('media')->insert(['name' => $posterName, 'path' => $posterPath, 'created_at' => $now, 'updated_at' => $now]);
                }
                if ($video) {
                    DB::table('product_videos')->where('id', $video->id)->whereNull('deleted_at')->update($values + ['updated_by' => $user, 'updated_at' => $now]);
                    $id = $video->id;
                } else {
                    $id = DB::table('product_videos')->insertGetId($values + [
                        'created_by' => $user, 'updated_by' => $user, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
                $this->audit($request, ($video ? 'Memperbarui' : 'Menambah').' video demo: '.$values['title'].' ('.VideoMetadata::STATUSES[$values['publication_status']].')');

                return $id;
            });
        } catch (Throwable $exception) {
            File::delete($stored);
            report($exception);

            return $back->withErrors(['title' => 'Video gagal disimpan. Coba lagi.'])->withInput(array_filter($request->input(), 'is_scalar'));
        }
        if ($oldPath && $oldPath !== $videoPath && preg_match('~^videos/[a-f0-9]{40}\.mp4$~', $oldPath)
            && !DB::table('product_videos')->where('video_path', $oldPath)->exists()) {
            File::delete(public_path('storage/'.$oldPath));
        }
        $message = match ($data['publication_status']) {
            'published' => $from && $from > now()->toDateTimeString()
                ? 'Video tersimpan dan TERJADWAL: mulai tampil di Beranda pada '.date('d/m/Y H:i', strtotime($from)).' WIB. Kosongkan "Mulai tayang" agar langsung tampil.'
                : ($until && $until < now()->toDateTimeString() ? 'Video tersimpan, tetapi periode tayangnya sudah berakhir sehingga tidak tampil di Beranda.' : 'Video tersimpan dan sudah tampil di Beranda.'),
            'draft' => 'Video tersimpan sebagai Draft dan belum tampil di website.',
            default => 'Video tersimpan dengan status Nonaktif.',
        };

        return redirect()->to(app_url('admin/video-demo/'.$id.'/edit'), 303)->with('success', $message);
    }

    public function status(Request $request, int $id)
    {
        $video = $this->find($id);
        $status = $request->input('publication_status');
        $redirect = $this->back();
        if (!is_string($status) || !isset(VideoMetadata::STATUSES[$status])) {
            return $redirect->withErrors(['publication_status' => 'Status tidak valid.']);
        }
        if ($status === 'published') {
            $required = ['produk' => $video->product_title, 'poster' => $video->poster_path,
                'video' => $video->video_source === 'youtube' ? $video->youtube_video_id : $video->video_path,
                'URL demo' => $video->demo_url ?: trim((string) $video->product_url)];
            $missing = array_keys(array_filter($required, fn ($value) => !$value));
            if ($missing) {
                return $redirect->withErrors(['publication_status' => '"'.$video->title.'" belum bisa diterbitkan: lengkapi '.implode(', ', $missing).' terlebih dahulu.']);
            }
        }
        $label = VideoMetadata::STATUSES[$status];
        $this->change($request, $id, ['publication_status' => $status], 'Mengubah status video demo "'.$video->title.'" menjadi '.$label);

        return $redirect->with('success', 'Status "'.$video->title.'" diubah menjadi '.$label.'.');
    }

    public function move(Request $request, int $id)
    {
        $video = $this->find($id);
        $offset = $request->input('direction') === 'up' ? -1 : 1;
        $moved = DB::transaction(function () use ($request, $video, $id, $offset) {
            $ids = DB::table('product_videos')->whereNull('deleted_at')->orderBy('display_order')->orderByDesc('id')
                ->lockForUpdate()->pluck('id')->map(fn ($value) => (int) $value)->all();
            $position = array_search($id, $ids, true);
            abort_if($position === false, 404);
            $next = $position + $offset;
            if (!isset($ids[$next])) {
                return false;
            }
            [$ids[$position], $ids[$next]] = [$ids[$next], $ids[$position]];
            foreach ($ids as $index => $videoId) {
                $values = ['display_order' => $index + 1];
                if ($index === $position || $index === $next) {
                    $values += ['updated_by' => $request->user()->id, 'updated_at' => now()->toDateTimeString()];
                }
                DB::table('product_videos')->where('id', $videoId)->update($values);
            }
            $this->audit($request, 'Mengubah urutan video demo: '.$video->title);

            return true;
        });

        return $this->back()->with('success', $moved ? 'Urutan "'.$video->title.'" diperbarui.' : 'Urutan tidak berubah.');
    }

    public function destroy(Request $request, int $id)
    {
        $video = $this->find($id);
        $this->change($request, $id, ['deleted_at' => now()->toDateTimeString()], 'Menghapus video demo: '.$video->title);

        return $this->back()->with('success', 'Video "'.$video->title.'" dihapus dari daftar dan tidak tampil lagi di website.');
    }

    public function settings(Request $request)
    {
        $this->ensureTable();
        $check = Validator::make($request->all(), [
            'home_videos_title' => 'required|string|max:80', 'home_videos_subtitle' => 'nullable|string|max:160',
            'home_videos_max_items' => 'required|integer|min:1|max:'.config('dwn.video_demo.max_items_cap'),
        ]);
        if ($check->fails()) {
            return $this->back()->withErrors($check)->withInput(array_filter($request->input(), 'is_scalar'));
        }
        $values = $check->validated() + ['home_videos_subtitle' => ''];
        foreach (['home_videos_enabled', 'home_videos_show_filters', 'home_videos_show_all'] as $key) {
            $values[$key] = $request->input($key) === '1' ? '1' : '0';
        }
        DB::transaction(function () use ($request, $values) {
            $rows = [];
            foreach ($values as $key => $value) {
                $rows[] = ['key' => $key, 'value' => (string) $value];
            }
            DB::table('settings')->upsert($rows, ['key'], ['value']);
            $this->audit($request, 'Memperbarui pengaturan section Video Demo Beranda');
        });

        return $this->back()->with('success', 'Pengaturan section Video Demo tersimpan.');
    }

    private function change(Request $request, int $id, array $values, string $action): void
    {
        DB::transaction(function () use ($request, $id, $values, $action) {
            DB::table('product_videos')->where('id', $id)->whereNull('deleted_at')
                ->update($values + ['updated_by' => $request->user()->id, 'updated_at' => now()->toDateTimeString()]);
            $this->audit($request, $action);
        });
    }

    private function videos(): Builder
    {
        $this->ensureTable();

        return DB::table('product_videos as v')->leftJoin('contents as c', function (JoinClause $join) {
            $join->on('c.id', '=', 'v.product_id')->where('c.type', 'product');
        })->whereNull('v.deleted_at')->select('v.*', 'c.title as product_title', 'c.slug as product_slug', 'c.url as product_url');
    }

    private function find(int $id): object
    {
        $video = $this->videos()->where('v.id', $id)->first();
        abort_unless($video, 404);

        return $video;
    }

    private function nextOrder(): int
    {
        $this->ensureTable();

        return min(9999, (int) DB::table('product_videos')->whereNull('deleted_at')->max('display_order') + 1);
    }

    private function ensureTable(): void
    {
        abort_unless(Schema::hasTable('product_videos'), 503, 'Tabel product_videos belum ada.');
    }

    private function render(Request $request, string $view, string $title, array $data)
    {
        return view('admin.content', $data + [
            'adminView' => $view, 'title' => $title, 'auth_user' => $request->user(),
            'unread_count' => DB::table('inquiries')->where('is_read', 0)->count(),
            'cfg' => config('dwn.video_demo'), 'wa' => 'https://wa.me/'.($this->content->settings()['phone'] ?? ''),
        ]);
    }

    private function audit(Request $request, string $action): void
    {
        $now = now()->toDateTimeString();
        DB::table('audit_logs')->insert(['user_id' => $request->user()->id, 'action' => $action, 'created_at' => $now, 'updated_at' => $now]);
    }

    private function back()
    {
        return redirect()->to(app_url('admin/video-demo'), 303);
    }
}
