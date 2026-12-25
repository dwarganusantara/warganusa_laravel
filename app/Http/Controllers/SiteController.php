<?php

namespace App\Http\Controllers;

use App\Services\PublicContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SiteController extends Controller {
    public function __construct(private readonly PublicContent $content) {}

    public function about() { return $this->page('tentang-kami'); }
    public function products() { return $this->page('produk'); }
    public function benefits() { return $this->page('keunggulan'); }
    public function demo() { return redirect()->to(page_url('produk').'#demo', 301); }
    public function pricing() { return $this->page('harga'); }
    public function contactForm() { return $this->page('kontak'); }
    public function index() { return $this->page('beranda'); }

    /** /produk/{slug}: hanya konten bertipe product, agar /produk/beranda tidak membuka halaman lain. */
    public function product(string $slug) { return $this->page($slug,'product'); }

    /** /paket-promo/promo-terbaru: submenu Paket Promo khusus promo event; /paket-promo tetap paket reguler. */
    public function promo() { return $this->page('harga',NULL,'promo'); }

    public function page(string $slug='beranda',?string $type=NULL,string $pricing_view='regular') {
        // Halaman Demo digabung ke Produk & Demo; tautan lama tetap berfungsi.
        $contents=$this->content->contents();
        $by_slug=array_column($contents,NULL,'slug');
        $page=$by_slug[$slug]??NULL;
        if(!$page||($type!==NULL&&$page->type!==$type)) abort(404);
        $settings=$this->content->settings(true);
        $settings['nav_company_label']=$settings['nav_company_label']??'Company Profile';
        $settings['nav_promo_label']=$settings['nav_promo_label']??'Paket Promo';
        
        $of_type=static function(string $type) use($contents){ return array_values(array_filter($contents,static function($item) use($type){ return $item->type===$type; })); };
        $about=$by_slug['tentang-kami']??NULL;
        $settings['about_vision']=$settings['about_vision']??'Menjadi penyedia solusi digital tepercaya bagi masyarakat Indonesia untuk kehidupan yang lebih mudah, tertata, dan sejahtera.';
        $settings['about_mission']=$this->setting_lines($settings['about_mission']??NULL,$about->features??[
            'Mengembangkan aplikasi yang sederhana, modern, dan sesuai kebutuhan.',
            'Mempermudah administrasi RT/RW dan pengelolaan TPU secara digital.',
            'Memberikan pelayanan yang lebih baik, transparan, dan mudah diakses oleh seluruh warga.',
        ]);
        $settings['core_values']=$this->setting_pairs($settings['core_values']??NULL,[
            ['Mudah Digunakan','Dirancang sederhana, intuitif, dan ramah bagi semua kalangan.'],
            ['Transparan','Informasi dan pengelolaan layanan yang jelas, terbuka, dan dapat dipertanggungjawabkan.'],
            ['Inovatif & Berkelanjutan','Terus berinovasi menghadirkan solusi yang memberi manfaat jangka panjang bagi masyarakat.'],
        ]);
        $about_defaults=[
            'about_hero_label'=>'Tentang Kami',
            'about_hero_title'=>'Teknologi Sederhana,|Manfaat Nyata untuk Masyarakat.',
            'about_hero_text'=>'Membangun layanan digital yang mudah, terjangkau, dan bermanfaat.',
            'about_intro_title'=>'Tentang Kami',
            'about_intro_text'=>'Digital Warga Nusantara mengembangkan teknologi yang membantu komunitas, pelaku usaha, dan institusi bekerja lebih mudah, cepat, dan tertata.',
            'about_quote'=>$settings['tagline']??'Teknologi untuk Masyarakat yang Lebih Baik',
            'about_values_title'=>'Nilai Kami',
            'about_cta_title'=>'Bersama Membangun Layanan Masyarakat yang Lebih Baik',
            'about_cta_text'=>'',
        ];
        foreach($about_defaults as $key=>$fallback) $settings[$key]=$settings[$key]??$fallback;
        // Kalimat hero mengikuti daftar produk CMS: "RT/RW, TPU, Warung, dan Klinik Hewan".
        $short_names=array_map('product_short',$of_type('product'));
        $last_name=array_pop($short_names);
        $product_list=$short_names?implode(', ',$short_names).(count($short_names)>1?',':'').' dan '.$last_name:(string)$last_name;
        $home_defaults=[
            'home_hero_subtitle'=>'Platform Layanan Digital Warga',
            'home_about_label'=>'Solusi Unggulan',
            'home_about_title'=>'Pilih layanan yang tepat untuk Anda.',
            'home_about_text'=>'Aplikasi digital untuk warga, usaha, layanan kesehatan hewan, dan administrasi pajak.',
            'home_products_title'=>'Temukan Aplikasi Sesuai Kebutuhan',
            'home_why_title'=>'Mengapa Memilih Kami?',
            'home_cta_title'=>'Punya kebutuhan aplikasi? | Mari diskusikan bersama.',
            'home_cta_text'=>'',
        ];
        foreach($home_defaults as $key=>$fallback) if(trim((string)($settings[$key]??''))==='') $settings[$key]=$fallback;
        $settings['home_highlights']=$this->setting_pairs($settings['home_highlights']??NULL,[
            ['Mudah Digunakan','Antarmuka sederhana dan ramah pengguna.'],
            ['Transparan','Informasi dan pengelolaan data yang jelas dan akuntabel.'],
            ['Berorientasi Masyarakat','Dirancang untuk kebutuhan dan kemudahan warga.'],
        ]);
        $demo_defaults=[
            'demo_steps_title'=>'Cara Akses Demo',
            'demo_benefits_title'=>'Keunggulan Demo Kami',
            'demo_cta_title'=>'Butuh Bantuan Demo?',
            'demo_cta_text'=>'Kami siap mendampingi Anda.',
        ];
        foreach($demo_defaults as $key=>$fallback) if(trim((string)($settings[$key]??''))==='') $settings[$key]=$fallback;
        $settings['demo_steps']=$this->setting_pairs($settings['demo_steps']??NULL,[
            ['Pilih Aplikasi','Tentukan demo produk yang ingin dicoba.'],
            ['Klik Buka Demo','Masuk ke tampilan aplikasi interaktif.'],
            ['Jelajahi Fitur','Coba langsung menu dan alur penggunaannya.'],
        ]);
        $settings['demo_benefits']=$this->setting_pairs($settings['demo_benefits']??NULL,[
            ['Mudah Dicoba','Akses cepat tanpa instalasi.'],
            ['Tampilan Nyata','Sesuai dengan aplikasi asli.'],
            ['Fitur Lengkap','Digunakan oleh pengurus maupun warga.'],
            ['Aman dan Terpercaya','Data demo hanya simulasi dan tidak menyimpan data asli.'],
        ]);
        $settings['home_why_items']=$this->setting_pairs($settings['home_why_items']??NULL,[
            ['Mudah Digunakan','Antarmuka sederhana, bisa langsung dipakai pengurus dan warga.'],
            ['Aman & Transparan','Data tersimpan aman dan pengelolaannya jelas serta akuntabel.'],
            ['Fleksibel','Layanan menyesuaikan kebutuhan lingkungan, usaha, dan instansi.'],
            ['Pendampingan','Tim kami mendampingi dari pengenalan hingga penggunaan sehari-hari.'],
        ]);
        $pricing_defaults=[
            'pricing_hero_label'=>'PAKET LAYANAN',
            'pricing_hero_title'=>'Paket Tepat,|Langkah Lebih Mudah',
            'pricing_featured_badge'=>'PALING DIPILIH',
            'pricing_compare_title'=>'Bandingkan Layanan',
            'pricing_compare_text'=>'Lihat detail fitur dan layanan yang Anda dapatkan di setiap paket.',
            'pricing_why_title'=>'Kenapa Memilih | '.($settings['brand']??'Digital Warga Nusantara').'?',
            'pricing_promo_title'=>'Promo Terbaru',
            'pricing_promo_text'=>'Mulai Digital, Lebih Hemat! Penawaran spesial untuk warga, usaha, klinik hewan, dan layanan profesional.',
            'pricing_promo_note'=>'Tarif promo paket bulanan berlaku 3 bulan pertama',
            'pricing_promo_terms'=>'Berlaku untuk 20 klien baru pertama hingga 31 Desember 2026 pukul 23.59 WIB. Harga langganan promo berlaku 3 bulan pertama sejak aktivasi, selanjutnya mengikuti harga reguler yang diinformasikan sebelum transaksi. Biaya domain, hosting khusus, payment gateway, dan integrasi pihak ketiga, serta kustomisasi di luar paket standar, dihitung terpisah. Bonus konsultasi awal & panduan penggunaan. Syarat dan ketentuan berlaku.',
            'pricing_regular_title'=>'Paket Layanan Reguler',
            'pricing_regular_text'=>'Paket layanan tetap yang berlaku sepanjang waktu, pilih sesuai kebutuhan lingkungan Anda.',
            'pricing_cta_title'=>'Belum Yakin Paket yang Cocok?',
            'pricing_cta_text'=>'Ceritakan kebutuhan Anda, kami bantu memilih layanan.',
        ];
        foreach($pricing_defaults as $key=>$fallback) if(trim((string)($settings[$key]??''))==='') $settings[$key]=$fallback;
        $page_defaults=config('dwn.'.'page_defaults');
        $settings['pricing_compare_rows']=$this->setting_rows(($settings['pricing_compare_rows']??'')?:$page_defaults['pricing_compare_rows'],4,[]);
        $settings['pricing_why_items']=$this->setting_pairs(($settings['pricing_why_items']??'')?:$page_defaults['pricing_why_items'],[]);
        if($pricing_view==='promo') {
            // Halaman promo memakai kerangka halaman harga dengan judul hero & tab sendiri.
            $page=clone $page;
            $page->title=$settings['pricing_promo_title'];
            $page->body=$settings['pricing_promo_text'];
            $settings['pricing_hero_label']='PROMO AKHIR TAHUN 2026';
            $settings['pricing_hero_title']='Gebyar *Digital*|Nusantara';
        }
        $phone=$settings['phone'];
        [$homeVideos,$videoSection]=$page->slug==='beranda'?$this->home_videos($settings):[[],[]];
        $promoOffers=[];
        if($pricing_view==='promo') {
            $promoOffers=$this->content->promoOffers($settings);
        }
        $faqs=$page->slug==='kontak' ? $this->content->contactFaqs() : [];
        return view('frontend.premium.page', [
            'appearance' => $this->content->appearance(),
            'sectionView' => ['beranda'=>'home','tentang-kami'=>'about','produk'=>'products','keunggulan'=>'benefits','harga'=>'pricing','kontak'=>'contact'][$page->slug] ?? null,
            'faqs'=>$faqs,
            'homeVideos'=>$homeVideos,
            'videoSection'=>$videoSection,
            'pricingView'=>$pricing_view,
            'promoOffers'=>$promoOffers,
            'page'=>$page,
            'aboutPage'=>$about,
            'products'=>$of_type('product'),
            'packages'=>$of_type('package'),
            'promos'=>live_promos($contents,$settings),
            'benefits'=>$by_slug['keunggulan']->features,
            'settings'=>$settings,
            'wa'=>'https://wa.me/'.$phone,
            'phoneLabel'=>$phone==='6285697578958'?'0856 9757 8958':'+'.$phone,
        ]);
    }

    /**
     * Video Demo Produk untuk Beranda: hanya field aman yang dikirim ke view.
     * Kosong bila section dinonaktifkan, migrasi belum dijalankan, atau belum ada video tayang.
     */
    private function home_videos(array $settings): array {
        $section=video_section_settings($settings);
        if($section['home_videos_enabled']!=='1') return [[],$section];
        if(!\Illuminate\Support\Facades\Schema::hasTable('product_videos')) return [[],$section];
        $categories=config('dwn.'.'product_catalog_categories');
        $items=[];
        foreach($this->content->videos((int)$section['home_videos_max_items']) as $video) {
            $meta=product_catalog_meta((object)['id'=>0,'slug'=>$video->product_slug,'title'=>$video->product_title,'subtitle'=>'','body'=>''],$settings);
            $category=isset($categories[$meta['category']])?$meta['category']:'komunitas';
            $items[]=['video'=>$video,'product'=>$meta['name'],'category'=>$category,'category_label'=>$categories[$category]['label']??ucfirst($category)];
        }
        return [$items,$section];
    }

    private function setting_lines(?string $value,array $fallback): array {
        if($value===NULL||trim($value)==='') return array_values($fallback);
        return array_values(array_filter(array_map('trim',preg_split('/\r?\n/',$value))));
    }

    private function setting_pairs(?string $value,array $fallback): array {
        if($value===NULL||trim($value)==='') return $fallback;
        $items=[];
        foreach(preg_split('/\r?\n/',$value) as $line) {
            $parts=array_map('trim',explode('|',$line,2));
            if(count($parts)===2&&$parts[0]!==''&&$parts[1]!=='') $items[]=[$parts[0],$parts[1]];
        }
        return $items;
    }

    private function setting_rows(?string $value,int $columns,array $fallback): array {
        if($value===NULL||trim($value)==='') return $fallback;
        $rows=[];
        foreach(preg_split('/\r?\n/',$value) as $line) {
            $parts=array_map('trim',explode('|',$line));
            if(count($parts)===$columns&&$parts[0]!=='') $rows[]=$parts;
        }
        return $rows;
    }

    public function downloadCompanyProfile()
    {
        $document = company_profile_document($this->content->settings());
        $directory = realpath(storage_path('app/company-profile/documents'));
        $file = realpath(storage_path('app/company-profile/'.$document['path']));
        abort_unless($directory && $file && str_starts_with($file, $directory.DIRECTORY_SEPARATOR) && is_file($file), 404);
        $name = preg_replace('/[\x00-\x1f\/\\\\]+/', ' ', trim($document['name'])) ?: 'Company Profile Digital Warga Nusantara.pdf';
        if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'pdf') {
            $name .= '.pdf';
        }
        return response()->download($file, $name, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function contact(Request $request)
    {
        $contents = $this->content->contents();
        $products = array_values(array_filter($contents, fn ($item) => $item->type === 'product'));
        $promos = live_promos($contents, $this->content->settings(true));
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'organization' => 'required|string|max:150',
            'phone' => ['required', 'string', 'regex:/^[+0-9 ()-]{8,25}$/'],
            'email' => ['nullable', 'string', 'max:150', function ($field, $value, $fail) {
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $fail('Alamat email tidak valid.');
                }
            }],
            'product' => ['required', 'string', Rule::in(product_options($products))],
            'package' => ['required', 'string', Rule::in(package_options($promos))],
            'message' => 'required|string|min:10|max:500',
            'consent' => 'accepted',
            'website' => 'nullable|string|max:0',
        ]);
        if ($validator->fails()) {
            return redirect()->to(page_url('kontak'), 303)
                ->withErrors($validator)->withInput($request->only(['name', 'organization', 'phone', 'email', 'product', 'package', 'message', 'consent']));
        }
        $now = now()->toDateTimeString();
        DB::table('inquiries')->insert($validator->safe()->only([
            'name', 'organization', 'phone', 'email', 'product', 'package', 'message',
        ]) + ['created_at' => $now, 'updated_at' => $now]);

        return redirect()->to(page_url('kontak'), 303)->with('success',
            'Terima kasih! Permintaan konsultasi Anda sudah tersimpan. Tim kami akan menghubungi Anda melalui kontak yang diberikan.');
    }
}
