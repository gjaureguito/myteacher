(() => {
  'use strict';
  const start = document.getElementById('mic-start');
  const stop = document.getElementById('mic-stop');
  const meter = document.getElementById('mic-meter');
  const status = document.getElementById('mic-status');
  let stream, context, frame, generation = 0;
  function cleanup() {
    generation++;
    if (frame) cancelAnimationFrame(frame);
    frame = null;
    if (stream) stream.getTracks().forEach(track => track.stop());
    stream = null;
    if (context) context.close().catch(() => {});
    context = null;
    meter.value = 0;
    start.disabled = false;
    stop.disabled = true;
    status.textContent = 'Micrófono apagado.';
  }
  start.addEventListener('click', async () => {
    cleanup();
    const attempt = generation;
    start.disabled = true;
    stop.disabled = false;
    status.textContent = 'Solicitando acceso al micrófono…';
    try {
      if (!navigator.mediaDevices?.getUserMedia) throw new Error('unsupported');
      const input = await navigator.mediaDevices.getUserMedia({audio:true,video:false});
      if (attempt !== generation) { input.getTracks().forEach(t => t.stop()); return; }
      stream = input;
      const AudioContext = window.AudioContext || window.webkitAudioContext;
      context = new AudioContext();
      await context.resume();
      if (attempt !== generation) return;
      const analyser = context.createAnalyser();
      analyser.fftSize = 1024;
      context.createMediaStreamSource(stream).connect(analyser);
      const samples = new Float32Array(analyser.fftSize);
      function update() {
        if (attempt !== generation) return;
        analyser.getFloatTimeDomainData(samples);
        let sum = 0;
        for (const sample of samples) sum += sample * sample;
        meter.value = Math.min(1, Math.sqrt(sum / samples.length) * 4);
        frame = requestAnimationFrame(update);
      }
      stream.getAudioTracks().forEach(track => track.addEventListener('ended', () => {if(attempt === generation) cleanup();}));
      status.textContent = 'Micrófono activo. Hablá para verificar el indicador.';
      update();
    } catch (error) {
      if (attempt !== generation) return;
      cleanup();
      status.textContent = 'No se pudo acceder al micrófono. Revisá los permisos del navegador, la conexión HTTPS y el dispositivo de audio.';
    }
  });
  stop.addEventListener('click', cleanup);
  window.addEventListener('pagehide', cleanup);
})(); 
