(() => {
'use strict';
const app=document.getElementById('sbm-app');
if(!app)return;
const feedback=window.SBMFeedback;
const de=app.lang==='de',t=(a,b)=>de?a:b,locale=t('de-DE','en-US');
const num=n=>Number(n).toLocaleString(locale);
function bytes(size){
    let i=0;
    while(size>=1024&&i<4){i++;size/=1024;}
    return size.toLocaleString(locale,{maximumFractionDigits:2})+' '+['B','KB','MB','GB','TB'][i];
}
const find=q=>app.querySelector(q);
function add(parent,tag,text='',cls=''){
    const el=document.createElement(tag);
    if(cls)el.className=cls;
    if(text!=='')el.textContent=text;
    parent.append(el);
    return el;
}
function button(parent,text,callback,cls=''){
    const b=add(parent,'button',text,'sbm-btn '+cls);
    b.type='button';
    b.onclick=callback;
    return b;
}
const names={
    storage:t('Speicherplatz','Storage'),duplicates:t('Doppelte und ähnliche Bilder','Duplicate and similar images'),
    unused:t('Bilder ohne erkannten Verweis','Images with no detected reference'),links:t('Bildverknüpfungen','Image links'),
    repair:t('Bildvorschauen und Bilddaten','Previews and metadata'),webp:t('In WebP umwandeln','Convert to WebP'),avif:t('In AVIF umwandeln','Convert to AVIF')
};
const kinds={
    sizes:t('Vorschauen ergänzen','Add previews'),metadata:t('Bilddaten korrigieren','Correct metadata'),
    path:t('Pfad korrigieren','Correct path'),mime:t('Dateityp berichtigen','Correct file type'),
    rebuild:t('Vorschauen neu erstellen','Rebuild previews'),links:t('Bildlinks korrigieren','Fix image links'),
    quarantine:t('Quarantäne','Quarantine'),version:t('Bildversion','Image version')
};
const issues={
    missing:t('Datei fehlt','Missing file'),zero:t('Leere Datei','Empty file'),
    damaged:t('Bild nicht lesbar','Unreadable image'),ambiguous:t('Zuordnung unklar','Ambiguous ownership'),
    protected:t('Geschütztes Bild','Protected image'),memory:t('Zu wenig Arbeitsspeicher','Insufficient memory'),
    rotate:t('EXIF-Drehung prüfen','Check EXIF orientation'),format:t('Abweichender Dateityp','File type mismatch'),
    metadataConflict:t('Widersprüchliche Bilddaten','Conflicting metadata'),missingCopy:t('Bildkopie fehlt','Missing copy'),
    shared:t('Mehrfach verwendete Datei','Shared file'),sizeConflict:t('Abweichende Vorschau','Preview mismatch'),
    sizeDecode:t('Vorschau nicht lesbar','Unreadable preview'),partial:t('Unvollständig geprüft','Partially checked'),
    broken:t('Defekte Vorschau','Damaged preview'),domain:t('Andere Domain','Different domain'),http:'HTTP',
    path:t('Abweichender Pfad','Path mismatch')
};
const notice=find('[data-notice]'),running=find('[data-running]'),title=find('[data-heading]'),out=find('[data-result]'),clean=find('#sbm-cleanup');
const confirmBox=find('.sbm-confirm');
let job={stage:'idle'},view='home',lastPage=0,serial=0,busy=false,timer,queued='',failures=0;
let unconfirmed=false;
let cleaning=app.dataset.cleanActive==='1',cleanPaused=false,cleanStopped=app.dataset.cleanResult==='stopped';
const active=()=>['scan','apply'].includes(job.stage);
const message=(text,error=false)=>{
    notice.textContent=text;
    notice.classList.toggle('sbm-warning',error);
};
function error(e){
    const labels={
        protected:t('Dir fehlt die Berechtigung für diese Aktion.','You do not have permission for this action.'),
        expired:t('Dieser Bericht ist abgelaufen. Bitte starte die Prüfung erneut.','Report expired. Start a new scan.'),
        changed:t('Der Stand hat sich geändert. Prüfe zuerst die neueste Änderung im Verlauf.','The data changed. Check the latest change in history first.'),
        busy:t('Ein anderer Auftrag läuft. Beende ihn zuerst oder warte kurz.','Another job is running. Stop it or wait for it to finish.'),
        invalid:t('Bitte prüfe deine Auswahl.','Please check the selection.')
    };
    message(labels[e.message]||t('Der Stand konnte nicht bestätigt werden. Bitte lade die Seite neu.','Could not verify the current state. Reload this page.'),true);
}
async function request(mode,data={}){
    const body=new URLSearchParams({action:'sbm_job',nonce:app.dataset.nonce,mode,data:JSON.stringify(data)});
    const abort=new AbortController(),timeout=setTimeout(()=>abort.abort(),60000);
    try{
        const response=await feedback.send(window.ajaxurl,{method:'POST',credentials:'same-origin',body,signal:abort.signal});
        return await feedback.response(response,mode);
    }finally{clearTimeout(timeout);}
}
function consent(heading,description,label){
    find('#sbm-confirm-title').textContent=heading;
    find('[data-confirm-text]').textContent=description;
    find('.sbm-confirm [value=ok]').textContent=label;
    confirmBox.returnValue='';
    confirmBox.showModal();
    return new Promise(resolve=>confirmBox.addEventListener('close',()=>resolve(confirmBox.returnValue==='ok'),{once:true}));
}
function refreshBar(){
    running.replaceChildren();
    running.hidden=true;
    if((cleaning||cleanStopped)&&view!=='cleanup'){
        const text=cleanPaused?t('Bereinigung pausiert · Grund anzeigen','Cleanup paused · View reason'):cleanStopped?t('Bereinigung beendet · Details','Cleanup stopped · Details'):t('Laufende Bereinigung anzeigen','View current cleanup');
        button(running,text,()=>show('cleanup'));
    }
    if(unconfirmed&&view!=='report')button(running,t('Stand unbestätigt · Erneut abrufen','Unconfirmed · Check status'),()=>control('status'));
    else if(job.run&&view!=='report'){
        const label=job.paused?t('Pausiert · Grund anzeigen','Paused · View reason'):job.stage==='stopped'?t('Beendet · Details','Stopped · Details'):active()?t('Laufenden Auftrag anzeigen','View current job'):t('Letztes Ergebnis','Last result');
        button(running,label+' · '+names[job.task],()=>{show('report');render();});
    }
    running.hidden=!running.childElementCount;
}
function show(next,action){
    serial++;
    view=next;
    for(const panel of app.querySelectorAll('[data-view]'))panel.hidden=panel.dataset.view!==view;
    for(const tab of app.querySelectorAll('[data-tab]')){
        if(tab.dataset.tab===(view==='report'?'home':view))tab.setAttribute('aria-current','page');
        else tab.removeAttribute('aria-current');
    }
    message('');
    refreshBar();
    if(view==='cleanup')clean.dispatchEvent(new CustomEvent('sbm-show',{detail:action}));
    if(view==='history')history(0);
    if(view==='report'){
        if(unconfirmed&&!busy)control('status');
        title.textContent=names[job.task]||'';
        title.focus({preventScroll:true});
    }
    if(app.getBoundingClientRect().top<0)app.scrollIntoView({block:'start'});
}
clean.addEventListener('sbm-clean-status',e=>{cleaning=e.detail.active;cleanPaused=e.detail.paused;cleanStopped=e.detail.stopped;refreshBar();});
for(const tab of app.querySelectorAll('[data-tab]'))tab.onclick=()=>show(tab.dataset.tab);
find('[data-back]').onclick=()=>show('home');
for(const link of app.querySelectorAll('[data-open-clean]'))link.onclick=()=>{
    if(active()){show('report');render();error(Error('busy'));return;}
    show('cleanup',link.dataset.openClean);
};
for(const b of app.querySelectorAll('[data-task]'))b.onclick=()=>{
    if(cleaning){show('cleanup');error(Error('busy'));return;}
    if(active()){show('report');render();return;}
    control(b.dataset.task);
};

function progress(){
    const applying=job.stage==='apply';
    const label=job.paused?t('Pausiert','Paused'):applying?t('Wird verarbeitet','Processing'):t('Prüfung läuft','Scanning');
    let box=out.querySelector('[data-progress]');
    if(!box||box.dataset.progress!==job.stage+job.paused){
        out.replaceChildren();
        box=add(out,'div','','sbm-progress');
        box.dataset.progress=job.stage+job.paused;
        add(box,'p').setAttribute('role','status');
        add(box,'progress').setAttribute('aria-label',label);
        const controls=add(box,'div','','sbm-actions');
        const act=job.paused?'resume':'pause';
        button(controls,job.paused?t('Fortsetzen','Resume'):t('Pause','Pause'),()=>control(act)).dataset.mode=act;
        button(controls,t('Beenden','Stop'),async()=>{
            if(!applying||await consent(t('Auftrag beenden?','Stop job?'),t('Bisherige Änderungen bleiben erhalten.','Completed changes will remain.'),t('Beenden','Stop')))control('stop');
        }).dataset.mode='stop';

    }
    feedback.render(box,job);
    const meter=box.querySelector('progress');
    meter.max=Math.max(job.total,job.checked,1);meter.value=job.checked;
    box.querySelector('p').textContent=label+' · '+num(job.checked)+' / '+num(Math.max(job.total,job.checked));
}
async function control(mode,extra={}){
    if(busy){
        if(['stop','pause','resume'].includes(mode)){
            queued=mode;
            message(t('Aktion angefordert. Der aktuelle Schritt wird noch abgeschlossen.','Action requested. Waiting for the current step to finish.'));
        }
        return;
    }
    busy=true;
    clearTimeout(timer);
    const slow=mode==='tick'?setTimeout(()=>{
        if(!queued)message(t('Der Server prüft noch. Letzter bestätigter Stand · ','Still waiting for the server. Last confirmed progress · ')+num(job.checked)+' / '+num(job.total));
    },7500):null;
    try{
        const state=await request(mode,{run:job.run,...extra});
        job=state;failures=0;unconfirmed=false;if(view==='report')message('');
        if(names[mode]||mode==='apply')show('report');
        if(view==='report')render();
        refreshBar();
        if(queued&&active()){
            const next=queued;queued='';timer=setTimeout(()=>control(next),0);
        }else{
            queued='';
            if(active()&&!job.paused)timer=setTimeout(()=>control('tick'),feedback.delay(job));
        }
    }catch(e){
        if(e.message==='busy'&&['tick','pause','stop','resume'].includes(mode)&&++failures<10){
            const next=queued||mode;queued='';
            timer=setTimeout(()=>control(next),Math.min(5000,750*failures));
        }else{
            unconfirmed=true;refreshBar();
            message(feedback.failure(e)+(job.run?' '+t('Zuletzt bestätigt · ','Last confirmed · ')+num(job.checked)+' / '+num(job.total):'')+
                (queued?t(' Die wartende Aktion wurde nicht gesendet.',' The pending action was not sent.') : ''),true);
            queued='';
            button(notice,t('Stand abrufen','Check status'),()=>{message('');control('status');});
        }
    }finally{clearTimeout(slow);busy=false;}
}

function editLink(parent,row){
    const link=add(parent,'a',row.name||'#'+row.id);
    link.href=app.dataset.post+'?post='+Number(row.id)+'&action=edit';
    link.target='_blank';link.rel='noopener';
    return link;
}
function metric(parent,value,caption){
    const box=add(parent,'div');
    add(box,'strong',value);
    add(box,'span',caption);
}
function storage(rows){
    const keys=new Set(),categories=new Map();
    let files=0,previews=0,total=0;
    const types={main:t('Hauptbilder','Main images'),original:t('Originale','Originals'),backup:t('Sicherungen','Backups'),variants:t('Vorschauen','Previews')};
    for(const row of rows){
        row.bytes=0;
        for(const file of row.files){
            row.bytes+=file.bytes;
            if(keys.has(file.key))continue;
            keys.add(file.key);files++;total+=file.bytes;
            if(file.type==='variants')previews+=file.bytes;
            const key=file.sizes.join(', ')||types[file.type];
            const stat=categories.get(key)||{bytes:0,count:0};
            stat.bytes+=file.bytes;stat.count++;categories.set(key,stat);
        }
    }
    const metrics=add(out,'div','','sbm-metrics');
    metric(metrics,bytes(total),t('Aktive Bilddateien','Active image files'));
    metric(metrics,bytes(previews),t('Davon Vorschauen','Of which previews'));
    metric(metrics,num(files),t('Dateien auf dem Server','Files on server'));
    add(out,'p',t('Erfasst sind lokale Dateien in den aktuellen WordPress-Bilddaten. Frühere Versionen, Quarantäne und externe Dateien sind ausgenommen.','Counts local files in current WordPress metadata. Excludes earlier versions, quarantine and external files.'));
    const list=add(out,'div','','sbm-sizes');
    for(const [name,stat] of [...categories].sort((a,b)=>b[1].bytes-a[1].bytes)){
        const line=add(list,'div','','sbm-row');
        add(line,'span',name+' · '+num(stat.count));
        const bar=add(line,'progress');bar.max=total||1;bar.value=stat.bytes;bar.setAttribute('aria-label',name);
        add(line,'strong',bytes(stat.bytes));
    }
    add(out,'h3',t('Größte Bilder mit Vorschauen','Largest images including previews'));
    return rows.sort((a,b)=>b.bytes-a.bytes);
}
function duplicates(rows){
    const exact=new Map(),similar=new Map(),result=[];
    for(const row of rows){
        if(!exact.has(row.hash))exact.set(row.hash,[]);
        exact.get(row.hash).push(row);
        if(!row.visual)continue;
        if(!similar.has(row.visual))similar.set(row.visual,new Map());
        similar.get(row.visual).set(row.hash,row);
    }
    let twins=0,hints=0;
    for(const set of exact.values())if(set.length>1){
        twins++;
        for(const row of set)result.push({...row,group:t('Identisch','Identical')+' · '+twins});
    }
    for(const set of similar.values())if(set.size>1){
        hints++;
        for(const row of set.values())result.push({...row,group:t('Ähnliches Motiv','Similar image')+' · '+hints});
    }
    const metrics=add(out,'div','','sbm-metrics');
    metric(metrics,num(twins),t('Gruppen identischer Dateien','Groups of identical files'));
    metric(metrics,num(hints),t('Gruppen ähnlicher Motive','Groups of similar images'));
    metric(metrics,num(rows.length),t('Geprüfte Bilddateien','Image files checked'));
    const tip=add(out,'div','','sbm-detective');
    const icon=add(tip,'img');icon.src=app.dataset.inspector;icon.alt='';icon.width=76;icon.height=76;
    add(tip,'p',t('Identische Dateien haben denselben SHA-256-Prüfwert. Ähnliche Motive sind Vorschläge. Öffne die Bilder zum Vergleichen.','Identical files share a SHA-256 hash. Similar images are suggestions. Open images to compare them.'));
    return result;
}
function describe(row,task){
    if(task==='links')return row.links.map(link=>link.url+(link.target?' → '+link.target:' · '+(issues[link.reason]||t('Manuell prüfen','Review manually')))).join(' · ')||issues.partial;
    if(task==='repair'){
        const label=kinds[row.kind]||row.findings.map(f=>issues[f]).filter(Boolean).join(', ')||t('Manuell prüfen','Review manually');
        return label+(row.sizes?.length?' · '+row.sizes.join(', '):'');
    }
    if(row.group)return row.group+' · '+bytes(row.bytes);
    return (row.type?row.type.toUpperCase()+' · '+row.width+' × '+row.height+' px · ':'')+bytes(row.bytes);
}
function results(task,rows){
    const convert=['webp','avif'].includes(task);
    if(task==='storage')rows=storage(rows);
    if(task==='duplicates')rows=duplicates(rows);
    if(task==='unused')add(out,'p',t('Externe Verweise, Theme-Code und dynamische Galerien können unentdeckt bleiben. Prüfe jedes Bild einzeln. Es wird nichts automatisch gelöscht.','External links, theme code and dynamic galleries can be missed. Review each image individually. Nothing is deleted automatically.'),'sbm-note');
    if(task==='links')add(out,'p',t('Korrigierbar sind eindeutige Bildadressen im Beitragsinhalt. Die Zuordnung gilt bei der Ausgabe mit aktivem Plugin. Fehlende Dateien musst du einzeln prüfen.','Only unambiguous addresses in post content are mapped during display while the plugin is active. Review missing files individually.'));
    if(task==='repair')add(out,'p',t('Nur eindeutig zugeordnete Vorschauen und Bilddaten können repariert werden. Prüfe die Auswahl vor dem Start.','Only unambiguous previews and metadata can be repaired. Review your selection before proceeding.'));
    if(convert)add(out,'p',t('Die Umwandlung erzeugt zusätzliche Dateien. Bestehende Versionen bleiben für alte Links und zur Wiederherstellung erhalten.','Conversion creates additional files. Previous versions remain available for old links and undo.'),'sbm-note');
    if(!rows.length){
        add(out,'p',t('Keine passenden Einträge gefunden.','No matching entries found.'));
        return;
    }
    const choices=rows.filter(r=>r.kind),picked=new Set();
    const tools=add(out,'div','','sbm-row sbm-filter');
    const count=add(tools,'strong');
    const search=add(tools,'input');search.type='search';search.placeholder=t('Name oder ID suchen','Search name or ID');search.setAttribute('aria-label',search.placeholder);
    const action=add(out,'div','','sbm-actions sbm-choose');
    const list=add(out,'div','','sbm-list'),nav=add(out,'div','','sbm-actions sbm-pages');
    let page=0,filtered=rows,selectAll,apply,quality;
    const label=convert?t('Umwandeln','Convert'):t('Reparieren','Repair');
    function update(){
        if(!apply)return;
        apply.textContent=label+' ('+num(picked.size)+')';
        apply.disabled=!picked.size;
        const eligible=filtered.filter(row=>row.kind);
        const selected=eligible.filter(row=>picked.has(row.id)).length;
        selectAll.disabled=!eligible.length;
        selectAll.checked=selected>0&&selected===eligible.length;
        selectAll.indeterminate=selected>0&&selected<eligible.length;
    }
    function draw(){
        const total=filtered.length;
        count.textContent=num(total)+t(' Einträge',' entries');
        list.replaceChildren();nav.replaceChildren();
        for(const row of filtered.slice(page*30,page*30+30)){
            const line=add(list,'div','','sbm-item');
            if(row.thumb){
                const image=add(line,'img');
                image.loading='lazy';image.alt='';image.src=row.thumb;
            }
            if(choices.length){
                const box=add(line,'input');
                box.type='checkbox';box.dataset.pick=row.id;
                box.disabled=!row.kind;box.checked=picked.has(row.id);
                box.setAttribute('aria-label',row.name);
                box.onchange=()=>{box.checked?picked.add(row.id):picked.delete(row.id);update();};
            }
            const entry=add(line,'div');
            editLink(entry,row);
            add(entry,'small','#'+row.id);
            add(line,'span',describe(row,task));
        }
        if(total>30){
            button(nav,t('Zurück','Previous'),()=>{page--;draw();tools.scrollIntoView();}).disabled=page===0;
            add(nav,'span',num(page+1)+' / '+num(Math.ceil(total/30)));
            button(nav,t('Weiter','Next'),()=>{page++;draw();tools.scrollIntoView();}).disabled=(page+1)*30>=total;
        }
        update();
    }
    if(choices.length){
        const labelAll=add(action,'label');
        selectAll=add(labelAll,'input');selectAll.type='checkbox';
        add(labelAll,'span',t('Alle Treffer auswählen','Select all matches'));
        selectAll.onchange=()=>{
            for(const row of filtered)if(row.kind)selectAll.checked?picked.add(row.id):picked.delete(row.id);
            draw();
        };
        if(convert){
            const q=add(action,'label',t('Qualität','Quality'));
            quality=add(q,'input');quality.type='number';quality.min=1;quality.max=100;quality.value=82;
            quality.required=true;
        }
        apply=button(action,label,async()=>{
            if(quality&&!quality.reportValidity())return;
            const intro=num(picked.size)+t(' ausgewählt. ',' selected. ');
            const note=convert?t('Die ausgewählten Bilder werden als neue Versionen gespeichert. Das benötigt weiteren Speicherplatz.','The images will be saved as new versions. This requires extra disk space.'):t('Die ausgewählten Korrekturen werden angewendet. Du findest sie anschließend im Verlauf.','The selected repairs will be applied and recorded in your history.');
            if(await consent(names[task]+'?',intro+note,label)){
                const ids=choices.length===picked.size?'all':[...picked];
                control('apply',{confirm:task,ids,quality:quality?+quality.value:82});
            }
        },'sbm-main');
        apply.dataset.apply='';
    }
    search.oninput=()=>{
        const term=search.value.toLowerCase().trim();
        page=0;
        filtered=term?rows.filter(r=>r.name.toLowerCase().includes(term)||String(r.id).includes(term)):rows;
        draw();
    };
    draw();
}
async function render(){
    title.textContent=names[job.task];
    if(active()){progress();return;}
    const current=++serial;
    out.replaceChildren();
    if(job.stage==='ready'){
        const report=job,rows=[];
        const status=add(out,'p',t('Bericht wird geladen …','Loading report …'));
        try{
            const span=report.task==='links'?1:4;
            for(let page=0;page<report.pages;page+=span){
                const data=await request('rows',{run:report.run,page,span});
                if(serial!==current)return;
                rows.push(...data);
                status.textContent=t('Bericht wird geladen','Loading report')+' · '+num(rows.length)+' / '+num(report.found);
            }
            status.remove();
            results(report.task,rows);
        }catch(e){if(serial===current){status.remove();error(e);}}
    }else{
        add(out,'h3',job.stage==='done'?t('Auftrag abgeschlossen','Job completed'):t('Auftrag beendet','Job stopped'));
        add(out,'p',num(job.ok)+t(' Änderungen gespeichert.',' changes saved.'));
        if(job.before)add(out,'p',t('Dateigröße vor und nach der Umwandlung','File sizes before and after conversion')+' · '+bytes(job.before)+' → '+bytes(job.after)+t('. Ältere Dateien bleiben erhalten.','. Older versions remain on disk.'));
        if(job.ok)button(out,t('Verlauf öffnen','Open history'),()=>show('history'));
    }
    feedback.render(out,job);
    if(job.skipped)add(out,'p',num(job.skipped)+t(' übersprungen. ',' skipped. ')+(job.failed||[]).join(', '),'sbm-note');
}
async function history(offset){
    const id=++serial;
    const list=find('[data-history]');
    list.replaceChildren();
    try{
        const data=await request('history',{offset});
        if(serial!==id)return;
        lastPage=offset;
        if(!data.length)add(list,'p',t('Keine weiteren Änderungen.','No further changes.'));
        for(const row of data){
            const line=add(list,'div','','sbm-item');
            const left=add(line,'div');
            editLink(left,row);add(left,'small',row.date);
            add(line,'span',kinds[row.kind]||row.kind);
            button(line,t('Rückgängig','Undo'),async e=>{
                const label=t('Wiederherstellen','Restore');
                if(!await consent(t('Änderung rückgängig machen?','Undo this change?'),row.name+' · '+row.date,label))return;
                e.target.disabled=true;
                try{
                    await request('undo',{key:row.key,confirm:'undo'});
                    if(serial!==id)return;
                    message(t('Änderung rückgängig gemacht.','Change undone.'));
                    history(data.length===1?Math.max(0,lastPage-50):lastPage);
                }catch(err){e.target.disabled=false;error(err);}
            });
        }
        const nav=add(list,'div','','sbm-actions sbm-pages');
        if(offset)button(nav,t('Neuere','Newer'),()=>history(Math.max(0,offset-50)));
        if(data.length===50)button(nav,t('Ältere','Older'),()=>history(offset+50));
    }catch(e){if(serial===id)error(e);}
}
find('[data-settings]').onsubmit=async e=>{
    e.preventDefault();
    const form=e.currentTarget,submit=form.querySelector('button');
    const disabled=[...form.querySelectorAll('[name=size]:not(:checked)')].map(i=>i.value);
    const input=find('#sbm-widths'),widths=input.value.trim();
    const custom=widths?widths.split(',').map(s=>Number(s.trim())):[];
    if(custom.length>12||custom.some(w=>!Number.isInteger(w)||w<64||w>4096)){
        message(t('Gib bis zu zwölf Bildbreiten von 64 bis 4096 Pixeln ein.','Enter up to twelve widths from 64 to 4096 pixels.'),true);
        input.focus();return;
    }
    submit.disabled=true;
    try{
        const config=await request('sizes',{disabled,custom});
        input.value=config.custom.join(', ');
        message(t('Größen für neue Uploads gespeichert.','Saved sizes for future uploads.'));
    }catch(err){error(err);}
    finally{submit.disabled=false;}
};
refreshBar();
if(app.dataset.stage!=='idle')control('status');
if(cleaning)show('cleanup');
})();
