<?php
/* Admin > FAQ Website. Komponen bersama admin + gaya vd3 (Video Demo) agar konsisten. */
$vdArt=static function(string $name): string { return versioned_asset('assets/video-demo/'.$name.'.png'); };
$last=count($faqs)-1;
// Modal dibuka ulang dengan isian lama bila validasi server gagal.
$reopen=(string)old('_faq_id','');
$form=[
    'id'=>$reopen!==''&&$reopen!=='new'?$reopen:'',
    'question'=>(string)old('question',''),
    'answer'=>(string)old('answer',''),
    'icon'=>(string)old('icon','help-circle'),
    'status'=>(string)old('status','published'),
    'sort_order'=>(string)old('sort_order',(string)$next_order),
];
foreach(\App\Http\Controllers\FaqController::PAGES as [$flag]) $form[$flag]=$reopen!==''?(string)old($flag,'0'):'1';
$err=static function(string $field): string { $m=field_error($field); return $m!==NULL?'<small class="field-error">'.e($m).'</small>':''; };
?>
<div class="vd3 faq3" data-faq-admin<?=$reopen!==''?' data-faq-reopen':''?> data-next-order="<?=(int)$next_order?>">
<section class="content-hero vd3-hero faq3-hero">
    <div class="content-hero-text">
        <div>
            <span class="content-hero-eyebrow">Konten Website · Global</span>
            <h1>FAQ Website</h1>
            <p>Kelola pertanyaan dan jawaban yang ditampilkan di halaman Kontak.</p>
        </div>
    </div>
    <div class="faq3-hero-art" aria-hidden="true">
        <img src="<?=versioned_asset('assets/dash3d/cp-tab-chat.png')?>" alt="">
    </div>
</section>

<section class="vd3-stats" aria-label="Ringkasan FAQ">
    <?php foreach([['stat-total','total','Total FAQ'],['stat-live','published','Tayang'],['stat-draft','draft','Draft'],['stat-off','inactive','Nonaktif']] as [$img,$key,$label]): ?>
    <div class="vd3-stat faq3-stat faq3-stat-<?=$key?>"><img src="<?=$vdArt($img)?>" width="64" height="60" alt="" aria-hidden="true"><div><strong><?=(int)$counts[$key]?></strong><small><?=e($label)?></small></div></div>
    <?php endforeach; ?>
</section>

