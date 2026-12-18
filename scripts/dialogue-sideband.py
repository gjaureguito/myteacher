"""Server-only Realtime sideband collector. Never settles from socket closure."""
import json
import os
import re
import subprocess
import threading
import time
import websocket

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
BRIDGE = os.path.join(ROOT, "scripts", "dialogue-sideband-bridge.php")
TYPES = {"conversation.item.input_audio_transcription.completed",
         "response.output_audio_transcript.done"}
def bridge(action, *args, event=None, timeout=10):
    return subprocess.run(["php", BRIDGE, action, *args], input=event,
        text=True, stdout=subprocess.PIPE, stderr=subprocess.DEVNULL,
        check=True, timeout=timeout).stdout

def collect(call_id, deadline, key):
    if not re.fullmatch(r"[A-Za-z0-9_-]{1,200}", call_id):
        return
    ws = None
    try:
        ws = websocket.create_connection(
            "wss://api.openai.com/v1/realtime?call_id=" + call_id,
            header=["Authorization: Bearer " + key], timeout=3,
            redirect_limit=0)
        last_observed = 0
        last_pulse = 0
        while time.time() < deadline + 20:
            if time.monotonic() - last_pulse >= 10:
                bridge("pulse", call_id)
                last_pulse = time.monotonic()
            try:
                raw = ws.recv()
            except websocket.WebSocketTimeoutException:
                continue
            if not raw:
                break
            if not isinstance(raw, str) or len(raw) > 65536:
                continue
            event = json.loads(raw)
            if not isinstance(event, dict):
                continue
            kind = event.get("type")
            if kind in TYPES or kind in {"input_audio_buffer.speech_started", "input_audio_buffer.speech_stopped", "response.output_audio_transcript.delta", "conversation.item.input_audio_transcription.delta"}:
                if time.monotonic() - last_observed >= 2:
                    bridge("observe", call_id)
                    last_observed = time.monotonic()
            if kind in TYPES:
                try:
                    bridge("event", call_id, event=json.dumps(event))
                except Exception as exc:
                    print("Sideband transcript ingest failed: " + type(exc).__name__, flush=True)
    except Exception:
        print("Sideband interrupted; reservation remains protected.", flush=True)
    finally:
        if ws is not None:
            try:
                ws.close()
            except Exception:
                pass

def review():
    try:
        bridge("review", timeout=90)
    except Exception:
        print("Assessment review unavailable.", flush=True)

def main():
    key = os.environ.get("OPENAI_API_KEY")
    if not key or os.environ.get("DIALOGUE_WORKERS_ENABLED") != "1":
        raise SystemExit("Student voice disabled")
    active = {}
    last_review = 0
    while True:
        try:
            rows = json.loads(bridge("list"))
            if time.time() - last_review >= 30:
                last_review = time.time()
                threading.Thread(target=review, daemon=True).start()
            for row in rows:
                cid = row["provider_id"]
                if cid in active or len(active) >= 3:
                    continue
                thread = threading.Thread(target=collect,
                    args=(cid, int(row["deadline"]), key), daemon=True)
                active[cid] = thread
                thread.start()
            # Never reconnect to a previously observed call in this process.
            # Missing evidence requires reconciliation rather than fabricated usage.
            active = {cid:t for cid,t in active.items() if t.is_alive() or any(r["provider_id"] == cid for r in rows)}
        except Exception:
            print("Sideband scan unavailable.", flush=True)
        time.sleep(2)

if __name__ == "__main__":
    main()
