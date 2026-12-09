(()=>{'use strict';
const root=document.getElementById('mt-voice-demo'),log=document.getElementById('mt-demo-dialogue'),button=document.getElementById('mt-demo-play'),status=document.getElementById('mt-demo-status'),counter=document.getElementById('mt-demo-counter');
if(!root||!log||!button||!status||!counter)return;
const label=button.querySelector('span'),controls=button.closest('.mt-demo-controls');
const lines=[['Emma','Hi! What did you do yesterday?'],['Alumno','I go to the supermarket.'],['Emma','Good! Try saying: I went to the supermarket.'],['Alumno','I went to the supermarket.'],['Emma','Excellent! What did you buy?']];
const synth='speechSynthesis' in window?window.speechSynthesis:null;
let token=0,timer=null,playing=false,utterance=null;
function cancel(){token++;clearTimeout(timer);playing=false;root.dataset.speaking='false';if(synth)synth.cancel();utterance=null;label.textContent='Repetir demostración';button.setAttribute('aria-pressed','false');}
function next(index,run){if(run!==token)return;if(index===lines.length){playing=false;root.dataset.speaking='false';label.textContent='Repetir demostración';button.setAttribute('aria-pressed','false');status.textContent='Demostración finalizada · No es una clase en vivo';return;}
const [speaker,line]=lines[index];counter.textContent=String(index+1).padStart(2,'0')+' / 05';const node=document.createElement('div');node.className='mt-private-msg'+(speaker==='Alumno'?' student':'');const who=document.createElement('span');who.className='mt-demo-speaker';who.textContent=speaker;const words=document.createElement('span');words.lang='en';words.textContent=line;node.append(who,words);log.append(node);log.scrollTop=log.scrollHeight;
let done=false;const advance=()=>{if(done||run!==token)return;done=true;clearTimeout(timer);root.dataset.speaking='false';timer=setTimeout(()=>next(index+1,run),500);};
const fallback=()=>{if(run!==token||done)return;root.dataset.speaking='false';status.textContent='Audio no disponible · Demostración en texto';clearTimeout(timer);timer=setTimeout(advance,Math.max(2200,line.length*65));};
if(!synth){fallback();return;}
const u=new SpeechSynthesisUtterance(line);utterance=u;u.lang=speaker==='Emma'?'en-GB':'en-US';u.rate=.88;const voices=synth.getVoices();const voice=voices.find(v=>v.lang===u.lang&&v.localService)||voices.find(v=>v.lang===u.lang);if(voice)u.voice=voice;
u.onstart=()=>{if(run===token&&!done)root.dataset.speaking='true';};u.onend=advance;u.onerror=fallback;
timer=setTimeout(()=>{if(run!==token||done)return;u.onend=null;u.onerror=null;synth.cancel();fallback();},Math.max(8000,line.length*180));try{synth.speak(u);}catch(e){fallback();}
}
button.setAttribute('aria-pressed','false');controls.hidden=false;
button.addEventListener('click',()=>{if(playing){cancel();status.textContent='Demostración detenida';return;}cancel();playing=true;log.replaceChildren();label.textContent='Detener demostración';button.setAttribute('aria-pressed','true');status.textContent=synth?'Ejemplo comercial · Voz del navegador':'Audio no disponible · Demostración en texto';next(0,token);});
window.addEventListener('pagehide',()=>{if(playing)cancel();});
})();