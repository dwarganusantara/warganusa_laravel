<?php

namespace App\Services;

use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class PublicContent
{
    private ?array $appearanceSettings = null;

    public function contents(): array
    {
        return DB::table('contents')->orderBy('id')->get()->map(function (object $row) {
            $row->features = json_decode((string) $row->features, true);

            return $row;
        })->all();
    }

    public function settings(bool $filled = false): array
    {
        $settings = DB::table('settings')->pluck('value', 'key')->all();

        return $filled ? array_filter($settings, fn ($value) => $value !== null && $value !== '') : $settings;
    }

    public function appearance(): array
    {
        if ($this->appearanceSettings !== null) {
            return $this->appearanceSettings;
        }
        $raw = DB::table('settings')->where('key', 'appearance')->value('value');
        $saved = json_decode($raw ?? '{}', true);

        return $this->appearanceSettings = array_replace_recursive(
            ['colors' => config('dwn.colors'), 'logo' => null, 'leaves' => true, 'art' => []],
            is_array($saved) ? $saved : [],
        );
    }

    public function contactFaqs(): array
    {
        if (!Schema::hasTable('website_faqs')) {
            return [];
        }

        return DB::table('website_faqs')->where('status', 'published')->where('show_contact', 1)
            ->orderBy('sort_order')->orderBy('id')->get(['id', 'question', 'answer', 'icon'])->all();
    }

    public function videos(int $limit): array
    {
        $now = now()->toDateTimeString();

        return DB::table('product_videos as v')
            ->join('contents as c', function (JoinClause $join) {
                $join->on('c.id', '=', 'v.product_id')->where('c.type', 'product');
            })
            ->where('v.publication_status', 'published')->whereNull('v.deleted_at')->whereNotNull('v.poster_path')
            ->where(fn ($query) => $query->whereNull('v.published_from')->orWhere('v.published_from', '<=', $now))
            ->where(fn ($query) => $query->whereNull('v.published_until')->orWhere('v.published_until', '>=', $now))
            ->where(function ($query) {
                $query->where(fn ($source) => $source->where('v.video_source', 'upload_mp4')->whereNotNull('v.video_path'))
                    ->orWhere(fn ($source) => $source->where('v.video_source', 'youtube')->whereNotNull('v.youtube_video_id'));
            })
            ->orderBy('v.display_order')->orderByDesc('v.id')->limit(max(1, min($limit, 50)))
            ->get(['v.id', 'v.title', 'v.short_description', 'v.video_source', 'v.video_path', 'v.youtube_video_id',
                'v.duration_seconds', 'v.poster_path', 'v.demo_url', 'c.title as product_title',
                'c.slug as product_slug', 'c.url as product_url'])->all();
    }

    public function promoOffers(array $settings): array
    {
        if (!Schema::hasTable('dwn_orders')) {
            return [];
        }
        $bank = DB::table('dwn_bank_accounts')->where('active', 1)->orderByDesc('id')->first();
        if (!$bank || trim($bank->bank_name) === '' || trim($bank->account_holder) === ''
            || !preg_match('/^[0-9]{5,40}$/', (string) $bank->account_no)) {
            return [];
        }
        $rows = DB::table('dwn_packages as p')->join('contents as c', 'c.id', '=', 'p.content_id')
            ->join('dwn_products as d', 'd.id', '=', 'p.product_id')
            ->where(['p.active' => 1, 'd.active' => 1, 'c.type' => 'promo', 'p.billing_type' => 'monthly'])
            ->where('p.slug', 'like', 'gebyar-2026-%')
            ->get(['p.*', 'c.slug as promo_slug', 'c.title as promo_title', 'd.slug as product_slug']);
        $offers = [];
        foreach ($rows as $row) {
            $promo = promo_info((object) ['slug' => $row->promo_slug], $settings);
            $price = $this->rupiah($promo['price']);
            $normal = $this->rupiah($promo['price_normal']);
            if ($promo['state'] === 'live' && $promo['price_note'] === '/ bulan' && $price > 0 && $normal > $price) {
                $row->name = $row->promo_title;
                $row->price = (string) $price;
                $row->regular_price = $normal;
                $row->promo_months = 3;
                $offers[(int) $row->content_id] = $row;
            }
        }

        return $offers;
    }

    private function rupiah(string $label): int
    {
        return preg_match('/^(?:Rp\.?\s*)?(?:[0-9]{1,12}|[0-9]{1,3}(?:\.[0-9]{3}){1,3})$/i', $label)
            ? (int) preg_replace('/\D/', '', $label)
            : 0;
    }
}
