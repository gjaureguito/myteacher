(()=>{'use strict';const root=document.getElementById('student-voice');if(!root||root.dataset.enabled!=='1')return;
const start=document.getElementById('sv-start'),stop=document.getElementById('sv-stop'),status=document.getElementById('sv-status'),audio=document.getElementById('sv-audio'),duration=document.getElementById('sv-duration'),balance=document.getElementById('sv-balance');
let pc=null,stream=null,id=null,deadlineTimer=null,busy=false;
const say=t=>{status.textContent=t;};
async function request(data){const r=await fetch('/api/student-voice.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:JSON.stringify(data)});const j=await r.json();if(!r.ok)throw Error(j.error||'Operación no disponible.');return j;}
function cleanup(){clearTimeout(deadlineTimer);deadlineTimer=null;if(pc)pc.close();pc=null;if(stream)stream.getTracks().forEach(t=>t.stop());stream=null;audio.srcObject=null;}
async function refresh(){const r=await request({action:'status'});balance.textContent=Math.floor(r.balance_seconds/60)+' min '+(r.balance_seconds%60)+' s';if(r.plan)duration.value=String(r.plan.seconds);if(r.session?.state==='unverified')say('Saldo devuelto. El cierre anterior requiere revisión antes de iniciar otra clase.');start.disabled=busy||!r.enabled||!!r.session||r.balance_seconds<Number(duration.value);return r;}
async function finish(){if(busy)return;busy=true;stop.disabled=true;cleanup();try{if(id)await request({action:'stop',id});say('Conversación finalizada en este dispositivo. Verificando cierre y saldo.');id=null;}catch(e){say('No se confirmó el cierre. El supervisor conserva la reserva.');}finally{busy=false;try{await refresh();}catch(e){start.disabled=true;}}}
start.addEventListener('click',async()=>{if(busy||pc)return;busy=true;start.disabled=true;try{
const state=await refresh();if(!state.enabled||state.session||state.balance_seconds<Number(duration.value))throw Error('No hay saldo suficiente o hay una sesión pendiente.');
stream=await navigator.mediaDevices.getUserMedia({audio:true});pc=new RTCPeerConnection();for(const t of stream.getTracks())pc.addTrack(t,stream);
pc.ontrack=e=>{audio.srcObject=e.streams[0]||new MediaStream([e.track]);audio.play().catch(()=>{});};
const channel=pc.createDataChannel('oai-events');channel.onopen=()=>{if(channel.readyState==='open')channel.send(JSON.stringify({type:'response.create'}));};
const offer=await pc.createOffer();await pc.setLocalDescription(offer);
const result=await request({action:'start',seconds:Number(duration.value),sdp:pc.localDescription.sdp});id=result.id;
await pc.setRemoteDescription({type:'answer',sdp:result.sdp});
deadlineTimer=setTimeout(finish,Math.max(0,result.deadline*1000-Date.now()));stop.disabled=false;say('Conversación iniciada.');
}catch(e){cleanup();if(id){try{await request({action:'stop',id});}catch(ignored){}id=null;}say(e.message||'No se pudo iniciar la conversación.');}finally{busy=false;try{await refresh();}catch(e){start.disabled=true;}}});
stop.addEventListener('click',finish);duration.addEventListener('change',()=>refresh().catch(()=>{start.disabled=true;}));
window.addEventListener('pagehide',()=>{cleanup();if(id)fetch('/api/student-voice.php',{method:'POST',credentials:'same-origin',keepalive:true,headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:JSON.stringify({action:'stop',id})}).catch(()=>{});});
refresh().catch(()=>{start.disabled=true;});
})();