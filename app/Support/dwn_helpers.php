<?php

/** {{ }} Blade */
/** url()/route(): tanpa garis miring akhir, query RFC3986 seperti Laravel. */
function app_url(string $path='',array $query=[]): string {
    $url=rtrim((string) config('app.url'), '/').($path===''?'':'/'.ltrim($path,'/'));
    return $query?$url.'?'.http_build_query($query,'','&',PHP_QUERY_RFC3986):$url;
}
function page_url(string $slug,array $query=[]): string {
    // Slug basis data tetap dipertahankan agar instalasi lama tidak perlu migrasi data,
    // sedangkan URL publik memakai nama menu baru yang lebih mudah dipahami.
    $public=['tentang-kami'=>'company-profile','harga'=>'paket-promo'];
    return app_url($slug==='beranda'?'':($public[$slug]??$slug),$query);
}
/** Alamat publik konten CMS: halaman di slug-nya, produk di /produk/{slug}, paket di halaman harga. */
function content_public_path($content): string {
    if($content->type==='product') return 'produk/'.$content->slug;
    if($content->type==='promo') return 'paket-promo/promo-terbaru';
    if($content->type==='package') return 'paket-promo';
    if($content->slug==='tentang-kami') return 'company-profile';
    if($content->slug==='harga') return 'paket-promo';
    return $content->slug==='beranda'?'':$content->slug;
}
/** Pilihan "Produk yang Diminati": semua produk, lalu satu opsi gabungan. */
function product_options(array $products): array {
    $titles=array_column($products,'title');
    if(count($titles)>1) $titles[]=count($titles)===2?'Keduanya':'Lebih dari satu produk';
    return $titles;
}
/** Ikon produk di website: RT/RW dan TPU punya ikon sendiri, produk baru memakai ikon umum. */
function product_icon($product): string {
    if(isset(['rt-rw'=>1,'tpu'=>1][$product->slug])) return ['rt-rw'=>'home','tpu'=>'leaf'][$product->slug];
    // Produk baru: tebak dari judul agar ikonnya relevan, misalnya klinik hewan → tapak.
    $title=mb_strtolower((string)($product->title??''));
    foreach(['hewan'=>'paw','vet'=>'paw','warung'=>'store','toko'=>'store','kalkulator'=>'calculator','pajak'=>'file','klinik'=>'support','sekolah'=>'award','koperasi'=>'chart','masjid'=>'home'] as $word=>$icon) if(strpos($title,$word)!==false) return $icon;
    return 'layers';
}
/** Nama pendek untuk tombol: "TPU Digital" → "TPU", "Digital Warung" → "Warung". */
function product_short($product): string { return preg_replace(['/\s+Digital$/i','/^Digital\s+/i'],'',$product->title); }
/** Metadata katalog terpusat; produk CMS baru mendapat kategori yang masuk akal tanpa mengubah view. */
function product_catalog_meta($product,array $settings=[]): array {
    $configured=config('dwn.product_catalog')[$product->slug]??[];
    $title=mb_strtolower((string)$product->title);
    $category='komunitas';
    foreach(['warung'=>'umkm','toko'=>'umkm','usaha'=>'umkm','klinik'=>'kesehatan','hewan'=>'kesehatan','vet'=>'kesehatan','dokter'=>'keuangan','pajak'=>'keuangan','keuangan'=>'keuangan'] as $word=>$value)
        if(strpos($title,$word)!==FALSE) { $category=$value; break; }
    $meta=$configured+[
        'name'=>(string)$product->title,
        'category'=>$category,
        'description'=>(string)($product->subtitle?:$product->body),
        'thumbnail'=>'',
        'order'=>1000+(int)$product->id,
        'active'=>TRUE,
    ];
    $prefix='catalog_'.$product->slug.'_';
    foreach(['name','category','description','order'] as $field)
        if(array_key_exists($prefix.$field,$settings)) $meta[$field]=$field==='order'?(int)$settings[$prefix.$field]:(string)$settings[$prefix.$field];
    if(array_key_exists($prefix.'active',$settings)) $meta['active']=$settings[$prefix.'active']==='1';
    return $meta;
}
/**
 * Slot ilustrasi per konteks. Produk baru dengan gambar unggahan memakai slot RT/RW agar
 * rasio bingkainya sama dengan produk lain (gambarnya tetap gambar unggahan); tanpa gambar: 'products'.
 */
function product_art_slot($product,string $context): string {
    $slots=['home'=>['rt-rw'=>'home-rt','tpu'=>'home-tpu'],'demo'=>['rt-rw'=>'demo-rt','tpu'=>'demo-tpu'],'detail'=>['rt-rw'=>'rt-rw','tpu'=>'tpu']];
    return $slots[$context][$product->slug]??($product->image?$slots[$context]['rt-rw']:'products');
}
/**
 * Aturan ikon "Nilai Utama" (Company Profile): kata kunci judul => [ikon icon(), sprite 3D about-icons-v1 atau NULL].
 * Dipakai bersama oleh halaman publik, chip admin, dan JS chip (lewat data-chip-rules) agar ikonnya selalu sama.
 */
