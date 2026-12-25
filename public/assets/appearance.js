document.addEventListener('DOMContentLoaded',()=>{
    const frame=document.querySelector('#appearance-preview');
    const loadPreview=()=>{frame.src=document.querySelector('#preview-page').value;frame.hidden=false;document.querySelector('.preview-placeholder')?.setAttribute('hidden','');};
    document.querySelector('#load-preview')?.addEventListener('click',loadPreview);
    document.querySelector('#preview-page')?.addEventListener('change',()=>{if(!frame.hidden)loadPreview();});
    document.querySelectorAll('[data-preview-width]').forEach(button=>button.addEventListener('click',()=>{
        frame.style.width=button.dataset.previewWidth==='100%'?'100%':button.dataset.previewWidth+'px';
        document.querySelectorAll('[data-preview-width]').forEach(other=>other.setAttribute('aria-pressed',String(other===button)));
    }));
    const sample=document.querySelector('.theme-sample');
    const colorInputs=[...document.querySelectorAll('[data-color]')],themes=[...document.querySelectorAll('[data-theme]')];
    const markTheme=()=>themes.forEach(button=>{const palette=JSON.parse(button.dataset.theme);button.setAttribute('aria-pressed',String(colorInputs.every(input=>(palette[input.dataset.color]||'').toLowerCase()===input.value.toLowerCase())));});
    colorInputs.forEach(input=>{const hex=document.querySelector('[data-color-hex="'+input.dataset.color+'"]');const update=()=>{sample.style.setProperty('--preview-'+input.dataset.color,input.value);if(hex)hex.textContent=input.value;markTheme();};input.addEventListener('input',update);update();});
    themes.forEach(button=>button.addEventListener('click',()=>{const palette=JSON.parse(button.dataset.theme);colorInputs.forEach(input=>{if(palette[input.dataset.color]){input.value=palette[input.dataset.color];input.dispatchEvent(new Event('input'));}});}));
    const logo=document.querySelector('#logo-select'),logoPreview=document.querySelector('#logo-preview');
    logo?.addEventListener('change',()=>{logoPreview.src=logo.value?logo.selectedOptions[0].dataset.url:logoPreview.dataset.default;});
    document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',e=>{if(!confirm(form.dataset.confirm))e.preventDefault();}));
    const presets=JSON.parse(document.querySelector('#art-presets').textContent),base=document.querySelector('#mockup-base').dataset.url;
    // Tab grup halaman (Beranda, Company Profile, ...).
    const groupTabs=[...document.querySelectorAll('[data-art-group]')];
    const selectGroup=tab=>groupTabs.forEach(other=>{
        const selected=other===tab;
        other.setAttribute('aria-selected',String(selected));
        other.tabIndex=selected?0:-1;
        document.getElementById(other.getAttribute('aria-controls')).hidden=!selected;
    });
    groupTabs.forEach((tab,index)=>{
        tab.addEventListener('click',()=>selectGroup(tab));
        tab.addEventListener('keydown',event=>{
            const next={ArrowRight:index+1,ArrowLeft:index-1,Home:0,End:groupTabs.length-1}[event.key];
            if(next===undefined)return;
            event.preventDefault();
            const target=groupTabs[(next+groupTabs.length)%groupTabs.length];
            selectGroup(target);
            target.focus();
        });
    });
    // Slot "hanya gambar" (Beranda): pratinjau langsung gambar unggahan atau bawaan.
    document.querySelectorAll('.art-editor-simple').forEach(editor=>{
        const upload=editor.querySelector('[data-art-image]'),image=editor.querySelector('.art-simple-preview img');
        upload.addEventListener('input',()=>{image.src=upload.value?upload.selectedOptions[0].dataset.url:image.dataset.default;});
    });
    document.querySelectorAll('.art-editor:not(.art-editor-simple)').forEach(editor=>{
        const source=editor.querySelector('[data-art-source]'),upload=editor.querySelector('[data-art-image]'),art=editor.querySelector('.art'),image=art.querySelector('img');
        const update=()=>{
            const [file,sw,sh,x,y,w,h]=presets[source.value];
            art.style.setProperty('--art-ratio',w+'/'+h);
            art.style.setProperty('--art-width',(sw/w*100)+'%');art.style.setProperty('--art-left',(-x/w*100)+'%');art.style.setProperty('--art-top',(-y/sh*100)+'%');
            art.classList.toggle('art-custom',Boolean(upload.value));
            image.removeAttribute('srcset');
            // Ilustrasi baru hanya tersedia sebagai PNG; PNG selalu ada untuk semua preset.
            image.src=upload.value?upload.selectedOptions[0].dataset.url:base+'/'+file+'.png';
            art.style.setProperty('--image-fit',editor.querySelector('[data-art-fit]').value);
            for(const axis of ['x','y'])art.style.setProperty('--image-'+axis,Math.min(100,Math.max(0,Number(editor.querySelector('[data-art-'+axis+']').value)||0))+'%');
        };
        editor.querySelectorAll('select,input').forEach(input=>input.addEventListener('input',update));
        let initialized=false;const initialize=()=>{if(editor.open&&!initialized){update();initialized=true;}};
        editor.addEventListener('toggle',initialize);initialize();
    });
    document.querySelector('#appearance-form')?.addEventListener('invalid',event=>{
        const editor=event.target.closest('.art-editor');
        // Buka lokasi isian pertama yang perlu diperbaiki agar browser bisa memfokuskannya.
        if(!editor||event.target.form.querySelector(':invalid')!==event.target)return;
        const group=editor.closest('.art-group');
        selectGroup(document.getElementById(group.getAttribute('aria-labelledby')));
        editor.open=true;
    },true);
});
