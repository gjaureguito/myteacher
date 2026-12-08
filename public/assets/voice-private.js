(() => {
'use strict';
const room=document.getElementById('private-call');
if(!room)return;
const start=document.getElementById('private-start'),stop=document.getElementById('private-stop'),status=document.getElementById('private-status'),audio=document.getElementById('private-audio'),clock=document.getElementById('private-clock');
let pc=null,stream=null,id=null,timer=null,busy=false,ended=false;
async function request(body){
 const res=await fetch('/api/voice-private.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':room.dataset.csrf},body:JSON.stringify(body)});
 const data=await res.json();
 if(!res.ok)throw new Error(data.error||'Error de conexión');
 return data;
}
function cleanup(){
 clearInterval(timer);timer=null;
 if(stream)stream.getTracks().forEach(t=>t.stop());stream=null;
 if(pc)pc.close();pc=null;audio.srcObject=null;
 stop.disabled=true;start.disabled=true;
}
async function finish(){
 ended=true;const call=id;id=null;cleanup();
 status.textContent='Clase finalizada localmente. Solicitando cierre al servidor.';
 if(call)try{await request({action:'stop',id:call});status.textContent='Cierre solicitado al servidor.';}catch{status.textContent='Cierre local realizado; el supervisor debe finalizar la llamada.';}
}
start.addEventListener('click',async()=>{
 if(busy||ended)return;busy=true;start.disabled=true;
 try{
  document.getElementById('mic-stop')?.click();
  stream=await navigator.mediaDevices.getUserMedia({audio:true,video:false});
  pc=new RTCPeerConnection();for(const t of stream.getTracks())pc.addTrack(t,stream);
  pc.ontrack=e=>{audio.srcObject=e.streams[0]||new MediaStream([e.track]);audio.play().catch(()=>{});};
  const dc=pc.createDataChannel('oai-events');
  dc.onopen=()=>{if(!ended)dc.send(JSON.stringify({type:'response.create',response:{instructions:'Greet the student briefly and ask one simple question in English.'}}));};
  const offer=await pc.createOffer();await pc.setLocalDescription(offer);
  status.textContent='Conectando con Emma…';
  const seconds=Number(document.getElementById('private-duration')?.value||60);
  const result=await request({action:'start',sdp:offer.sdp,seconds});
  id=result.id;
  if(ended){await finish();return;}
  await pc.setRemoteDescription({type:'answer',sdp:result.sdp});
  stop.disabled=false;
  const end=Math.min(Date.now()+seconds*1000,result.deadline*1000);
  const tick=()=>{const n=Math.max(0,Math.ceil((end-Date.now())/1000));clock.textContent=String(Math.floor(n/60)).padStart(2,'0')+':'+String(n%60).padStart(2,'0');if(!n)void finish();};
  timer=setInterval(tick,250);tick();
  status.textContent='Conexión solicitada. Hablá cuando escuches a Emma.';
 }catch(e){const message=e.message||'No se pudo conectar.';await finish();status.textContent=message;}
 finally{busy=false;}
});
stop.addEventListener('click',()=>void finish());
window.addEventListener('pagehide',()=>{if(id)fetch('/api/voice-private.php',{method:'POST',keepalive:true,credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':room.dataset.csrf},body:JSON.stringify({action:'stop',id})}).catch(()=>{});ended=true;cleanup();});
})();
