<?php

namespace App\Http\Controllers;

use App\Services\PublicContent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

final class ContentController extends Controller
{
    private const CATALOG = ['name', 'category', 'description', 'order', 'active'];
    private const CONTENT_FIELDS = ['slug', 'title', 'subtitle', 'body', 'url', 'label', 'image'];

    public function __construct(private readonly PublicContent $source) {}

    public function index(Request $request)
    {
        $groups = collect($this->source->contents())->groupBy('type');
        $titles = ['product' => 'Produk', 'package' => 'Paket Promo', 'page' => 'Halaman Website'];
        $requested = $request->query('type');
        $type = in_array($requested, ['product', 'package'], true) ? $requested : 'page';
        $items = $groups->get($type, collect())->all();
        $promos = $type === 'package' ? $groups->get('promo', collect())->all() : [];

        return $this->render($request, 'contents', $titles[$type], [
            'type' => $type, 'items' => $items, 'latest' => $items ? max(array_column($items, 'updated_at')) : null,
            'counts' => array_map(fn ($kind) => $groups->get($kind, collect())->count(), array_combine(array_keys($titles), array_keys($titles))),
            'promos' => $promos, 'settings' => $promos ? $this->source->settings() : [],
        ]);
    }

    public function companyProfile(Request $request)
    {
        $page = DB::table('contents')->where('slug', 'tentang-kami')->first();
        abort_unless($page, 404);

        return $this->editor($request, $this->hydrate($page), 'Company Profile');
    }

    public function edit(Request $request, int $id)
    {
        return $this->editor($request, $this->find($id), 'Editor Konten');
    }

    public function create(Request $request)
    {
        $type = $request->query('type') === 'promo' ? 'promo' : 'product';
        $content = (object) [
            'id' => null, 'type' => $type, 'slug' => '', 'title' => '', 'subtitle' => '', 'body' => '',
            'features' => [], 'image' => null, 'url' => '', 'label' => '', 'updated_at' => null,
        ];

        return $this->editor($request, $content, $type === 'promo' ? 'Tambah Promo' : 'Tambah Produk');
    }

