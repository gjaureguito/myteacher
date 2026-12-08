/* Transport only: not loaded by the preview page, no automatic connections.
 * Server start/stop callbacks must enforce authentication, credit and watchdog.
 */
window.MyTeacherVoiceTransport = class {
  constructor(audio, startRemote, stopRemote) {
    this.audio = audio;
    this.startRemote = startRemote;
    this.stopRemote = stopRemote;
    this.pc = null;
    this.stream = null;
    this.sessionId = null;
    this.timer = null;
    this.running = false;
  }
  async start({teacher, level, seconds}) {
    if (this.running) throw new Error("Ya hay una sesión en curso.");
    this.running = true;
    try {
      this.stream = await navigator.mediaDevices.getUserMedia({audio:true});
      this.pc = new RTCPeerConnection();
      this.pc.ontrack = e => {
        this.audio.srcObject = e.streams[0] || new MediaStream([e.track]);
        this.audio.play().catch(() => {});
      };
      for (const track of this.stream.getAudioTracks()) this.pc.addTrack(track,this.stream);
      const offer = await this.pc.createOffer();
      await this.pc.setLocalDescription(offer);
      const response = await this.startRemote({teacher,level,seconds,sdp:offer.sdp});
      if (typeof response.session_id === "string") this.sessionId = response.session_id;
      if (!this.sessionId || typeof response.sdp !== "string" || !Number.isFinite(response.deadline))
        throw new Error("Respuesta de sesión inválida.");
      const remaining = response.deadline * 1000 - Date.now();
      if (remaining <= 0) throw new Error("Reserva vencida.");
      this.timer = setTimeout(() => { this.stop().catch(() => {}); }, remaining);
      await this.pc.setRemoteDescription({type:"answer",sdp:response.sdp});
      return response.deadline;
    } catch (error) {
      await this.stop().catch(() => {});
      throw error;
    }
  }
  async stop() {
    clearTimeout(this.timer);
    if (this.stream) for (const track of this.stream.getTracks()) track.stop();
    if (this.pc) this.pc.close();
    this.audio.srcObject = null;
    this.stream = this.pc = null;
    const id = this.sessionId;
    this.sessionId = null;
    try { if (id) await this.stopRemote(id); }
    finally { this.running = false; }
  }
};
