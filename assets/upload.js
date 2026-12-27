(()=>{
'use strict';
const app=document.querySelector('[data-uploader]');
if(!app)return;
const find=q=>app.querySelector(q),de=app.lang==='de',t=(a,b)=>de?a:b;
const rate=new Intl.NumberFormat(de?'de-DE':'en-US',{maximumFractionDigits:1});
function bytes(n){
    let u=0;
    while(n>=1024&&u<4){n/=1024;u++;}
    return rate.format(n)+' '+['B','KB','MB','GB','TB'][u];
}
const valid=f=>/\.(jpe?g|png|gif|webp|avif)$/i.test(f.name)&&!f.name.startsWith('.');
const size=(a,b)=>bytes(a)+' → '+bytes(b)+(a?' · '+(b>a?'+':'')+rate.format(100*(b-a)/a)+' %':'');
const drop=find('[data-drop]'),picker=find('[data-files]'),folder=find('[data-folder]'),choose=find('[data-choose]'),dir=find('[data-directory]');
const queue=find('[data-queue]'),entries=find('[data-entries]'),warning=find('[data-warning]'),summary=find('[data-summary]'),options=find('[data-options]');
const toggle=find('[data-pause]'),stop=find('[data-stop]'),clear=find('[data-clear]');
const labels={
    srgb:t('Profil in sRGB umgewandelt','Converted to sRGB'),
    preserved:t('RGB-Profil erhalten','RGB profile preserved'),
    color_profile:t('Farbprofil geschützt','Color profile protected'),
    animated:t('Animation erhalten','Animation retained'),
    editor:t('WebP-Encoder fehlt','WebP encoder unavailable'),
    memory:t('Speicherlimit','Memory limit'),
    rotation:t('Ausrichtung prüfen','Review orientation'),
    alpha:t('Transparenz geschützt','Transparency protected')
};
let waiting=[],active=0,paused=false,reading=false,total=0,done=0,ok=0,before=0,after=0,failed=0,skipped=0;
const busy=()=>!!(active||waiting.length||reading);
function add(parent,tag,text='',cls=''){
    const el=document.createElement(tag);el.textContent=text;
    if(cls)el.className=cls;
    parent.append(el);return el;
}
function render(){
    queue.hidden=!total;
    toggle.hidden=stop.hidden=!waiting.length;
    clear.hidden=busy();
    toggle.textContent=paused?t('Fortsetzen','Resume'):t('Pause','Pause');
    options.disabled=busy();
    choose.disabled=dir.disabled=reading;
    find('progress').max=total||1;find('progress').value=done;
    find('[data-progress]').textContent=(paused?t('Pausiert','Paused'):busy()?t('Upload läuft','Uploading'):t('Abgeschlossen','Completed'))+' · '+done+' / '+total;
    const parts=[];
    if(ok)parts.push(ok+t(' importiert',' imported'),size(before,after));
    if(failed)parts.push(failed+t(' fehlgeschlagen',' failed'));
    if(skipped)parts.push(skipped+t(' übersprungen',' skipped'));
    if(busy())parts.push(t('Lass diesen Tab während des Uploads geöffnet.','Keep this tab open during the upload.'));
    summary.textContent=parts.join(' · ');
}
function upload(file){
    active++;
    const card=add(entries,'div','','sbm-file');
    const icon=add(card,'div','','sbm-thumb');
    const text=add(card,'div');
    const name=add(text,'strong',file.name);
    const line=add(text,'small',t('Wird übertragen …','Uploading …'));
    const amounts=add(card,'span',bytes(file.size));
    const progress=add(card,'progress');progress.max=100;progress.value=0;
    progress.setAttribute('aria-label',file.name);
    const body=new FormData();
    body.set('action','sbm_upload');body.set('nonce',app.dataset.nonce);
    for(const field of ['height','quality','effort'])body.set(field,find('[name='+field+']').value);
    body.set('image',file,file.name);
    const xhr=new XMLHttpRequest();
    xhr.open('POST',window.ajaxurl);xhr.responseType='json';xhr.timeout=240000;
    xhr.upload.onprogress=e=>{
        if(!e.lengthComputable)return;
        progress.value=Math.round(e.loaded*100/e.total);
        line.textContent=e.loaded<e.total?progress.value+' %':t('Bild wird verarbeitet …','Processing image …');
    };
    xhr.onloadend=()=>{
        const result=xhr.response,d=result?.data;
        if(xhr.status===200&&result?.success&&d?.id){
            ok++;before+=d.input_bytes;after+=d.output_bytes;
            amounts.textContent=size(d.input_bytes,d.output_bytes);
            const notes=[d.status==='webp'?t('Als WebP importiert','Imported as WebP'):t('Originalformat behalten','Original format kept')];
            if(labels[d.color])notes.push(labels[d.color]);
            if(d.kept)notes.push(t('Quelldatei auf dem Server behalten','Source also kept on server'));
            if(d.width&&d.height)notes.push(d.width+' × '+d.height+' px');
            line.textContent=notes.join(' · ');
            if(d.thumb){
                const image=add(icon,'img');image.alt='';image.loading='lazy';image.src=d.thumb;
            }
            const link=document.createElement('a');
            link.textContent=name.textContent;link.href=app.dataset.post+'?post='+Number(d.id)+'&action=edit';link.target='_blank';link.rel='noopener';
            name.replaceWith(link);
        }else{
            failed++;card.classList.add('sbm-failed');
            line.textContent=xhr.status===403?t('Sitzung oder Berechtigung prüfen.','Check your session or permissions.'):
                t('Upload nicht bestätigt. Prüfe vor einem erneuten Versuch die Mediathek.','Upload unconfirmed. Check the library before trying again.');
        }
        progress.remove();active--;done++;
        pump();
    };
    xhr.send(body);
}
function pump(){
    const n=find('[name=parallel]').value;
    const cap=Math.min(3,Number(n==='auto'?app.dataset.auto:n)||1);
    while(!paused&&active<cap&&waiting.length)upload(waiting.shift());
    render();
}
function enqueue(files){
    let omit=0;
    for(const file of files){
        if(!valid(file)||!file.size||file.size>Number(app.dataset.limit)){omit++;continue;}
        waiting.push(file);total++;
    }
    warning.textContent=omit?omit+t(' Dateien übersprungen. Bitte Format und Upload-Limit prüfen.',' files skipped. Check the format and upload limit.'):'';
    pump();
}
async function collect(entry,files){
    if(entry.name.startsWith('.'))return;
    if(entry.isFile){files.push(await new Promise((ok,no)=>entry.file(ok,no)));return;}
    if(!entry.isDirectory)return;
    const reader=entry.createReader();
    for(;;){
        const items=await new Promise((ok,no)=>reader.readEntries(ok,no));
        if(!items.length)return;
        for(const child of items)await collect(child,files);
    }
}
choose.onclick=()=>picker.click();
dir.hidden=!('webkitdirectory' in folder);
dir.onclick=()=>folder.click();
for(const el of [folder,picker])el.onchange=()=>{enqueue([...el.files]);el.value='';};
for(const name of ['dragenter','dragover'])drop.addEventListener(name,e=>{e.preventDefault();drop.classList.add('sbm-over');});
drop.ondragleave=e=>{if(!drop.contains(e.relatedTarget))drop.classList.remove('sbm-over');};
drop.ondrop=async e=>{
    e.preventDefault();drop.classList.remove('sbm-over');
    if(reading)return;
    const all=[...e.dataTransfer.files];
    const nodes=[...e.dataTransfer.items].map(i=>i.webkitGetAsEntry?.()).filter(Boolean);
    if(!nodes.some(e=>e.isDirectory)){enqueue(all);return;}
    const files=[];reading=true;render();
    try{
        for(const node of nodes)await collect(node,files);
        enqueue(files);
    }catch(err){warning.textContent=t('Ordner konnte nicht gelesen werden. Nutze die Ordnerauswahl.','Could not read the folder. Use the folder picker.');}
    finally{reading=false;render();}
};
toggle.onclick=()=>{paused=!paused;pump();};
stop.onclick=()=>{
    if(!confirm(t('Wartende Dateien überspringen? Laufende Uploads werden noch abgeschlossen.','Skip waiting files? Current uploads will finish.')))return;
    skipped+=waiting.length;done+=waiting.length;waiting=[];paused=false;render();
};
clear.onclick=()=>{
    if(busy())return;
    entries.replaceChildren();total=done=ok=failed=before=after=skipped=0;
    warning.textContent='';render();
};
window.addEventListener('beforeunload',event=>{
    if(busy()){event.preventDefault();event.returnValue='';}
});
render();
})();
