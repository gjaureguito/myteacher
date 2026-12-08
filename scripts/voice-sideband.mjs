// Internal observer. No automatic connection, no credentials in browser.
// A trusted worker must supply an authenticated WebSocket implementation.
export function sidebandUrl(callId) {
  if (typeof callId !== 'string' || !/^rtc_[A-Za-z0-9_-]{1,196}$/.test(callId)) throw new Error('Invalid call ID');
  return 'wss://api.openai.com/v1/realtime?call_id='+encodeURIComponent(callId);
}
const count = n => Number.isSafeInteger(n) && n >= 0 ? n : null;
export function summarizeEvent(raw) {
  if (typeof raw !== 'string' || raw.length > 1048576) return null;
  let event;
  try { event=JSON.parse(raw); } catch { return null; }
  if (!event || typeof event !== 'object') return null;
  if (event.type === 'session.created' || event.type === 'session.updated')
    return {kind:event.type};
  if (event.type === 'error') return {kind:'provider_error'};
  if (event.type !== 'response.done') return null;
  const r=event.response;
  if (!r || typeof r.id !== 'string' || !/^[A-Za-z0-9_-]{1,200}$/.test(r.id)) return null;
  const u=r.usage;
  return {kind:'response.done',responseId:r.id,
    status:['completed','cancelled','failed','incomplete'].includes(r.status)?r.status:'unknown',
    inputTokens:count(u?.input_tokens),outputTokens:count(u?.output_tokens),
    inputAudioTokens:count(u?.input_token_details?.audio_tokens),
    outputAudioTokens:count(u?.output_token_details?.audio_tokens),
    cachedInputTokens:count(u?.input_token_details?.cached_tokens)};
}
// The socket closing is only a monitoring incident. Never infer call duration
// or release prepaid credits from a WebSocket close or response.done.
export function attachObserver(socket, record) {
  socket.on('message', data => {
    const event=summarizeEvent(typeof data==='string'?data:data.toString('utf8'));
    if(event)record(event);
  });
  socket.on('close',()=>record({kind:'observer_closed',requiresReconciliation:true}));
  socket.on('error',()=>record({kind:'observer_error',requiresReconciliation:true}));
}