    private function editor(Request $request, object $content, string $title)
    {
        return $this->render($request, 'edit', $title, [
            'content' => $content, 'settings' => $content->id ? $this->editorSettings() : [],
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

    private function save(Request $request, ?object $content)
    {
        $type = $content->type ?? ($request->input('type') === 'promo' ? 'promo' : 'product');
        $input = $request->all();
        if (!$content && $type === 'promo') {
            $input['slug'] = 'promo-'.date('ymd').'-'.bin2hex(random_bytes(3));
        }
        $fallback = $content ? 'admin/konten/'.$content->id.'/edit' : 'admin/konten/baru'.($type === 'promo' ? '?type=promo' : '');
        $rules = [
            'title' => 'required|string|max:180', 'subtitle' => 'nullable|string|max:255',
            'body' => 'nullable|string|max:10000', 'features' => 'nullable|string|max:6000',
            'url' => 'nullable|url:http,https|max:255', 'label' => 'nullable|string|max:100',
            'image' => ['nullable', 'string', Rule::exists('media', 'path')],
        ];
        if (!$content) {
            $rules['slug'] = ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('contents', 'slug')];
        }
        $textFields = [];
        foreach ($type === 'page' ? config('dwn.page_texts')[$content->slug] ?? [] : [] as $section) {
            foreach ($section[3] as $field) {
                $textFields[$field['key']] = $field;
                $rules[$field['key']] = 'nullable|'.$field['rule'];
            }
        }
        $settingKeys = array_keys($textFields);
        if ($type === 'package') {
            $key = 'price_'.$content->slug;
            $rules += [$key.'_prefix' => 'nullable|string|max:30', $key => 'nullable|string|max:60', $key.'_note' => 'nullable|string|max:40'];
            array_push($settingKeys, $key.'_prefix', $key, $key.'_note');
        }
        $catalog = $type === 'product' && (!$content || array_intersect(array_keys($input), array_map(fn ($key) => 'catalog_'.$key, self::CATALOG)));
        if ($catalog) {
            $rules += [
                'catalog_name' => 'required|string|max:180',
                'catalog_category' => ['required', 'string', Rule::in(array_diff(array_keys(config('dwn.product_catalog_categories')), ['semua']))],
                'catalog_description' => 'nullable|string|max:255', 'catalog_order' => 'required|integer|between:0,9999',
                'catalog_active' => 'nullable|boolean',
            ];
        }
        if ($type === 'promo') {
            $rules += [
                'promo_active' => 'nullable|boolean', 'promo_start' => 'nullable|date_format:Y-m-d', 'promo_end' => 'nullable|date_format:Y-m-d',
                'promo_price' => 'required|string|max:60', 'promo_price_normal' => 'required|string|max:60',
                'promo_price_note' => 'nullable|string|max:40',
                'promo_template' => ['nullable', 'string', Rule::in(array_keys(promo_templates()))],
            ];
        }
        $check = Validator::make($input, $rules);
        $check->after(function ($validator) use ($type, $textFields, $input) {
            if ($type === 'promo') {
                if ($validator->errors()->missing('promo_end') && $validator->errors()->missing('promo_start')
                    && !empty($input['promo_end']) && !empty($input['promo_start']) && $input['promo_end'] < $input['promo_start']) {
                    $validator->errors()->add('promo_end', 'Tanggal berakhir tidak boleh sebelum tanggal mulai.');
                }
                if ($validator->errors()->missing('promo_price') && $validator->errors()->missing('promo_price_normal')
                    && promo_discount($input['promo_price_normal'], $input['promo_price']) < 1) {
                    $validator->errors()->add('promo_price_normal', 'Harga normal harus berupa angka dan lebih besar dari harga promo agar persen diskon tampil.');
                }
            }
            foreach ($textFields as $key => $field) {
                $format = $field['list'][4] ?? null;
                if (!is_string($input[$key] ?? null) || !in_array($format, ['pairs', 'rows4'], true)) {
                    continue;
                }
                foreach (preg_split('/\R/', trim($input[$key]), -1, PREG_SPLIT_NO_EMPTY) as $line) {
                    $parts = array_map('trim', $format === 'pairs' ? explode('|', $line, 2) : explode('|', $line));
                    if (trim($line) !== '' && (count($parts) !== ($format === 'pairs' ? 2 : 4) || $parts[0] === '' || ($format === 'pairs' && $parts[1] === ''))) {
                        $validator->errors()->add($key, $field['label'].' harus memakai format "'.str_replace('|', ' | ', $field['list'][0]).'" di setiap baris.');
                        break;
                    }
                }
            }
        });
        $redirect = redirect()->to(app_url($fallback), 303);
        if ($check->fails()) {
            return $redirect->withErrors($check)->withInput(array_filter(array_intersect_key($input, $rules), 'is_scalar'));
        }
        $valid = $check->validated();
        $slug = $content->slug ?? $valid['slug'];
        $data = array_intersect_key($valid, array_flip(self::CONTENT_FIELDS));
        if (!$content || array_key_exists('features', $valid)) {
            $data['features'] = json_encode(array_values(array_filter(array_map('trim', preg_split('/\R/', $valid['features'] ?? '')))), JSON_THROW_ON_ERROR);
        }
        $settings = array_intersect_key($valid, array_flip($settingKeys));
        foreach ($type === 'promo' ? PROMO_FIELDS : ($catalog ? self::CATALOG : []) as $field) {
            $prefix = $type === 'promo' ? 'promo' : 'catalog';
            $value = $valid[$prefix.'_'.$field] ?? null;
            $settings[$prefix.'_'.$slug.'_'.$field] = $field === 'active'
                ? ((bool) $value ? '1' : '0') : ($field === 'order' ? (string) (int) $value : $value);
        }
        try {
            $id = DB::transaction(function () use ($request, $content, $type, $data, $settings) {
                $now = now()->toDateTimeString();
                if ($content) {
                    $existing = $this->find((int) $content->id, true);
                    $dirty = array_filter($data, fn ($value, $key) => $value !== ($key === 'features'
                        ? json_encode($existing->features) : ($existing->$key ?? null)), ARRAY_FILTER_USE_BOTH);
                    if ($dirty) {
                        DB::table('contents')->where('id', $content->id)->update($dirty + ['updated_at' => $now]);
                    }
                    $id = $content->id;
                } else {
                    $id = DB::table('contents')->insertGetId($data + ['type' => $type, 'created_at' => $now, 'updated_at' => $now]);
                }
                $this->putSettings($settings);
                $this->audit($request, ($content ? 'Memperbarui konten' : 'Menambah '.($type === 'promo' ? 'promo' : 'produk')).': '.$data['title']);

                return $id;
            });
        } catch (UniqueConstraintViolationException) {
            return $redirect->withErrors(['slug' => 'Slug sudah digunakan.'])->withInput($valid);
        }
        $notice = $content ? 'Perubahan telah diterbitkan.' : ($type === 'promo'
            ? 'Promo ditambahkan. Promo tampil di halaman Paket Promo selama aktif dan dalam periode berlaku.'
            : 'Produk ditambahkan dan langsung tampil di website.');

        return redirect()->to(app_url('admin/konten/'.$id.'/edit'), 303)->with('success', $notice);
    }

    public function status(Request $request, int $id)
    {
        $check = Validator::make($request->all(), ['active' => 'required|boolean']);
        $redirect = redirect()->to(app_url('admin/konten?type=package'), 303);
        if ($check->fails()) {
            return $redirect->withErrors($check);
        }
        $active = $request->boolean('active');
        $title = DB::transaction(function () use ($request, $id, $active) {
            $promo = $this->find($id, true);
            abort_unless($promo->type === 'promo', 404);
            $this->putSettings(['promo_'.$promo->slug.'_active' => $active ? '1' : '0']);
            $this->audit($request, ($active ? 'Mengaktifkan' : 'Menonaktifkan').' promo: '.$promo->title);

            return $promo->title;
        });

        return $redirect->with('success', 'Promo "'.$title.'" '.($active
            ? 'diaktifkan. Promo akan tampil saat periodenya berlaku.' : 'dinonaktifkan dan disembunyikan dari website.'));
    }

    public function destroy(Request $request, int $id)
    {
        $content = DB::transaction(function () use ($request, $id) {
            $content = $this->find($id, true);
            abort_unless(in_array($content->type, ['product', 'promo'], true), 404);
            $isPromo = $content->type === 'promo';
            $prefix = $isPromo ? 'promo' : 'catalog';
            DB::table('contents')->where('id', $id)->delete();
            DB::table('settings')->whereIn('key', array_map(fn ($field) => $prefix.'_'.$content->slug.'_'.$field, $isPromo ? PROMO_FIELDS : self::CATALOG))->delete();
            $this->audit($request, 'Menghapus '.($isPromo ? 'promo' : 'produk').': '.$content->title);

            return $content;
        });
        $promo = $content->type === 'promo';

        return redirect()->to(app_url('admin/konten?type='.($promo ? 'package' : 'product')), 303)
            ->with('success', ($promo ? 'Promo' : 'Produk').' "'.$content->title.'" dihapus dari website.');
    }

    public function settings(Request $request)
    {
        return $this->render($request, 'settings', 'Pengaturan Website', [
            'settings' => $this->editorSettings(),
            'pages' => array_column(array_filter($this->source->contents(), fn ($row) => $row->type === 'page'), null, 'slug'),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $rules = [
            'brand' => 'required|string|max:100', 'tagline' => 'required|string|max:180', 'pic' => 'required|string|max:100',
            'nav_company_label' => 'nullable|string|max:40', 'nav_promo_label' => 'nullable|string|max:40',
            'phone' => ['required', 'string', 'regex:/^[1-9][0-9]{8,15}$/'], 'email' => 'required|email|max:150',
            'description' => 'required|string|max:300', 'location' => 'nullable|string|max:150', 'service_hours' => 'nullable|string|max:100',
        ];
        $check = Validator::make($request->all(), $rules);
        $redirect = redirect()->to(app_url('admin/pengaturan'), 303);
        if ($check->fails()) {
            return $redirect->withErrors($check)->withInput(array_filter($request->only(array_keys($rules)), 'is_scalar'));
        }
        DB::transaction(function () use ($request, $check) {
            $this->putSettings($check->validated());
            $this->audit($request, 'Memperbarui pengaturan website');
        });

        return $redirect->with('success', 'Pengaturan tersimpan.');
    }

    public function uploadPdf(Request $request)
    {
        $upload = $request->file('company_profile_pdf');
        $redirect = redirect()->to(app_url('admin/company-profile'), 303);
        if (!$upload || !$upload->isValid() || $upload->getSize() > 50 * 1024 * 1024) {
            return $redirect->withErrors(['company_profile_pdf' => 'Pilih berkas PDF Company Profile dengan ukuran maksimal 50 MB.']);
        }
        $path = $upload->getPathname();
        $size = $upload->getSize();
        $mime = $upload->getMimeType();
        if (!in_array($mime, ['application/pdf', 'application/x-pdf', 'application/octet-stream'], true)
            || $size < 5 || file_get_contents($path, false, null, 0, 5) !== '%PDF-'
            || !str_contains((string) file_get_contents($path, false, null, max(0, $size - 4096)), '%%EOF')) {
            return $redirect->withErrors(['company_profile_pdf' => 'Struktur berkas PDF tidak valid atau belum lengkap.']);
        }
        $filename = 'company-profile-'.bin2hex(random_bytes(20)).'.pdf';
        $folder = storage_path('app/company-profile/documents');
        $name = trim(preg_replace('/[^\pL\pN ._-]+/u', '', pathinfo($upload->getClientOriginalName(), PATHINFO_FILENAME)) ?? '');
        $name = mb_substr($name ?: 'Company Profile Digital Warga Nusantara', 0, 120).'.pdf';
        try {
            $upload->move($folder, $filename);
            DB::transaction(function () use ($request, $filename, $name) {
                $this->putSettings(['company_profile_pdf' => 'documents/'.$filename,
                    'company_profile_pdf_name' => $name, 'company_profile_pdf_updated_at' => now()->toDateTimeString()]);
                $this->audit($request, 'Mengunggah PDF Company Profile: '.$name);
            });
        } catch (Throwable $exception) {
            File::delete($folder.DIRECTORY_SEPARATOR.$filename);
            report($exception);

            return $redirect->withErrors(['company_profile_pdf' => 'PDF gagal diaktifkan. Coba lagi.']);
        }

        return $redirect->with('success', 'PDF Company Profile berhasil diunggah dan langsung aktif untuk diunduh.');
    }

    private function editorSettings(): array
    {
        $settings = $this->source->settings(true) + config('dwn.page_defaults');
        if (empty($settings['about_mission'])) {
            $about = DB::table('contents')->where('slug', 'tentang-kami')->first();
            $features = $about ? $this->hydrate($about)->features : [];
            if ($features) {
                $settings['about_mission'] = implode("\n", $features);
            }
        }

        return $settings;
    }

    private function find(int $id, bool $lock = false): object
    {
        $query = DB::table('contents')->where('id', $id);
        $row = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($row, 404);

        return $this->hydrate($row);
    }

    private function hydrate(object $row): object
    {
        $row->features = json_decode((string) $row->features, true);

        return $row;
    }

    private function putSettings(array $settings): void
    {
        if ($settings) {
            $rows = [];
            foreach ($settings as $key => $value) {
                $rows[] = ['key' => $key, 'value' => $value];
            }
            DB::table('settings')->upsert($rows, ['key'], ['value']);
        }
    }

    private function audit(Request $request, string $action): void
    {
        $now = now()->toDateTimeString();
        DB::table('audit_logs')->insert(['user_id' => $request->user()->id, 'action' => $action, 'created_at' => $now, 'updated_at' => $now]);
    }

    private function render(Request $request, string $view, string $title, array $data)
    {
        return view('admin.content', $data + [
            'adminView' => $view, 'title' => $title, 'auth_user' => $request->user(),
            'unread_count' => DB::table('inquiries')->where('is_read', 0)->count(),
        ]);
    }
}
