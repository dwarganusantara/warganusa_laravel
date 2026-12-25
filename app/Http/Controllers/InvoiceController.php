<?php

namespace App\Http\Controllers;

use App\Services\Commerce;
use App\Services\PaymentProof;
use App\Services\PublicContent;
use App\Services\ReceiptPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Throwable;

final class InvoiceController extends Controller
{
    public const PRIVATE_HEADERS = [
        'Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow',
    ];

    public function __construct(private readonly Commerce $commerce, private readonly PublicContent $content) {}

    public function show(string $token)
    {
        $invoice = $this->find($token);

        return response()->view('commerce.invoice', $this->viewData($invoice, $token) + [
            'submissions' => $this->commerce->submissions($invoice->id),
        ], 200, self::PRIVATE_HEADERS);
    }

    public function paymentForm(string $token)
    {
        $invoice = $this->find($token);
        if (in_array($invoice->status, ['paid', 'void'], true)) {
            return redirect()->to(app_url('invoice/'.$token))->withHeaders(self::PRIVATE_HEADERS);
        }

        return response()->view('commerce.payment', $this->viewData($invoice, $token), 200, self::PRIVATE_HEADERS);
    }

    public function paymentSubmit(Request $request, PaymentProof $proof, string $token)
    {
        $invoice = $this->find($token);
        abort_if(in_array($invoice->status, ['paid', 'void'], true), 409, 'Invoice ini tidak menerima konfirmasi pembayaran baru.');
        $path = null;
        try {
            [$path, $data] = $proof->store($request, true);
            $this->commerce->submitProof($invoice, $data);
        } catch (ValidationException $error) {
            return redirect()->to(app_url('invoice/'.$token.'/confirm-payment'), 303)->withHeaders(self::PRIVATE_HEADERS)
                ->withErrors($error->errors())->withInput(array_filter($request->except('_token'), 'is_scalar'));
        } catch (Throwable $exception) {
            if ($path) {
                File::delete($path);
            }
            report($exception);
            abort(500, 'Bukti pembayaran gagal dicatat.');
        }

        return redirect()->to(app_url('invoice/'.$token), 303)->withHeaders(self::PRIVATE_HEADERS)
            ->with('payment_success', 'Bukti diterima dan menunggu verifikasi admin.');
    }

    public function receipt(Request $request, ReceiptPdf $renderer, string $token)
    {
        $invoice = $this->find($token);
        abort_unless($invoice->status === 'paid', 404);
        $payment = $this->commerce->payment($invoice->id);
        abort_unless($payment && $payment->status === 'verified', 404);
        $snapshot = json_decode($invoice->snapshot_json, true) ?: [];
        $autoPrint = $request->query('unduh') === '1';
        if ($request->query('format') !== 'pdf') {
            return response()->view('commerce.receipt', compact('invoice', 'payment', 'snapshot', 'token', 'autoPrint')
                + ['settings' => $this->content->settings(true)], 200, self::PRIVATE_HEADERS);
        }
        $pdf = $renderer->render([
            'Invoice' => $invoice->invoice_no, 'Pelanggan' => $invoice->customer_name,
            'Layanan' => $snapshot['product']['name'] ?? 'Layanan Digital', 'Paket' => $snapshot['package']['name'] ?? '-',
            'Diterima pada' => date('d/m/Y H:i', strtotime($payment->verified_at)).' WIB',
            'Total diterima' => 'Rp'.number_format((float) $payment->verified_amount, 0, ',', '.'),
        ]);
        $filename = 'Kuitansi-'.preg_replace('/[^A-Za-z0-9-]/', '', (string) $invoice->invoice_no).'.pdf';

        return response($pdf, 200, self::PRIVATE_HEADERS + [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($autoPrint ? 'attachment' : 'inline').'; filename="'.$filename.'"',
        ]);
    }

    private function find(string $token): object
    {
        $invoice = $this->commerce->installed() ? $this->commerce->invoice($token) : null;
        abort_unless($invoice, 404);

        return $invoice;
    }

    private function viewData(object $invoice, string $token): array
    {
        $bank = Commerce::bankSnapshot(json_decode((string) $invoice->bank_snapshot_json, true) ?: []);
        abort_unless($bank, 500, 'Data rekening pada invoice ini tidak valid. Silakan hubungi administrator.');

        return compact('invoice', 'token', 'bank') + [
            'snapshot' => json_decode($invoice->snapshot_json, true) ?: [], 'settings' => $this->content->settings(true),
        ];
    }
}
