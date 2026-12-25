<?php
/* Panel "Teks Halaman" di editor halaman. Field dari config/page_texts.php, nilai dari settings.
   Dipakai di edit.php; $sections = config page_texts[slug].
   Mode tab ($tabbed): kepala bernomor "03 / GRUP", ikon di label, dan chip untuk daftar 'chips'. */
$tabbed=!empty($tabbed);
$group=$group??'Teks Halaman';
$extraIcons=[
    'diamond'=>'<path d="M6 3h12l3 6-9 12L3 9z"/><path d="M3 9h18M9 3l3 6 3-6M12 21 9 9M12 21l3-12"/>',
    'leaf'=>'<path d="M5 19c0-9 6-14 15-14 0 9-5 15-14 15"/><path d="M5 19 13 11"/>',
];
$ico=static function(string $name) use($extraIcons): string {
    if(isset($extraIcons[$name])) return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$extraIcons[$name].'</svg>';
    return icon($name);
};
$textField=static function(array $f) use($settings,$tabbed,$ico): string {
    $key=$f['key']; $value=old($key,$settings[$key]??'');
    $labelText=$tabbed
        ?'<span class="ct3-label"><span class="ct3-label-icon">'.$ico($f['icon']??(isset($f['list'])?'clipboard':'pencil')).'</span>'.e($f['label']).'</span>'
        :e($f['label']);
    if(isset($f['list'])) {
        [$cols,$item,$rows,$hint]=$f['list']; $ph=$f['list'][5]??'';
        $control='<label class="settings-field-wide">'.$labelText.'<textarea name="'.e($key).'" data-list-editor="'.e($cols).'"'.($ph!==''?' data-list-placeholders="'.e($ph).'"':'').' data-list-item="'.e($item).'" rows="'.(int)$rows.'" placeholder="'.e(str_replace('|',' | ',$cols)).'"'.(field_error($key)?' aria-invalid="true"':'').'>'.e($value).'</textarea><small>'.$hint.'</small></label>';
        if(!$tabbed||empty($f['chips'])) return $control;
        // Chip ringkas (judul tiap baris); editor lengkap dibuka lewat "Ubah".
        // Ikon dipilih dari judul (sama dengan halaman publik); tiap nilai baru otomatis mendapat ikon berbeda.
        $titles=array_values(array_filter(array_map(static function($line){ return trim(explode('|',$line,2)[0]); },preg_split('/\r?\n/',(string)$value)),'strlen'));
        $chips='';
        foreach(value_icons($titles) as $n=>$vi) $chips.='<li>'.icon($vi['icon']).'<span>'.e($titles[$n]).'</span></li>';
        $rules=value_icon_rules();
        $svgs=[];
        foreach(array_merge(array_column($rules['rules'],1),$rules['fallback'],['star']) as $name) $svgs[$name]=icon($name);
        $chipData=json_encode(['rules'=>array_map(static function($r){ return [$r[0],$r[1]]; },$rules['rules']),'fallback'=>$rules['fallback'],'svgs'=>$svgs,'empty'=>'Belum ada '.$item],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        return '<div class="settings-field-wide ct3-chips-field">'
            .'<div class="ct3-chips-head">'.$labelText.'</div>'
            .'<ul class="ct3-chips" data-chips-for="'.e($key).'" data-chip-rules="'.e($chipData).'">'.($chips?:'<li class="ct3-chip-empty">Belum ada '.e($item).'</li>').'</ul>'
            .'<details class="ct3-chips-edit"'.(field_error($key)?' open':'').'><summary>'.icon('pencil').' Ubah '.e(strtolower($f['label'])).'</summary>'.$control.'</details>'
            .'</div>';
    }
    preg_match('/max:(\d+)/',$f['rule'],$m);
    $attrs=' name="'.e($key).'"'.($m?' maxlength="'.(int)$m[1].'"':'').(isset($f['ph'])?' placeholder="'.e($f['ph']).'"':'').(field_error($key)?' aria-invalid="true"':'');
    if($tabbed) {
        $control=!empty($f['rows'])
            ?'<span class="ct3-input"><textarea'.$attrs.' rows="'.(int)$f['rows'].'">'.e($value).'</textarea>'.icon('pencil').'</span>'
            :'<span class="ct3-input"><input'.$attrs.' type="text" value="'.e($value).'">'.icon('pencil').'</span>';
        return '<label'.(!empty($f['wide'])?' class="settings-field-wide"':'').'>'.$labelText.$control.'</label>';
    }
    $control=!empty($f['rows'])
        ?'<span class="field-icon field-icon-top">'.icon($f['icon']??'sliders').'<textarea'.$attrs.' rows="'.(int)$f['rows'].'">'.e($value).'</textarea></span>'
        :'<span class="field-icon">'.icon($f['icon']??'pencil').'<input'.$attrs.' type="text" value="'.e($value).'"></span>';
    return '<label'.(!empty($f['wide'])?' class="settings-field-wide"':'').'>'.$labelText.$control.'</label>';
};
?>
<?php foreach($sections as $index=>[$title,$desc,$cols,$fields]): ?>
<section class="panel settings-section page-texts<?=$tabbed?' ct3-section':''?>">
    <?php if($tabbed): ?>
    <header class="ct3-section-head">
        <span class="ct3-kicker"><?=sprintf('%02d',$index+2)?> / <?=e($group)?></span>
        <h2><?=$title?></h2>
        <p><?=$desc?></p>
    </header>
    <?php else: ?>
    <div class="settings-section-heading"><span><?=sprintf('%02d',$index+1)?></span><div><h2><?=$title?></h2><p><?=$desc?></p></div></div>
    <?php endif; ?>
    <div class="settings-fields<?=$cols===2?' settings-fields-2':''?>">
        <?php foreach($fields as $f) echo $textField($f); ?>
    </div>
</section>
<?php endforeach; ?>
