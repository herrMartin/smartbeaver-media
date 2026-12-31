(()=>{
'use strict';
const app=document.getElementById('sbm-app');
if(!app)return;
const de=app.lang==='de',t=(a,b)=>de?a:b;
const number=n=>Number(n).toLocaleString(de?'de-DE':'en-US');
const text={
 read:t('Gespeicherte Daten konnten nicht gelesen werden.','Saved data could not be read.'),
 write:t('Der Server konnte den neuen Stand nicht speichern.','The server could not save the new state.'),
 expired:t('Der Prüfbericht ist abgelaufen oder nicht mehr verfügbar.','The report expired or is no longer available.'),
 protected:t('Die Berechtigung fehlt oder eine Schutzprüfung hat die Änderung verhindert.','A permission or safety check blocked the change.'),
 changed:t('Die gespeicherten Daten stimmen nicht mehr mit der Prüfung überein.','The stored data no longer matches the scan.'),
 invalid:t('Die Auswahl oder die Einstellungen sind ungültig.','The selection or settings are invalid.'),
 busy:t('Ein anderer Arbeitsschritt belegt gerade die Verarbeitung.','Another operation is busy.'),
 memory:t('Das Speicherlimit des Servers wurde erreicht.','The server reached its memory limit.'),
 timeout:t('Der Server hat die zulässige Laufzeit überschritten.','The server exceeded its execution time limit.'),
 interrupted:t('Der letzte Arbeitsschritt hat keinen Abschluss gemeldet. Die genaue Ursache ist unbekannt.','The last step did not report completion. The exact cause is unknown.'),
 backup:t('Die Sicherung konnte nicht erstellt werden.','The backup could not be created.'),
 conflict:t('Eine weitere Änderung verhindert die Verarbeitung.','Another change prevents processing.'),
 ambiguous:t('Die Datei ist nicht eindeutig zugeordnet.','The file cannot be matched reliably.'),
 error:t('Die Verarbeitung wurde durch einen nicht näher bekannten Fehler unterbrochen.','Processing was interrupted by an unidentified error.'),
 offline:t('Keine Internetverbindung.','You are offline.'),
 network:t('Die Verbindung zum Server ist unterbrochen.','The connection to the server was interrupted.'),
 wait:t('Der Server hat nicht rechtzeitig geantwortet.','The server did not respond in time.'),
 auth:t('Die Sitzung oder die Sicherheitsprüfung ist abgelaufen. Lade die Seite neu und melde dich bei Bedarf wieder an.','Your session or security check expired. Reload the page and sign in again if needed.'),
 response:t('Der Server hat keine gültige Antwort gesendet.','The server did not return a valid response.')
};
function cause(code){
 if(/^http[45]\d\d$/.test(code))return t('Serverantwort','Server response')+' HTTP '+code.slice(4)+'.';
 return Object.hasOwn(text,code)?text[code]:text.error;
}
async function response(r,mode){
 let raw;
 try{raw=await r.text()}catch(e){if(e.name==='AbortError')throw e;throw Error(navigator.onLine?'network':'offline')}
 if(raw.trim()==='-1'||r.status===401||r.redirected&&r.url.includes('wp-login.php'))throw Error('auth');
 let parsed;
 try{parsed=JSON.parse(raw)}catch{}
 if(parsed?.success===false&&typeof parsed.data==='string'&&Object.hasOwn(text,parsed.data))throw Error(parsed.data);
 if(!r.ok)throw Error('http'+r.status);
 if(mode==='undo'&&parsed?.success&&parsed.data===true)return true;
 if(!parsed?.success||parsed.data===null||typeof parsed.data!=='object')throw Error('response');
 return parsed.data;
}
function failure(e){
 const code=e.name==='AbortError'?'wait':e.message;
 return cause(code)+' '+t('Der aktuelle Auftragsstand ist unbestätigt. Der Auftrag kann auf dem Server weiterlaufen.','Current job status is unconfirmed. The job may still be running on the server.');
}
const actions={
 pause:t('Pausiert','Paused'),stop:t('Beendet','Stopped'),resume:t('Fortgesetzt','Resumed')
};
const manual={
 pause:t('Über die Schaltfläche „Pause“ angehalten.','Paused using the Pause control.'),
 stop:t('Über die Schaltfläche „Beenden“ gestoppt.','Stopped using the Stop control.'),
 resume:t('Über die Schaltfläche „Fortsetzen“ wieder gestartet.','Restarted using the Resume control.')
};
function reason(event){
 if(!event)return t('Bei diesem älteren Auftrag wurden Grund und Zeitpunkt nicht aufgezeichnet.','This older job has no recorded reason or time.');
 if(event.reason==='manual')return manual[event.action];
 return (event.source==='cron'?t('Hintergrundauftrag · ','Background job · '):'')+cause(event.reason);
}
function node(parent,tag,value){
 const el=document.createElement(tag);el.textContent=value;parent.append(el);return el;
}
function render(host,job){
 const events=job.events||[],last=events[events.length-1];
 const paused=!!job.paused,stopped=job.stage==='stopped',active=['apply','scan'].includes(job.stage);
 const event=last?.action===(paused?'pause':'stop')?last:null;
 const prior=host.querySelector('.sbm-feedback'),open=prior?.querySelector('details')?.open;
 const warn=paused||stopped||job.stale||['missing','late'].includes(job.background);
 const hash=JSON.stringify([job.stage,paused,events,job.background,job.stale,job.skip_reasons,warn&&job.last_update,job.step_ms>=5000&&job.step_ms,job.step_ms>=5000&&job.step_items]);
 if(prior?.dataset.state===hash)return;
 const box=document.createElement('div');
 box.className='sbm-feedback'+(warn?' is-warning':'');box.dataset.state=hash;
 const heading=title=>node(box,'strong',title);
 const line=value=>node(box,'p',value);
 if(paused||stopped){
  const count=stopped&&job.total?' · '+number(job.checked)+' / '+number(job.total):'';
  heading((paused?t('Auftrag pausiert','Job paused'):t('Auftrag beendet','Job stopped'))+(event?.date?' · '+event.date:'')+count);
  line(reason(event));
  if(paused){
   if(event&&event.reason!=='manual')line(t('Prüfe die Ursache und den gespeicherten Stand vor dem Fortsetzen.','Check the cause and the saved progress before resuming.'));
   line(t('Die Verarbeitung ruht auch im Hintergrund. Erst „Fortsetzen“ startet sie wieder.','Background processing is paused too. Select Resume to continue.'));
  }else{
   line(t('Bisherige Änderungen bleiben erhalten. Für einen neuen Durchlauf ist eine neue Prüfung nötig.','Completed changes remain in place. Start a new scan for another run.'));
  }
 }else if(active){
  if(job.stale)heading(t('Seit mindestens drei Minuten kein neuer Stand','No new checkpoint for at least three minutes'));
  if(job.background==='missing')line(t('Kein Hintergrundlauf geplant. Lass diesen Tab geöffnet und prüfe WP-Cron.','No background run is scheduled. Keep this tab open and check WP-Cron.'));
  else if(job.background==='late')line(t('Der Hintergrundlauf ist überfällig. Lass diesen Tab geöffnet und prüfe WP-Cron.','The background run is overdue. Keep this tab open and check WP-Cron.'));
  else if(job.background==='external')line(t('Bei geschlossenem Tab ist ein externer Cron-Aufruf erforderlich.','An external cron runner is required when you close this tab.'));
  else if(job.background==='scheduled')line(t('Ein Hintergrundlauf ist geplant. Bei geschlossenem Tab hängt der Fortschritt von WP-Cron ab.','A background run is scheduled. Progress after closing this tab depends on WP-Cron.'));
  else line(t('Lass diesen Tab für die Verarbeitung geöffnet.','Keep this tab open for processing.'));
  if(warn&&job.last_update)line(t('Letzter gespeicherter Stand · ','Last saved progress · ')+job.last_update);
 }
 if(job.step_ms>=5000){
  line(t('Letzter Schritt · ','Last step · ')+number(job.step_items)+t(' Einträge in ',' items in ')+number(Math.round(job.step_ms/100)/10)+' s.');
 }
 if(job.skipped&&job.skip_reasons){
  const list=node(box,'details','');
  node(list,'summary',t('Gründe für übersprungene Einträge','Reasons for skipped items'));
  for(const [code,n] of Object.entries(job.skip_reasons))node(list,'p',number(n)+' × '+cause(code));
 }
 if(events.length>(paused||stopped?1:0)){
  const list=node(box,'details','');
  node(list,'summary',t('Letzte Ereignisse dieses Auftrags','Recent events for this job'));
  for(const e of [...events].reverse())node(list,'p',e.date+' · '+actions[e.action]+' · '+number(e.checked)+(e.total?' / '+number(e.total):'')+' — '+reason(e));
 }
 if(!box.childElementCount){prior?.remove();return}
 if(open&&box.querySelector('details'))box.querySelector('details').open=true;
 if(prior)prior.replaceWith(box);else host.append(box);
}
async function send(...args){
 try{return await fetch(...args)}catch(e){
  if(e.name==='AbortError')throw e;
  throw Error(navigator.onLine?'network':'offline');
 }
}
function delay(job){return Math.max(150,Math.min(2000,Math.round((job.step_ms||0)*0.15)))}
window.SBMFeedback={render,response,failure,cause,send,delay};
})();
