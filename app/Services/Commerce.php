<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

final class Commerce
{
    public function installed(): bool
    {
        return Schema::hasTable('dwn_orders');
    }

    public function products(): array
    {
        return DB::table('dwn_products')->where('active', 1)->orderBy('name')->get()->all();
    }

    public function product(string $slug): ?object
    {
        return DB::table('dwn_products')->where(['slug' => $slug, 'active' => 1])->first();
    }

    public function packages(int $productId): Builder
    {
        return DB::table('dwn_packages')->where('active', 1)->where('slug', 'not like', 'gebyar-2026-%')
            ->where(fn ($query) => $query->whereNull('product_id')->orWhere('product_id', $productId))->orderBy('price');
    }

    public function activeBank(): ?object
    {
        $bank = DB::table('dwn_bank_accounts')->where('active', 1)->orderByDesc('id')->first();

        return $bank && self::bankSnapshot((array) $bank) ? $bank : null;
    }

    public static function bankSnapshot(array $bank): ?array
    {
        $name = trim((string) ($bank['bank_name'] ?? ''));
        $holder = trim((string) ($bank['account_holder'] ?? ''));
        $account = (string) ($bank['account_no'] ?? '');

        return $name !== '' && $holder !== '' && preg_match('/^[0-9]{5,40}$/', $account)
            ? ['bank_name' => $name, 'account_holder' => $holder, 'account_no' => $account] : null;
    }