function value_icon_rules(): array {
    return [
        'rules'=>[
            [['mudah','kemudahan','sederhana','akses','praktis'],'laptop','laptop'],
            [['integritas','transparan','jujur','kejujuran','amanah','aman','percaya'],'shield','shield'],
            [['inovasi','inovatif','berkelanjutan','kreatif'],'bulb','sprout'],
            [['visi','fokus','tujuan','target'],'target','target'],
            [['kolaborasi','bersama','mitra','kerja sama','sinergi','gotong'],'handshake',NULL],
            [['peduli','kepedulian','inklusif','empati','ramah'],'heart',NULL],
            [['cepat','responsif','tanggap','gesit'],'bolt',NULL],
            [['kualitas','profesional','unggul','mutu'],'award',NULL],
            [['pelanggan','pelayanan','layanan','melayani'],'support',NULL],
            [['masyarakat','komunitas','warga'],'users',NULL],
            [['digital','teknologi','modern'],'monitor',NULL],
            [['tanggung jawab','akuntabel','disiplin'],'clipboard',NULL],
        ],
        // Cadangan bila judul tidak cocok: ikon pertama yang belum dipakai nilai lain.
        'fallback'=>['star','rocket','globe','award','users','heart','handshake','bolt','target','chart'],
    ];
}
/** Ikon untuk tiap judul nilai: cocokkan kata kunci, setiap nilai mendapat ikon (dan sprite 3D) yang berbeda. */
function value_icons(array $titles): array {
    $cfg=value_icon_rules();
    $used=[];$sprites=[];$out=[];
    foreach(array_values($titles) as $title) {
        $t=mb_strtolower((string)$title);
        $pick=NULL;
        foreach($cfg['rules'] as [$needles,$icon,$sprite]) {
            if(isset($used[$icon])) continue;
            foreach($needles as $needle) if(strpos($t,$needle)!==FALSE) { $pick=[$icon,$sprite]; break 2; }
        }
        if(!$pick) { foreach($cfg['fallback'] as $icon) if(!isset($used[$icon])) { $pick=[$icon,NULL]; break; } }
        if(!$pick) $pick=['star',NULL];
        $used[$pick[0]]=TRUE;
        $sprite=$pick[1]!==NULL&&!isset($sprites[$pick[1]])?$pick[1]:NULL;
        if($sprite) $sprites[$sprite]=TRUE;
        $out[]=['icon'=>$pick[0],'sprite'=>$sprite];
    }
    return $out;
}
/** Ikon fitur produk berdasarkan kata kunci; urutan menentukan prioritas. */
function feature_icon(string $feature): string {
    $f=mb_strtolower($feature);
    foreach(['surat'=>'file','dokumen'=>'file','rekam medis'=>'file','booking'=>'calendar','jadwal'=>'calendar','vaksin'=>'shield','dokter'=>'support','konsultasi'=>'chat','grooming'=>'star','apotek'=>'clipboard','obat'=>'clipboard','pet shop'=>'home','stok'=>'layers','penjualan'=>'chart','keuntungan'=>'chart','harga'=>'clipboard','pelanggan'=>'users','mobile'=>'phone','antrian'=>'clock','warga'=>'users','iuran'=>'layers','keuangan'=>'chart','tagihan'=>'layers','chat'=>'chat','pesan'=>'chat','pengumuman'=>'send','informasi'=>'send','laporan'=>'chart','makam'=>'pin','perawatan'=>'settings','notifikasi'=>'send'] as $word=>$icon)
        if(strpos($f,$word)!==false) return $icon;
    return 'check';
}
/** Label fitur singkat untuk kartu: tanpa keterangan dalam kurung. */
function feature_short(string $feature): string { return trim(preg_replace('/\s*\([^)]*\)/','',$feature)); }
/** Ilustrasi produk; produk baru tanpa gambar mendapat panel bermerek, bukan ilustrasi produk lain. */
function product_art($product,string $context,string $class,string $alt='',bool $whole=TRUE): string {
    $slot=product_art_slot($product,$context);
    // Gambar unggahan di kartu ditampilkan utuh (art-whole); di hero detail boleh mengisi bingkai.
    if($slot!=='products') return art($slot,['image'=>$product->image,'class'=>$class.($whole&&$product->image?' art-whole':''),'alt'=>$alt]);
    // Tanpa gambar unggahan: pakai gambar kartu katalog (config/catalog.php) sebelum jatuh ke ikon placeholder.
    $thumb=(string)(config('dwn.product_catalog')[$product->slug]['thumbnail']??'');
    if($thumb!==''&&is_file(public_path($thumb))) return '<div class="art art-catalog art-custom '.e($class).'" style="--art-ratio:16/10;--image-fit:cover;--image-x:50%;--image-y:50%"><img src="'.e(asset_url($thumb)).'" alt="'.e($alt).'" decoding="async"></div>';
    return '<div class="art product-placeholder '.e($class).'" aria-hidden="true"><span class="product-placeholder-icon">'.icon(product_icon($product)).'</span><b>'.e($product->title).'</b></div>';
}
function content_icon($content): string {
    if($content->type==='product') return 'layers';
    if($content->type==='package') return 'crown';
    if($content->type==='promo') return 'bolt';
    return ['beranda'=>'home','tentang-kami'=>'users','produk'=>'grid','keunggulan'=>'star','demo'=>'play','harga'=>'crown','kontak'=>'handshake'][$content->slug]??'file';
}
/**
 * Promo event (konten bertipe promo). Data tambahannya disimpan di settings dengan awalan promo_{slug}_:
 * active (1/0), start & end (Y-m-d, boleh kosong = tanpa batas), price, price_normal, price_note.
 */
const PROMO_FIELDS=['active','start','end','price','price_normal','price_note','template'];
/** Kategori (folder) template promo: kunci folder => label filter di admin. */
function promo_template_categories(): array {
    return ['event'=>'Belanja & Event','keagamaan'=>'Hari Raya Keagamaan','nasional'=>'Hari Nasional','layanan'=>'Layanan & Umum'];
}
/**
 * Template gambar baku untuk kartu promo: kunci => [nama, file, tema kartu, keterangan, kategori].
 * Gambar disimpan per kategori di assets/promo/templates/<kategori>/<kunci>.jpg.
 * Tema kartu: green | cream | red | navy | purple. Tambah template = taruh gambar di folder kategorinya lalu tambah satu baris.
 */
