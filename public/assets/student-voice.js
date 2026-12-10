(()=>{'use strict';const root=document.getElementById('student-voice');if(!root)return;
const start=document.getElementById('sv-start'),stop=document.getElementById('sv-stop'),status=document.getElementById('sv-status'),audio=document.getElementById('sv-audio'),duration=document.getElementById('sv-duration'),balance=document.getElementById('sv-balance');
let pc=null,stream=null,id=null,pendingId=null,deadlineTimer=null,busy=false,micBusy=false,permission=null,needsRecovery=false,lastAutoProbe=0;
const mic=document.getElementById('sv-mic'),note=document.getElementById('sv-mic-status'),help=document.getElementById('sv-mic-help');
const say=t=>{status.textContent=t;};
function micState(text,blocked=false){note.textContent=text;help.hidden=!blocked;needsRecovery=blocked;}
function micError(e){
    if(['NotAllowedError','PermissionDeniedError','SecurityError'].includes(e.name))return 'El micrófono está bloqueado. Permití el acceso en los controles del sitio. Al regresar al aula, lo comprobaremos automáticamente.';
    if(['NotReadableError','TrackStartError','AbortError'].includes(e.name))return 'El micrófono está ocupado o no responde. Cerrá otras aplicaciones de audio y reintentá.';
    if(e.name==='NotFoundError')return 'No se encontró un micrófono disponible.';
    return 'No se pudo acceder al micrófono. Usá Chrome o Safari actualizado.';
}
function getMic(){
    if(!window.isSecureContext||!navigator.mediaDevices?.getUserMedia)throw new DOMException('Micrófono no disponible','NotSupportedError');
    return navigator.mediaDevices.getUserMedia({audio:true});
}
async function probe(automatic=false){
    if(micBusy||busy||pc||document.visibilityState==='hidden')return;
    if(automatic){if(Date.now()-lastAutoProbe<1200)return;lastAutoProbe=Date.now();}
    micBusy=true;mic.disabled=true;let s=null;
    try{s=await getMic();micState('Micrófono listo.');mic.textContent='Comprobar micrófono';}
    catch(e){micState(micError(e),true);mic.textContent='Reintentar micrófono';}
    finally{s?.getTracks().forEach(t=>t.stop());micBusy=false;mic.disabled=false;}
}
mic.addEventListener('click',()=>probe(false));
async function checkPermission(){
    try{
        const p=await navigator.permissions?.query({name:'microphone'});
        if(!p)return;
        permission=p;
        const update=()=>{if(micBusy||busy||pc)return;
            if(p.state==='denied'){micState('El navegador bloqueó el micrófono. Permitilo en los controles junto a la dirección web. Al volver, lo comprobaremos automáticamente.',true);mic.textContent='Reintentar micrófono';}
            else if(p.state==='granted'){if(needsRecovery)probe(true);else{micState('Micrófono autorizado.');mic.textContent='Comprobar micrófono';}}
            else if(needsRecovery){probe(true);}
            else{micState('Al iniciar la clase, tocá Permitir si el navegador lo solicita.');}
        };
        update();p.addEventListener?.('change',update);
    }catch(e){}
}
checkPermission();
function recoverOnReturn(){
    if(!needsRecovery||busy||micBusy||pc||document.visibilityState==='hidden')return;
    // Permission APIs vary on mobile. One local probe on return, never a polling loop.
    if(permission?.state==='denied'){micState('El micrófono sigue bloqueado. Cambiá el permiso a Permitir en los controles del sitio.',true);return;}
    probe(true);
}
document.addEventListener('visibilitychange',recoverOnReturn);
window.addEventListener('focus',recoverOnReturn);
window.addEventListener('pageshow',recoverOnReturn);

async function request(data){const r=await fetch('/api/student-voice.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:JSON.stringify(data)});const j=await r.json();if(!r.ok)throw Error(j.error||'Operación no disponible.');return j;}
function cleanup(){clearTimeout(deadlineTimer);deadlineTimer=null;if(pc)pc.close();pc=null;if(stream)stream.getTracks().forEach(t=>t.stop());stream=null;audio.srcObject=null;}
async function refresh(){const r=await request({action:'status'});balance.textContent=Math.floor(r.balance_seconds/60)+' min '+(r.balance_seconds%60)+' s';if(r.plan)duration.value=String(r.plan.seconds);const previousPending=pendingId;pendingId=r.session?.id||null;stop.disabled=busy||(!id&&!pendingId);if(r.session?.state==='unverified')say('Saldo devuelto. El cierre anterior requiere revisión antes de iniciar otra clase.');else if(r.session&&!pc&&!busy)say('Hay una conversación pendiente. Podés solicitar su finalización.');else if(!busy&&!pc){if(!r.enabled)say('El servicio de voz no está disponible en este momento.');else if(r.balance_seconds<Number(duration.value))say('No hay minutos suficientes para esta clase.');else if(previousPending)say('La sesión anterior fue liberada. Ya podés iniciar una conversación.');}start.disabled=busy||!!pc||!r.enabled||!!r.session||r.balance_seconds<Number(duration.value);return r;}
async function finish(){if(busy)return;busy=true;stop.disabled=true;cleanup();try{const target=id||pendingId;if(target)await request({action:'stop',id:target});say('Conversación finalizada en este dispositivo. Cierre solicitado al servidor.');id=null;}catch(e){say('No se confirmó el cierre. El supervisor conserva la reserva.');}finally{busy=false;mic.disabled=false;try{await refresh();}catch(e){start.disabled=true;}}}
start.addEventListener('click',async()=>{if(busy||micBusy||pc)return;busy=true;start.disabled=true;mic.disabled=true;try{
// Request from the original user gesture, before awaiting server calls.
stream=await getMic();micState('Micrófono conectado.');
const state=await refresh();if(!state.enabled||state.session||state.balance_seconds<Number(duration.value))throw Error('No hay saldo suficiente o hay una sesión pendiente.');
say('Conectando con Emma…');pc=new RTCPeerConnection();for(const t of stream.getTracks())pc.addTrack(t,stream);
pc.ontrack=e=>{audio.srcObject=e.streams[0]||new MediaStream([e.track]);audio.play().catch(()=>{});};
const channel=pc.createDataChannel('oai-events');channel.onopen=()=>{if(channel.readyState==='open')channel.send(JSON.stringify({type:'response.create'}));};
const offer=await pc.createOffer();await pc.setLocalDescription(offer);
await new Promise(resolve=>{if(pc.iceGatheringState==='complete')return resolve();const peer=pc;const done=()=>{clearTimeout(timer);peer.removeEventListener('icegatheringstatechange',check);resolve();};const check=()=>{if(peer.iceGatheringState==='complete')done();};const timer=setTimeout(done,2500);peer.addEventListener('icegatheringstatechange',check);});
const result=await request({action:'start',seconds:Number(duration.value),sdp:pc.localDescription.sdp});id=result.id;
await pc.setRemoteDescription({type:'answer',sdp:result.sdp});
deadlineTimer=setTimeout(finish,Math.max(0,result.deadline*1000-Date.now()));stop.disabled=false;say('Esperando conexión de audio con Emma…');pc.onconnectionstatechange=()=>{if(!pc)return;if(pc.connectionState==='connected')say('Conversación iniciada.');else if(pc.connectionState==='failed'){say('No se pudo establecer la conexión de audio.');finish();}};if(pc.connectionState==='connected')say('Conversación iniciada.');
}catch(e){cleanup();if(id){try{await request({action:'stop',id});}catch(ignored){}id=null;}if(['NotAllowedError','PermissionDeniedError','SecurityError','NotReadableError','TrackStartError','AbortError','NotFoundError','NotSupportedError'].includes(e.name)){micState(micError(e),true);mic.textContent='Reintentar micrófono';say('No se inició la clase. Revisá el micrófono.');}else say(e.message||'No se pudo iniciar la conversación.');}finally{busy=false;mic.disabled=!!pc;try{await refresh();}catch(e){start.disabled=true;}}});
stop.addEventListener('click',finish);duration.addEventListener('change',()=>refresh().catch(()=>{start.disabled=true;}));
window.addEventListener('pagehide',()=>{cleanup();if(id)fetch('/api/student-voice.php',{method:'POST',credentials:'same-origin',keepalive:true,headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:JSON.stringify({action:'stop',id})}).catch(()=>{});});
let statusChecking=false;
async function updateIdleStatus(){if(statusChecking||busy||pc||document.visibilityState==='hidden')return;statusChecking=true;try{await refresh();}catch(e){start.disabled=true;say('No se pudo consultar el estado del aula. Volvé a intentarlo.');}finally{statusChecking=false;}}
window.addEventListener('focus',updateIdleStatus);document.addEventListener('visibilitychange',updateIdleStatus);setInterval(updateIdleStatus,4000);updateIdleStatus();
})();