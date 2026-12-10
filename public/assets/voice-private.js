(() => {
'use strict';
const room=document.getElementById('private-call');
if(!room)return;
const start=document.getElementById('private-start'),stop=document.getElementById('private-stop'),status=document.getElementById('private-status'),audio=document.getElementById('private-audio'),clock=document.getElementById('private-clock');
let pc=null,stream=null,id=null,timer=null,busy=false,ended=false,qualityTimer=null;
let replay=null,liveSpeaking=false,livePreparing=false;
let voiceChannel=null,resumeTimer=null,resumeAttempts=0,resumePending=false,studentSpeaking=false,responseActive=false,voiceInterrupted=false,closingCall=false;
const resumeButton=document.createElement('button');resumeButton.type='button';resumeButton.className='primary';resumeButton.textContent='Continuar explicación';resumeButton.disabled=true;resumeButton.hidden=true;stop.before(resumeButton);
function cancelResume(){clearTimeout(resumeTimer);resumeTimer=null;resumePending=false;}
function updateResume(){const active=!!id&&!ended;const canResume=active&&voiceInterrupted&&!studentSpeaking&&!responseActive&&!liveSpeaking&&!livePreparing&&voiceChannel?.readyState==='open';resumeButton.hidden=!canResume;resumeButton.disabled=!canResume;start.hidden=active||busy||closingCall||placementMode&&!placementProfile;stop.hidden=!active;}

function resumeExplanation(automatic=false){
 if(!id||ended||studentSpeaking||responseActive||liveSpeaking||livePreparing||voiceChannel?.readyState!=='open')return;
 if(automatic&&resumeAttempts>=2)return;
 cancelResume();voiceInterrupted=false;if(automatic)resumeAttempts++;else resumeAttempts=0;
 livePreparing=true;responseActive=true;updateResume();
 try{voiceChannel.send(JSON.stringify({type:'response.create',response:{instructions:'Resume the current explanation or interview from the last unfinished thought without repeating the introduction. Use short complete sentences. Finish the interrupted sentence naturally, then continue the same topic. Do not restart the lesson or change its objective. If a question was already completed, ask the learner to respond instead of giving the answer.'}}));status.textContent='Emma está retomando la conversación…';diagnostic(automatic?'Recuperación automática de respuesta':'Continuación solicitada por el estudiante');}
 catch(e){livePreparing=false;responseActive=false;voiceInterrupted=true;updateResume();status.textContent='No se pudo retomar la explicación.';}
}
function scheduleResume(){
 clearTimeout(resumeTimer);if(!resumePending||ended||!id||studentSpeaking||responseActive||liveSpeaking||livePreparing||resumeAttempts>=2)return;
 resumeTimer=setTimeout(()=>{if(resumePending)resumeExplanation(true);},1200);
}
resumeButton.onclick=()=>resumeExplanation(false);

function revealReading(node){
 const viewport=node.closest('#private-transcript');
 if(viewport&&viewport.scrollHeight>viewport.clientHeight){
  const r=node.getBoundingClientRect(),v=viewport.getBoundingClientRect();
  if(r.top<v.top+10||r.bottom>v.bottom-12)viewport.scrollTop+=r.top-v.top-35;
 }
}

const speechAvailable=typeof window.speechSynthesis!=='undefined'&&typeof window.SpeechSynthesisUtterance==='function';
const replayStatus=document.createElement('span');replayStatus.className='sentence-audio-status';replayStatus.setAttribute('role','status');replayStatus.setAttribute('aria-live','polite');room.append(replayStatus);
const replayIcon='<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4V5Z"/><path d="M15 9a4 4 0 0 1 0 6M18 6a8 8 0 0 1 0 12"/></svg>';
const replayStopIcon='<svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><rect x="7" y="7" width="10" height="10" rx="1.5"/></svg>';
function resetReplay(state){
 if(replay!==state)return;
 replay=null;state.button.closest('.sentence-audio-line')?.querySelector('.sentence-audio-text')?.classList.remove('reading-replay-active');
 state.button.innerHTML=replayIcon;state.button.setAttribute('aria-pressed','false');state.button.title='Escuchar oración';
 if(!ended&&stream===state.stream)for(const [track,enabled] of state.tracks){if(track.readyState==='live')track.enabled=enabled;}
}
function cancelReplay(){
 const current=replay;if(!current)return;
 resetReplay(current);window.speechSynthesis.cancel();
}
function playSentence(text,button){
 if(!speechAvailable)return;
 if(replay?.button===button){cancelReplay();replayStatus.textContent='Reproducción detenida.';return;}
 if(busy||(id&&(liveSpeaking||livePreparing))){replayStatus.textContent='Esperá a que Emma termine de hablar para escuchar esta oración.';return;}
 cancelReplay();
 const utterance=new SpeechSynthesisUtterance(text);utterance.lang='en-GB';utterance.rate=Math.min(1,teacherSpeed());utterance.pitch=1;
 const voices=window.speechSynthesis.getVoices();
 const voice=voices.find(v=>v.localService&&/^en-GB$/i.test(v.lang))||voices.find(v=>/^en-GB$/i.test(v.lang))||voices.find(v=>v.localService&&/^en(?:-|$)/i.test(v.lang))||voices.find(v=>/^en(?:-|$)/i.test(v.lang));
 if(voice){utterance.voice=voice;utterance.lang=voice.lang;}
 const tracks=id&&stream?stream.getAudioTracks().map(t=>[t,t.enabled]):[];
 for(const [track] of tracks)track.enabled=false;
 const state={button,utterance,tracks,stream};replay=state;
 button.innerHTML=replayStopIcon;button.setAttribute('aria-pressed','true');button.title='Detener reproducción';
 replayStatus.textContent='Reproduciendo oración.'+(tracks.length?' Micrófono de la clase pausado temporalmente.':'');
 const line=button.closest('.sentence-audio-line')?.querySelector('.sentence-audio-text');
 utterance.onstart=()=>{if(replay!==state||!line)return;line.classList.add('reading-replay-active');revealReading(line);};
 utterance.onend=()=>{if(replay===state){resetReplay(state);replayStatus.textContent='Reproducción finalizada.';}};
 utterance.onerror=()=>{if(replay===state){resetReplay(state);replayStatus.textContent='No se pudo reproducir el audio. Verificá las voces del navegador.';}};
 try{window.speechSynthesis.speak(utterance);}catch{resetReplay(state);replayStatus.textContent='El navegador no pudo iniciar la reproducción.';}
}
function appendPlayableSentence(parent,text,corrections,highlights,playable=true){
 const line=document.createElement('div');line.className='sentence-audio-line';
 const words=document.createElement('p');words.className='sentence-audio-text';words.lang='en';highlightWords(words,text,corrections,highlights);line.append(words);
 if(speechAvailable&&playable){const button=document.createElement('button');button.type='button';button.className='sentence-audio-button';button.innerHTML=replayIcon;button.title='Escuchar oración';button.setAttribute('aria-label','Escuchar o detener esta oración');button.setAttribute('aria-pressed','false');button.addEventListener('click',()=>playSentence(text,button));line.append(button);}
 parent.append(line);
}
if(speechAvailable)window.speechSynthesis.getVoices();else replayStatus.textContent='La reproducción por oración no está disponible en este navegador.';

async function request(body){
 const res=await fetch('/api/voice-private.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':room.dataset.csrf},body:JSON.stringify(body)});
 const data=await res.json();
 if(!res.ok)throw new Error(data.error||'Error de conexión');
 return data;
}
const diagnostics=document.createElement('details');
diagnostics.innerHTML='<summary>Diagnóstico de conexión</summary><pre style="white-space:pre-wrap;overflow-wrap:anywhere;font-size:12px"></pre>';
room.append(diagnostics);
const diagnosticLines=[];
function diagnostic(message){
 diagnosticLines.push(new Date().toLocaleTimeString()+' · '+message);
 if(diagnosticLines.length>80)diagnosticLines.shift();
 diagnostics.querySelector('pre').textContent=diagnosticLines.join('\n');
}
const quality=document.createElement('p');quality.className='status';quality.textContent='Audio: sin mediciones todavía.';quality.setAttribute('role','status');audio.after(quality);
let previousAudio=null;
async function measureAudio(connection){
 try{
  const stats=await connection.getStats();
  if(pc!==connection||ended)return;
  const report=[...stats.values()].find(r=>r.type==='inbound-rtp'&&(r.kind==='audio'||r.mediaType==='audio'));
  if(!report)return;
  const codec=stats.get(report.codecId);
  const prior=previousAudio;previousAudio=report;
  if(!prior||prior.id!==report.id)return;
  const received=report.packetsReceived-prior.packetsReceived;
  const lost=Math.max(0,(report.packetsLost??0)-(prior.packetsLost??0));
  const loss=received+lost>0?(100*lost/(received+lost)).toFixed(1):'n/d';
  const jitter=Number.isFinite(report.jitter)?Math.round(report.jitter*1000)+' ms':'n/d';
  const samples=(report.totalSamplesReceived??0)-(prior.totalSamplesReceived??0);
  const concealed=(report.concealedSamples??0)-(prior.concealedSamples??0);
  const conceal=samples>0&&Number.isFinite(report.concealedSamples)?(100*Math.max(0,concealed)/samples).toFixed(1)+'%':'n/d';
  const bufferCount=(report.jitterBufferEmittedCount??0)-(prior.jitterBufferEmittedCount??0);
  const delay=bufferCount>0?Math.round(1000*((report.jitterBufferDelay??0)-(prior.jitterBufferDelay??0))/bufferCount)+' ms':'n/d';
  const msg=(codec?.mimeType||'Códec sin identificar')+' · pérdida '+loss+(loss==='n/d'?'':'%')+' · jitter '+jitter+' · muestras reconstruidas '+conceal+' · búfer '+delay;
  quality.textContent=msg;diagnostic('Audio recibido: '+msg);
 }catch{quality.textContent='No se pudieron medir las estadísticas de audio.';}
}
const transcript=document.getElementById('private-transcript');
const dictionary=document.createElement('aside');dictionary.className='word-dictionary';dictionary.hidden=true;dictionary.setAttribute('aria-label','Traducción de la selección');dictionary.setAttribute('role','region');
const dictionaryTitle=document.createElement('strong'),dictionaryResult=document.createElement('p'),dictionaryClose=document.createElement('button'),dictionaryTranslate=document.createElement('button');
dictionaryResult.setAttribute('role','status');dictionaryClose.type='button';dictionaryClose.textContent='Cerrar';dictionaryClose.setAttribute('aria-label','Cerrar traducción');dictionaryTranslate.type='button';dictionaryTranslate.textContent='Traducir';
dictionary.append(dictionaryTitle,dictionaryResult,dictionaryTranslate,dictionaryClose);document.body.append(dictionary);
let dictionaryVersion=0,dictionarySelection='',dictionaryTimer=null;
const dictionaryCache=new Map();
function closeDictionary(){dictionaryVersion++;dictionary.hidden=true;dictionarySelection='';clearTimeout(dictionaryTimer);}
dictionaryClose.addEventListener('click',closeDictionary);
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeDictionary();});
async function lookupSelection(){
 const word=dictionarySelection;if(!word)return;
 const version=++dictionaryVersion;dictionaryTranslate.disabled=true;dictionaryResult.textContent='Traduciendo…';
 try{
  let translation=dictionaryCache.get(word);
  if(!translation){const data=await request({action:'translate',text:word});translation=data.translation;if(typeof translation!=='string'||!translation.trim())throw Error('Traducción no disponible');if(dictionaryCache.size>=200)dictionaryCache.delete(dictionaryCache.keys().next().value);dictionaryCache.set(word,translation);}
  if(version===dictionaryVersion&&!dictionary.hidden){dictionaryResult.textContent=translation;dictionaryTranslate.hidden=true;}
 }catch(e){if(version===dictionaryVersion&&!dictionary.hidden){dictionaryResult.textContent=e.message;dictionaryTranslate.hidden=false;}}
 finally{if(version===dictionaryVersion)dictionaryTranslate.disabled=false;}
}
dictionaryTranslate.addEventListener('click',()=>void lookupSelection());
function inspectSelection(){
 const selection=window.getSelection();
 if(!selection||selection.isCollapsed||!selection.rangeCount)return;
 const value=selection.toString().trim().replace(/\s+/g,' ');
 if(!value||value.length>140||value.split(' ').length>12)return;
 const range=selection.getRangeAt(0);
 const element=node=>node.nodeType===1?node:node.parentElement;
 const first=element(range.startContainer)?.closest('.transcript-turn');
 const last=element(range.endContainer)?.closest('.transcript-turn');
 if(!first||first!==last||!first.closest('#private-transcript, .notebook-dialogue'))return;
 if(dictionarySelection===value&&!dictionary.hidden)return;
 dictionaryVersion++;dictionarySelection=value;dictionaryTitle.textContent=value;dictionaryResult.textContent='';dictionaryTranslate.hidden=false;dictionaryTranslate.disabled=false;
 dictionary.hidden=false;
 const rect=range.getBoundingClientRect();const w=dictionary.offsetWidth,h=dictionary.offsetHeight;
 dictionary.style.left=Math.max(8,Math.min(rect.left,window.innerWidth-w-8))+'px';
 dictionary.style.top=Math.max(8,Math.min(rect.bottom+8,window.innerHeight-h-8))+'px';
 void lookupSelection();
}
document.addEventListener('pointerup',e=>{if(dictionary.contains(e.target))return;clearTimeout(dictionaryTimer);dictionaryTimer=setTimeout(inspectSelection,180);});
document.addEventListener('keyup',e=>{if(e.shiftKey||e.key==='Shift'){clearTimeout(dictionaryTimer);dictionaryTimer=setTimeout(inspectSelection,180);}});
document.addEventListener('selectionchange',()=>{clearTimeout(dictionaryTimer);dictionaryTimer=setTimeout(inspectSelection,350);});

