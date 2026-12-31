#!/usr/bin/env python3
"""
Anyichuks Real-Time Ultra-Low-Bandwidth Python Voice Relay Server
- Pure Python 3 stdlib (zero external pip dependencies).
- Runs on 127.0.0.1:8765 behind Laravel auth-gated HTTPS bridge (works on Cloudflare port 443
  across every 2G/3G/4G Nigerian mobile carrier CGNAT with zero WebRTC ICE/TURN failures).
- Relays 8 kHz G.711 mu-law voice frames (~8 KB/s) in RAM using per-room Condition wait/notify
  for instant low-latency full-duplex interactive audio.
"""

import base64
import hashlib
import hmac
import json
import os
import sys
import threading
import time
from collections import deque
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import parse_qs, urlparse

HOST = os.environ.get("VOICE_RELAY_HOST", "127.0.0.1")
PORT = int(os.environ.get("VOICE_RELAY_PORT", "8765"))
RELAY_SECRET = os.environ.get("VOICE_RELAY_SECRET", "")

MAX_FRAMES_PER_SIDE = 40      # ~10 seconds of 250ms frames max in RAM per side
MAX_FRAME_BYTES = 32768       # 32 KB hard ceiling per audio chunk
ROOM_IDLE_TTL_SEC = 600       # auto-evict idle rooms after 10 minutes
LONG_POLL_TIMEOUT_SEC = 2.0   # fast long-poll wakeup window


class CallRoom:
    def __init__(self) -> None:
        self.cond = threading.Condition()
        self.seq = 0
        # Frames stored separately by sender role ('ADMIN' or 'AGENT')
        self.frames = {
            "ADMIN": deque(maxlen=MAX_FRAMES_PER_SIDE),
            "AGENT": deque(maxlen=MAX_FRAMES_PER_SIDE),
        }
        self.last_activity = time.monotonic()

    def push(self, sender_role: str, b64_audio: str, sample_rate: int = 8000, codec: str = "mulaw") -> int:
        with self.cond:
            self.seq += 1
            self.last_activity = time.monotonic()
            self.frames[sender_role].append({
                "seq": self.seq,
                "codec": codec,
                "sr": sample_rate,
                "data": b64_audio,
                "ts": round(time.time(), 3),
            })
            self.cond.notify_all()
            return self.seq

    def pull(self, reader_role: str, after_seq: int, timeout: float = LONG_POLL_TIMEOUT_SEC):
        peer_role = "AGENT" if reader_role == "ADMIN" else "ADMIN"
        deadline = time.monotonic() + max(0.05, min(timeout, 3.0))
        with self.cond:
            self.last_activity = time.monotonic()
            while True:
                items = [f for f in self.frames[peer_role] if f["seq"] > after_seq]
                if items:
                    return items, items[-1]["seq"]
                remaining = deadline - time.monotonic()
                if remaining <= 0:
                    return [], after_seq
                self.cond.wait(timeout=remaining)


rooms_lock = threading.Lock()
rooms: dict[str, CallRoom] = {}


def get_room(call_id: str) -> CallRoom:
    with rooms_lock:
        room = rooms.get(call_id)
        if room is None:
            room = CallRoom()
            rooms[call_id] = room
        return room


def cleanup_loop() -> None:
    while True:
        time.sleep(60)
        now = time.monotonic()
        with rooms_lock:
            stale = [cid for cid, r in rooms.items() if (now - r.last_activity) > ROOM_IDLE_TTL_SEC]
            for cid in stale:
                del rooms[cid]


def check_secret(handler: BaseHTTPRequestHandler) -> bool:
    if not RELAY_SECRET:
        return True
    provided = handler.headers.get("X-Relay-Secret", "")
    return hmac.compare_digest(provided, RELAY_SECRET)


