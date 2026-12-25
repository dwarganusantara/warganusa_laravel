<?php

namespace Tests\Feature;

use App\Services\Commerce;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CommerceTest extends TestCase
{
    public function test_regular_checkout_payment_rejection_approval_and_receipt(): void
    {
        $this->fixtures();
        $checkout = '/checkout?product=produk-uji&package=managed';
        $this->get($checkout)->assertOk()->assertSee('idempotency_key', false);
        $key = session('checkout_key');
        $input = ['name' => 'Pembeli Uji', 'email' => 'pembeli@example.test', 'wa_number' => '081234567890',
            'city' => 'Kota Bandung', 'product' => 'produk-uji', 'package' => 'managed', 'idempotency_key' => $key, 'consent' => '1'];
        $result = $this->post('/checkout/create', $input)->assertStatus(303);
        $token = basename($result->headers->get('Location'));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        $this->get('/invoice/'.$token)->assertOk()->assertSee('Pembeli Uji')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get('/invoice/'.$token.'/confirm-payment')->assertOk();
        $this->get('/invoice/'.$token.'/kuitansi')->assertNotFound();

        $commerce = app(Commerce::class);
        $invoice = $commerce->invoice($token);
        $product = $commerce->product('produk-uji');
        $package = $commerce->packages($product->id)->first();
        $this->assertNotSame($token, $commerce->createOrder($input, $product, $package, $key));
        $this->assertDatabaseCount('dwn_orders', 1);
        $this->assertDatabaseCount('dwn_email_outbox', 1);
        DB::table('dwn_bank_accounts')->update(['account_no' => '2222233333']);
        $this->assertSame('1234567890', json_decode($invoice->bank_snapshot_json, true)['account_no']);
        $commerce->remind($invoice->id, 1);
        $proof = ['claimed_amount' => 120000, 'transfer_at' => '2026-01-01 08:00:00', 'sender_name' => 'Pembeli Uji',
            'file_path_private' => 'payments/'.str_repeat('1', 48).'.jpg', 'file_hash' => str_repeat('a', 64)];
        $rejected = $commerce->submitProof($invoice, $proof);
        $commerce->reject($invoice->id, $rejected, 1, 'Perlu bukti jelas.');
        $this->assertDatabaseHas('dwn_payment_submissions', ['id' => $rejected, 'status' => 'rejected']);
        $pending = $commerce->submitProof($invoice, $proof);
        $this->assertCount(1, $commerce->adminOrders('pending', 'Pembeli Uji'));
        $admin = User::query()->findOrFail(1);
        $this->actingAs($admin)->withSession(['admin_password_fingerprint' => hash('sha256', $admin->password)]);
        $this->get('/admin/orders?status=pending')->assertOk()->assertSee($invoice->invoice_no);
        $this->get('/admin/orders/'.$invoice->id)->assertOk()->assertSee('Pembeli Uji');
        $this->get('/admin/payment-settings')->assertOk()->assertSee('Bank Uji');

        $this->post('/admin/payment-submissions/'.$pending.'/approve', ['confirm' => '1', 'bank_reference' => 'BANK-1'])
            ->assertStatus(303)->assertSessionHasNoErrors();
        $receipt = json_decode(DB::table('dwn_email_outbox')->where('template_code', 'PAYMENT_APPROVED')->value('payload_json'), true)['secure_token'];
        $this->assertDatabaseHas('dwn_invoices', ['id' => $invoice->id, 'status' => 'paid']);
        $this->assertDatabaseHas('dwn_payment_submissions', ['id' => $pending, 'status' => 'approved']);
        $this->assertDatabaseCount('dwn_payments', 1);
        $this->assertDatabaseCount('dwn_services', 1);
        $this->get('/invoice/'.$receipt.'/kuitansi')->assertOk();
        $this->get('/invoice/'.$receipt.'/kuitansi?format=pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertSee('%PDF-', false);
        $this->get('/invoice/'.$receipt.'/confirm-payment')->assertRedirect('/invoice/'.$receipt);
        $this->get('/invoice/'.str_repeat('0', 64))->assertNotFound();
        $this->artisan('commerce:send --dry-run')->assertExitCode(0);
        $this->assertDatabaseHas('dwn_email_outbox', ['template_code' => 'PAYMENT_APPROVED', 'status' => 'queued']);
    }

    private function fixtures(): void
    {
        config()->set('database.connections.dwn_commerce_test', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        DB::setDefaultConnection('dwn_commerce_test');
        $this->assertSame('sqlite', DB::connection()->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME));
        $this->assertSame('', DB::selectOne('PRAGMA database_list')->file);
        foreach ([
            'users' => 'name TEXT, password TEXT',
            'inquiries' => 'is_read INTEGER',
            'audit_logs' => 'user_id INTEGER, action TEXT, created_at TEXT, updated_at TEXT',
            'settings' => 'key TEXT UNIQUE, value TEXT',
            'dwn_products' => 'slug TEXT, name TEXT, active INTEGER',
            'dwn_packages' => 'product_id INTEGER, slug TEXT, name TEXT, billing_type TEXT, price DECIMAL, active INTEGER',
            'dwn_bank_accounts' => 'bank_name TEXT, account_holder TEXT, account_no TEXT, active INTEGER',
            'dwn_customers' => 'name TEXT, email TEXT, wa_number TEXT, organization TEXT, city TEXT, created_at TEXT, updated_at TEXT',
            'dwn_orders' => 'order_no TEXT, customer_id INTEGER, status TEXT, snapshot_json TEXT, notes TEXT, subtotal DECIMAL, discount DECIMAL, total DECIMAL, currency TEXT, idempotency_key TEXT UNIQUE, created_at TEXT, updated_at TEXT',
            'dwn_order_items' => 'order_id INTEGER, product_id INTEGER, package_id INTEGER, description TEXT, qty INTEGER, unit_price DECIMAL, discount DECIMAL, subtotal DECIMAL',
            'dwn_invoices' => 'invoice_no TEXT, order_id INTEGER UNIQUE, total DECIMAL, currency TEXT, status TEXT, issued_at TEXT, due_at TEXT, paid_at TEXT, bank_snapshot_json TEXT, created_at TEXT, updated_at TEXT',
            'dwn_invoice_access_tokens' => 'invoice_id INTEGER, token_hash TEXT UNIQUE, expires_at TEXT, revoked_at TEXT, created_at TEXT',
            'dwn_payment_submissions' => 'invoice_id INTEGER, claimed_amount DECIMAL, transfer_at TEXT, sender_bank TEXT, sender_name TEXT, file_path_private TEXT, file_hash TEXT, status TEXT, rejection_reason TEXT, reviewed_by INTEGER, reviewed_at TEXT, created_at TEXT, updated_at TEXT',
            'dwn_payments' => 'invoice_id INTEGER UNIQUE, verified_amount DECIMAL, bank_reference TEXT UNIQUE, verified_by INTEGER, verified_at TEXT, status TEXT',
            'dwn_services' => 'order_id INTEGER UNIQUE, status TEXT, created_at TEXT, updated_at TEXT',
            'dwn_email_outbox' => 'event_key TEXT UNIQUE, template_code TEXT, to_email TEXT, subject TEXT, payload_json TEXT, status TEXT, retry_count INTEGER, last_error TEXT, next_attempt_at TEXT, sent_at TEXT, created_at TEXT, updated_at TEXT',
            'dwn_commerce_audit_logs' => 'actor_type TEXT, actor_id INTEGER, action TEXT, entity_type TEXT, entity_id INTEGER, details_json TEXT, ip TEXT, occurred_at TEXT',
        ] as $table => $columns) {
            DB::statement("CREATE TABLE {$table} (id INTEGER PRIMARY KEY AUTOINCREMENT, {$columns})");
        }
        DB::table('users')->insert(['id' => 1, 'name' => 'Admin Uji', 'password' => password_hash('sandi-uji', PASSWORD_BCRYPT, ['cost' => 4])]);
        DB::table('settings')->insert(['key' => 'phone', 'value' => '6281123456789']);
        DB::table('dwn_products')->insert(['id' => 1, 'slug' => 'produk-uji', 'name' => 'Produk Uji', 'active' => 1]);
        DB::table('dwn_packages')->insert(['slug' => 'managed', 'name' => 'Managed', 'billing_type' => 'monthly', 'price' => 120000, 'active' => 1]);
        DB::table('dwn_bank_accounts')->insert(['bank_name' => 'Bank Uji', 'account_holder' => 'DWN', 'account_no' => '1234567890', 'active' => 1]);
    }
}
