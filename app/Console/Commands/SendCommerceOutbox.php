<?php

namespace App\Console\Commands;

use App\Services\CommerceMailBody;
use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class SendCommerceOutbox extends Command
{
    protected $signature = 'commerce:send {limit=20} {--dry-run : Count eligible emails without sending or changing data}';
    protected $description = 'Deliver pending Digital Warga Nusantara commerce mail';

    public function handle(CommerceMailBody $builder): int
    {
        if (!Schema::hasTable('dwn_email_outbox')) {
            $this->error('Tabel dwn_email_outbox belum tersedia.');

            return self::FAILURE;
        }
        $limit = max(1, min(100, (int) $this->argument('limit')));
        $rows = DB::table('dwn_email_outbox')->whereIn('status', ['queued', 'retry'])
            ->where('next_attempt_at', '<=', now()->toDateTimeString())->orderBy('id')->limit($limit)->get();
        if ($this->option('dry-run')) {
            $this->info($rows->count().' email siap diproses.');

            return self::SUCCESS;
        }
        if (!config('dwn_runtime.send_outbox') || config('mail.default') !== 'smtp' || !config('mail.from.address')) {
            $this->error('Aktifkan DWN_SEND_OUTBOX dan konfigurasikan mailer SMTP sebelum mengirim.');

            return self::FAILURE;
        }
        $processed = 0;
        foreach ($rows as $row) {
            $claimed = DB::table('dwn_email_outbox')->where('id', $row->id)->whereIn('status', ['queued', 'retry'])
                ->update(['status' => 'sending', 'updated_at' => now()->toDateTimeString()]);
            if ($claimed !== 1) {
                continue;
            }
            $processed++;
            try {
                $payload = json_decode($row->payload_json, true) ?: [];
                Mail::html($builder->body($row->template_code, $payload), fn (Message $message) => $message
                    ->to($row->to_email)->subject($row->subject));
            } catch (Throwable $error) {
                $attempt = (int) $row->retry_count + 1;
                Log::warning('DWN email delivery failed', ['outbox_id' => $row->id, 'exception_type' => get_class($error)]);
                DB::table('dwn_email_outbox')->where('id', $row->id)->update([
                    'status' => $attempt >= 5 ? 'failed' : 'retry', 'retry_count' => $attempt,
                    'last_error' => 'Pengiriman SMTP gagal.', 'updated_at' => now()->toDateTimeString(),
                    'next_attempt_at' => $attempt >= 5 ? null : now()->addSeconds(min(3600, 60 * 2 ** $attempt))->toDateTimeString(),
                ]);
                continue;
            }
            $now = now()->toDateTimeString();
            DB::table('dwn_email_outbox')->where('id', $row->id)->update([
                'status' => 'sent', 'sent_at' => $now, 'last_error' => null, 'updated_at' => $now,
            ]);
        }
        $this->info($processed.' email diproses.');

        return self::SUCCESS;
    }
}
