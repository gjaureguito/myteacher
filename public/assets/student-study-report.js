(()=>{'use strict';
const root=document.getElementById('student-voice'),panel=document.getElementById('sv-study-report');
if(!root||!panel)return;
const status=document.getElementById('sv-report-status'),content=document.getElementById('sv-report-content'),
  toggle=document.getElementById('sv-report-translate'),retry=document.getElementById('sv-report-retry'),
  select=document.getElementById('sv-history-select'),historyButton=document.getElementById('sv-report-history');
let current=null,report=null,sequence=0,poll=null;
try{toggle.checked=localStorage.getItem('myteacher:report:spanish')==='1';}catch{}
function el(tag,text,cls){const node=document.createElement(tag);if(text!=null)node.textContent=text;if(cls)node.className=cls;return node;}
function section(parent,title){const part=el('section');part.append(el('h3',title));parent.append(part);return part;}
function language(data,lang){
 const es=lang==='es',box=el('article',null,'sv-report-language');box.lang=lang;
 box.append(el('p',es?'Traducción al español':'English study note','eyebrow'),el('h2',data.title),el('p',data.summary));
 const topics=section(box,es?'Teoría enseñada':'Theory taught');
 if(!data.topics.length)topics.append(el('p',es?'No se identificó teoría explícita en el diálogo.':'No explicit theory was identified in the dialogue.'));
 for(const t of data.topics){
   const item=el('div');item.append(el('h4',t.title),el('p',t.explanation),el('p',(es?'Ejemplo ilustrativo':'Illustrative example')+': '+t.example));
   const source=el('details');source.append(el('summary',es?'Fragmento de la clase':'Excerpt from the lesson'),el('blockquote',t.evidence));item.append(source);topics.append(item);
 }
 const errors=section(box,es?'Errores y correcciones':'Errors and corrections');
 if(!data.errors.length)errors.append(el('p',es?'No hay errores gramaticales confirmados registrados para esta clase.':'No confirmed grammatical errors were recorded for this lesson.'));
 for(const e of data.errors){
   const item=el('div');item.append(el('p',(es?'Dijiste':'You said')+': '+e.original),el('p',(es?'Forma corregida':'Corrected form')+': '+e.corrected),el('p',e.explanation),el('p',(es?'Práctica':'Practice')+': '+e.practice));errors.append(item);
 }
 const priorities=section(box,es?'Qué mejorar':'What to improve'),list=el('ul');
 for(const p of data.priorities)list.append(el('li',p.skill+' — '+p.action));priorities.append(list);
 const practice=section(box,es?'Práctica recomendada':'Practice activities');
 for(const x of data.exercises){const item=el('div');item.append(el('p',x.prompt));const answer=el('details');answer.append(el('summary',es?'Ver respuesta':'Show answer'),el('p',x.answer));item.append(answer);practice.append(item);}
 return box;
}
function render(){
 content.replaceChildren();if(!report)return;
 if(report.coverage?.truncated)content.append(el('p','Some long turns were shortened when preparing this report. / Se acortaron algunas intervenciones extensas.','sv-report-warning'));
 content.append(language(report.en,'en'));
 if(toggle.checked)content.append(language(report.es,'es'));
}
toggle.addEventListener('change',()=>{try{localStorage.setItem('myteacher:report:spanish',toggle.checked?'1':'0');}catch{}render();});
async function openReport(id,automatic=false,attempt=0,seq=null){
 if(!/^[a-f0-9]{48}$/.test(id||''))return;
 if(seq===null){seq=++sequence;clearTimeout(poll);current=id;report=null;content.replaceChildren();panel.hidden=false;if(!automatic)panel.scrollIntoView({behavior:'smooth',block:'start'});}
 if(seq!==sequence)return;
 retry.hidden=true;status.textContent='Preparando el apunte de estudio…';
 try{
   const response=await fetch('/api/student-study-report.php',{method:'POST',credentials:'same-origin',signal:AbortSignal.timeout(90000),
     headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:JSON.stringify({action:'generate',id})});
   const data=await response.json();if(seq!==sequence)return;
   if(response.status===202&&data.state==='pending'){
     status.textContent=data.message||'El cierre de la clase está pendiente.';
     if(attempt<8){poll=setTimeout(()=>openReport(id,true,attempt+1,seq),8000);}else retry.hidden=false;
     return;
   }
   if(!response.ok||data.state!=='ready'||!data.report?.en||!data.report?.es)throw Error(data.error||'No se pudo preparar el apunte.');
   report=data.report;status.textContent='Apunte guardado en tu cuaderno.';render();
 }catch(e){if(seq!==sequence)return;status.textContent=e.message||'No se pudo consultar el apunte.';retry.hidden=false;}
}
retry.addEventListener('click',()=>{if(current)openReport(current);});
window.addEventListener('myteacher:study-report',e=>openReport(e.detail?.id,e.detail?.automatic===true));
select.addEventListener('change',()=>{historyButton.disabled=!select.value;});
historyButton.addEventListener('click',()=>{if(select.value)openReport(select.value);});
})();