<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class CheckDwnDatabase extends Command
{
    protected $signature = 'dwn:check-database';

    protected $description = 'Check the existing DWN database without changing its schema or records';

    public function handle(): int
    {
        $tables = [
            'contents', 'settings', 'users', 'inquiries', 'media', 'audit_logs', 'website_faqs', 'product_videos',
            'dwn_products', 'dwn_packages', 'dwn_customers', 'dwn_orders', 'dwn_order_items', 'dwn_bank_accounts',
            'dwn_invoices', 'dwn_invoice_access_tokens', 'dwn_payment_submissions', 'dwn_payments', 'dwn_services',
            'dwn_email_outbox', 'dwn_commerce_audit_logs',
        ];
        $this->line('Server: '.DB::selectOne('SELECT VERSION() AS version')->version);
        $missing = false;
        $rows = [];
        foreach ($tables as $table) {
            if (!Schema::hasTable($table)) {
                $rows[] = [$table, 'Tidak tersedia'];
                $missing = true;
                continue;
            }
            $rows[] = [$table, DB::table($table)->count()];
        }
        $this->table(['Tabel existing', 'Jumlah baris'], $rows);

        return $missing ? self::FAILURE : self::SUCCESS;
    }
}
