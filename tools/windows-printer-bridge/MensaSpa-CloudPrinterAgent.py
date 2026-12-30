#!/usr/bin/env python3
"""MensaSpa cloud printer agent for Windows: authenticated HTTPS polling + RAW spool."""
import base64,json,os,time,urllib.request,urllib.error
try: import win32print
except ImportError: raise SystemExit('Install pywin32 first: python -m pip install pywin32')
BASE=os.environ.get('MENSA_SPA_CLOUD_URL','').rstrip('/'); UID=os.environ.get('MENSA_SPA_DEVICE_UID',''); TOKEN=os.environ.get('MENSA_SPA_BRIDGE_TOKEN',''); QUEUE=os.environ.get('MENSA_SPA_PRINTER_NAME',''); POLL=int(os.environ.get('MENSA_SPA_POLL_SECONDS','3'))
if not (BASE.startswith('https://') and UID and TOKEN and QUEUE): raise SystemExit('Configure HTTPS cloud URL, device UID, bridge token and Windows printer name.')
def api(path,method='GET',body=None):
 data=json.dumps(body).encode() if body is not None else None; req=urllib.request.Request(BASE+path,data=data,method=method,headers={'Authorization':'Bearer '+TOKEN,'Content-Type':'application/json','Accept':'application/json'})
 with urllib.request.urlopen(req,timeout=25) as r:return json.loads(r.read().decode())
def raw_print(payload):
 h=win32print.OpenPrinter(QUEUE)
 try:
  job=win32print.StartDocPrinter(h,1,('MensaSpa Receipt',None,'RAW'));win32print.StartPagePrinter(h)
  try: win32print.WritePrinter(h,payload)
  finally: win32print.EndPagePrinter(h);win32print.EndDocPrinter(h)
 finally: win32print.ClosePrinter(h)
print('MensaSpa cloud printer agent running; Ctrl+C to stop.')
while True:
 try:
  j=api('/api/printer-bridge/jobs/next?device_uid='+UID).get('job')
  if not j:time.sleep(POLL);continue
  try: raw_print(base64.b64decode(j['payload_base64'],validate=True));api('/api/printer-bridge/jobs/'+str(j['id'])+'/ack?device_uid='+UID,'POST',{'status':'printed','message':'RAW job submitted to Windows spooler '+QUEUE+'.'})
  except Exception as e:
   try:api('/api/printer-bridge/jobs/'+str(j['id'])+'/ack?device_uid='+UID,'POST',{'status':'failed','message':str(e)[:1900]})
   except Exception:pass
   print('Print failed:',e,flush=True)
 except urllib.error.HTTPError as e:print('Cloud HTTP error:',e.code,e.read().decode(errors='replace')[:500],flush=True);time.sleep(10)
 except Exception as e:print('Cloud connection error:',e,flush=True);time.sleep(10)
