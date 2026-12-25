<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class FaqController extends Controller
{
    public const STATUSES = ['published' => 'Tayang', 'draft' => 'Draft', 'inactive' => 'Nonaktif'];
    public const PAGES = ['contact' => ['show_contact', 'Halaman Kontak']];
    public const ICONS = [
        'help-circle' => ['Tanda tanya', 'help'], 'layers' => ['Layanan / produk', 'layers'],
        'play-circle' => ['Demo', 'play'], 'wallet' => ['Harga & pembayaran', 'wallet'],
        'settings-2' => ['Kustomisasi', 'settings'], 'headset' => ['Dukungan teknis', 'support'],
        'hand-heart' => ['CSR / kerja sama', 'handshake'], 'laptop' => ['Aplikasi web', 'laptop'],
        'phone' => ['Aplikasi HP', 'phone'], 'globe' => ['Domain / online', 'globe'],
        'shield' => ['Keamanan data', 'shield'], 'clock' => ['Waktu / jadwal', 'clock'],
        'file' => ['Dokumen', 'file'], 'chat' => ['Konsultasi', 'chat'],
    ];

    public static function icon_name(?string $key): string
    {
        return self::ICONS[$key][1] ?? 'help';
    }

    public function index(Request $request)
    {
        $faqs = $this->table()->orderBy('sort_order')->orderBy('id')->get()->all();
        $counts = ['total' => count($faqs)] + array_fill_keys(array_keys(self::STATUSES), 0);
        foreach ($faqs as $faq) {
            if (isset(self::STATUSES[$faq->status])) {
                $counts[$faq->status]++;
            }
        }

        return view('admin.faq', [
            'title' => 'FAQ Website', 'auth_user' => $request->user(),
            'unread_count' => DB::table('inquiries')->where('is_read', 0)->count(),
            'faqs' => $faqs, 'counts' => $counts,
            'next_order' => min(9999, ((int) $this->table()->max('sort_order')) + 1),
        ]);
    }

    public function store(Request $request)
    {
        return $this->save($request, null);
    }

    public function update(Request $request, int $id)
    {
        return $this->save($request, $id);
    }

    private function save(Request $request, ?int $id)
    {
        if ($id !== null) {
            $this->find($id);
        }
        $input = $request->only(['question', 'answer', 'icon', 'status', 'sort_order', 'show_contact']);
        if (is_string($input['answer'] ?? null)) {
            $input['answer'] = str_replace("\r\n", "\n", $input['answer']);
        }
        $check = Validator::make($input, [
            'question' => 'required|string|min:5|max:255',
            'answer' => 'required|string|min:10|max:5000',
            'icon' => ['required', 'string', Rule::in(array_keys(self::ICONS))],
            'status' => ['required', 'string', Rule::in(array_keys(self::STATUSES))],
            'sort_order' => 'required|integer|between:0,9999',
        ], [
            'question.*' => 'Pertanyaan wajib diisi, 5–255 karakter.',
            'answer.*' => 'Jawaban wajib diisi, 10–5.000 karakter.',
            'icon.*' => 'Ikon tidak valid.',
            'status.*' => 'Status tidak valid.',
            'sort_order.*' => 'Urutan tampil harus bilangan bulat 0–9999.',
        ]);
        if ($check->fails()) {
            return $this->redirectFaq()->withErrors($check)->withInput(
                array_filter($input, 'is_scalar') + ['_faq_id' => $id === null ? 'new' : (string) $id],
            );
        }
        $data = $check->validated() + ['show_contact' => ($input['show_contact'] ?? '0') === '1' ? 1 : 0];
        $user = (int) $request->user()->id;
        $data += ['updated_by' => $user, 'updated_at' => now()->toDateTimeString()];
        $label = self::STATUSES[$data['status']];
        DB::transaction(function () use ($id, $data, $user, $label) {
            if ($id === null) {
                $this->table()->insert($data + ['created_by' => $user, 'created_at' => $data['updated_at']]);
            } else {
                $this->find($id, true);
                $this->table()->where('id', $id)->update($data);
            }
            $this->audit($user, ($id === null ? 'Menambah' : 'Memperbarui').' FAQ: '.mb_substr($data['question'], 0, 120).' ('.$label.')');
        });

        return $this->redirectFaq()->with('success', $data['status'] === 'published'
            ? 'FAQ tersimpan dan tampil di website.'
            : "FAQ tersimpan dengan status {$label} (tidak tampil di website).");
    }

    public function status(Request $request, int $id)
    {
        $status = $request->input('status');
        if (!is_string($status) || !isset(self::STATUSES[$status])) {
            return $this->redirectFaq()->withErrors(['status' => 'Status tidak valid.']);
        }
        $user = (int) $request->user()->id;
        DB::transaction(function () use ($id, $status, $user) {
            $faq = $this->find($id, true);
            $this->table()->where('id', $id)->update(['status' => $status, 'updated_by' => $user, 'updated_at' => now()->toDateTimeString()]);
            $this->audit($user, 'Mengubah status FAQ "'.mb_substr($faq->question, 0, 120).'" menjadi '.self::STATUSES[$status]);
        });

        return $this->redirectFaq()->with('success', 'Status FAQ diubah menjadi '.self::STATUSES[$status].'.');
    }

    public function move(Request $request, int $id)
    {
        $step = $request->input('direction') === 'up' ? -1 : 1;
        $user = (int) $request->user()->id;
        $moved = DB::transaction(function () use ($id, $step, $user) {
            $ids = $this->table()->orderBy('sort_order')->orderBy('id')->lockForUpdate()->pluck('id')->map(fn ($value) => (int) $value)->all();
            $position = array_search($id, $ids, true);
            abort_if($position === false, 404);
            $neighbor = $position + $step;
            if (!isset($ids[$neighbor])) {
                return false;
            }
            [$ids[$position], $ids[$neighbor]] = [$ids[$neighbor], $ids[$position]];
            foreach ($ids as $index => $faqId) {
                $values = ['sort_order' => $index + 1];
                if ($index === $position || $index === $neighbor) {
                    $values += ['updated_by' => $user, 'updated_at' => now()->toDateTimeString()];
                }
                $this->table()->where('id', $faqId)->update($values);
            }
            $this->audit($user, 'Mengubah urutan FAQ #'.$id);

            return true;
        });

        return $this->redirectFaq()->with('success', $moved ? 'Urutan FAQ diperbarui.' : 'Urutan tidak berubah.');
    }

    public function destroy(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $faq = $this->find($id, true);
            $this->table()->where('id', $id)->delete();
            $this->audit((int) $request->user()->id, 'Menghapus FAQ: '.mb_substr($faq->question, 0, 120));
        });

        return $this->redirectFaq()->with('success', 'FAQ dihapus dan tidak tampil lagi di website.');
    }

    private function table(): Builder
    {
        return DB::table('website_faqs');
    }

    private function find(int $id, bool $lock = false): object
    {
        $query = $this->table()->where('id', $id);
        $faq = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($faq, 404);

        return $faq;
    }

    private function redirectFaq()
    {
        return redirect()->to(app_url('admin/faq'), 303);
    }

    private function audit(int $user, string $action): void
    {
        $now = now()->toDateTimeString();
        DB::table('audit_logs')->insert(['user_id' => $user, 'action' => $action, 'created_at' => $now, 'updated_at' => $now]);
    }
}