class VoiceRelayHandler(BaseHTTPRequestHandler):
    protocol_version = "HTTP/1.1"

    def log_message(self, fmt: str, *args) -> None:
        # Keep logs quiet unless an error occurs
        return

    def _send_json(self, code: int, payload: dict) -> None:
        body = json.dumps(payload, separators=(",", ":")).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(body)))
        self.send_header("Cache-Control", "no-store")
        self.end_headers()
        self.wfile.write(body)

    def do_GET(self) -> None:
        parsed = urlparse(self.path)
        if parsed.path == "/health":
            with rooms_lock:
                active_rooms = len(rooms)
            self._send_json(200, {"ok": True, "service": "anyichuks-python-voice-relay", "rooms": active_rooms})
            return

        if not check_secret(self):
            self._send_json(403, {"ok": False, "error": "Forbidden"})
            return

        if parsed.path == "/pull":
            qs = parse_qs(parsed.query)
            call_id = (qs.get("call", [""])[0]).strip()
            role = (qs.get("role", [""])[0]).strip().upper()
            try:
                after_seq = int(qs.get("after", ["0"])[0])
            except ValueError:
                after_seq = 0
            try:
                timeout = float(qs.get("wait", [str(LONG_POLL_TIMEOUT_SEC)])[0])
            except ValueError:
                timeout = LONG_POLL_TIMEOUT_SEC

            if not call_id or role not in ("ADMIN", "AGENT"):
                self._send_json(400, {"ok": False, "error": "Invalid call or role"})
                return

            room = get_room(call_id)
            frames, last_seq = room.pull(role, after_seq, timeout=timeout)
            self._send_json(200, {"ok": True, "frames": frames, "last_seq": last_seq})
            return

        self._send_json(404, {"ok": False, "error": "Not found"})

    def do_POST(self) -> None:
        parsed = urlparse(self.path)
        if not check_secret(self):
            self._send_json(403, {"ok": False, "error": "Forbidden"})
            return

        if parsed.path == "/push":
            qs = parse_qs(parsed.query)
            call_id = (qs.get("call", [""])[0]).strip()
            role = (qs.get("role", [""])[0]).strip().upper()
            if not call_id or role not in ("ADMIN", "AGENT"):
                self._send_json(400, {"ok": False, "error": "Invalid call or role"})
                return

            try:
                length = int(self.headers.get("Content-Length", "0"))
            except ValueError:
                length = 0
            if length <= 0 or length > MAX_FRAME_BYTES * 2:
                self._send_json(413, {"ok": False, "error": "Invalid audio payload size"})
                return

            raw = self.rfile.read(length)
            try:
                body = json.loads(raw.decode("utf-8"))
                b64_data = str(body.get("data", ""))
                sample_rate = int(body.get("sr", 8000))
                codec = str(body.get("codec", "mulaw"))[:16]
            except Exception:
                self._send_json(400, {"ok": False, "error": "Invalid JSON body"})
                return

            if not b64_data or len(b64_data) > MAX_FRAME_BYTES * 2:
                self._send_json(422, {"ok": False, "error": "Empty or oversized audio frame"})
                return

            # Validate base64 cleanly
            try:
                decoded = base64.b64decode(b64_data, validate=True)
                if len(decoded) == 0 or len(decoded) > MAX_FRAME_BYTES:
                    raise ValueError("bad length")
            except Exception:
                self._send_json(422, {"ok": False, "error": "Invalid base64 audio"})
                return

            room = get_room(call_id)
            seq = room.push(role, b64_data, sample_rate=sample_rate, codec=codec)
            self._send_json(200, {"ok": True, "seq": seq})
            return

        if parsed.path == "/clear":
            qs = parse_qs(parsed.query)
            call_id = (qs.get("call", [""])[0]).strip()
            with rooms_lock:
                rooms.pop(call_id, None)
            self._send_json(200, {"ok": True})
            return

        self._send_json(404, {"ok": False, "error": "Not found"})


def main() -> None:
    t = threading.Thread(target=cleanup_loop, daemon=True)
    t.start()
    server = ThreadingHTTPServer((HOST, PORT), VoiceRelayHandler)
    server.daemon_threads = True
    print(f"Anyichuks Python Voice Relay listening on http://{HOST}:{PORT}", flush=True)
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        pass
    finally:
        server.server_close()


if __name__ == "__main__":
    main()
