(() => {
  'use strict';
  const room=document.getElementById('voice-room');
  if(!room || room.dataset.enabled!=='1') return;
  const start=document.getElementById('call-start'), stop=document.getElementById('call-stop');
  const status=document.getElementById('call-status'), clock=document.getElementById('call-clock');
  const level=document.getElementById('level'), duration=document.getElementById('call-duration');
  const micStart=document.getElementById('mic-start'), micStop=document.getElementById('mic-stop');
  const mute=document.getElementById('call-mute');
  let interval=null, busy=false, blocked=false;
  const api=async body=>{
    const r=await fetch('/api/voice-session.php',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':room.dataset.csrf},body:JSON.stringify(body)});
    const data=await r.json();
    if(!r.ok)throw new Error(data.error||'No se pudo procesar la sesión.');
    return data;
  };
  const transport=new window.MyTeacherVoiceTransport(document.getElementById('teacher-audio'),
    data=>api({...data,action:'start'}),
    id=>api({action:'stop',session_id:id}));
  const clear=()=>{clearInterval(interval);interval=null;clock.textContent='00:00';};
  const controls=active=>{start.disabled=active||blocked;stop.disabled=!active;mute.disabled=!active;level.disabled=duration.disabled=micStart.disabled=active;};
  const end=async()=>{
    if(busy)return;
    busy=true;blocked=true;stop.disabled=mute.disabled=true;clear();
    try{await transport.stop();status.textContent='Audio local cerrado. La liquidación del servidor está pendiente.';}
    catch(e){status.textContent='Audio local cerrado. No se confirmó la solicitud de cierre. Contactá al administrador.';}
    finally{busy=false;controls(false);}
  };
  start.addEventListener('click',async()=>{
    if(busy||blocked)return;
    busy=true;micStop.click();controls(true);stop.disabled=mute.disabled=true;
    status.textContent='Solicitando autorización y conexión…';
    try{
      const deadline=await transport.start({teacher:room.dataset.teacher,level:level.value,seconds:Number(duration.value)});
      status.textContent='Audio negociado. Esperando al profesor…';
      mute.textContent='Silenciar micrófono';mute.setAttribute('aria-pressed','false');
      const tick=()=>{const left=Math.max(0,Math.ceil(deadline-Date.now()/1000));clock.textContent=String(Math.floor(left/60)).padStart(2,'0')+':'+String(left%60).padStart(2,'0');if(left===0)end();};
      interval=setInterval(tick,250);controls(true);
    }catch(e){blocked=true;status.textContent='No se pudo iniciar. Recargá el panel para consultar el estado antes de reintentar.';controls(false);}
    finally{busy=false;}
  });
  stop.addEventListener('click',end);
  mute.addEventListener('click',()=>{
    const tracks=transport.stream?.getAudioTracks()||[];
    const muted=mute.getAttribute('aria-pressed')==='true';
    tracks.forEach(t=>t.enabled=muted);
    mute.setAttribute('aria-pressed',String(!muted));
    mute.textContent=muted?'Silenciar micrófono':'Activar micrófono';
  });
  window.addEventListener('pagehide',()=>{
    clear();
    transport.stream?.getTracks().forEach(t=>t.stop());
    transport.pc?.close();
    // Server watchdog is mandatory; browser unload is not a reliable stop signal.
  });
})();
