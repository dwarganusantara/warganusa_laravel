<?php

namespace App\Http\Controllers;

use App\Services\Commerce;
use App\Services\PaymentProof;
use App\Services\PublicContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class OrderAdminController extends Controller
{
    public function __construct(private readonly Commerce $commerce, private readonly PublicContent $content) {}

    public function index(Request $request)
    {
        $this->ready();
        $status = $request->query()['status'] ?? '';
        $q = $request->query()['q'] ?? '';
        $status = is_string($status) ? $status : '';
        $q = is_string($q) ? trim($q) : '';

        return $this->render($request, 'orders', 'Pesanan & Pembayaran', compact('status', 'q') + [
            'items' => $this->commerce->adminOrders($status, $q),
            'invoiceCounts' => DB::table('dwn_invoices')->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($value) => (int) $value)->all(),
        ]);
    }

    public function show(Request $request, int $id)
    {
        $invoice = $this->find($id);

        return $this->render($request, 'order_detail', 'Detail '.$invoice->invoice_no, [
            'invoice' => $invoice, 'snapshot' => json_decode($invoice->snapshot_json, true) ?: [],
            'bank' => json_decode($invoice->bank_snapshot_json, true) ?: [], 'submissions' => $this->commerce->submissions($id),
            'payment' => $this->commerce->payment($id), 'lastReminder' => $this->commerce->reminders($id)->max('created_at'),
            'settings' => $this->content->settings(true),
        ]);
    }

    public function markPaid(Request $request, int $id)
    {
        $invoice = $this->find($id);
        $check = Validator::make($request->all(), ['bank_reference' => 'nullable|string|max:190', 'confirm' => 'accepted'], [
            'confirm.accepted' => 'Centang konfirmasi bahwa mutasi rekening sudah dicocokkan sebelum menandai lunas.',
        ]);
        $errors = $check->errors();
        $notify = $request->boolean('notify_wa');
        $number = $request->input('wa_number');
        $wa = $notify && is_string($number) ? self::wa($number) : null;
        if ($notify && !$wa) {
            $errors->add('wa_number', 'Nomor WhatsApp client tidak valid. Gunakan format 08xx atau 628xx (10–15 digit).');
        }
        if ($errors->isNotEmpty()) {
            return $this->failure($request, $id, $errors->toArray(), 422);
        }
        try {
            $token = DB::transaction(function () use ($request, $check, $id, $wa) {
                $token = $this->commerce->settle($id, $request->user()->id, $check->validated()['bank_reference'] ?? '', null, $wa);
                $this->audit($request, 'Menandai lunas invoice #'.$id.($wa ? ' + notifikasi WhatsApp ke '.$wa : ''));

                return $token;
            }, 3);
        } catch (Throwable $exception) {
            return $this->failure($request, $id, ['payment' => [$this->message($exception)]], 409);
        }
        $url = $wa ? 'https://wa.me/'.$wa.'?text='.rawurlencode($this->paidMessage($invoice, $token)) : null;
        $request->session()->flash('success', 'Invoice ditandai LUNAS. Email konfirmasi dan tautan kuitansi masuk antrean.'
            .($url ? ' Pesan WhatsApp siap dikirim dari chat pelanggan.' : ''));
        if ($url) {
            $request->session()->flash('wa_notify', $url);
        }
        if ($request->ajax()) {
            return response()->json(['ok' => true, 'wa_url' => $url, 'redirect' => app_url('admin/orders/'.$id)], 200, InvoiceController::PRIVATE_HEADERS);
        }

        return $this->orders($id);
    }

    public function shareReceipt(int $id)
    {
        $invoice = $this->find($id);
        $wa = self::wa((string) $invoice->wa_number);
        if (!$wa) {
            return $this->orders($id)->withErrors(['wa_number' => 'Nomor WhatsApp pelanggan tidak valid.']);
        }
        if ($invoice->status !== 'paid' || $this->commerce->payment($id)?->status !== 'verified') {
            return $this->orders($id)->withErrors(['payment' => 'Kuitansi tersedia setelah pembayaran terverifikasi.']);
        }

        return redirect()->away('https://wa.me/'.$wa.'?text='.rawurlencode(
            $this->paidMessage($invoice, $this->commerce->newToken($id)),
        ), 303, InvoiceController::PRIVATE_HEADERS);
    }

    private function paidMessage(object $invoice, string $token): string
    {
        $snapshot = json_decode($invoice->snapshot_json, true) ?: [];
        $brand = $this->content->settings(true)['brand'] ?? 'Digital Warga Nusantara';

        return "✅ *KONFIRMASI PEMBAYARAN LUNAS*\n\n".'Halo '.person_name((string) $invoice->customer_name)."! 👋\n\n"
            ."Terima kasih, pembayaran Anda telah kami terima dan berhasil diverifikasi.\n\n"
            .'🧾 *Invoice:* '.$invoice->invoice_no."\n".'📦 *Layanan:* '.($snapshot['product']['name'] ?? 'Layanan Digital')."\n"
            .'💰 *Total:* Rp'.number_format((float) $invoice->total, 0, ',', '.')."\n✅ *Status:* LUNAS\n\n"
            ."📄 *Lihat & Unduh Kuitansi:*\n".app_url('invoice/'.$token.'/kuitansi')."\n\n"
            ."Tim kami akan segera menghubungi Anda untuk proses aktivasi layanan.\n\n"
            .'Terima kasih telah mempercayai *'.$brand."*. 🙏\n\n🌐 https://warganusa.com";
    }

    public function uploadProof(Request $request, PaymentProof $proof, int $id)
    {
        $invoice = $this->find($id);
        $path = null;
        $redirect = $this->orders($id);
        $old = array_filter($request->except('_token'), 'is_scalar') + ['_upload' => '1'];
        try {
            [$path, $data] = $proof->store($request, false);
            DB::transaction(function () use ($request, $id, $invoice, $data) {
                $this->commerce->submitProof($invoice, $data, $request->user()->id);
                $this->audit($request, 'Mengunggah bukti pembayaran invoice #'.$id);
            });
        } catch (ValidationException $error) {
            return $redirect->withErrors($error->errors())->withInput($old);
        } catch (Throwable $exception) {
            if ($path) {
                File::delete($path);
            }

            return $redirect->withErrors(['proof' => $this->message($exception)])->withInput($old);
        }

        return $redirect->with('success', 'Bukti pembayaran diunggah dan menunggu verifikasi. Cocokkan mutasi, lalu klik Verifikasi Lunas atau Tandai Lunas.');
    }

    public function reminder(Request $request, int $id)
    {
        $this->find($id);
        try {
            $this->commerce->remind($id, $request->user()->id);
            $this->audit($request, 'Mengirim pengingat pembayaran invoice #'.$id);
        } catch (Throwable $exception) {
            return $this->orders($id)->withErrors(['reminder' => $this->message($exception)]);
        }

        return $this->orders($id)->with('success', 'Pengingat pembayaran masuk antrean email client, berisi tautan invoice terbaru.');
    }

    public function approve(Request $request, int $id)
    {
        $submission = $this->submission($id);
        $redirect = $this->orders($submission->invoice_id);
        $check = Validator::make($request->all(), ['bank_reference' => 'nullable|string|max:190', 'confirm' => 'accepted']);
        if ($check->fails()) {
            return $redirect->withErrors($check);
        }
        try {
            $this->commerce->settle($submission->invoice_id, $request->user()->id, $check->validated()['bank_reference'] ?? '', $id);
            $this->audit($request, 'Memverifikasi pembayaran #'.$id);
        } catch (Throwable $exception) {
            return $redirect->withErrors(['payment' => $this->message($exception)]);
        }

        return $redirect->with('success', 'Pembayaran diverifikasi. Invoice kini lunas dan tugas implementasi dibuat.');
    }

    public function reject(Request $request, int $id)
    {
        $submission = $this->submission($id);
        $redirect = $this->orders($submission->invoice_id);
        $check = Validator::make($request->all(), ['reason' => 'required|string|max:500']);
        if ($check->fails()) {
            return $redirect->withErrors($check);
        }
        try {
            $this->commerce->reject($submission->invoice_id, $id, $request->user()->id, $check->validated()['reason']);
            $this->audit($request, 'Menolak bukti pembayaran #'.$id);
        } catch (Throwable $exception) {
            return $redirect->withErrors(['payment' => $this->message($exception)]);
        }

        return $redirect->with('success', 'Bukti ditolak dan email tindak lanjut masuk antrean.');
    }

    public function proof(int $id)
    {
        $relative = $this->submission($id)->file_path_private;
        abort_unless(is_string($relative) && preg_match('~^payments/[a-f0-9]{48}\.(jpg|png|pdf)$~', $relative, $match), 404);
        $root = realpath(storage_path('app/private/payments'));
        $file = realpath(storage_path('app/private/'.$relative));
        abort_unless($root && $file && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file), 404);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file);
        abort_unless(isset(PaymentProof::MIME[$mime]), 404);

        return response()->file($file, InvoiceController::PRIVATE_HEADERS + [
            'Content-Type' => $mime, 'Content-Disposition' => 'inline; filename="bukti-'.$id.'.'.$match[1].'"',
        ]);
    }

    public function settings(Request $request)
    {
        $this->ready();

        return $this->render($request, 'payment_settings', 'Rekening Pembayaran', ['bank' => $this->commerce->activeBank()]);
    }

    public function saveSettings(Request $request)
    {
        $this->ready();
        $redirect = redirect()->to(app_url('admin/payment-settings'), 303);
        $bank = $request->only('bank_name', 'account_holder', 'account_no');
        foreach ($bank as $key => $value) {
            if (is_string($value)) {
                $bank[$key] = $key === 'account_no' ? preg_replace('/\D+/', '', $value) : preg_replace('/\s+/u', ' ', $value);
            }
        }
        $check = Validator::make($bank, [
            'bank_name' => 'required|string|max:100', 'account_holder' => 'required|string|max:150',
            'account_no' => ['required', 'string', 'regex:/^[0-9]{5,40}$/'],
        ]);
        if ($check->fails()) {
            return $redirect->withErrors($check)->withInput(array_filter($bank, 'is_scalar'));
        }
        DB::transaction(function () use ($request, $check) {
            $data = $check->validated();
            $current = DB::table('dwn_bank_accounts')->where('active', 1)->orderByDesc('id')->lockForUpdate()->get();
            if ($current->count() !== 1 || Commerce::bankSnapshot((array) $current->first()) !== $data) {
                $now = now()->toDateTimeString();
                DB::table('dwn_bank_accounts')->where('active', 1)->update(['active' => 0, 'updated_at' => $now]);
                DB::table('dwn_bank_accounts')->insert($data + ['active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            }
            $this->audit($request, 'Memperbarui rekening pembayaran');
        }, 3);

        return $redirect->with('success', 'Rekening aktif diperbarui. Invoice baru akan memakai rekening ini; invoice lama tetap memakai snapshot sebelumnya.');
    }

    public function savePackages(Request $request)
    {
        $this->ready();
        $packages = DB::table('dwn_packages')->where('slug', 'not like', 'gebyar-2026-%')->where('billing_type', '!=', 'custom_quote')->get(['id', 'name']);
        $values = [];
        $errors = [];
        $redirect = redirect()->to(app_url('admin/payment-settings'), 303);
        foreach ($packages as $package) {
            $key = 'price_'.$package->id;
            $price = $request->input($key);
            if (!is_scalar($price) || !preg_match('/^[0-9]{1,15}$/', (string) $price) || (int) $price < 1) {
                $errors[$key] = 'Harga '.$package->name.' harus berupa rupiah bulat lebih dari 0.';
            } else {
                $values[$package->id] = ['price' => (string) (int) $price, 'active' => $request->has('active_'.$package->id) ? 1 : 0];
            }
        }
        if ($errors) {
            return $redirect->withErrors($errors)->withInput(array_filter($request->except('_token'), 'is_scalar'));
        }
        DB::transaction(function () use ($request, $values) {
            foreach ($values as $id => $data) {
                DB::table('dwn_packages')->where('id', $id)->update($data + ['updated_at' => now()->toDateTimeString()]);
            }
            $this->audit($request, 'Memperbarui master harga checkout');
        });

        return $redirect->with('success', 'Master harga checkout diperbarui. Invoice lama tidak berubah.');
    }

    private function ready(): void
    {
        abort_unless($this->commerce->installed(), 503, 'Jalankan migration checkout MVP terlebih dahulu.');
    }

    private function find(int $id): object
    {
        $this->ready();
        $invoice = $this->commerce->invoices()->where('i.id', $id)->first();
        abort_unless($invoice, 404);

        return $invoice;
    }

    private function submission(int $id): object
    {
        $this->ready();
        $submission = DB::table('dwn_payment_submissions')->where('id', $id)->first();
        abort_unless($submission, 404);

        return $submission;
    }

    private function render(Request $request, string $view, string $title, array $data)
    {
        return response()->view('admin.content', $data + [
            'adminView' => $view, 'title' => $title, 'auth_user' => $request->user(),
            'unread_count' => DB::table('inquiries')->where('is_read', 0)->count(),
        ], 200, InvoiceController::PRIVATE_HEADERS);
    }

    private function orders(int $id)
    {
        return redirect()->to(app_url('admin/orders/'.$id), 303)->withHeaders(InvoiceController::PRIVATE_HEADERS);
    }

    private function failure(Request $request, int $id, array $errors, int $status)
    {
        return $request->ajax() ? response()->json(['ok' => false, 'errors' => $errors], $status, InvoiceController::PRIVATE_HEADERS)
            : $this->orders($id)->withErrors($errors)->withInput(array_filter($request->except('_token'), 'is_scalar'));
    }

    private function message(Throwable $exception): string
    {
        if (get_class($exception) === RuntimeException::class) {
            return $exception->getMessage();
        }
        report($exception);

        return 'Operasi pembayaran gagal. Silakan coba lagi.';
    }

    private function audit(Request $request, string $action): void
    {
        $now = now()->toDateTimeString();
        DB::table('audit_logs')->insert(['user_id' => $request->user()->id, 'action' => $action, 'created_at' => $now, 'updated_at' => $now]);
    }

    private static function wa(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw);
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return preg_match('/^62[1-9][0-9]{7,12}$/', $digits) ? $digits : null;
    }
}