const levelSelect=document.getElementById('private-level'),durationSelect=document.getElementById('private-duration'),guide=document.getElementById('private-guide');
let previewVersion=0,selectedDialogue=null,expandedUnit=null,previewPending=false;
const voiceSelect=document.getElementById('private-voice');
function teacherVoice(){return 'verse';}
function teacherSpeed(){return 0.8;}
function updateClassPlan(plan){const selection=document.getElementById('private-dialogue-selected');if(selection)selection.textContent=plan.dialogue?.title||plan.title;renderRoute(plan);}

function paragraph(parent,tag,content,cls){
 const e=document.createElement(tag);e.textContent=content||'';if(cls)e.className=cls;parent.append(e);return e;
}
function bilingual(parent,title,items){
 if(!Array.isArray(items)||!items.length)return;
 paragraph(parent,'h4',title);
 const list=document.createElement('dl');list.className='guide-pairs';
 for(const item of items){paragraph(list,'dt',item.english);paragraph(list,'dd',item.spanish);}
 parent.append(list);
}
function updateAcademyProgress(plan){
 const level=document.getElementById('academy-level'),meter=document.getElementById('academy-progress'),label=document.getElementById('academy-progress-label');
 if(level)level.textContent=plan.level;
 if(meter){meter.max=plan.total||1;meter.value=plan.completed??0;meter.setAttribute('aria-label','Unidades dominadas');}
 if(label)label.textContent=(plan.completed??0)+' de '+plan.total+' unidades dominadas';
}
const academyLinks=[...document.querySelectorAll('[data-academy-nav]')];
const academyViews={classroom:['Clase virtual','Conversá con Emma y avanzá a tu ritmo.'],placement:['Evaluación de nivel','Conocé tu punto de partida.'],'learning-path':['Mi progreso','Consultá tu ruta de aprendizaje.'],learning:['Mi cuaderno','Repasá tus conversaciones y correcciones.'],settings:['Ajustes','Configurá tu micrófono y consultá el consumo.']};
function markAcademySection(name){
 if(!Object.hasOwn(academyViews,name))name='classroom';
 if((id||busy||closingCall)&&name!=='classroom')name='classroom';
 for(const link of academyLinks){if(link.dataset.academyNav===name)link.setAttribute('aria-current','location');else link.removeAttribute('aria-current');}
 const workspace=document.querySelector('.academy-workspace');workspace.dataset.view=name;
 const title=document.getElementById('academy-view-title'),description=document.getElementById('academy-view-description');
 title.textContent=academyViews[name][0];description.textContent=academyViews[name][1];
 for(const key of ['placement','learning-path','learning','settings']){const node=document.getElementById(key);if(node)node.hidden=key!==name;}
 for(const node of room.querySelectorAll(':scope > .teacher-panel,:scope > .chat-panel'))node.hidden=name!=='classroom';
 room.hidden=!['classroom','learning-path','learning'].includes(name);
}
function openAcademySection(name){markAcademySection(name);const actual=document.querySelector('.academy-workspace').dataset.view;if(location.hash!=='#'+actual)history.replaceState(null,'','#'+actual);}
for(const link of academyLinks)link.addEventListener('click',event=>{event.preventDefault();openAcademySection(link.dataset.academyNav);});
window.addEventListener('hashchange',()=>openAcademySection(location.hash.slice(1)||'classroom'));
markAcademySection(location.hash.slice(1)||'classroom');
function renderRoute(plan){
 if(plan)updateAcademyProgress(plan);
 const target=document.getElementById('private-route');if(!target||!plan?.route)return;
 target.replaceChildren();
 const mastered=plan.route.filter(u=>u.status==='achieved').length;
 const visited=plan.visited??0;
 const header=document.createElement('div');header.className='route-overview';
 const level=document.createElement('div');paragraph(level,'small','NIVEL ACTUAL','route-kicker');paragraph(level,'strong',plan.level,'route-level');header.append(level);
 const stats=document.createElement('div');stats.className='route-stats';paragraph(stats,'strong',mastered+' de '+plan.total+' unidades dominadas');paragraph(stats,'small',visited+' unidades estudiadas · '+Math.round(mastered/Math.max(1,plan.total)*100)+' % de dominio','muted');header.append(stats);target.append(header);
 const meter=document.createElement('progress');meter.max=plan.total||1;meter.value=mastered;meter.setAttribute('aria-label','Unidades dominadas');target.append(meter);
 paragraph(target,'p','Emma organiza las clases y los refuerzos según tu aprendizaje.','route-hint');
 const list=document.createElement('ol');list.className='mastery-route';
 for(const [index,unit] of plan.route.entries()){
  const achieved=unit.status==='achieved',current=!!unit.current,studied=unit.status==='studied';
  const item=document.createElement('li');item.className='mastery-step'+(achieved?' mastery-achieved':'')+(current?' mastery-current':'');
  const marker=document.createElement('span');marker.className='mastery-marker';marker.setAttribute('aria-hidden','true');marker.textContent=achieved?'✓':String(index+1).padStart(2,'0');item.append(marker);
  const detail=document.createElement('div');detail.className='mastery-detail';paragraph(detail,'strong',unit.title);paragraph(detail,'p',unit.objective);if(unit.attempts)paragraph(detail,'small',unit.attempts+' '+(unit.attempts===1?'conversación':'conversaciones'),'muted');if(current&&unit.feedback)paragraph(detail,'p',unit.feedback,'route-focus');item.append(detail);
  const state=achieved?(current?'Dominada · repaso':'Dominada'):current?(studied?'Unidad actual · refuerzo':'Unidad actual'):studied?'En aprendizaje':'Pendiente';
  paragraph(item,'span',state,'mastery-status');
  if(current)item.setAttribute('aria-current','step');
  list.append(item);
 }
 target.append(list);
 const next=document.createElement('section');next.className='route-next';
 paragraph(next,'small','PRÓXIMO DIÁLOGO','route-kicker');paragraph(next,'strong',plan.dialogue?.title||plan.title);
 paragraph(next,'p',plan.recommendation_reason||'Seleccionado por Emma según tu progreso.');
 if(plan.learning_focus)paragraph(next,'p','Objetivo de refuerzo: '+plan.learning_focus,'route-focus');
 target.append(next);
 paragraph(target,'p',(plan.dialogues_completed??0)+' diálogos distintos practicados · '+(plan.dialogue_attempts??0)+' conversaciones en este nivel.','route-hint');
 if(plan.journey?.length){
  const history=document.createElement('details');history.className='route-journey';
  const heading=document.createElement('summary');heading.textContent='Historial de tu recorrido';history.append(heading);
  const labels={achieved:'Objetivo demostrado',needs_review:'Requiere refuerzo',insufficient_evidence:'Evidencia insuficiente'};
  for(const visit of plan.journey){
   const entry=document.createElement('div');entry.className='route-visit';
   paragraph(entry,'strong',visit.title);paragraph(entry,'small',new Date(visit.date).toLocaleDateString('es-AR')+' · '+(labels[visit.status]||'Practicado'),'muted');
   if(visit.next)paragraph(entry,'p',visit.next);history.append(entry);
  }
  target.append(history);
 }
}
function lessonPhoto(topic,unitId){
 const t=String(topic||'').toLowerCase();
 const scenes=[
 [/airport|flight|airline|boarding|aeropuerto|vuelo/,'scene-airport.jpg'],
 [/café|cafe|coffee|bakery|bakery|coffee shop|cafetería/,'scene-cafe.jpg'],
 [/restaurant|dinner|lunch|meal|menu|food|comida/,'scene-restaurant.jpg'],
 [/hotel|reception|accommodation|check.in/,'scene-hotel.jpg'],
 [/family|sibling|parent|pet|relative|familia/,'scene-family.jpg'],
 [/shopping|shop|supermarket|clothing|purchase|compras|price/,'scene-shopping.jpg'],
 [/station|train|direction|neighbourhood|transport|bus|pharmacy|estación/,'scene-station.jpg'],
 [/weekend|holiday|birthday|hobby|sport|leisure|party|vacation/,'scene-weekend.jpg'],
 [/plan|future|goal|schedule|timetable|appointment|project/,'scene-plans.jpg'],
 [/work|office|job|business|meeting|interview|career|negotiat|presentation|report|professional|colleague/,'scene-workday.jpg'],
 [/routine|habit|daily life|morning|present simple/,'units/a1-present-simple.jpg'],
 [/read|book|study|academic|research|learn|school|classmate/,'reading-room-v1.webp'],
 [/conversation|introduc|question|friend|someone|language|discuss|debate|opinion/,'conversation-v2-1280.webp']
 ];
 for(const [pattern,filename] of scenes){if(pattern.test(t))return filename;}
 if(unitId==='A1-02')return 'units/a1-present-simple.jpg';
 return 'learning-together-v1.webp';
}
function lessonImage(topic,unitId,kind){
 const figure=document.createElement('figure');figure.className='lesson-photo lesson-photo-'+kind;
 const img=document.createElement('img');img.src='/assets/images/'+lessonPhoto(topic,unitId);img.alt='Imagen ilustrativa del contexto de aprendizaje';img.loading='lazy';img.decoding='async';// Keep the original photograph's aspect ratio, including on wide monitors.
 const limit=kind==='hero'?320:kind==='practice'?260:240;
 const height=kind==='hero'?180:kind==='practice'?160:140;
 figure.style.cssText='display:block!important;position:static!important;width:100%!important;max-width:'+limit+'px!important;height:auto!important;min-height:0!important;max-height:none!important;aspect-ratio:auto!important;margin:0 auto!important;overflow:visible!important;background:transparent!important;';
 img.style.cssText='display:block!important;position:static!important;width:auto!important;height:auto!important;max-width:100%!important;max-height:'+height+'px!important;min-height:0!important;min-width:0!important;aspect-ratio:auto!important;object-fit:contain!important;object-position:center!important;margin:0 auto!important;border-radius:8px;';
 img.addEventListener('error',()=>figure.remove(),{once:true});
 figure.append(img);
 return figure;
}
function guideCard(grid,number,title,kind=''){
 const section=document.createElement('section');section.className='lesson-card '+kind;
 const header=document.createElement('header');header.className='lesson-card-heading';
 paragraph(header,'span',number,'lesson-card-index');paragraph(header,'h4',title);section.append(header);grid.append(section);return section;
}
function guideExamples(section,items){
 const list=document.createElement('div');list.className='lesson-examples';
 const seen=new Set();
 for(const item of items||[]){
  if(!item?.english||seen.has(item.english))continue;seen.add(item.english);
  const example=document.createElement('div');example.className='lesson-example';
  const en=paragraph(example,'p',item.english,'lesson-example-en');en.lang='en';
  const es=paragraph(example,'p',item.spanish,'lesson-example-es');es.lang='es';list.append(example);
 }
 section.append(list);
}
function guideVocabulary(section,items){
 const list=document.createElement('dl');list.className='lesson-vocabulary';
 for(const item of items||[]){
  if(!item?.english)continue;
  const pair=document.createElement('div');paragraph(pair,'dt',item.english);paragraph(pair,'dd',item.spanish);list.append(pair);
 }
 section.append(list);
}
function renderGuide(target,plan,summary){
 if(!target)return;target.replaceChildren();target.classList.add('lesson-guide-v2');
 const labels={achieved:'Objetivo demostrado',needs_review:'Objetivo en desarrollo',insufficient_evidence:'Evidencia insuficiente'};
 if(plan){
  const hero=document.createElement('header');hero.className='lesson-hero';
  const main=document.createElement('div');main.className='lesson-hero-main';
  paragraph(main,'p','MYTEACHER ACADEMY  /  '+plan.level+'  /  '+plan.id,'lesson-kicker');
  paragraph(main,'h3',plan.title);paragraph(main,'p',plan.objective,'lesson-objective');
  if(plan.dialogue)paragraph(main,'p','CONVERSATION · '+plan.dialogue.title,'lesson-dialogue-label');
  const stats=document.createElement('div');stats.className='lesson-hero-stats';
  paragraph(stats,'small','UNIDADES ESTUDIADAS');paragraph(stats,'strong',(plan.visited??0)+' / '+plan.total);
  paragraph(stats,'small',plan.completed+' objetivos demostrados');
  const progress=document.createElement('progress');progress.max=plan.total||1;progress.value=plan.visited??0;progress.setAttribute('aria-label','Unidades estudiadas');stats.append(progress);
  main.append(stats);hero.append(main,lessonImage(plan.title+' '+plan.objective,plan.id,'hero'));target.append(hero);
  if(target===guide){const selection=document.getElementById('private-dialogue-selected');if(selection)selection.textContent=plan.dialogue?.title||plan.title;renderRoute(plan);}
  const grid=document.createElement('div');grid.className='lesson-guide-grid lesson-study-flow';target.append(grid);
  const theory=guideCard(grid,'01','Concepto de hoy','lesson-theory');
  if(plan.theory){
   const en=paragraph(theory,'p',plan.theory.explanation_english,'lesson-theory-en');en.lang='en';
   const es=paragraph(theory,'p',plan.theory.explanation_spanish,'lesson-theory-es');es.lang='es';
  }else paragraph(theory,'p',plan.objective);
  const rule=guideCard(grid,'02','Regla gramatical','lesson-rule');
  paragraph(rule,'p',plan.grammar,'lesson-formula');
  const examples=guideCard(grid,'03','Ejemplos en contexto','lesson-example-card');
  guideExamples(examples,[...(plan.examples||[]),...(plan.theory?.examples||[])]);
  if(plan.theory?.common_error){
   const errors=guideCard(grid,'04','Error frecuente','lesson-error-card');
   const wrong=document.createElement('div');wrong.className='lesson-error-line';paragraph(wrong,'small','EVITÁ ESTA FORMA');const mark=paragraph(wrong,'mark',plan.theory.common_error.wrong,'correction-highlight');mark.lang='en';
   const right=document.createElement('div');right.className='lesson-correct-line';paragraph(right,'small','FORMA CORRECTA');paragraph(right,'p',plan.theory.common_error.correct,'correction-answer');
   errors.append(wrong,right);
  }
  const vocab=guideCard(grid,'05','Vocabulario clave','lesson-vocab-card');guideVocabulary(vocab,plan.vocabulary);
  const practice=guideCard(grid,'06','Tu práctica con Emma','lesson-practice-card');
  const practiceBody=document.createElement('div');practiceBody.className='lesson-practice-body';const practiceText=document.createElement('div');practiceText.className='lesson-practice-text';paragraph(practiceText,'h5',plan.dialogue?.title||plan.title);
  paragraph(practiceText,'p',plan.dialogue?.description||plan.theory?.oral_task||plan.objective);if(plan.theory?.oral_task&&plan.dialogue)paragraph(practiceText,'p',plan.theory.oral_task,'lesson-oral-task');
  const stages=document.createElement('div');stages.className='lesson-stages';
  for(const name of ['Teoría','Práctica oral','Evaluación'])paragraph(stages,'span',name);practiceText.append(stages);
  if(plan.phase_seconds){const minutes=Math.round((plan.phase_seconds.theory||0)/60*10)/10;paragraph(practiceText,'p','Teoría orientativa: '+minutes+' min','lesson-meta');}practiceBody.append(practiceText);if(lessonPhoto(plan.dialogue?.title||plan.title,plan.id)!==lessonPhoto(plan.title+' '+plan.objective,plan.id))practiceBody.append(lessonImage(plan.dialogue?.title||plan.title,plan.id,'practice'));practice.append(practiceBody);
  if(plan.review||plan.course_review){const review=guideCard(grid,'07','Repaso inteligente','lesson-review-card');if(plan.review)paragraph(review,'p',plan.review);if(plan.course_review)paragraph(review,'p','Nueva situación práctica: aplicá lo aprendido con ejemplos diferentes.');}
 }
 if(summary?.theory?.length){
  const recap=document.createElement('section');recap.className='lesson-recap';paragraph(recap,'h3','Lo trabajado en la conversación');
  const grid=document.createElement('div');grid.className='lesson-guide-grid';
  for(const [i,item] of summary.theory.entries()){
   const section=guideCard(grid,String(i+1).padStart(2,'0'),item.title,'lesson-recap-topic');paragraph(section,'p',item.rule);
   if(item.structure)paragraph(section,'p',item.structure,'lesson-formula');
   if(item.examples?.length){paragraph(section,'h5','Ejemplos');guideExamples(section,item.examples);}
   if(item.vocabulary?.length){paragraph(section,'h5','Vocabulario');guideVocabulary(section,item.vocabulary);}
  }recap.append(grid);target.append(recap);
 }
 if(summary?.unit_status||summary?.next){
  const outcome=document.createElement('section');outcome.className='lesson-outcome';
  paragraph(outcome,'h4','Resultado y próximo paso');
  if(summary.unit_status)paragraph(outcome,'strong',labels[summary.unit_status]||summary.unit_status);
  if(summary.next)paragraph(outcome,'p',summary.next);target.append(outcome);
 }
 if(!plan&&!summary?.theory?.length)paragraph(target,'p','No hay guía teórica para esta conversación anterior.');
}
let placementProfile=null,adaptiveMode=true,placementBusy=false,placementMode=false,placementQuota=null;
const placementSeconds=300;
const placementHost=document.getElementById('private-placement');
function showPlacement(questions,profile){
 if(!placementHost)return;
 placementHost.replaceChildren();
 paragraph(placementHost,'h2','Evaluación oral de nivel');
 if(profile){
  paragraph(placementHost,'strong','Nivel inicial estimado: '+profile.level,'placement-level');
  paragraph(placementHost,'p',profile.feedback);
  for(const p of profile.priorities||[])paragraph(placementHost,'p','• '+p,'muted');
 }
 paragraph(placementHost,'p','Conversá con Emma en inglés. Ella comenzará con preguntas sencillas y ajustará la dificultad a tus respuestas. La entrevista dura 5 minutos. No necesitás escribir.','muted');
 paragraph(placementHost,'p','El nivel es orientativo, basado en la conversación transcrita. No certifica pronunciación ni comprensión auditiva por separado.','muted');
 const quota=placementQuota;
 const allowed=Array.isArray(quota?.allowed_seconds)?quota.allowed_seconds:[];
 paragraph(placementHost,'p',quota?.unlimited?'Sin límite diario de minutos en testing.':'Consultando disponibilidad de la evaluación.','muted');
 paragraph(placementHost,'strong','Duración de la evaluación: 5 minutos.');
 const button=document.createElement('button');button.type='button';button.className='primary';button.style.margin='8px';button.textContent=profile?'Reevaluar nivel con Emma':'Iniciar evaluación oral';button.id='private-placement-start';
 button.disabled=!allowed.includes(placementSeconds)||!!id||busy||ended||start.dataset.enabled!=='1';
 button.onclick=()=>{if(busy||id||ended||previewPending||!allowed.includes(placementSeconds))return;placementMode=true;button.disabled=true;startConversation(true);};
 placementHost.append(button);
 const refresh=document.createElement('button');refresh.type='button';refresh.textContent='Actualizar disponibilidad';refresh.disabled=!!id||busy||ended;refresh.onclick=()=>{if(!busy&&!id&&!ended)void loadPlacement();};placementHost.append(refresh);
}
async function loadPlacement(){
 start.disabled=true;
 try{const data=await request({action:'placement_status'});placementProfile=data.profile;placementQuota=data.quota||null;if(durationSelect){const allowed=placementQuota?.class_seconds||[];for(const option of durationSelect.options)option.disabled=!allowed.includes(Number(option.value));if(!allowed.includes(Number(durationSelect.value))&&allowed.length)durationSelect.value=String(allowed[0]);}showPlacement(data.questions,placementProfile);await previewGuide();}
 catch(e){status.textContent='No se pudo cargar la evaluación: '+e.message;}
}
async function evaluatePlacement(call){
 if(!placementHost)return;
 placementHost.replaceChildren();paragraph(placementHost,'h2','Evaluación oral de nivel');const message=paragraph(placementHost,'p','Emma está analizando las respuestas de tu entrevista.','muted');message.setAttribute('role','status');
 try{
  const data=await request({action:'placement_submit',id:call});placementProfile=data.profile;placementQuota=null;showPlacement([],placementProfile);
  const next=document.createElement('button');next.type='button';next.className='primary';next.textContent='Comenzar mi ruta de aprendizaje';next.onclick=()=>location.reload();placementHost.append(next);status.textContent='Evaluación completada. Tu ruta está lista.';
 }catch(e){
  message.textContent=e.message;const retry=document.createElement('button');retry.type='button';retry.textContent='Volver a la evaluación';retry.onclick=()=>location.reload();placementHost.append(retry);
 }
 markAcademySection('placement');placementHost.scrollIntoView({block:'start',behavior:'smooth'});
}
async function previewGuide(){
 if(busy||id||ended)return;
 const version=++previewVersion;previewPending=true;start.disabled=true;
 try{
  const data=await request(adaptiveMode?{action:'adaptive',seconds:900}:{action:'curriculum',level:levelSelect?.value||'B1',seconds:900,dialogue:selectedDialogue});
  if(version===previewVersion&&!busy&&!id&&!ended){if(data.plan){if(levelSelect)levelSelect.value=data.plan.level;updateClassPlan(data.plan);status.textContent='Emma ha seleccionado tu próxima clase.';}else{status.textContent='Completá la evaluación inicial para iniciar tu ruta.';document.getElementById('private-route')?.replaceChildren(document.createTextNode('Tu ruta se generará después de la evaluación.'));}}
 }catch(e){if(version===previewVersion&&!busy&&!id&&!ended)status.textContent='No se pudo cargar la ruta: '+e.message;}finally{if(version===previewVersion){previewPending=false;if(!busy&&!id&&!ended)start.disabled=start.dataset.enabled!=='1'||(adaptiveMode&&!placementProfile)||!(placementQuota?.class_seconds||[]).includes(900);if(!placementProfile){status.textContent='Primero completá la evaluación de nivel desde el menú.';}if(placementProfile&&!(placementQuota?.class_seconds||[]).includes(900))status.textContent='La clase de 15 minutos no está habilitada por la configuración del servidor. Actualizá la disponibilidad.';}}
}
levelSelect?.addEventListener('change',()=>{selectedDialogue=null;expandedUnit=null;void previewGuide();});
durationSelect?.addEventListener('change',()=>void previewGuide());
void loadPlacement();
const turns=new Map();