    public function createOrder(array $input, object $product, object $package, string $key): string
    {
        try {
            return DB::transaction(function () use ($input, $product, $package, $key) {
                $existing = $this->invoiceForOrder($key);
                if ($existing) {
                    return $this->newToken($existing->id);
                }
                $bank = $this->activeBank();
                if (!$bank) {
                    throw new RuntimeException('Rekening pembayaran belum dikonfigurasi admin.');
                }
                $bankSnapshot = self::bankSnapshot((array) $bank);
                $now = now();
                $time = $now->toDateTimeString();
                $due = $now->copy()->addHours(48)->toDateTimeString();
                $price = (string) $package->price;
                $subtotal = $package->regular_price ?? $price;
                $discount = isset($package->regular_price) ? $subtotal - (int) $price : 0;
                $customer = [
                    'name' => $input['name'], 'email' => $input['email'], 'wa_number' => $input['wa_number'],
                    'organization' => $input['organization'] ?? null, 'city' => $input['city'] ?? null,
                ];
                $snapshot = [
                    'customer' => $customer, 'consent_at' => $time,
                    'product' => ['id' => (int) $product->id, 'slug' => $product->slug, 'name' => $product->name],
                    'package' => ['id' => (int) $package->id, 'slug' => $package->slug, 'name' => $package->name,
                        'billing_type' => $package->billing_type, 'price' => $price],
                ];
                if (isset($package->promo_months)) {
                    $snapshot['package'] += ['price_normal' => $subtotal, 'promo_months' => $package->promo_months, 'promo_slug' => $package->promo_slug];
                }
                $customerId = DB::table('dwn_customers')->insertGetId(
                    ['email' => mb_strtolower($customer['email'])] + $customer + ['created_at' => $time, 'updated_at' => $time],
                );
                $orderId = DB::table('dwn_orders')->insertGetId([
                    'customer_id' => $customerId, 'status' => 'created', 'snapshot_json' => self::encode($snapshot),
                    'notes' => $input['notes'] ?? null, 'subtotal' => $subtotal, 'discount' => $discount, 'total' => $price,
                    'currency' => 'IDR', 'idempotency_key' => $key, 'created_at' => $time, 'updated_at' => $time,
                ]);
                $orderNo = 'DWN-ORD-'.$now->year.'-'.str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);
                DB::table('dwn_orders')->where('id', $orderId)->update(['order_no' => $orderNo, 'status' => 'awaiting_payment']);
                DB::table('dwn_order_items')->insert([
                    'order_id' => $orderId, 'product_id' => $product->id, 'package_id' => $package->id,
                    'description' => $product->name.' - '.$package->name, 'qty' => 1,
                    'unit_price' => $subtotal, 'discount' => $discount, 'subtotal' => $price,
                ]);
                $invoiceId = DB::table('dwn_invoices')->insertGetId([
                    'order_id' => $orderId, 'total' => $price, 'currency' => 'IDR', 'status' => 'issued', 'issued_at' => $time,
                    'due_at' => $due, 'bank_snapshot_json' => self::encode($bankSnapshot), 'created_at' => $time, 'updated_at' => $time,
                ]);
                $invoiceNo = 'INV-DWN-'.$now->year.'-'.str_pad((string) $invoiceId, 6, '0', STR_PAD_LEFT);
                DB::table('dwn_invoices')->where('id', $invoiceId)->update(['invoice_no' => $invoiceNo]);
                $token = $this->newToken($invoiceId);
                $this->queue('invoice-created:'.$invoiceId, 'INVOICE_CREATED', $input['email'], '[DWN] Invoice '.$invoiceNo.' - Instruksi Pembayaran', [
                    'customer_name' => $input['name'], 'invoice_no' => $invoiceNo, 'order_no' => $orderNo,
                    'product_name' => $product->name, 'package_name' => $package->name, 'total' => $price,
                    'due_at' => $due, 'secure_token' => $token, 'bank' => $bankSnapshot,
                ]);
                $this->audit('customer', $customerId, 'checkout_created', 'order', $orderId, ['invoice_id' => $invoiceId]);

                return $token;
            });
        } catch (UniqueConstraintViolationException $exception) {
            $invoice = $this->invoiceForOrder($key);
            if (!$invoice) {
                throw $exception;
            }

            return $this->newToken($invoice->id);
        }
    }

    private function invoiceForOrder(string $key): ?object
    {
        return DB::table('dwn_invoices as i')->join('dwn_orders as o', 'o.id', '=', 'i.order_id')
            ->where('o.idempotency_key', $key)->first(['i.id']);
    }

    public function newToken(int $invoiceId): string
    {
        $token = bin2hex(random_bytes(32));
        DB::table('dwn_invoice_access_tokens')->insert([
            'invoice_id' => $invoiceId, 'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(30)->toDateTimeString(), 'created_at' => now()->toDateTimeString(),
        ]);

        return $token;
    }

    public function invoice(string $token): ?object
    {
        return $this->invoices()->join('dwn_invoice_access_tokens as t', 'i.id', '=', 't.invoice_id')
            ->addSelect('t.expires_at')->where('t.token_hash', hash('sha256', $token))->whereNull('t.revoked_at')
            ->where('t.expires_at', '>=', now()->toDateTimeString())->first();
    }

    public function invoices(): Builder
    {
        return DB::table('dwn_invoices as i')->join('dwn_orders as o', 'o.id', '=', 'i.order_id')
            ->join('dwn_customers as c', 'c.id', '=', 'o.customer_id')
            ->select('i.*', 'o.order_no', 'o.status as order_status', 'o.snapshot_json', 'o.notes',
                'c.name as customer_name', 'c.email', 'c.wa_number', 'c.organization', 'c.city');
    }

    public function submissions(int $invoiceId): array
    {
        return DB::table('dwn_payment_submissions')->where('invoice_id', $invoiceId)->orderByDesc('id')->get()->all();
    }

    public function payment(int $invoiceId): ?object
    {
        return DB::table('dwn_payments as p')->leftJoin('users as u', 'u.id', '=', 'p.verified_by')
            ->where('p.invoice_id', $invoiceId)->first(['p.*', 'u.name as verifier_name']);
    }

    public function submitProof(object $invoice, array $data, ?int $admin = null): int
    {
        return DB::transaction(function () use ($invoice, $data, $admin) {
            $locked = DB::table('dwn_invoices')->where('id', $invoice->id)->lockForUpdate()->first();
            if (!$locked || in_array($locked->status, ['paid', 'void'], true)) {
                throw new RuntimeException('Invoice ini tidak menerima konfirmasi pembayaran baru.');
            }
            $time = now()->toDateTimeString();
            $id = DB::table('dwn_payment_submissions')->insertGetId($data + [
                'invoice_id' => $invoice->id, 'status' => 'pending', 'created_at' => $time, 'updated_at' => $time,
            ]);
            if ($admin === null) {
                $this->queue('payment-submitted:'.$id, 'PAYMENT_SUBMITTED', $invoice->email, '[DWN] Bukti Pembayaran '.$invoice->invoice_no.' Diterima', [
                    'customer_name' => $invoice->customer_name, 'invoice_no' => $invoice->invoice_no, 'claimed_amount' => $data['claimed_amount'],
                ]);
            }
            $this->audit($admin === null ? 'customer' : 'admin', $admin,
                $admin === null ? 'payment_submitted' : 'payment_proof_uploaded_by_admin', 'payment_submission', $id, ['invoice_id' => (int) $invoice->id]);

            return $id;
        });
    }

    public function adminOrders(string $status, string $search): array
    {
        $summary = DB::table('dwn_payment_submissions')->select('invoice_id')
            ->selectRaw("SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) AS pending_count, MAX(created_at) AS submitted_at")
            ->groupBy('invoice_id');
        $query = $this->invoices()->leftJoinSub($summary, 'proof', 'proof.invoice_id', '=', 'i.id')
            ->select('i.id as invoice_id', 'i.invoice_no', 'i.total', 'i.status as invoice_status', 'i.due_at',
                'o.id as order_id', 'o.order_no', 'o.status as order_status', 'c.name as customer_name', 'c.email', 'proof.submitted_at')
            ->selectRaw('COALESCE(proof.pending_count, 0) AS pending_count');
        if ($status === 'pending') {
            $query->where('proof.pending_count', '>', 0);
        } elseif (in_array($status, ['issued', 'paid', 'overdue'], true)) {
            $query->where('i.status', $status);
        }
        if ($search !== '') {
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn ($q) => $q->whereRaw("i.invoice_no LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("o.order_no LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("c.name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("c.email LIKE ? ESCAPE '!'", [$pattern]));
        }

        return $query->orderByDesc('i.id')->get()->all();
    }

    public function settle(int $invoiceId, int $admin, string $reference, ?int $submissionId = null, ?string $notifyWa = null): string
    {
        return DB::transaction(function () use ($invoiceId, $admin, $reference, $submissionId, $notifyWa) {
            $invoice = $this->lockedInvoice($invoiceId, 'Invoice sudah lunas, dibatalkan, atau tidak ditemukan.');
            $pending = DB::table('dwn_payment_submissions')->where(['invoice_id' => $invoiceId, 'status' => 'pending']);
            if ($submissionId !== null) {
                $pending->where('id', $submissionId);
                $submission = (clone $pending)->lockForUpdate()->first();
                if (!$submission) {
                    throw new RuntimeException('Bukti sudah diproses atau tidak ditemukan.');
                }
                if (number_format((float) $submission->claimed_amount, 2, '.', '') !== number_format((float) $invoice->total, 2, '.', '')) {
                    throw new RuntimeException('Nominal klaim tidak sama dengan total invoice. Tangani sebagai kurang/lebih bayar.');
                }
            }
            if ($reference !== '' && DB::table('dwn_payments')->where('bank_reference', $reference)->lockForUpdate()->first()) {
                throw new RuntimeException('Referensi mutasi ini sudah dipakai pembayaran lain.');
            }
            $ids = (clone $pending)->lockForUpdate()->pluck('id')->map(fn ($id) => (int) $id)->all();
            $now = now()->toDateTimeString();
            DB::table('dwn_payments')->insert([
                'invoice_id' => $invoiceId, 'verified_amount' => $invoice->total, 'bank_reference' => $reference ?: null,
                'verified_by' => $admin, 'verified_at' => $now, 'status' => 'verified',
            ]);
            $pending->update(['status' => 'approved', 'reviewed_by' => $admin, 'reviewed_at' => $now, 'updated_at' => $now]);
            DB::table('dwn_invoices')->where('id', $invoiceId)->update(['status' => 'paid', 'paid_at' => $now, 'updated_at' => $now]);
            DB::table('dwn_orders')->where('id', $invoice->order_id)->update(['status' => 'payment_received', 'updated_at' => $now]);
            if (!DB::table('dwn_services')->where('order_id', $invoice->order_id)->exists()) {
                DB::table('dwn_services')->insert(['order_id' => $invoice->order_id, 'status' => 'not_started', 'created_at' => $now, 'updated_at' => $now]);
            }
            $customer = $this->invoices()->where('i.id', $invoiceId)->first();
            $snapshot = json_decode($customer->snapshot_json, true) ?: [];
            $token = $this->newToken($invoiceId);
            $this->queue($submissionId === null ? 'invoice-paid:'.$invoiceId : 'payment-approved:'.$submissionId,
                'PAYMENT_APPROVED', $customer->email, '[DWN] Pembayaran '.$invoice->invoice_no.' Lunas', [
                    'customer_name' => $customer->customer_name, 'invoice_no' => $invoice->invoice_no, 'total' => $invoice->total,
                    'product_name' => $snapshot['product']['name'] ?? 'Layanan Digital', 'paid_at' => $now, 'secure_token' => $token,
                ]);
            if ($submissionId !== null) {
                $this->audit('admin', $admin, 'payment_approved', 'payment_submission', $submissionId, ['invoice_id' => $invoiceId, 'bank_reference' => $reference]);
            } else {
                $this->audit('admin', $admin, 'invoice_marked_paid', 'invoice', $invoiceId, [
                    'bank_reference' => $reference, 'approved_submissions' => $ids, 'whatsapp_notify' => $notifyWa,
                ]);
            }

            return $token;
        }, 3);
    }

    public function reject(int $invoiceId, int $submissionId, int $admin, string $reason): void
    {
        DB::transaction(function () use ($invoiceId, $submissionId, $admin, $reason) {
            $this->lockedInvoice($invoiceId, 'Invoice ini tidak menerima perubahan pembayaran.');
            $now = now()->toDateTimeString();
            $updated = DB::table('dwn_payment_submissions')->where(['id' => $submissionId, 'invoice_id' => $invoiceId, 'status' => 'pending'])
                ->update(['status' => 'rejected', 'rejection_reason' => $reason, 'reviewed_by' => $admin, 'reviewed_at' => $now, 'updated_at' => $now]);
            if (!$updated) {
                throw new RuntimeException('Bukti sudah diproses atau tidak ditemukan.');
            }
            $invoice = $this->invoices()->where('i.id', $invoiceId)->first();
            $this->queue('payment-rejected:'.$submissionId, 'PAYMENT_REJECTED', $invoice->email, '[DWN] Pembayaran '.$invoice->invoice_no.' Perlu Diperbaiki', [
                'customer_name' => $invoice->customer_name, 'invoice_no' => $invoice->invoice_no, 'reason' => $reason,
            ]);
            $this->audit('admin', $admin, 'payment_rejected', 'payment_submission', $submissionId, ['reason' => $reason]);
        });
    }

    public function reminders(int $invoiceId): Builder
    {
        return DB::table('dwn_email_outbox')->where('template_code', 'PAYMENT_REMINDER')->where('event_key', 'like', "payment-reminder:{$invoiceId}:%");
    }

    public function remind(int $invoiceId, int $admin): void
    {
        DB::transaction(function () use ($invoiceId, $admin) {
            $this->lockedInvoice($invoiceId, 'Invoice ini tidak memerlukan pengingat pembayaran.');
            if ($this->reminders($invoiceId)->where('created_at', '>=', now()->subMinutes(10)->toDateTimeString())->exists()) {
                throw new RuntimeException('Pengingat baru saja dikirim. Tunggu 10 menit sebelum mengirim lagi.');
            }
            $invoice = $this->invoices()->where('i.id', $invoiceId)->first();
            $snapshot = json_decode($invoice->snapshot_json, true) ?: [];
            $this->queue('payment-reminder:'.$invoiceId.':'.time(), 'PAYMENT_REMINDER', $invoice->email, '[DWN] Pengingat Pembayaran '.$invoice->invoice_no, [
                'customer_name' => $invoice->customer_name, 'invoice_no' => $invoice->invoice_no,
                'product_name' => $snapshot['product']['name'] ?? '', 'total' => $invoice->total,
                'due_at' => $invoice->due_at, 'secure_token' => $this->newToken($invoiceId),
            ]);
            $this->audit('admin', $admin, 'payment_reminder_sent', 'invoice', $invoiceId);
        });
    }

    private function lockedInvoice(int $id, string $error): object
    {
        $invoice = DB::table('dwn_invoices')->where('id', $id)->lockForUpdate()->first();
        if (!$invoice || in_array($invoice->status, ['paid', 'void'], true)) {
            throw new RuntimeException($error);
        }

        return $invoice;
    }

    public function queue(string $key, string $template, string $email, string $subject, array $payload): void
    {
        $now = now()->toDateTimeString();
        DB::table('dwn_email_outbox')->insert([
            'event_key' => $key, 'template_code' => $template, 'to_email' => mb_strtolower($email), 'subject' => $subject,
            'payload_json' => self::encode($payload), 'status' => 'queued', 'retry_count' => 0,
            'next_attempt_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function audit(string $actor, ?int $actorId, string $action, string $entity, int $id, array $details = []): void
    {
        DB::table('dwn_commerce_audit_logs')->insert([
            'actor_type' => $actor, 'actor_id' => $actorId, 'action' => $action, 'entity_type' => $entity, 'entity_id' => $id,
            'details_json' => $details ? self::encode($details) : null, 'ip' => request()->ip(), 'occurred_at' => now()->toDateTimeString(),
        ]);
    }

    private static function encode(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
