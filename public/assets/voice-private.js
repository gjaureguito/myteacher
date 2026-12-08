(() => {
'use strict';
const room=document.getElementById('private-call');
if(!room)return;
const start=document.getElementById('private-start'),stop=document.getElementById('private-stop'),status=document.getElementById('private-status'),audio=document.getElementById('private-audio'),clock=document.getElementById('private-clock');
let pc=null,stream=null,id=null,timer=null,busy=false,ended=false,qualityTimer=null;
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
function renderRoute(plan){
 const target=document.getElementById('private-route');if(!target||!plan?.route)return;
 target.replaceChildren();
 paragraph(target,'p','Nivel '+plan.level+' · '+plan.visited+' de '+plan.total+' unidades estudiadas','route-progress');
 const meter=document.createElement('progress');meter.max=plan.total;meter.value=plan.visited;meter.setAttribute('aria-label','Unidades estudiadas');target.append(meter);
 const auto=document.createElement('button');auto.type='button';auto.className='route-auto';auto.textContent='Seguir recomendación de Emma';auto.disabled=busy||!!id||ended||selectedDialogue===null;auto.onclick=()=>{selectedDialogue=null;expandedUnit=null;void previewGuide();};target.append(auto);
 paragraph(target,'p','32 diálogos por nivel. Elegí una unidad para explorar sus situaciones de conversación.','muted');
 const list=document.createElement('ol');list.className='route-list dialogue-route';
 for(const unit of plan.route){
  const item=document.createElement('li');item.className='route-unit'+(unit.current?' route-current':'');
  const number=document.createElement('span');number.className='route-number';number.textContent=unit.id.split('-')[1];item.append(number);
  const description=document.createElement('div');description.className='route-description';
  const toggle=document.createElement('button');toggle.type='button';toggle.className='route-toggle';toggle.textContent=unit.title+' ('+(unit.dialogues?.length||0)+')';toggle.setAttribute('aria-expanded',String((expandedUnit||plan.id)===unit.id));description.append(toggle);paragraph(description,'p',unit.objective);
  const label=(unit.recommended?'Recomendada por Emma · ':'')+(unit.status==='achieved'?'Objetivo demostrado':unit.status==='studied'?'Estudiada':'Pendiente');
  paragraph(description,'small',label,'route-state');
  const choices=document.createElement('div');choices.className='dialogue-choices';choices.hidden=(expandedUnit||plan.id)!==unit.id;
  toggle.onclick=()=>{expandedUnit=choices.hidden?unit.id:null;choices.hidden=!choices.hidden;toggle.setAttribute('aria-expanded',String(!choices.hidden));};
  for(const d of unit.dialogues||[]){
   const button=document.createElement('button');button.type='button';button.className='dialogue-choice'+(d.selected?' dialogue-selected':'');button.setAttribute('aria-pressed',String(!!d.selected));
   button.disabled=busy||!!id||ended;
   paragraph(button,'strong',d.title);paragraph(button,'span',d.description);paragraph(button,'small',d.selected?'Seleccionado':d.studied?'Practicado · disponible para repasar':'Nuevo');
   button.onclick=()=>{selectedDialogue=d.id;expandedUnit=unit.id;void previewGuide();};choices.append(button);
  }
  description.append(choices);item.append(description);list.append(item);
 }
 target.append(list);
}
function renderGuide(target,plan,summary){
 if(!target)return;target.replaceChildren();
 if(plan){
  paragraph(target,'p','Nivel '+plan.level+' · '+plan.id+' · '+(plan.visited??0)+'/'+plan.total+' unidades estudiadas · '+plan.completed+' objetivos demostrados','eyebrow');
  paragraph(target,'h3',plan.title);
  paragraph(target,'p',plan.objective);
  if(plan.dialogue){paragraph(target,'h4','Diálogo seleccionado');paragraph(target,'p',plan.dialogue.title,'guide-pattern');paragraph(target,'p',plan.dialogue.description);}
  if(target===guide){const selection=document.getElementById('private-dialogue-selected');if(selection)selection.textContent=plan.dialogue?.title||plan.title;}
  if(target===guide)renderRoute(plan);
  if(plan.theory){
   paragraph(target,'h4','Clase teórica programada');
   paragraph(target,'p',plan.theory.explanation_english,'theory-english');
   paragraph(target,'p',plan.theory.explanation_spanish,'theory-spanish');
  }
  paragraph(target,'h4','Estructura gramatical prevista');
  paragraph(target,'p',plan.grammar,'guide-pattern');
  bilingual(target,'Ejemplos bilingües',[...(plan.examples||[]),...(plan.theory?.examples||[])]);
  if(plan.theory?.common_error){
   paragraph(target,'h4','Error frecuente');
   const p=document.createElement('p'),mark=document.createElement('mark');mark.className='correction-highlight';mark.textContent=plan.theory.common_error.wrong;
   p.append(mark,document.createTextNode(' → '));const right=document.createElement('strong');right.textContent=plan.theory.common_error.correct;right.className='correction-answer';p.append(right);target.append(p);
   paragraph(target,'h4','Actividad oral programada');paragraph(target,'p',plan.dialogue?.description||plan.theory.oral_task);
  }
  bilingual(target,'Vocabulario previsto',plan.vocabulary);
  if(plan.review)paragraph(target,'p','Repaso breve de conceptos anteriores: '+plan.review);
  if(plan.course_review)paragraph(target,'p','Nueva situación práctica: aplicá lo aprendido con ejemplos diferentes.');
 }
 if(summary?.theory?.length){
  paragraph(target,'h3','Lo trabajado en la conversación');
  for(const item of summary.theory){
   const section=document.createElement('section');section.className='guide-topic';
   paragraph(section,'h4',item.title);paragraph(section,'p',item.rule);
   if(item.structure)paragraph(section,'p',item.structure,'guide-pattern');
   bilingual(section,'Ejemplos',item.examples);bilingual(section,'Vocabulario',item.vocabulary);target.append(section);
  }
 }
 if(summary?.unit_status){
  const labels={achieved:'Objetivo demostrado',needs_review:'Reforzar en la próxima clase',insufficient_evidence:'Evidencia insuficiente para avanzar'};
  paragraph(target,'p',labels[summary.unit_status]||summary.unit_status,'guide-result');
 }
 if(summary?.next)paragraph(target,'p','Próximo repaso: '+summary.next);
 if(!plan&&!summary?.theory?.length)paragraph(target,'p','No hay guía teórica para esta conversación anterior.');
}
async function previewGuide(){
 if(!guide||busy||id||ended)return;
 const version=++previewVersion;previewPending=true;start.disabled=true;
 try{
  const data=await request({action:'curriculum',level:levelSelect?.value||'B1',seconds:Number(durationSelect?.value||300),dialogue:selectedDialogue});
  if(version===previewVersion&&!busy&&!id&&!ended)renderGuide(guide,data.plan,null);
 }catch(e){if(version===previewVersion&&!busy&&!id&&!ended)guide.textContent='No se pudo cargar la guía: '+e.message;}finally{if(version===previewVersion){previewPending=false;if(!busy&&!id&&!ended)start.disabled=start.dataset.enabled!=='1';}}
}
levelSelect?.addEventListener('change',()=>{selectedDialogue=null;expandedUnit=null;void previewGuide();});
durationSelect?.addEventListener('change',()=>void previewGuide());
void previewGuide();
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
      const words=document.createElement('p');
      highlightWords(words,t.text,(result.summary?.corrections||[]).filter(c=>c.turn_id===t.turn_id),(highlights||[]).filter(h=>h.turn_id===t.turn_id));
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
  learningResult.replaceChildren();renderLesson(learningResult,data.summary);learningResult.scrollIntoView({block:'nearest',behavior:'smooth'});annotateLive(data.summary);renderGuide(guide,activePlan,data.summary);
  learningStatus.textContent='Lección guardada. Evaluación orientativa basada en la transcripción.';
  try{const upcoming=await request({action:'curriculum',level:activePlan?.level||levelSelect?.value||'B1',seconds:activePlan?.seconds||Number(durationSelect?.value||300)});renderRoute(upcoming.plan);}catch(e){diagnostic('Ruta de aprendizaje: '+e.message);}
  await loadLearning();
 }catch(e){learningResult.hidden=false;learningResult.textContent='Evaluación no disponible. No se asignó un resultado de aprendizaje.';learningStatus.textContent='No se pudo guardar la evaluación: '+e.message;}
}
void loadLearning();
function sentenceLines(text){
 const parts=typeof Intl.Segmenter==='function'?[...new Intl.Segmenter('en',{granularity:'sentence'}).segment(text)].map(s=>s.segment.trim()):text.match(/[^.!?]+[.!?]*|[.!?]+/g)||[text];
 return parts.map(s=>s.trim()).filter(Boolean);
}
function renderBilingualTurn(turn){
 if(!turn.complete){turn.words.textContent=turn.raw;return;}
 const en=document.createElement('p');en.className='bilingual-en continuous-en';en.lang='en';
 highlightWords(en,turn.raw,turn.corrections||[],turn.highlights||[]);
 turn.words.replaceChildren(en);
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
  row.append(label,words);transcript.append(row);
  turns.set(key,{key,seq:turns.size,words,raw:'',lines:[],translations:[],translationText:'',translationPending:false,role:student?'student':'emma',complete:false,failed:false});
 }
 const turn=turns.get(key);
 if(type.endsWith('.delta')){turn.raw+=typeof event.delta==='string'?event.delta:'';if(!turn.complete)turn.words.textContent=turn.raw;}
 else if(type.endsWith('.done')||type.endsWith('.completed')){
  if(typeof event.transcript==='string')turn.raw=event.transcript;
  turn.complete=!!turn.raw.trim();turn.failed=false;
  if(turn.complete){void persistTurn(id,turn);renderBilingualTurn(turn);}
 }
 else if(type.endsWith('.failed')){turn.complete=false;turn.failed=true;turn.words.textContent='No se pudo transcribir este turno.';}
 transcript.scrollTop=transcript.scrollHeight;
}
function cleanup(){
 clearInterval(timer);timer=null;clearInterval(qualityTimer);qualityTimer=null;
 if(stream)stream.getTracks().forEach(t=>t.stop());stream=null;
 if(pc)pc.close();pc=null;audio.srcObject=null;
 stop.disabled=true;start.disabled=true;
}
async function finish(){
 if(ended&&!id)return;
 ended=true;const call=id;id=null;
 clearInterval(timer);timer=null;stop.disabled=true;start.disabled=true;
 // Stop capturing immediately, but keep transport alive until the provider
 // accepts hangup. Closing RTCPeerConnection first can race with hangup.
 if(stream)stream.getTracks().forEach(t=>{t.enabled=false;});
 audio.muted=true;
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
 if(call){await persistAll(call);if(stopped)await evaluateLesson(call);await loadNotebook();}
}
start.addEventListener('click',async()=>{
 if(busy||ended||previewPending)return;busy=true;start.disabled=true;if(levelSelect)levelSelect.disabled=true;if(durationSelect)durationSelect.disabled=true;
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
 audio.playbackRate=1;audio.defaultPlaybackRate=1;audio.volume=0.8;
 pc.addEventListener('connectionstatechange',()=>diagnostic('WebRTC: '+connection.connectionState));
 pc.addEventListener('iceconnectionstatechange',()=>diagnostic('ICE: '+connection.iceConnectionState));
  pc.ontrack=e=>{diagnostic('Audio remoto recibido');e.track.addEventListener('mute',()=>diagnostic('Audio remoto temporalmente silenciado'));e.track.addEventListener('unmute',()=>diagnostic('Audio remoto recuperado'));e.track.addEventListener('ended',()=>diagnostic('Pista remota finalizada'));audio.srcObject=e.streams[0]||new MediaStream([e.track]);audio.play().catch(()=>{});};
  const dc=pc.createDataChannel('oai-events');
 dc.addEventListener('close',()=>diagnostic('Canal de eventos cerrado'));
 dc.addEventListener('error',()=>diagnostic('Error en canal de eventos'));
  dc.onmessage=e=>{if(ended)return;try{const event=JSON.parse(e.data);showTranscript(event);if(event.type==='error')diagnostic('OpenAI: error de eventos');if(event.type==='output_audio_buffer.cleared')diagnostic('OpenAI: búfer de audio interrumpido');if(event.type==='response.done')diagnostic('Respuesta: '+String(event.response?.status||'desconocida')+' / '+String(event.response?.status_details?.reason||'sin motivo').slice(0,80));if(event.type==='response.done'){const r=event.response;const reason=r?.status_details?.reason;if(r?.status==='incomplete'||r?.status==='cancelled'||r?.status==='failed'){status.textContent='Respuesta interrumpida: '+(typeof reason==='string'?reason:r.status);}}else if(event.type==='input_audio_buffer.speech_started'){status.textContent='Emma está escuchando…';}else if(event.type==='input_audio_buffer.speech_stopped'){status.textContent='Emma está preparando su respuesta…';}else if(event.type==='output_audio_buffer.started'){status.textContent='Emma está hablando…';}else if(event.type==='output_audio_buffer.stopped'){status.textContent='Tu turno de hablar.';}}catch{}};
  dc.onopen=()=>{diagnostic('Canal de eventos conectado');if(!ended)dc.send(JSON.stringify({type:'response.create',response:{instructions:'Begin the assigned lesson with its theoretical teaching phase. Explain the objective, meaning, rule, and worked examples before any practice question. Teach in clear short chunks, follow the planned duration, and explicitly announce the transition to oral practice. Do not ask the student to choose a topic.'}}));};
  const offer=await pc.createOffer();await pc.setLocalDescription(offer);
  status.textContent='Conectando con Emma…';
  const seconds=Number(document.getElementById('private-duration')?.value||60);diagnostic('Duración solicitada: '+seconds+' s');
  const result=await request({action:'start',sdp:offer.sdp,seconds,level:levelSelect?.value||'B1',dialogue:selectedDialogue});
  id=result.id;activePlan=result.plan;renderGuide(guide,activePlan,null);
  if(ended){await finish();return;}
  await pc.setRemoteDescription({type:'answer',sdp:result.sdp});
  stop.disabled=false;
  const end=Math.min(Date.now()+seconds*1000,result.deadline*1000);
  const tick=()=>{const n=Math.max(0,Math.ceil((end-Date.now())/1000));clock.textContent=String(Math.floor(n/60)).padStart(2,'0')+':'+String(n%60).padStart(2,'0');if(!n){diagnostic('Tiempo autorizado agotado');void finish();}};
  timer=setInterval(tick,250);tick();
  status.textContent='Conexión solicitada. Hablá cuando escuches a Emma.';
 }catch(e){const message=e.message||'No se pudo conectar.';await finish();status.textContent=message;}
 finally{busy=false;}
});
stop.addEventListener('click',()=>{diagnostic('Cierre manual');void finish();});
window.addEventListener('pagehide',()=>{if(id)fetch('/api/voice-private.php',{method:'POST',keepalive:true,credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':room.dataset.csrf},body:JSON.stringify({action:'stop',id})}).catch(()=>{});ended=true;cleanup();});
})();
