"""HTTP checks using fake Twilio credentials and an isolated local database."""
import base64
import hashlib
import hmac
import os
from pathlib import Path
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request

root = Path(__file__).resolve().parents[1]
with socket.socket() as sock:
    sock.bind(('127.0.0.1', 0))
    port = sock.getsockname()[1]
with tempfile.TemporaryDirectory(prefix='myteacher-twilio-') as folder:
    callback = 'https://myteacher.com.ar/webhook/twilio.php'
    env = dict(os.environ, DB_DRIVER='sqlite', SQLITE_PATH=str(Path(folder)/'test.sqlite'),
               APP_URL='https://myteacher.com.ar', TWILIO_BOT_ENABLED='1',
               TWILIO_AUTH_TOKEN='fake-test-secret', TWILIO_ACCOUNT_SID='AC'+'a'*32,
               TWILIO_WHATSAPP_FROM='whatsapp:+15005550006', TWILIO_WEBHOOK_URL=callback)
    server = subprocess.Popen(['php', '-S', f'127.0.0.1:{port}', '-t', 'public'], cwd=root,
                              env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    local = f'http://127.0.0.1:{port}/webhook/twilio.php'
    def request(data=None, signed=True):
        headers = {}
        if data is not None:
            raw = callback + ''.join(k+v for k,v in sorted(data.items()))
            signature = base64.b64encode(hmac.new(b'fake-test-secret',raw.encode(),hashlib.sha1).digest()).decode()
            headers['X-Twilio-Signature'] = signature if signed else 'bad'
            data = urllib.parse.urlencode(data).encode()
        try:
            with urllib.request.urlopen(urllib.request.Request(local, data=data, headers=headers), timeout=10) as response:
                return response.status, response.read().decode()
        except urllib.error.HTTPError as error:
            return error.code, error.read().decode()
    try:
        for _ in range(60):
            try:
                status, _ = request()
                break
            except urllib.error.URLError:
                time.sleep(.1)
        assert status == 405
        payload = dict(AccountSid='AC'+'a'*32, To=env['TWILIO_WHATSAPP_FROM'],
                       From='whatsapp:+5491112345678', MessageSid='SM'+'a'*32, Body='hola')
        assert request(payload, signed=False)[0] == 401
        wrong_account = dict(payload, AccountSid='AC'+'b'*32)
        assert request(wrong_account)[0] == 403
        sms = dict(payload, From='+5491112345678')
        assert request(sms)[0] == 400
        code, body = request(payload)
        assert code == 200 and '<Response>' in body and '/privacy.php' in body
        assert request(payload) == (code, body)
        price = dict(payload, MessageSid='SM'+'c'*32, Body='2')
        assert 'ARS' in request(price)[1]
        print('OK: HTTP method, invalid signature, account mismatch, SMS rejection, signed reply and retry')
    finally:
        server.terminate()
        server.wait(timeout=10)