<section class="panel vd3-list" aria-labelledby="faq3-list-title">
    <div class="panel-heading faq3-list-head">
        <span class="panel-icon plain vd3-list-icon"><?=icon('help')?></span>
        <div><h2 id="faq3-list-title">Daftar FAQ <span class="badge"><?=count($faqs)?></span></h2><p>Urutan di tabel mengikuti urutan tampil di website.</p></div>
        <span class="faq3-list-actions">
            <a class="btn-outline-green faq3-preview" href="<?=e(page_url('kontak').'#faq-heading')?>" target="_blank" rel="noopener"><?=icon('eye')?> Pratinjau</a>
            <button type="button" class="btn vd3-add" data-faq-new><span aria-hidden="true">+</span> Tambah FAQ</button>
        </span>
    </div>
    <?php if($faqs): ?>
    <div class="vd3-tools">
        <label class="vd3-search"><span>Cari pertanyaan</span><span class="field-icon"><?=icon('search')?><input type="search" placeholder="Cari pertanyaan..." data-faq-search autocomplete="off"></span></label>
        <label class="vd3-filter"><span>Filter status</span><span class="field-icon"><?=icon('sliders')?><select data-faq-filter><option value="">Semua status</option><?php foreach(\App\Http\Controllers\FaqController::STATUSES as $key=>$label): ?><option value="<?=e($key)?>"><?=e($label)?></option><?php endforeach; ?></select></span></label>
    </div>
    <div class="table-scroll"><table class="content-table vd3-table faq3-table">
        <thead><tr><th>Urutan</th><th>Pertanyaan</th><?php foreach(\App\Http\Controllers\FaqController::PAGES as [,$page_label]): ?><th><?=e(str_replace('Halaman ','',$page_label))?></th><?php endforeach; ?><th>Status</th><th class="col-actions">Aksi</th></tr></thead>
        <tbody>
        <?php foreach($faqs as $index=>$faq):
            $payload=['id'=>(string)$faq->id,'question'=>$faq->question,'answer'=>$faq->answer,'icon'=>$faq->icon,'status'=>$faq->status,'sort_order'=>(string)$faq->sort_order];
            foreach(\App\Http\Controllers\FaqController::PAGES as [$flag]) $payload[$flag]=(string)(int)$faq->$flag;
            $state=['published'=>'live','draft'=>'draft','inactive'=>'inactive'][$faq->status]??'draft'; ?>
        <tr data-faq-row data-state="<?=e($faq->status)?>" data-search="<?=e(mb_strtolower($faq->question))?>">
            <td data-label="Urutan"><div class="vd3-order"><b><?=(int)$faq->sort_order?></b>
                <?php foreach(['up'=>[$index===0,'Naikkan'],'down'=>[$index===$last,'Turunkan']] as $dir=>[$disabled,$verb]): ?>
                <form action="<?=e(app_url('admin/faq/'.$faq->id.'/urutan'))?>" method="post"><?=csrf_field()?><?=method_field('PATCH')?><input type="hidden" name="direction" value="<?=$dir?>"><button type="submit" class="row-action" aria-label="<?=$verb?> urutan FAQ <?=$index+1?>" title="<?=$verb?>"<?=$disabled?' disabled':''?>><?=icon($dir)?></button></form>
                <?php endforeach; ?>
            </div></td>
            <td data-label="Pertanyaan"><div class="faq3-q"><span class="faq3-ic" aria-hidden="true"><?=icon(\App\Http\Controllers\FaqController::icon_name($faq->icon))?></span><span><b><?=e($faq->question)?></b><small><?=e(str_limit($faq->answer,90))?></small></span></div></td>
            <?php foreach(\App\Http\Controllers\FaqController::PAGES as [$flag,$page_label]): ?><td data-label="<?=e(str_replace('Halaman ','',$page_label))?>"><span class="faq3-contact <?=$faq->$flag?'faq3-yes':'faq3-no'?>"><?=icon($faq->$flag?'chat':'x')?><?=$faq->$flag?'Ya':'Tidak'?></span></td><?php endforeach; ?>
            <td data-label="Status"><span class="badge vd3-state vd3-state-<?=e($state)?>"><?=icon(['live'=>'check','draft'=>'pencil','inactive'=>'pause'][$state])?><?=e(\App\Http\Controllers\FaqController::STATUSES[$faq->status]??$faq->status)?></span></td>
            <td class="col-actions"><div class="vd3-actions">
                <button type="button" class="row-action edit" data-faq-edit="<?=e(json_encode($payload,JSON_UNESCAPED_UNICODE))?>" title="Edit" aria-label="Edit FAQ: <?=e($faq->question)?>"><?=icon('pencil')?></button>
                <?php $next=$faq->status==='published'?['inactive','Nonaktifkan','pause']:['published','Tayangkan','play']; ?>
                <form action="<?=e(app_url('admin/faq/'.$faq->id.'/status'))?>" method="post" data-faq-confirm="<?=e($next[1].' FAQ "'.$faq->question.'"?')?>"><?=csrf_field()?><?=method_field('PATCH')?><input type="hidden" name="status" value="<?=$next[0]?>"><button type="submit" class="row-action <?=$next[0]==='published'?'toggle-on':'toggle-off'?>" title="<?=$next[1]?>" aria-label="<?=$next[1]?> FAQ: <?=e($faq->question)?>"><?=icon($next[2])?></button></form>
                <form action="<?=e(app_url('admin/faq/'.$faq->id.'/hapus'))?>" method="post" data-faq-confirm="<?=e('Hapus permanen FAQ "'.$faq->question.'"? Pertimbangkan Nonaktifkan agar isi tetap tersimpan.')?>"><?=csrf_field()?><?=method_field('DELETE')?><button type="submit" class="row-action remove" title="Hapus" aria-label="Hapus FAQ: <?=e($faq->question)?>"><?=icon('trash')?></button></form>
            </div></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="empty-state" data-faq-empty hidden><?=icon('search')?><h3>FAQ tidak ditemukan</h3><p>Coba kata kunci atau filter status yang berbeda.</p></div>
    <?php else: ?>
    <div class="empty-state"><?=icon('help')?><h3>Belum ada FAQ</h3><p>Section FAQ disembunyikan dari website sampai ada FAQ berstatus Tayang.</p></div>
    <?php endif; ?>
</section>

