(function() {
 'use strict';
 const root=document.getElementById('approvalreadonly-root'); if(!root)return;
 const $=(id)=>document.getElementById(id);let current='/',selected=null;
 const incomingParams=new URLSearchParams(location.search);
 const requestedFileId=incomingParams.get('fileId');
 const requestedIntent=incomingParams.get('intent');
 const compactMode = !!requestedFileId && /^[1-9][0-9]{0,17}$/.test(requestedFileId);
 let returning=false;
 if(compactMode){root.classList.add('ar-compact');}
 const returnButton=$('ar-return');
 if(returnButton){returnButton.hidden=!compactMode;returnButton.addEventListener('click',goBack);}
 function goBack(){if(returning)return;returning=true;const ref=document.referrer;try{const u=new URL(ref);if(u.origin===location.origin && (/\/apps\/files|\/index.php\/apps\/files/.test(u.pathname))){location.assign(u.href);return}}catch(e){} location.assign(OC.generateUrl('/apps/files'));}

 const base=OC.generateUrl('/ocs/v2.php/apps/approvalreadonly/api/v1');
 function message(s){$('ar-message').textContent=s}
 function timestamp(value){return value?new Date(value*1000).toLocaleString('ru-RU'):'—'}
 function statusLabel(s){return !s.consistent?'Несогласованное состояние метки и базы':s.locked?'Зафиксирован: '+(s.lockerName||s.lockerUid||'неизвестен')+' · '+timestamp(s.lockedAt):'Файл доступен для фиксации'}
 async function request(url,method='GET',body) {
  const headers={'OCS-APIREQUEST':'true','Accept':'application/json','requesttoken':OC.requestToken};
  if(body!==undefined)headers['Content-Type']='application/json';
  const r=await fetch(url,{method,headers,credentials:'same-origin',body:body===undefined?undefined:JSON.stringify(body)});
  let j;try{j=await r.json()}catch(e){throw Error('Некорректный ответ сервера HTTP '+r.status)}
  if(!r.ok || (j.ocs && j.ocs.meta && j.ocs.meta.statuscode>=400))throw Error(j.ocs?.data?.error || 'HTTP '+r.status);
  return j.ocs?.data ?? j;
 }
 function pathFor(id){return base+'/files/'+encodeURIComponent(id)}
 function el(tag,text,klass){const x=document.createElement(tag);if(text!==undefined)x.textContent=text;if(klass)x.className=klass;return x}
 async function browse(path){
  message('Загрузка…');$('ar-actions').hidden=true;selected=null;
  try {
   const data=await request(base+'/browser?path='+encodeURIComponent(path));current=data.path;
   $('ar-path').textContent=current;$('ar-browser').replaceChildren();
   for(const x of data.items){const b=el('button',(x.folder?'📁 ':'📄 ')+x.name,'ar-entry');b.type='button';
    b.addEventListener('click',()=>{if(x.folder)browse(x.path);else choose(x)});$('ar-browser').appendChild(b)}
   if(data.items.length===0)$('ar-browser').appendChild(el('p','В этой папке нет файлов'));
   message('');
   if (requestedFileId && path==='/' && !selected) { await openRequestedFile(requestedFileId); }
  }catch(e){message('Ошибка загрузки: '+e.message)}
 }
 async function openRequestedFile(value) {
  if (!/^[1-9][0-9]{0,17}$/.test(value)) {message('Некорректный ID файла');return}
  try {
   const status=await request(pathFor(value));
   if (status.fileId !== Number(value) || typeof status.fileName !== 'string' || !status.fileName.trim()
       || typeof status.filePath !== 'string' || !status.filePath.startsWith('/')) {
    throw Error('Сервер не подтвердил имя и путь выбранного файла');
   }
   selected={id:Number(value),name:status.fileName,path:status.filePath};
   $('ar-selected').textContent=status.fileName + ' — ' + status.filePath;
   $('ar-reason').value='';
   $('ar-actions').hidden=false;
   $('ar-status').textContent=statusLabel(status);$('ar-lock').dataset.canLock=status.canLock?'1':'0';
   $('ar-lock').disabled=!status.canLock || !$('ar-reason').value.trim();$('ar-unlock').disabled=!status.canUnlock;
   if(compactMode){$('ar-reason-wrap').hidden=!status.canLock; $('ar-lock').hidden=!status.canLock; $('ar-unlock').hidden=!status.canUnlock; $('ar-compact-note').textContent=!status.consistent?'Несогласованное состояние: обратитесь к администратору':status.locked?(status.canUnlock?'Защиту можете снять только вы':'Защита установлена другим пользователем. Изменение и снятие запрещены.'):'Документ ещё не зафиксирован';}
   await loadHistory(Number(value));
   if (requestedIntent==='lock' && status.canLock) { $('ar-reason').focus(); }
   if (requestedIntent==='unlock' && status.canUnlock) { $('ar-unlock').focus(); }
   message('Выбран документ: '+status.fileName);
  } catch(e) { message('Не удалось открыть файл по ссылке: '+e.message) }
 }
 async function loadHistory(fileId) {
  const list=$('ar-history'),hint=$('ar-history-message');list.replaceChildren();hint.textContent='Загрузка истории…';
  try {
   const data=await request(pathFor(fileId)+'/history');
   const labels={lock:'Фиксация',unlock:'Снятие защиты'};
   for(const event of data.events || []) {
    const when=new Date(event.createdAt*1000).toLocaleString('ru-RU');
    const row=el('tr');
    for(const val of [when,labels[event.action]||event.action,event.actorName||event.actorUid,event.reason||'—']){row.appendChild(el('td',val))}
    list.appendChild(row);
   }
   hint.textContent=(data.events||[]).length?'Показаны последние 100 событий':'Для файла ещё нет записей';
  } catch(e) {hint.textContent='История недоступна: '+e.message}
 }
 async function choose(x){selected=x;$('ar-selected').textContent=x.name;$('ar-actions').hidden=false;$('ar-lock').disabled=true;$('ar-unlock').disabled=true;
  $('ar-status').textContent='Проверка статуса…';try {const s=await request(pathFor(x.id));
    $('ar-status').textContent=statusLabel(s);$('ar-reason').value='';
    $('ar-lock').dataset.canLock=s.canLock?'1':'0';$('ar-lock').disabled=!s.canLock || !$('ar-reason').value.trim();$('ar-unlock').disabled=!s.canUnlock;await loadHistory(x.id);
   }catch(e){$('ar-status').textContent='Ошибка: '+e.message}
 }
 async function act(which){if(!selected)return;
  if(which==='lock' && !$('ar-reason').value.trim()){message('Укажите основание фиксации');$('ar-reason').focus();return}
  if(!confirm(which==='lock'?'Зафиксировать документ? После этого нельзя будет его изменить.':'Снять установленную вами защиту?'))return;
  $('ar-lock').disabled=true;$('ar-unlock').disabled=true;message('Выполнение…');
  try{await request(pathFor(selected.id)+'/'+which,'POST',which==='lock'?{reason:$('ar-reason').value}:{});message(which==='lock'?'Документ зафиксирован':'Защита снята');if(compactMode){await openRequestedFile(String(selected.id));setTimeout(goBack,1200)}else{await choose(selected)}}
  catch(e){if(compactMode){await openRequestedFile(String(selected.id))}else{await choose(selected)}message('Операция отклонена: '+e.message)}
 }
 $('ar-up').addEventListener('click',()=>browse(current==='/'?'/':current.split('/').slice(0,-1).join('/')||'/'));
 $('ar-reload').addEventListener('click',()=>browse(current));
 $('ar-reason').addEventListener('input',()=>{$('ar-lock').disabled=$('ar-lock').dataset.canLock!=='1'||!$('ar-reason').value.trim()});
 $('ar-lock').addEventListener('click',()=>act('lock'));$('ar-unlock').addEventListener('click',()=>act('unlock'));
 if(compactMode){message('Загрузка выбранного файла…');openRequestedFile(requestedFileId)} else {browse('/');}
})();