function promo_templates(): array {
    $list=[
        // Belanja & Event
        'harbolnas'=>['Harbolnas 12.12','green','Laptop, tas belanja & papan 12.12','event'],
        'harbolnas-merah'=>['Harbolnas Merah','red','Desain Harbolnas 12.12 versi merah marun','event'],
        'harbolnas-1111'=>['Harbolnas 11.11','navy','Tas belanja & tulisan 11.11','event'],
        'flash-sale'=>['Flash Sale','red','Petir emas & tulisan Flash Sale','event'],
        'gajian'=>['Promo Gajian','green','Koin emas & tulisan Promo Gajian','event'],
        'akhir-tahun'=>['Akhir Tahun','cream','Kalender 2026, server & laptop','event'],
        'gebyar-hijau'=>['Gebyar Hijau','green','Panggung emas layanan digital, latar hijau','event'],
        'gebyar-merah'=>['Gebyar Merah','red','Panggung emas & konfeti, latar merah','event'],
        'gebyar-emas'=>['Gebyar Emas','cream','Panggung emas layanan digital, latar krem','event'],
        'umum'=>['Diskon Umum','cream','Kotak hadiah & tiket bertuliskan 20% (pakai hanya untuk diskon 20%)','event'],
        // Tanggal kembar & event lain (dibuat 2026-11-27)
        'kembar-0101'=>['Tanggal Kembar 1.1','navy','Kalender 1.1, "Promo Tanggal Kembar"','event'],
        'kembar-0202'=>['Tanggal Kembar 2.2','red','Kalender 2.2, "Promo Tanggal Kembar"','event'],
        'kembar-0303'=>['Tanggal Kembar 3.3','green','Kalender 3.3, "Promo Tanggal Kembar"','event'],
        'kembar-0404'=>['Tanggal Kembar 4.4','purple','Kalender 4.4, "Promo Tanggal Kembar"','event'],
        'kembar-0505'=>['Tanggal Kembar 5.5','cream','Kalender 5.5, "Promo Tanggal Kembar"','event'],
        'kembar-0606'=>['Tanggal Kembar 6.6','navy','Kalender 6.6, "Promo Tanggal Kembar"','event'],
        'kembar-0707'=>['Tanggal Kembar 7.7','red','Kalender 7.7, "Promo Tanggal Kembar"','event'],
        'kembar-0808'=>['Tanggal Kembar 8.8','green','Kalender 8.8, "Promo Tanggal Kembar"','event'],
        'kembar-0909'=>['Tanggal Kembar 9.9','purple','Kalender 9.9, "Promo Tanggal Kembar"','event'],
        'kembar-1010'=>['Tanggal Kembar 10.10','cream','Kalender 10.10, "Promo Tanggal Kembar"','event'],
        'black-friday'=>['Black Friday','navy','Label harga emas, "Promo Black Friday"','event'],
        'cyber-monday'=>['Cyber Monday','purple','Petir emas, "Promo Cyber Monday"','event'],
        'valentine'=>['Valentine','red','Hati emas, "Promo Valentine"','event'],
        'tahun-ajaran-baru'=>['Tahun Ajaran Baru','cream','Buku & pensil, "Promo Tahun Ajaran Baru"','event'],
        'ulang-tahun'=>['Ulang Tahun','cream','Kotak kado, "Promo Ulang Tahun"','event'],
        'lebaran-sale'=>['Promo Lebaran','green','Bulan sabit & bintang, "Promo Spesial Lebaran"','event'],
        // Hari Raya Keagamaan
        'idul-fitri'=>['Idul Fitri','green','Bulan sabit & ketupat, "Selamat Hari Raya Idul Fitri"','keagamaan'],
        'ramadhan-berkah'=>['Ramadhan Berkah','purple','Bulan sabit & lentera, "Ramadhan Penuh Berkah"','keagamaan'],
        'ramadhan'=>['Ramadhan (Logo)','purple','Bulan sabit, lentera & logo, latar ungu','keagamaan'],
        'idul-adha'=>['Idul Adha','green','Masjid & domba kurban, "Selamat Hari Raya Idul Adha"','keagamaan'],
        'tahun-baru-islam'=>['Tahun Baru Islam','green','Bulan sabit & masjid, "Tahun Baru Islam 1 Muharram"','keagamaan'],
        'maulid-nabi'=>['Maulid Nabi','green','Masjid & lentera, "Maulid Nabi Muhammad SAW"','keagamaan'],
        'isra-miraj'=>['Isra Mi\'raj','navy','Bulan sabit & masjid malam, "Isra Mi\'raj"','keagamaan'],
        'natal'=>['Natal','red','Pohon Natal & kado, "Selamat Hari Natal"','keagamaan'],
        'jumat-agung'=>['Jumat Agung & Paskah','purple','Salib bercahaya & bunga lili','keagamaan'],
        'kenaikan-isa'=>['Kenaikan Isa Almasih','navy','Merpati & awan, "Kenaikan Isa Almasih"','keagamaan'],
        'nyepi'=>['Nyepi','navy','Gapura Bali & bulan, "Hari Raya Nyepi"','keagamaan'],
        'waisak'=>['Waisak','purple','Bunga teratai & lentera, "Hari Raya Waisak"','keagamaan'],
        'imlek'=>['Imlek','red','Lampion merah, koin emas & bunga mei hwa','keagamaan'],
        'paskah'=>['Paskah','purple','Telur Paskah, "Selamat Hari Paskah"','keagamaan'],
        'galungan'=>['Galungan','navy','Penjor Bali, "Hari Raya Galungan"','keagamaan'],
        'kuningan'=>['Kuningan','green','Penjor Bali, "Hari Raya Kuningan"','keagamaan'],
        'saraswati'=>['Saraswati','purple','Buku & teratai, "Hari Raya Saraswati"','keagamaan'],
        'cap-go-meh'=>['Cap Go Meh','red','Lampion merah, "Perayaan Cap Go Meh"','keagamaan'],
        'nuzulul-quran'=>['Nuzulul Qur\'an','green','Kitab & bulan sabit, "Nuzulul Qur\'an"','keagamaan'],
        'hari-santri'=>['Hari Santri','green','Kitab & bulan sabit, "Hari Santri Nasional"','keagamaan'],
        'lailatul-qadar'=>['Lailatul Qadar','navy','Bulan sabit & bintang, "Malam Lailatul Qadar"','keagamaan'],
        // Hari Nasional
        'tahun-baru'=>['Tahun Baru','navy','Kembang api, "Selamat Tahun Baru"','nasional'],
        'hut-ri'=>['HUT RI 17 Agustus','red','Bendera & umbul-umbul, "Dirgahayu Republik Indonesia"','nasional'],
        'merdeka'=>['Merdeka','red','Bendera segitiga merah putih & layanan digital','nasional'],
        'hari-kartini'=>['Hari Kartini','cream','Bunga melati, "Hari Kartini"','nasional'],
        'hari-buruh'=>['Hari Buruh','navy','Roda gigi & kunci, "Hari Buruh Internasional"','nasional'],
        'hari-pendidikan'=>['Hari Pendidikan','navy','Buku & toga, "Hari Pendidikan Nasional"','nasional'],
        'kebangkitan-nasional'=>['Kebangkitan Nasional','red','Matahari terbit, "Hari Kebangkitan Nasional"','nasional'],
        'hari-pancasila'=>['Hari Lahir Pancasila','red','Bintang emas, "Hari Lahir Pancasila"','nasional'],
        'sumpah-pemuda'=>['Sumpah Pemuda','red','Obor, "Hari Sumpah Pemuda"','nasional'],
        'hari-pahlawan'=>['Hari Pahlawan','red','Medali bintang, "Hari Pahlawan"','nasional'],
        'hari-ibu'=>['Hari Ibu','cream','Hati & bunga, "Selamat Hari Ibu"','nasional'],
        'hari-guru'=>['Hari Guru','cream','Buku & pensil, "Selamat Hari Guru"','nasional'],
        'hari-batik'=>['Hari Batik','cream','Motif kawung, "Hari Batik Nasional"','nasional'],
        'hari-anak'=>['Hari Anak','navy','Balon warna-warni, "Hari Anak Nasional"','nasional'],
        'hari-kesehatan'=>['Hari Kesehatan','green','Hati & palang, "Hari Kesehatan Nasional"','nasional'],
        'kesaktian-pancasila'=>['Kesaktian Pancasila','red','Perisai bintang, "Hari Kesaktian Pancasila"','nasional'],
        'hari-pers'=>['Hari Pers','navy','Koran, "Hari Pers Nasional"','nasional'],
        'hari-bumi'=>['Hari Bumi','green','Bola dunia & daun, "Selamat Hari Bumi"','nasional'],
        'hari-ayah'=>['Hari Ayah','navy','Kerah & dasi, "Selamat Hari Ayah"','nasional'],
        'hari-umkm'=>['Hari UMKM','green','Toko & tenda, "Hari UMKM Nasional"','nasional'],
        'hari-koperasi'=>['Hari Koperasi','green','Tumpukan koin emas, "Hari Koperasi"','nasional'],
        'hari-pelanggan'=>['Hari Pelanggan','red','Hati emas, "Hari Pelanggan Nasional"','nasional'],
        // Layanan & Umum
        'cloud-biru'=>['Cloud & Server','navy','Server, cloud & paket layanan, latar biru','layanan'],
        'ekosistem'=>['Ekosistem Aplikasi','cream','Peta enam aplikasi Digital Warga Nusantara','layanan'],
        'kota-digital'=>['Kota Digital','cream','Kota, UMKM, klinik & laptop','layanan'],
    ];
    $out=[];
    foreach($list as $key=>[$label,$theme,$desc,$category]) $out[$key]=[$label,'assets/promo/templates/'.$category.'/'.$key.'.jpg',$theme,$desc,$category];
    return $out;
}
/** Label tema kartu untuk admin. */
function promo_theme_label(string $theme): string {
    return ['green'=>'hijau','cream'=>'krem','red'=>'merah','navy'=>'biru navy','purple'=>'ungu'][$theme]??$theme;
}
/**
 * Gambar & tema kartu promo selalu dari template: pilihan admin, atau bila "Otomatis" ditebak dari label/judul promo. Hasil: ['url'=>..., 'theme'=>'green'|'cream', 'template'=>kunci|''].
 */