<dialog class="faq3-dialog" id="faq-dialog" aria-labelledby="faq-dialog-title">
    <form method="post" action="<?=e(app_url($form['id']!==''?'admin/faq/'.$form['id']:'admin/faq'))?>" class="vd3-form faq3-form" data-faq-form data-store="<?=e(app_url('admin/faq'))?>" data-update="<?=e(app_url('admin/faq/__ID__'))?>">
        <?=csrf_field()?>
        <input type="hidden" name="_method" value="PUT" data-faq-method<?=$form['id']===''?' disabled':''?>>
        <div class="faq3-dialog-head"><h2 id="faq-dialog-title" data-faq-title><?=$form['id']!==''?'Edit FAQ':'Tambah FAQ'?></h2><button type="button" class="faq3-close" data-faq-close aria-label="Tutup">×</button></div>
        <label>Pertanyaan <span class="req">*</span><input name="question" minlength="5" maxlength="255" required value="<?=e($form['question'])?>"<?=field_error('question')?' aria-invalid="true"':''?>><?=$err('question')?></label>
        <label>Jawaban <span class="req">*</span><textarea name="answer" rows="5" minlength="10" maxlength="5000" required<?=field_error('answer')?' aria-invalid="true"':''?>><?=e($form['answer'])?></textarea><small class="field-hint">Teks biasa. Baris baru dipertahankan; HTML ditampilkan sebagai teks.</small><?=$err('answer')?></label>
        <div class="faq3-row">
            <label>Ikon<select name="icon"><?php foreach(\App\Http\Controllers\FaqController::ICONS as $key=>[$label]): ?><option value="<?=e($key)?>"<?=$form['icon']===$key?' selected':''?>><?=e($label)?></option><?php endforeach; ?></select><?=$err('icon')?></label>
            <label>Status<select name="status"><?php foreach(\App\Http\Controllers\FaqController::STATUSES as $key=>$label): ?><option value="<?=e($key)?>"<?=$form['status']===$key?' selected':''?>><?=e($label)?></option><?php endforeach; ?></select><?=$err('status')?></label>
            <label>Urutan tampil<input type="number" name="sort_order" min="0" max="9999" required value="<?=e($form['sort_order'])?>"><?=$err('sort_order')?></label>
        </div>
        <?php foreach(\App\Http\Controllers\FaqController::PAGES as [$flag,$page_label]): ?>
        <label class="vd3-switch"><input type="hidden" name="<?=e($flag)?>" value="0"><input type="checkbox" name="<?=e($flag)?>" value="1"<?=$form[$flag]==='1'?' checked':''?>><span><b>Tampilkan di <?=e($page_label)?></b><small>Matikan untuk menyembunyikan dari halaman ini tanpa menghapus.</small></span></label>
        <?php endforeach; ?>
        <div class="faq3-dialog-foot"><button type="button" class="btn-outline-green" data-faq-close>Batal</button><button class="btn" type="submit"><?=icon('check')?> Simpan FAQ</button></div>
    </form>
</dialog>
</div>
<script>
(function(){
    var root=document.querySelector('[data-faq-admin]'); if(!root)return;
    root.querySelectorAll('form[data-faq-confirm]').forEach(function(f){f.addEventListener('submit',function(e){if(!confirm(f.getAttribute('data-faq-confirm')))e.preventDefault();});});
    var dialog=root.querySelector('#faq-dialog'),form=dialog.querySelector('[data-faq-form]'),method=form.querySelector('[data-faq-method]'),title=form.querySelector('[data-faq-title]'),trigger=null;
    function fill(d){
        var edit=!!d.id;
        form.action=edit?form.dataset.update.replace('__ID__',encodeURIComponent(d.id)):form.dataset.store;
        method.disabled=!edit; title.textContent=edit?'Edit FAQ':'Tambah FAQ';
        form.question.value=d.question||''; form.answer.value=d.answer||''; form.icon.value=d.icon||'help-circle';
        form.status.value=d.status||'published'; form.sort_order.value=d.sort_order||root.dataset.nextOrder;
        form.querySelectorAll('input[type=checkbox]').forEach(function(c){c.checked=d[c.name]!==undefined?d[c.name]==='1':true;});
        form.querySelectorAll('.field-error').forEach(function(x){x.remove();});
        form.querySelectorAll('[aria-invalid]').forEach(function(x){x.removeAttribute('aria-invalid');});
    }
    function open(btn,d){trigger=btn;if(d)fill(d);dialog.showModal();form.question.focus();}
    root.querySelector('[data-faq-new]').addEventListener('click',function(){open(this,{});});
    root.querySelectorAll('[data-faq-edit]').forEach(function(b){b.addEventListener('click',function(){open(b,JSON.parse(b.getAttribute('data-faq-edit')));});});
    dialog.querySelectorAll('[data-faq-close]').forEach(function(b){b.addEventListener('click',function(){dialog.close();});});
    dialog.addEventListener('close',function(){if(trigger)trigger.focus();});
    if(root.hasAttribute('data-faq-reopen'))open(null,null);
    var search=root.querySelector('[data-faq-search]'),filter=root.querySelector('[data-faq-filter]'),empty=root.querySelector('[data-faq-empty]');
    if(!search)return;
    var rows=[].slice.call(root.querySelectorAll('[data-faq-row]'));
    function apply(){var q=search.value.trim().toLowerCase(),s=filter.value,shown=0;rows.forEach(function(r){var ok=(!q||r.dataset.search.indexOf(q)!==-1)&&(!s||r.dataset.state===s);r.hidden=!ok;if(ok)shown++;});empty.hidden=shown>0;}
    search.addEventListener('input',apply);filter.addEventListener('change',apply);
})();
</script>
