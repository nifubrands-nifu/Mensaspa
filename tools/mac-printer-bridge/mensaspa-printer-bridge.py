#!/usr/bin/env python3
"""MensaSpa local macOS printer bridge. Binds to loopback and checks exact Origin."""
import json, os, subprocess
from http.server import BaseHTTPRequestHandler, HTTPServer

PORT = int(os.environ.get('MENSA_SPA_BRIDGE_PORT', '17891'))
ALLOWED = os.environ.get('MENSA_SPA_ALLOWED_ORIGIN', '').rstrip('/')
if not ALLOWED:
    raise SystemExit('MENSA_SPA_ALLOWED_ORIGIN must be the exact MensaSpa site origin.')

class Handler(BaseHTTPRequestHandler):
    def send_json(self, code, data):
        raw = json.dumps(data).encode()
        self.send_response(code); self.send_header('Content-Type','application/json; charset=utf-8')
        self.send_header('Content-Length',str(len(raw))); self.send_header('Access-Control-Allow-Origin',ALLOWED)
        self.send_header('Vary','Origin'); self.send_header('Access-Control-Allow-Methods','GET, POST, OPTIONS')
        self.send_header('Access-Control-Allow-Headers','Content-Type'); self.send_header('Access-Control-Allow-Private-Network','true')
        self.end_headers(); self.wfile.write(raw)
    def do_OPTIONS(self):
        if self.headers.get('Origin') != ALLOWED: return self.send_json(403, {'ok':False,'error':'Origin not allowed.'})
        self.send_json(204, {'ok':True})
    def do_GET(self):
        if self.headers.get('Origin') != ALLOWED: return self.send_json(403, {'ok':False,'error':'Origin not allowed. Restart with the exact site origin.'})
        if self.path != '/printers': return self.send_json(404, {'ok':False,'error':'Endpoint not found.'})
        try:
            result = subprocess.run(['lpstat','-p'],capture_output=True,text=True,check=False,timeout=8)
            names=[]
            for line in result.stdout.splitlines():
                parts=line.split()
                if len(parts)>=2 and parts[0]=='printer': names.append({'name':parts[1]})
            self.send_json(200, {'ok':True,'printers':names})
        except Exception as e: self.send_json(500, {'ok':False,'error':str(e)})
    def do_POST(self):
        if self.headers.get('Origin') != ALLOWED: return self.send_json(403, {'ok':False,'error':'Origin not allowed.'})
        if self.path not in ('/test','/print'): return self.send_json(404, {'ok':False,'error':'Endpoint not found.'})
        try:
            size=int(self.headers.get('Content-Length','0'))
            if size<1 or size>40000: raise ValueError('Invalid request size.')
            payload=json.loads(self.rfile.read(size)); name=str(payload.get('printer_name','')).strip()
            if not name: raise ValueError('Printer name is required.')
            if self.path=='/test': content=f'MensaSpa printer test\nPrinter: {name}\nConnection and text print OK\n\n'
            else:
                content=str(payload.get('content',''))
                if not content or len(content)>30000: raise ValueError('Receipt content is empty or too long.')
            result=subprocess.run(['lp','-d',name],input=content,text=True,capture_output=True,timeout=12,check=False)
            if result.returncode: raise RuntimeError((result.stderr or result.stdout or 'CUPS rejected the print job').strip())
            self.send_json(200, {'ok':True,'printer_name':name,'status':'submitted','message':'Job submitted to macOS CUPS. Use browser print for logo/image output.'})
        except Exception as e: self.send_json(500, {'ok':False,'error':str(e)})
    def log_message(self,*args): pass

print(f'MensaSpa macOS Printer Bridge listening on http://127.0.0.1:{PORT}/')
print(f'Allowed browser origin: {ALLOWED}')
HTTPServer(('127.0.0.1',PORT),Handler).serve_forever()