function promo_art($promo,array $info): array {
    $templates=promo_templates();
    $key=$info['template']??'';
    if($key===''||!isset($templates[$key])) {
        $text=strtolower($promo->subtitle.' '.$promo->title);
        // Tebakan dari label/judul: aturan pertama yang cocok dipakai.
        $guess=['kesaktian'=>'kesaktian-pancasila','cap go meh'=>'cap-go-meh','paskah'=>'paskah','galungan'=>'galungan','kuningan'=>'kuningan','saraswati'=>'saraswati','nuzulul'=>'nuzulul-quran','santri'=>'hari-santri','lailatul'=>'lailatul-qadar',
            'hari guru'=>'hari-guru','batik'=>'hari-batik','hari anak'=>'hari-anak','hari kesehatan'=>'hari-kesehatan','hari pers|pers nasional'=>'hari-pers','hari bumi|earth day'=>'hari-bumi','hari ayah'=>'hari-ayah','hari umkm'=>'hari-umkm','hari koperasi'=>'hari-koperasi','hari pelanggan'=>'hari-pelanggan',
            'black friday'=>'black-friday','cyber monday'=>'cyber-monday','valentine'=>'valentine','ajaran baru|back to school'=>'tahun-ajaran-baru','ulang tahun|anniversary'=>'ulang-tahun',
            '(?<![\d.])10\.10(?![\d.])'=>'kembar-1010','(?<![\d.])1\.1(?![\d.])'=>'kembar-0101','(?<![\d.])2\.2(?![\d.])'=>'kembar-0202','(?<![\d.])3\.3(?![\d.])'=>'kembar-0303','(?<![\d.])4\.4(?![\d.])'=>'kembar-0404','(?<![\d.])5\.5(?![\d.])'=>'kembar-0505','(?<![\d.])6\.6(?![\d.])'=>'kembar-0606','(?<![\d.])7\.7(?![\d.])'=>'kembar-0707','(?<![\d.])8\.8(?![\d.])'=>'kembar-0808','(?<![\d.])9\.9(?![\d.])'=>'kembar-0909',
            '11\.11'=>'harbolnas-1111','harbolnas|12\.12|belanja'=>'harbolnas','flash sale'=>'flash-sale','gajian'=>'gajian',
            'idul adha|kurban|qurban'=>'idul-adha','idul fitri|lebaran|syawal'=>'idul-fitri','ramadhan|ramadan|puasa'=>'ramadhan-berkah',
            'muharram|tahun baru islam|hijriah'=>'tahun-baru-islam','maulid'=>'maulid-nabi','isra|mi\'raj|miraj'=>'isra-miraj',
            'natal|christmas'=>'natal','paskah|jumat agung'=>'jumat-agung','kenaikan'=>'kenaikan-isa','nyepi'=>'nyepi','waisak|vesak'=>'waisak','imlek|cap go meh'=>'imlek',
            'kartini'=>'hari-kartini','buruh|may day'=>'hari-buruh','pendidikan'=>'hari-pendidikan','kebangkitan'=>'kebangkitan-nasional','pancasila'=>'hari-pancasila',
            'sumpah pemuda'=>'sumpah-pemuda','pahlawan'=>'hari-pahlawan','hari ibu'=>'hari-ibu','hut ri|17 agustus|dirgahayu'=>'hut-ri','merdeka|kemerdekaan'=>'merdeka',
            'akhir tahun|managed'=>'akhir-tahun','tahun baru'=>'tahun-baru'];
        $key='gebyar-hijau';
        foreach($guess as $pattern=>$candidate) if(preg_match('/'.$pattern.'/',$text)) { $key=$candidate; break; }
    }
    [, $file, $theme]=$templates[$key];
    return ['url'=>asset_url($file).'?v='.(is_file(public_path($file))?filemtime(public_path($file)):'1'),'theme'=>$theme,'template'=>$key];
}
function promo_info($promo,array $settings): array {
    $info=[];
    foreach(PROMO_FIELDS as $field) $info[$field]=trim((string)($settings['promo_'.$promo->slug.'_'.$field]??''));
    $info['active']=$info['active']!=='0';
    $today=date('Y-m-d');
    if(!$info['active']) [$state,$label]=['off','Nonaktif'];
    elseif($info['start']!==''&&$today<$info['start']) [$state,$label]=['scheduled','Terjadwal'];
    elseif($info['end']!==''&&$today>$info['end']) [$state,$label]=['ended','Berakhir'];
    else [$state,$label]=['live','Tayang'];
    $info['state']=$state; $info['state_label']=$label;
    // Diskon dihitung bila kedua harga memuat angka (boleh berawalan "Mulai Rp") dan harga promo memang lebih murah.
    $info['discount']=promo_discount($info['price_normal'],$info['price']);
    return $info;
}
/** Persen potongan dari harga normal ke harga promo; 0 bila salah satu bukan angka atau promo tidak lebih murah. */
function promo_discount(string $normal,string $price): int {
    if(!preg_match('/\d/',$normal)||!preg_match('/\d/',$price)) return 0;
    $n=(int)preg_replace('/\D/','',$normal); $p=(int)preg_replace('/\D/','',$price);
    return $n>0&&$p<$n?(int)round((1-$p/$n)*100):0;
}
/** Promo yang sedang tayang hari ini, urut sesuai daftar admin. */
function live_promos(array $contents,array $settings): array {
    return array_values(array_filter($contents,static function($item) use($settings){ return $item->type==='promo'&&promo_info($item,$settings)['state']==='live'; }));
}
/** Pilihan "Paket Layanan" di formulir kontak: promo yang sedang tayang ikut dapat dipilih. */
function package_options(array $live_promos): array {
    return array_values(array_unique(array_merge(['Belum menentukan'],array_column($live_promos,'title'),['CSR / Kontribusi Sukarela','Managed Service','Full Service'])));
}
/** "299.000" → "Rp 299.000"; teks seperti "Gratis" tampil apa adanya. */
function price_label(string $value): string { return preg_match('/^\d/',$value)?'Rp '.$value:$value; }
function id_date(string $date): string {
    $months=['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $time=strtotime($date);
    return $time?date('j',$time).' '.$months[(int)date('n',$time)].' '.date('Y',$time):$date;
}
function promo_period(array $info): string {
    if($info['start']!==''&&$info['end']!=='') return id_date($info['start']).' – '.id_date($info['end']);
    if($info['end']!=='') return 'Berlaku hingga '.id_date($info['end']);
    if($info['start']!=='') return 'Mulai '.id_date($info['start']);
    return 'Tanpa batas waktu';
}
function asset_url(string $path): string { return app_url($path); }
function versioned_asset(string $path): string { return e(asset_url($path)).'?v='.(is_file(public_path($path))?filemtime(public_path($path)):'1'); }
/** Dokumen Company Profile aktif. Path selalu dibatasi ke storage/documents. */
function company_profile_document(array $settings=[]): array {
    $fallback='documents/company-profile-digital-warga-nusantara.pdf';
    $path=(string)($settings['company_profile_pdf']??$fallback);
    if(!preg_match('~^documents/[a-z0-9-]+\.pdf$~',$path)) $path=$fallback;
    $file=storage_path('app/company-profile/'.$path);
    return [
        'path'=>$path,
        'name'=>(string)($settings['company_profile_pdf_name']??'Company Profile Digital Warga Nusantara.pdf'),
        'updated_at'=>(string)($settings['company_profile_pdf_updated_at']??''),
        'exists'=>is_file($file),
        'size'=>is_file($file)?(int)filesize($file):0,
        'url'=>app_url('company-profile/download'),
    ];
}
/** Str::limit */
function str_limit(string $value,int $limit): string {
    if(mb_strwidth($value,'UTF-8')<=$limit) return $value;
    return rtrim(mb_strimwidth($value,0,$limit,'','UTF-8')).'...';
}
function form_errors(): array {
    return session('errors')?->getBag('default')->getMessages() ?? [];
}
function form_error_list(): array { $errors=form_errors(); return $errors?array_merge(...array_values($errors)):[]; }
function field_error(string $field): ?string { return form_errors()[$field][0]??NULL; }
/** Carbon::diffForHumans dengan locale id */
function human_diff(string $datetime): string {
    $seconds=max(1,time()-strtotime($datetime));
    foreach([31536000=>'tahun',2592000=>'bulan',604800=>'minggu',86400=>'hari',3600=>'jam',60=>'menit',1=>'detik'] as $size=>$unit)
        if($seconds>=$size) return floor($seconds/$size).' '.$unit.' yang lalu';
    return '';
}
/** Nomor WA petugas dari Admin → Pengaturan (field phone), format 62xxx; NULL bila kosong/tidak valid. */
function officer_wa_phone(array $settings): ?string {
    $phone=preg_replace('/\D+/','',(string)($settings['phone']??''));
    if(strpos($phone,'0')===0) $phone='62'.substr($phone,1);
    return strlen($phone)>=10?$phone:NULL;
}
/** Nama yang diketik huruf kecil semua ditampilkan berkapital di awal kata; selain itu apa adanya. */
function person_name(string $name): string {
    return mb_strtolower($name)===$name?mb_convert_case($name,MB_CASE_TITLE):$name;
}
/** Pesan WA konfirmasi pembayaran ke petugas (teks baku dari pemilik). */
function officer_wa_message(array $settings,$invoice,array $snapshot): string {
    return implode("\n",[
        'Halo, Tim '.trim((string)($settings['brand']??'Digital Warga Nusantara')).'! 👋','',
        'Saya ingin konfirmasi pembayaran untuk pesanan berikut:','',
        '🧾 *Invoice:* '.$invoice->invoice_no,
        '📦 *Layanan:* '.($snapshot['product']['name']??'-'),
        '👤 *Nama:* '.person_name((string)$invoice->customer_name),
        '💰 *Total:* Rp'.number_format((float)$invoice->total,0,',','.'),'',
        '📎 Bukti transfer saya lampirkan.','',
        'Mohon dibantu verifikasi pembayarannya. Terima kasih! 🙏',
    ]);
}
/** Tautan wa.me ke petugas dengan pesan konfirmasi; NULL bila nomor petugas belum diisi. */
function officer_wa_link(array $settings,$invoice,array $snapshot): ?string {
    $phone=officer_wa_phone($settings);
    return $phone?'https://wa.me/'.$phone.'?text='.rawurlencode(officer_wa_message($settings,$invoice,$snapshot)):NULL;
}
/** <x-icon> */
function icon(string $name='leaf',string $class=''): string {
    static $paths=[
        'download'=>'<path d="M12 3v12m-5-5 5 5 5-5M4 19h16"/>',
        'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 3"/>',
        'send'=>'<path d="m3 10 18-7-7 18-3-8-8-3Z M11 13 21 3"/>',
        'home'=>'<path d="m3 10 9-7 9 7v10H3z"/><path d="M9 20v-7h6v7M8 7V4H5v5"/>',
        'phone'=>'<rect x="6" y="2" width="12" height="20" rx="3"/><path d="M10 5h4M11 18h2"/>',
        'shield'=>'<path d="m12 2 8 4v6c0 5-8 10-8 10S4 17 4 12V6z"/><path d="m8 12 3 3 5-6"/>',
        'users'=>'<circle cx="9" cy="8" r="3"/><path d="M2 21v-3a7 7 0 0 1 14 0v3M16 5a3 3 0 0 1 0 6M18 14a5 5 0 0 1 4 5v2"/>',
        'chart'=>'<path d="M3 3v18h18M7 16v-4M12 16V8M17 16V5"/>',
        'chat'=>'<path d="M21 11a9 9 0 0 1-9 9H3l2-4a9 9 0 1 1 16-5Z"/><path d="M8 9h8M8 13h5"/>',
        'settings'=>'<path d="m9 3 1-1h4l1 3 3 1 3 1v4l-2 2 1 3-2 3-3-1-3 3-3-1-1-3-3-1v-4l2-2 1-3z"/><circle cx="12" cy="12" r="3"/>',
        'support'=>'<path d="M4 14V9a8 8 0 0 1 16 0v8a4 4 0 0 1-4 4h-3"/><rect x="2" y="10" width="5" height="8" rx="2"/><rect x="17" y="10" width="5" height="8" rx="2"/>',
        'arrow'=>'<path d="M4 12h16m-6-6 6 6-6 6"/>',
        'check'=>'<path d="m5 12 4 4L19 6"/>',
        'mail'=>'<rect x="2" y="4" width="20" height="16" rx="3"/><path d="m3 6 9 7 9-7"/>',
        'pin'=>'<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'grid'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'search'=>'<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'file'=>'<path d="M5 2h9l5 5v15H5zM14 2v6h5M8 12h8M8 16h8"/>',
        'image'=>'<rect x="2" y="3" width="20" height="18" rx="2"/><circle cx="8" cy="8" r="2"/><path d="m3 19 6-6 4 4 4-7 5 9"/>',
        'play'=>'<circle cx="12" cy="12" r="10"/><path d="m10 8 6 4-6 4Z"/>',
        'refresh'=>'<path d="M20 11a8 8 0 0 0-14.500-4.500L4 8M4 4v4h4M4 13a8 8 0 0 0 14.500 4.500L20 16M20 20v-4h-4"/>',
        'paw'=>'<circle cx="5.500" cy="10" r="2"/><circle cx="9" cy="5.500" r="2"/><circle cx="15" cy="5.500" r="2"/><circle cx="18.500" cy="10" r="2"/><path d="M12 11c-3 0-6 4-6 7 0 2 2 3 3.500 2.500S11 20 12 20s1.500.500 2.500.500S18 20 18 18c0-3-3-7-6-7Z"/>',
        'pencil'=>'<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.500 6.500 4 4"/>',
        'eye'=>'<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'handshake'=>'<path d="m8 12 3 3a2 2 0 0 0 3-3l-2-2"/><path d="m3 11 4-4 4 1 2-1 5 4-5 6-2-2"/><path d="m2 10 5 7m15-7-5 7"/>',
        'bulb'=>'<path d="M9 18h6M10 22h4M8 14a7 7 0 1 1 8 0c-.8.6-1 1.1-1 2H9c0-.9-.2-1.4-1-2Z"/><path d="M12 3v2m6 1-1.4 1.4M6 6 7.4 7.4"/>',
        'target'=>'<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
        'star'=>'<path d="m12 3 2.8 5.8 6.2.9-4.5 4.4 1.1 6.3L12 17.4l-5.6 3 1.1-6.3L3 9.7l6.2-.9z"/>',
        'chevron'=>'<path d="m6 9 6 6 6-6"/>',
        'heart'=>'<path d="M12 21s-8.5-5.2-8.5-11.2A4.8 4.8 0 0 1 12 7a4.8 4.8 0 0 1 8.5 2.8C20.500 15.800 12 21 12 21Z"/>',
        'cloud'=>'<path d="M7 18a4.500 4.500 0 0 1-.6-9A6 6 0 0 1 18 10a4 4 0 0 1-.5 8Z"/><path d="M9 14h6"/>',
        'crown'=>'<path d="m3 8 4.500 4L12 5l4.500 7L21 8l-2 11H5Z"/>',
        'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'layers'=>'<path d="m12 3 9 5-9 5-9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/>',
        'x'=>'<path d="M6 6l12 12M18 6 6 18"/>',
        'logout'=>'<path d="M9 4H3v16h6M9 12h12m-4-4 4 4-4 4"/>',
        'laptop'=>'<rect x="4" y="4" width="16" height="11" rx="2"/><path d="M2 19h20l-2-4H4z"/>',
        'calculator'=>'<rect x="4" y="2" width="16" height="20" rx="3"/><path d="M8 6h8v4H8zM8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01M16 18h.01"/>',
        'percent'=>'<path d="M19 5 5 19"/><circle cx="6.500" cy="6.500" r="2.500"/><circle cx="17.500" cy="17.500" r="2.500"/>',
        'pointer'=>'<path d="M9 11V5a1.500 1.500 0 0 1 3 0v5m0-1a1.500 1.500 0 0 1 3 0v1m0 0a1.500 1.500 0 0 1 3 0v4c0 4-2.500 7-6 7s-5-1.500-7-5l-1.500-3a1.500 1.500 0 0 1 2.500-1.500L9 14"/><path d="M5 4 3.500 2.500M9 1.500V0M13 4l1.500-1.500"/>',
        'monitor'=>'<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4M6 8h8M6 12h5"/>',
        'bolt'=>'<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
        'sliders'=>'<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
        'rocket'=>'<path d="M5 15c-1.500 1.500-2 5-2 5s3.500-.5 5-2"/><path d="M9 15 6 12l2.500-4.500C11 3 16 2 21 3c1 5 0 10-4.500 12.500L12 18z"/><circle cx="15" cy="9" r="2"/>',
        'server'=>'<rect x="3" y="3" width="18" height="7" rx="2"/><rect x="3" y="14" width="18" height="7" rx="2"/><path d="M7 6.500h.01M7 17.500h.01M11 6.500h6M11 17.500h6"/>',
        'clipboard'=>'<rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 4V2.500h6V4M8.500 10l1.500 1.500 3-3M8.500 16l1.500 1.500 3-3"/>',
        'award'=>'<circle cx="12" cy="9" r="6"/><path d="m8.500 14-1.500 8 5-3 5 3-1.500-8"/><path d="m12 6 .900 1.900 2.100.300-1.500 1.400.400 2.100-1.900-1-1.900 1 .400-2.100-1.500-1.400 2.100-.300z"/>',
        'code'=>'<path d="m8 7-5 5 5 5M16 7l5 5-5 5M14 4l-4 16"/>',
        'store'=>'<path d="M3 9 5 4h14l2 5"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M5 12v9h14v-9M10 21v-5h4v5"/>',
        'globe'=>'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.500 3 14.500 0 18M12 3c-3 3.500-3 14.500 0 18"/>',
        'video'=>'<rect x="2" y="5" width="14" height="14" rx="2"/><path d="m16 10 6-3v10l-6-3z"/>',
        'upload'=>'<path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/>',
        'trash'=>'<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>',
        'link'=>'<path d="M10 14a4 4 0 0 0 5.700 0l3-3a4 4 0 0 0-5.700-5.700l-1 1M14 10a4 4 0 0 0-5.700 0l-3 3a4 4 0 0 0 5.700 5.700l1-1"/>',
        'up'=>'<path d="m6 15 6-6 6 6"/>',
        'down'=>'<path d="m6 9 6 6 6-6"/>',
        'pause'=>'<circle cx="12" cy="12" r="10"/><path d="M10 8v8M14 8v8"/>',
        'tablet'=>'<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M11 18h2"/>',
        'help'=>'<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.3-1 .9-1 1.6v.6M12 17h.01"/>',
        'wallet'=>'<path d="M4 7h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a1 1 0 0 1-1-1V7Zm0 0V6a2 2 0 0 1 2-2h10v3"/><path d="M16 13.5h4"/>',
    ];
    $body=$paths[$name]??'<path d="M20 3C5 2 1 10 6 17S23 18 20 3ZM4 21 17 8"/>';
    return '<svg class="icon'.($class!==''?' '.e($class):'').'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$body.'</svg>';
}
/** <x-art> */
function art(string $name='home',array $options=[]): string {
    $class=$options['class']??''; $alt=$options['alt']??''; $eager=$options['eager']??false;
    $presets=config('dwn.art');
    $visual=app(\App\Services\PublicContent::class)->appearance()['art'][$name]??[];
    $source=$visual['source']??$name;
    $image=($options['image']??null)?:($visual['image']??null);
    [$file,$sw,$sh,$x,$y,$w,$h]=$presets[$source]??$presets['home'];
    $style='--art-ratio:'.$w.'/'.$h.';--art-width:'.($sw/$w*100).'%;--art-left:'.(-$x/$w*100).'%;--art-top:'.(-$y/$sh*100).'%;--image-fit:'.($visual['fit']??'cover').';--image-x:'.($visual['x']??50).'%;--image-y:'.($visual['y']??50).'%;';
    $classes=trim('art art-'.$name.($image?' art-custom':'').($class!==''?' '.$class:''));
    $webp=!$image&&is_file(public_path('assets/mockups/'.$file.'.webp'));
    return '<div class="'.e($classes).'" style="'.e($style).'"'.($alt===''?' aria-hidden="true"':'').'>'
        .'<img src="'.e($image?asset_url('storage/'.$image):asset_url('assets/mockups/'.$file.'.png')).'"'.($webp?' srcset="'.e(asset_url('assets/mockups/'.$file.'.webp')).'"':'')
        .' width="'.($image?$w:$sw).'" height="'.($image?$h:$sh).'" alt="'.e($alt).'" loading="'.($eager?'eager':'lazy').'"'.($eager?' fetchpriority="high"':'').' decoding="async"></div>';
}
/** URL gambar slot "hanya gambar" (Admin > Tampilan): gambar unggahan bila dipilih, selain itu file bawaannya. */
function art_url(string $slot,string $default=''): string {
    $image=app(\App\Services\PublicContent::class)->appearance()['art'][$slot]['image']??NULL;
    if($image) return asset_url('storage/'.$image);
    $file=$default!==''?$default:(config('dwn.slot_files')[$slot]??'');
    if($file===''||!is_file(public_path($file))) return '';
    return asset_url($file).'?v='.filemtime(public_path($file)); // belum di-escape; pemanggil memakai e()
}
function brand_symbol(): string {
    $logo=app(\App\Services\PublicContent::class)->appearance()['logo']??null;
    $source=$logo?asset_url('storage/'.$logo):asset_url('assets/logo-mark-latest.png');
    return '<img class="brand-symbol" src="'.e($source).'" alt="Logo Digital Warga Nusantara" width="72" height="72" decoding="async" style="object-fit:contain">';
}
/** <x-brand> */
function brand(array $settings=[]): string {
    $name=$settings['brand']??'Digital Warga Nusantara';
    $nameHtml=mb_strtolower(trim($name))==='digital warga nusantara'?'Digital Warga<br><em>Nusantara</em>':e($name);
    return '<a class="brand" href="'.e(app_url()).'">'.brand_symbol().'<span><strong>'.$nameHtml.'</strong><small>'.e($settings['tagline']??'Teknologi untuk Masyarakat yang Lebih Baik').'</small></span></a>';
}

/** Durasi video "0:45" hanya bila terbaca dari metadata asli; selain itu kosong. */
function video_duration_label($seconds): string {
    $seconds=(int)$seconds;
    return $seconds>0?intdiv($seconds,60).':'.str_pad((string)($seconds%60),2,'0',STR_PAD_LEFT):'';
}
/** URL tombol "Coba Aplikasi": override video atau URL demo produk, hanya https. */
function video_demo_url($video): string {
    $url=trim((string)($video->demo_url??''))?:trim((string)($video->product_url??''));
    return stripos($url,'https://')===0&&filter_var($url,FILTER_VALIDATE_URL)?$url:'';
}
/** Atribut data-* pemutar modal (assets/video-demo.js) — dipakai Beranda dan pratinjau admin. */
function video_player_attrs($video,string $product_name): string {
    $attrs=['data-video-open'=>'','data-title'=>$video->title,'data-product'=>$product_name,'data-demo'=>video_demo_url($video)];
    if(!empty($video->poster_path)) $attrs['data-poster']=asset_url('storage/'.$video->poster_path);
    if($video->video_source==='youtube'&&preg_match('/^[A-Za-z0-9_-]{11}$/',(string)$video->youtube_video_id)) $attrs['data-youtube']=$video->youtube_video_id;
    elseif($video->video_source==='upload_mp4'&&preg_match('~^videos/[a-f0-9]{40}\.mp4$~',(string)$video->video_path)) $attrs['data-src']=asset_url('storage/'.$video->video_path);
    $html='';
    foreach($attrs as $key=>$value) $html.=' '.$key.($value===''&&$key==='data-video-open'?'':'="'.e($value).'"');
    return $html;
}
/** Pengaturan section Video Demo Beranda: nilai settings, atau bawaan config/video_demo.php. */
function video_section_settings(array $settings): array {
    $out=[];
    foreach((array)config('dwn.video_demo_section') as $key=>$default) { $value=$settings[$key]??NULL; $out[$key]=$value===NULL||$value===''?$default:(string)$value; }
    return $out;
}