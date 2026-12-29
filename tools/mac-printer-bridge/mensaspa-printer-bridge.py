#!/usr/bin/env python3
"""MensaSpa localhost bridge for discovering and testing macOS CUPS printers."""
import json, os, re, subprocess
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from datetime import datetime
HOST, PORT = '127.0.0.1', 17891
ALLOWED_ORIGIN = os.environ.get('MENSA_SPA_ALLOWED_ORIGIN', '').rstrip('/')
class Handler(BaseHTTPRequestHandler):
    def log_message(self, fmt, *args): print('%s - %s' % (self.address_string(), fmt % args))
    def send_json(self, status, payload):
        data=json.dumps(payload).encode(); self.send_response(status)
        self.send_header('Content-Type','application/json; charset=utf-8'); self.send_header('Content-Length',str(len(data)))
        self.send_header('Cache-Control','no-store'); self.send_header('X-Content-Type-Options','nosniff')
        if self.headers.get('Origin') == ALLOWED_ORIGIN:
            self.send_header('Access-Control-Allow-Origin',ALLOWED_ORIGIN); self.send_header('Vary','Origin')
            self.send_header('Access-Control-Allow-Methods','GET, POST, OPTIONS'); self.send_header('Access-Control-Allow-Headers','Content-Type')
            if self.headers.get('Access-Control-Request-Private-Network') == 'true': self.send_header('Access-Control-Allow-Private-Network','true')
        self.end_headers(); self.wfile.write(data)
    def authorized(self):
        origin=self.headers.get('Origin','')
        if origin != ALLOWED_ORIGIN:
            self.send_json(403,{'ok':False,'error':f'Origin {origin!r} is not allowed. Restart the bridge and enter exactly: {ALLOWED_ORIGIN}'})
            return False
        return True
    def do_OPTIONS(self):
        if not self.authorized(): return
        self.send_response(204); self.send_header('Access-Control-Allow-Origin',ALLOWED_ORIGIN); self.send_header('Vary','Origin')
        self.send_header('Access-Control-Allow-Methods','GET, POST, OPTIONS'); self.send_header('Access-Control-Allow-Headers','Content-Type')
        if self.headers.get('Access-Control-Request-Private-Network') == 'true': self.send_header('Access-Control-Allow-Private-Network','true')
        self.end_headers()
    def do_GET(self):
        if not self.authorized(): return
        if self.path != '/printers': return self.send_json(404,{'ok':False,'error':'Endpoint not found.'})
        try:
            r=subprocess.run(['/usr/bin/lpstat','-p'],capture_output=True,text=True,timeout=8)
            if r.returncode not in (0,1): raise RuntimeError(r.stderr.strip() or 'lpstat failed')
            printers=[]
            for line in r.stdout.splitlines():
                m=re.match(r'^printer (.+?) is ',line)
                if m: printers.append({'name':m.group(1),'driver':'macOS CUPS','port':'local'})
            self.send_json(200,{'ok':True,'printers':printers})
        except Exception as e: self.send_json(500,{'ok':False,'error':str(e)})
    def do_POST(self):
        if not self.authorized(): return
        if self.path != '/test': return self.send_json(404,{'ok':False,'error':'Endpoint not found.'})
        try:
            length=int(self.headers.get('Content-Length','0'))
            if length < 1 or length > 8192: raise ValueError('Invalid request size.')
            data=json.loads(self.rfile.read(length)); name=data.get('printer_name','')
            if not isinstance(name,str) or not name.strip(): raise ValueError('Printer name is required.')
            check=subprocess.run(['/usr/bin/lpstat','-p',name],capture_output=True,text=True,timeout=8)
            if check.returncode != 0: raise ValueError(check.stderr.strip() or 'Printer is not installed in macOS CUPS.')
            sample=f'MensaSpa printer test\nPrinter: {name}\nSubmitted: {datetime.now().isoformat(timespec="seconds")}\n\n'.encode()
            job=subprocess.run(['/usr/bin/lp','-d',name],input=sample,capture_output=True,timeout=12)
            if job.returncode != 0: raise RuntimeError(job.stderr.decode(errors='replace').strip() or 'CUPS rejected the print job.')
            self.send_json(200,{'ok':True,'printer_name':name,'status':'submitted','message':'Test document submitted to the macOS CUPS print queue. Physical output is not confirmed.'})
        except Exception as e: self.send_json(500,{'ok':False,'error':str(e)})
if __name__ == '__main__':
    if not ALLOWED_ORIGIN: raise SystemExit('Set MENSA_SPA_ALLOWED_ORIGIN to the exact MensaSpa website origin (scheme + host + optional port).')
    server=ThreadingHTTPServer((HOST,PORT),Handler)
    print(f'MensaSpa macOS Printer Bridge listening on http://{HOST}:{PORT}/')
    print(f'Allowed browser origin: {ALLOWED_ORIGIN}')
    print('Keep this Terminal window open. Press Ctrl+C to stop.')
    try: server.serve_forever()
    except KeyboardInterrupt: print('\nStopping bridge...')
    finally: server.server_close()