let activePlan=null;
let notebookQueue=Promise.resolve();
let savedKeys=new Set();
const notebookStatus=document.createElement('p');notebookStatus.className='muted';notebookStatus.setAttribute('role','status');notebookStatus.textContent='La conversación escrita se guardará durante la clase.';transcript?.after(notebookStatus);
const encoder=new TextEncoder();
function snapshot(turn){return {key:turn.key,seq:turn.seq,role:turn.role,text:turn.failed?'':turn.raw,complete:!!turn.complete};}
function persistTurn(call,turn){
 if(!call||!turn||turn.failed||!turn.raw.trim())return notebookQueue;
 const data=snapshot(turn);
 if(encoder.encode(data.text).length>12000){notebookStatus.textContent='Una intervención excedió el límite de guardado.';return notebookQueue;}
 notebookQueue=notebookQueue.then(async()=>{
  try{await request({action:'notebook_save',id:call,turns:[data]});savedKeys.add(data.key);notebookStatus.textContent='Cuaderno guardado: '+savedKeys.size+' intervenciones.';}
  catch(e){notebookStatus.textContent='Guardado pendiente: '+e.message;}
 });
 return notebookQueue;
}
async function persistAll(call){
 for(const turn of turns.values())persistTurn(call,turn);
 await notebookQueue;
}
function highlightWords(node,text,corrections,highlights=[]){
 const spans=[];
 for(const c of corrections||[]){
  if(typeof c.original!=='string'||!c.original)continue;
  const start=text.indexOf(c.original);
  if(start<0)continue;
  spans.push({start,end:start+c.original.length,correction:c});
 }
 for(const h of highlights){
  if(typeof h.original!=='string'||!h.original)continue;
  const start=text.indexOf(h.original);if(start<0)continue;
  const end=start+h.original.length;
  if(spans.some(s=>start<s.end&&end>s.start))continue;
  spans.push({start,end,highlight:h});
 }
 spans.sort((a,b)=>a.start-b.start||b.end-a.end);
 let pos=0;node.replaceChildren();
 for(const span of spans){
  if(span.start<pos)continue;
  node.append(document.createTextNode(text.slice(pos,span.start)));
  const mark=document.createElement('mark');mark.className=span.highlight?'study-highlight':'correction-highlight';mark.textContent=text.slice(span.start,span.end);mark.title=span.highlight?span.highlight.spanish+' · '+span.highlight.explanation:'Corrección: '+span.correction.corrected;node.append(mark);pos=span.end;
 }
 node.append(document.createTextNode(text.slice(pos)));
}
function renderStudyHighlights(target,items){
 if(!target||!Array.isArray(items)||!items.length)return;
 const section=document.createElement('section');section.className='study-notes';
 paragraph(section,'h3','Recordá para tu próxima conversación');
 paragraph(section,'p','Las expresiones resaltadas en verde fluorescente son modelos útiles para reutilizar. El amarillo señala correcciones.');
 const labels={grammar:'Gramática',vocabulary:'Vocabulario',conversation:'Conversación'};
 for(const h of items){
  const row=document.createElement('div');row.className='study-note';
  paragraph(row,'small',labels[h.category]||'Expresión útil');
  const p=document.createElement('p'),mark=document.createElement('mark');mark.className='study-highlight';mark.textContent=h.original;p.append(mark);row.append(p);
  paragraph(row,'p',h.spanish,'study-translation');
  paragraph(row,'p',h.explanation,'study-explanation');section.append(row);
 }
 target.append(section);
}
function renderCorrections(target,items){
 if(!target||!Array.isArray(items)||!items.length)return;
 const section=document.createElement('section');section.className='correction-notes';
 const heading=document.createElement('h3');heading.textContent='Puntos corregidos';section.append(heading);
 for(const c of items){
  const row=document.createElement('div');row.className='concept';
  const p=document.createElement('p'),mark=document.createElement('mark');mark.className='correction-highlight';mark.textContent=c.original;
  const corrected=document.createElement('strong');corrected.className='correction-answer';corrected.textContent=' '+c.corrected;
  p.append(mark,document.createTextNode(' → '),corrected);
  const note=document.createElement('small');note.textContent=c.explanation;row.append(p,note);section.append(row);
 }
 target.append(section);
}
function annotateLive(summary){
 for(const turn of turns.values()){
  const corrections=(summary.corrections||[]).filter(c=>c.turn_id===turn.key);
  turn.corrections=corrections;turn.highlights=(summary.highlights||[]).filter(h=>h.turn_id===turn.key);renderBilingualTurn(turn);
 }
}
async function loadNotebook(){
 const host=document.getElementById('notebook-history');if(!host)return;
 try{
  const data=await request({action:'notebook_index'});host.replaceChildren();
  const h=document.createElement('h3');h.textContent='Cuaderno de conversaciones';host.append(h);
  if(!data.lessons.length){const p=document.createElement('p');p.textContent='Las próximas conversaciones aparecerán aquí.';host.append(p);}
  for(const lesson of data.lessons){
   const details=document.createElement('details'),title=document.createElement('summary');
   title.textContent=new Date(Number(lesson.created_at)*1000).toLocaleString()+' · '+lesson.turns+' intervenciones';
   details.append(title);host.append(details);
   details.addEventListener('toggle',async()=>{
    if(!details.open||details.dataset.loaded==='1')return;
    details.dataset.loaded='1';
    const pane=document.createElement('div');pane.className='notebook-dialogue';details.append(pane);
    try{
     const result=await request({action:'notebook_read',id:lesson.id});
     const studyStatus=document.createElement('p');studyStatus.className='muted';details.append(studyStatus);
     const studyHost=document.createElement('div');details.append(studyHost);
     const renderDialogue=(highlights)=>{pane.replaceChildren();
     for(const t of result.turns){
      const article=document.createElement('article');article.className='transcript-turn '+(t.role==='student'?'student':'teacher');
      const label=document.createElement('strong');label.textContent=(t.role==='student'?'Vos':'Emma')+(t.complete?'':' · transcripción parcial');
      const words=document.createElement('div');words.className='bilingual-turn';
      renderTeachingText(words,t.text,t.role,(result.summary?.corrections||[]).filter(c=>c.turn_id===t.turn_id),(highlights||[]).filter(h=>h.turn_id===t.turn_id));
      article.append(label,words);pane.append(article);
     }
     studyHost.replaceChildren();renderStudyHighlights(studyHost,highlights);
     studyStatus.textContent=highlights.length?'Fragmentos verdes para recordar · amarillo para corregir.':'Todavía no hay expresiones destacadas.';
     };
     renderDialogue(result.summary?.highlights||[]);
     if(!result.summary?.highlights?.length){
      const analyze=document.createElement('button');analyze.type='button';analyze.textContent='Destacar expresiones para recordar';studyStatus.after(analyze);
      analyze.addEventListener('click',async()=>{
       analyze.disabled=true;studyStatus.textContent='Analizando el diálogo guardado…';
       try{const data=await request({action:'notebook_study',id:lesson.id});renderDialogue(data.highlights||[]);analyze.remove();if(!data.highlights?.length)studyStatus.textContent='No se encontraron expresiones útiles verificables en esta conversación.';}
       catch(e){studyStatus.textContent='No se pudieron generar los destacados: '+e.message;analyze.disabled=false;}
      });
      // Generate when an older or unevaluated notebook is first opened.
      analyze.click();
     }
     const theory=document.createElement('section');theory.className='guide-content';renderGuide(theory,result.plan,result.summary);details.append(theory);
     if(result.summary){const evaluation=document.createElement('section');evaluation.className='lesson-evaluation';renderLesson(evaluation,result.summary);details.append(evaluation);}
     else{paragraph(details,'p','Esta conversación todavía no tiene evaluación pedagógica disponible.','muted');}
     renderCorrections(details,result.summary?.corrections);
    }catch(e){pane.textContent='No se pudo abrir la conversación: '+e.message;details.dataset.loaded='0';}
   });
  }
 }catch(e){host.textContent='No se pudo cargar el cuaderno: '+e.message;}
}
void loadNotebook();
const learningStatus=document.getElementById('learning-status'),learningResult=document.getElementById('learning-result'),learningHistory=document.getElementById('learning-history');
function renderLesson(target,summary){
 if(!target||!summary)return;
 target.hidden=false;
 const heading=document.createElement('h3');heading.textContent='Resultado de la clase';target.append(heading);
 const states={achieved:'Objetivo demostrado',needs_review:'Objetivo en desarrollo · requiere refuerzo',insufficient_evidence:'Evidencia insuficiente para confirmar el objetivo'};
 paragraph(target,'p',states[summary.unit_status]||'Evaluación orientativa','guide-result');
 paragraph(target,'p','Evaluación basada en la transcripción, no en la pronunciación.','muted');
 paragraph(target,'h4','Conceptos trabajados');
 const labels={introduced:'Presentado',practiced:'Practicado',needs_review:'Requiere refuerzo'};
 const list=document.createElement('div');list.className='concept-list';
 for(const concept of summary.concepts||[]){
  const row=document.createElement('div');row.className='concept';
  const title=document.createElement('strong');title.textContent=concept.name+' · '+(labels[concept.status]||concept.status);
  const evidence=document.createElement('small');evidence.textContent=concept.evidence;
  row.append(title,evidence);list.append(row);
 }
 const feedback=document.createElement('p');feedback.textContent=summary.feedback||'';
 const next=document.createElement('p');next.textContent='Para reforzar: '+(summary.next||'');
 target.append(list);paragraph(target,'h4','Devolución de Emma');target.append(feedback,next);
}
async function loadLearning(){
 if(!learningHistory)return;
 try{
  const data=await request({action:'history'});
  learningHistory.replaceChildren();
  const heading=document.createElement('h3');heading.textContent='Historial de lecciones ('+data.lessons.length+')';learningHistory.append(heading);
  for(const lesson of data.lessons){
   const details=document.createElement('details');const title=document.createElement('summary');title.textContent=lesson.date+' UTC';details.append(title);renderLesson(details,lesson.summary);learningHistory.append(details);
  }
  if(learningStatus&&!learningResult?.hasChildNodes())learningStatus.textContent=data.lessons.length?'Emma utilizará tus últimas lecciones para orientar el repaso.':'Todavía no hay lecciones evaluadas. El resumen se generará al finalizar una conversación con transcripción del alumno.';
 }catch(e){if(learningStatus)learningStatus.textContent='No se pudo cargar el historial. '+e.message;}
}
async function evaluateLesson(call){
 if(!learningStatus||!learningResult)return;
 const complete=[];let bytes=0;
 for(const turn of turns.values()){
  if(!turn.complete)continue;
  const text=turn.raw.trim();
  const size=new TextEncoder().encode(text).length;
  if(!text||size>3000)continue;
  if(bytes+size>60000||complete.length>=300)break;
  bytes+=size;complete.push({role:turn.role,text,turn_id:turn.key});
 }
 if(!complete.some(t=>t.role==='student')){learningResult.hidden=false;learningResult.textContent='Resultado: evidencia insuficiente. No se registraron intervenciones completas del alumno.';learningStatus.textContent='La conversación se conserva en el cuaderno.';return;}
 learningStatus.textContent='Analizando los conceptos practicados. No cierres ni actualices la página hasta ver el resultado.';
 try{
  const data=await request({action:'evaluate',id:call,turns:complete});
  learningResult.replaceChildren();renderLesson(learningResult,data.summary);annotateLive(data.summary);
  learningStatus.textContent='Lección guardada. Evaluación orientativa basada en la transcripción.';
  try{const upcoming=await request({action:'adaptive',seconds:activePlan?.seconds||900});if(upcoming.plan){renderRoute(upcoming.plan);const selected=document.getElementById('private-dialogue-selected');if(selected)selected.textContent=upcoming.plan.dialogue?.title||upcoming.plan.title;}}catch(e){diagnostic('Ruta de aprendizaje: '+e.message);}
  await loadLearning();
 }catch(e){learningResult.hidden=false;learningResult.textContent='Evaluación no disponible. No se asignó un resultado de aprendizaje.';learningStatus.textContent='No se pudo guardar la evaluación: '+e.message;}
}
void loadLearning();
function sentenceLines(text){
 const parts=typeof Intl.Segmenter==='function'?[...new Intl.Segmenter('en',{granularity:'sentence'}).segment(text)].map(s=>s.segment.trim()):text.match(/[^.!?]+[.!?]*|[.!?]+/g)||[text];
 return parts.map(s=>s.trim()).filter(Boolean);
}
function renderTeachingText(node,raw,role,corrections=[],highlights=[],playable=true){
 node.replaceChildren();
 if(role!=='emma'){
  for(const sentence of sentenceLines(raw))appendPlayableSentence(node,sentence,corrections,highlights,playable);return;
 }
 const sentences=sentenceLines(raw);
 let pending=[],kind='explanation';
 function flush(){
  if(!pending.length)return;
  const block=document.createElement('section');block.className='teaching-block teaching-'+kind;
  const labels={rule:'RULE',example:'EXAMPLE',remember:'REMEMBER',practice:'PRACTICE',topic:'TODAY’S TOPIC'};
  if(labels[kind])paragraph(block,'small',labels[kind],'teaching-label');
  for(const sentence of pending)appendPlayableSentence(block,sentence,corrections,highlights,playable);node.append(block);pending=[];
 }
 for(const sentence of sentences){
  let next=null;
  if(/^(?:today(?:'|’)s topic|today (?:we|you)|the objective|objective:)/i.test(sentence))next='topic';
  else if(/^(?:the rule|rule:|we use|use |to form )/i.test(sentence))next='rule';
  else if(/^(?:for example|examples?:|example \d+|here(?:'|’)s an example|here is an example)/i.test(sentence))next='example';
  else if(/^(?:remember|a common mistake|the correct form|be careful|important:)/i.test(sentence))next='remember';
  else if(/^(?:now[, ]+let(?:'|’)s practi[cs]e|let(?:'|’)s practi[cs]e|your turn|practice:|practise:|please (?:describe|say|tell|repeat)|can you (?:say|tell|describe|repeat))/i.test(sentence))next='practice';
  if(next){flush();kind=next;}
  else if(pending.length>=2||pending.join(' ').split(/\s+/).length+sentence.split(/\s+/).length>30){flush();if(kind!=='example'&&kind!=='practice')kind='explanation';}
  pending.push(sentence);
 }
 flush();
}
function renderBilingualTurn(turn){
 if(!turn.complete&&turn.role!=='emma'){turn.words.textContent=turn.raw;return;}
 renderTeachingText(turn.words,turn.raw,turn.role,turn.corrections||[],turn.highlights||[]);
}
// Gate generated transcript on the audio lifecycle. No simulated word clock.
let captionTimer=null,captionResponse=null,captionStarted=0;
const captionFinished=new Set(),captionCancelled=new Set();
function captionMatches(turn,response){return !response||!turn.responseId||turn.responseId===response;}
function renderTeacherCaption(turn,final=false){
 if(turn.captionInterrupted)return;
 const raw=turn.raw;if(!raw.trim())return;
 if(!final&&(!liveSpeaking||!captionMatches(turn,captionResponse)))return;
 const row=turn.words.closest('.transcript-turn');
 if(row)row.hidden=false;
 if(!final&&raw===turn.visibleText)return;
 turn.visibleText=raw;
 renderTeachingText(turn.words,raw,turn.role,turn.corrections||[],turn.highlights||[],final&&turn.complete);
 if(transcript)transcript.scrollTop=transcript.scrollHeight;
}
function startCaptions(response){
 captionResponse=response||null;captionStarted=performance.now();
 for(const turn of turns.values())if(turn.role==='emma'&&!turn.captionFinished&&captionMatches(turn,captionResponse))renderTeacherCaption(turn);
}
function endCaptions(response,interrupted=false){
 const target=response||captionResponse;
 if(target){captionFinished.add(target);if(interrupted)captionCancelled.add(target);}
 for(const turn of turns.values()){
  if(turn.role!=='emma'||turn.captionFinished||!captionMatches(turn,target))continue;
  turn.captionFinished=true;
  if(!interrupted)renderTeacherCaption(turn,true);
  else {turn.captionInterrupted=true;if(turn.visibleText){renderTeachingText(turn.words,turn.visibleText,turn.role,[],[],false);paragraph(turn.words,'small','Audio interrumpido.','muted');}}
 }
 captionResponse=null;captionStarted=0;
}
function showTranscript(event){
 if(!transcript)return;
 const type=event.type;
 const student=type.startsWith('conversation.item.input_audio_transcription.');
 const teacher=type.startsWith('response.output_audio_transcript.')||type.startsWith('response.audio_transcript.');
 if(!student&&!teacher)return;
 if(!event.item_id)return;
 const key=(student?'student':'emma')+':'+event.item_id+':'+(event.content_index??0);
 if(!turns.has(key)){
  const row=document.createElement('article');row.className='transcript-turn '+(student?'student':'teacher');
  const label=document.createElement('strong');label.textContent=student?'Vos':'Emma';
  const words=document.createElement('div');words.className='bilingual-turn';
  row.append(label,words);if(teacher)row.hidden=true;transcript.append(row);
  turns.set(key,{key,seq:turns.size,words,raw:'',lines:[],translations:[],translationText:'',translationPending:false,role:student?'student':'emma',complete:false,failed:false});
 }
 const turn=turns.get(key);
 if(teacher){turn.responseId=event.response_id||turn.responseId||null;if(turn.responseId&&captionFinished.has(turn.responseId))turn.captionFinished=true;if(turn.responseId&&captionCancelled.has(turn.responseId))turn.captionInterrupted=true;}
 if(type.endsWith('.delta')){turn.raw+=typeof event.delta==='string'?event.delta:'';if(!turn.complete){if(teacher){if(!turn.captionInterrupted)renderTeacherCaption(turn,!!turn.captionFinished);}else turn.words.textContent=turn.raw;}}
 else if(type.endsWith('.done')||type.endsWith('.completed')){
  if(typeof event.transcript==='string')turn.raw=event.transcript;
  turn.complete=!!turn.raw.trim();turn.failed=false;
  if(turn.complete){void persistTurn(id,turn);if(teacher){if(!turn.captionInterrupted)renderTeacherCaption(turn,!!turn.captionFinished);}else renderBilingualTurn(turn);}
 }
 else if(type.endsWith('.failed')){turn.complete=false;turn.failed=true;turn.words.textContent='No se pudo transcribir este turno.';}
 transcript.scrollTop=transcript.scrollHeight;
}
function cleanup(){
 clearInterval(captionTimer);captionTimer=null;captionStarted=0;captionResponse=null;
 cancelResume();voiceChannel=null;responseActive=false;studentSpeaking=false;resumeAttempts=0;cancelReplay();liveSpeaking=false;livePreparing=false;updateResume();
 clearInterval(timer);timer=null;clearInterval(qualityTimer);qualityTimer=null;
 if(stream)stream.getTracks().forEach(t=>t.stop());stream=null;
 if(pc)pc.close();pc=null;audio.srcObject=null;
 stop.disabled=true;start.disabled=true;
}
async function finish(){
 if(ended&&!id)return;
 ended=true;closingCall=true;cancelReplay();const call=id;id=null;updateResume();
 clearInterval(timer);timer=null;stop.disabled=true;start.disabled=true;
 // Stop capturing immediately, but keep transport alive until the provider
 // accepts hangup. Closing RTCPeerConnection first can race with hangup.
 if(stream)stream.getTracks().forEach(t=>{t.enabled=false;});
 audio.muted=true;
 if(stream)stream.getTracks().forEach(t=>t.stop());
 status.textContent='Finalizando clase y cerrando la conexión…';
 let stopped=false;
 try{
  if(call){
   const result=await request({action:'stop',id:call});
   stopped=true;
   status.textContent=result.state==='hangup_accepted'?'Cierre aceptado por OpenAI.':result.state==='closure_review'?'Cierre pendiente de verificación. Consultá el panel de consumo.':'Cierre solicitado al servidor.';
  }
 }catch{status.textContent='El supervisor debe completar el cierre.';}
 finally{cleanup();}
 try{if(call){await persistAll(call);if(stopped){if(placementMode)await evaluatePlacement(call);else await evaluateLesson(call);}await loadNotebook();}}finally{closingCall=false;if(!placementMode&&placementProfile){start.disabled=false;start.textContent='Continuar aprendizaje';}updateResume();if(placementMode)openAcademySection('placement');}
}
async function startConversation(placement=false){
 if(busy||ended||previewPending||(!placement&&!placementProfile))return;placementMode=placement;openAcademySection('classroom');cancelReplay();livePreparing=true;busy=true;const placementButton=document.getElementById('private-placement-start');if(placementButton)placementButton.disabled=true;stop.textContent=placement?'Finalizar evaluación':'Finalizar clase';start.disabled=true;updateResume();if(levelSelect)levelSelect.disabled=true;if(durationSelect)durationSelect.disabled=true;if(voiceSelect)voiceSelect.disabled=true;
 try{
  document.getElementById('mic-stop')?.click();
  stream=await navigator.mediaDevices.getUserMedia({audio:{echoCancellation:true,noiseSuppression:true,autoGainControl:true},video:false});
  pc=new RTCPeerConnection();for(const t of stream.getTracks()){
 pc.addTrack(t,stream);
 t.addEventListener('mute',()=>diagnostic('Micrófono temporalmente silenciado'));
 t.addEventListener('unmute',()=>diagnostic('Micrófono recuperado'));
 t.addEventListener('ended',()=>diagnostic('Pista del micrófono finalizada'));
 }
 const connection=pc;
 previousAudio=null;qualityTimer=setInterval(()=>void measureAudio(connection),5000);
 audio.muted=false;audio.playbackRate=1;audio.defaultPlaybackRate=1;audio.volume=0.8;
 pc.addEventListener('connectionstatechange',()=>{diagnostic('WebRTC: '+connection.connectionState);if(!ended&&['disconnected','failed'].includes(connection.connectionState)){status.textContent='Conexión de audio interrumpida. Si no se recupera, finalizá la sesión.';}updateResume();});
 pc.addEventListener('iceconnectionstatechange',()=>diagnostic('ICE: '+connection.iceConnectionState));
  pc.ontrack=e=>{diagnostic('Audio remoto recibido');e.track.addEventListener('mute',()=>diagnostic('Audio remoto temporalmente silenciado'));e.track.addEventListener('unmute',()=>diagnostic('Audio remoto recuperado'));e.track.addEventListener('ended',()=>diagnostic('Pista remota finalizada'));audio.srcObject=e.streams[0]||new MediaStream([e.track]);audio.play().catch(()=>{if(ended)return;status.textContent='Tocá Reproducir en el control de audio para escuchar a Emma.';diagnostic('El navegador bloqueó la reproducción automática');});};
  const dc=pc.createDataChannel('oai-events');voiceChannel=dc;
 dc.addEventListener('close',()=>{diagnostic('Canal de eventos cerrado');cancelResume();updateResume();if(!ended)status.textContent='Se perdió el canal de conversación. Finalizá la sesión para guardar el progreso.';});
 dc.addEventListener('error',()=>{diagnostic('Error en canal de eventos');cancelResume();updateResume();});
 dc.onmessage=e=>{if(ended)return;try{
  const event=JSON.parse(e.data),type=event.type;
  if(type==='response.created'){voiceInterrupted=false;responseActive=true;livePreparing=true;cancelReplay();}
  if(type==='input_audio_buffer.speech_started'){studentSpeaking=true;voiceInterrupted=false;cancelResume();resumeAttempts=0;status.textContent='Emma está escuchando…';}
  if(type==='input_audio_buffer.speech_stopped'){studentSpeaking=false;cancelResume();livePreparing=true;cancelReplay();status.textContent='Emma está preparando su respuesta…';}
  if(type==='output_audio_buffer.started'){liveSpeaking=true;livePreparing=false;cancelReplay();startCaptions(event.response_id);status.textContent='Emma está hablando…';}
  if(type==='output_audio_buffer.stopped'||type==='output_audio_buffer.cleared'){liveSpeaking=false;livePreparing=false;endCaptions(event.response_id,type==='output_audio_buffer.cleared');if(type==='output_audio_buffer.cleared'){voiceInterrupted=true;diagnostic('OpenAI: búfer de audio interrumpido');}status.textContent=resumePending?'Recuperando explicación…':'Tu turno de hablar.';scheduleResume();}
  showTranscript(event);
  if(type==='response.done'){
   const r=event.response;const reason=String(r?.status_details?.reason||'sin motivo').slice(0,100);
   responseActive=false;livePreparing=false;
   diagnostic('Respuesta: '+String(r?.status||'desconocida')+' / '+reason);
   if(r?.status==='incomplete'||r?.status==='cancelled'||r?.status==='failed'){
    voiceInterrupted=true;status.textContent='Respuesta interrumpida: '+reason+'. Podés continuar la explicación.';
    if(r.status==='incomplete'&&reason==='max_output_tokens'&&!studentSpeaking&&resumeAttempts<2){resumePending=true;scheduleResume();}
   }else if(r?.status==='completed'){voiceInterrupted=false;resumeAttempts=0;cancelResume();}
  }
  if(type==='error'){diagnostic('OpenAI: '+String(event.error?.code||event.error?.type||'error').slice(0,100));responseActive=false;livePreparing=false;voiceInterrupted=true;cancelResume();status.textContent='Error de respuesta. Podés intentar continuar la explicación.';}
  updateResume();
 }catch(e){diagnostic('Error al procesar evento de voz');}};
  dc.onopen=()=>{diagnostic('Canal de eventos conectado');if(!ended)dc.send(JSON.stringify({type:'response.create',response:{instructions:placement?'Start the oral placement interview now. Greet briefly, ask one easy question and wait. Do not teach or give examples.':'Begin the assigned lesson with its theoretical teaching phase. Explain the objective, meaning, rule, and worked examples before any practice question. Teach in clear short chunks, follow the planned duration, and explicitly announce the transition to oral practice. Do not ask the student to choose a topic.'}}));};
  const offer=await pc.createOffer();await pc.setLocalDescription(offer);
  status.textContent='Conectando con Emma…';
  const seconds=placement?placementSeconds:900;diagnostic('Duración solicitada: '+seconds+' s');
  const result=await request({action:'start',sdp:offer.sdp,seconds,level:levelSelect?.value||'B1',dialogue:adaptiveMode?null:selectedDialogue,speed:teacherSpeed(),voice:teacherVoice(),adaptive:!placement&&adaptiveMode,placement});
  id=result.id;activePlan=result.plan;if(placement){const selected=document.getElementById('private-dialogue-selected');if(selected)selected.textContent='Entrevista de nivel con Emma';}else updateClassPlan(activePlan);
  if(ended){await finish();return;}
  await pc.setRemoteDescription({type:'answer',sdp:result.sdp});
  stop.disabled=false;updateResume();
  const end=Math.min(Date.now()+seconds*1000,result.deadline*1000);
  const tick=()=>{const n=Math.max(0,Math.ceil((end-Date.now())/1000));clock.textContent=String(Math.floor(n/60)).padStart(2,'0')+':'+String(n%60).padStart(2,'0');if(!n){diagnostic('Tiempo autorizado agotado');void finish();}};
  timer=setInterval(tick,250);tick();
  status.textContent='Conexión solicitada. Hablá cuando escuches a Emma.';
 }catch(e){const message=e.message||'No se pudo conectar.';await finish();status.textContent=message;if(placement&&placementHost){paragraph(placementHost,'p',message,'muted');const retry=document.createElement('button');retry.type='button';retry.textContent='Actualizar disponibilidad y reintentar';retry.onclick=()=>location.reload();placementHost.append(retry);}}
 finally{busy=false;updateResume();}
}
start.addEventListener('click',()=>{if(ended){location.reload();return;}void startConversation(false);});
updateResume();
stop.addEventListener('click',()=>{diagnostic('Cierre manual');void finish();});
window.addEventListener('pagehide',()=>{if(id)fetch('/api/voice-private.php',{method:'POST',keepalive:true,credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':room.dataset.csrf},body:JSON.stringify({action:'stop',id})}).catch(()=>{});ended=true;cleanup();});
})();
