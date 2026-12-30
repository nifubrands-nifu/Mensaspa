#!/usr/bin/env python3
"""MensaSpa cloud printer agent: HTTPS long-poll loop to local macOS CUPS queue."""
import base64, json, os, subprocess, time, urllib.request, urllib.error
BASE=os.environ.get('MENSA_SPA_CLOUD_URL','').rstrip('/')
UID=os.environ.get('MENSA_SPA_DEVICE_UID','')
TOKEN=os.environ.get('MENSA_SPA_BRIDGE_TOKEN','')
PRINTER=os.environ.get('MENSA_SPA_CUPS_PRINTER','')
POLL=int(os.environ.get('MENSA_SPA_POLL_SECONDS','3'))
if not (BASE.startswith('https://') and UID and TOKEN and PRINTER): raise SystemExit('Configure HTTPS cloud URL, device UID, bridge token and exact CUPS printer queue.')
def api(path, method='GET', body=None):
    data=json.dumps(body).encode() if body is not None else None
    req=urllib.request.Request(BASE+path,data=data,method=method,headers={'Authorization':'Bearer '+TOKEN,'Content-Type':'application/json','Accept':'application/json'})
    with urllib.request.urlopen(req,timeout=25) as res:return json.loads(res.read().decode())
print('MensaSpa cloud printer agent started; polling cloud queue. Ctrl+C stops it.')
while True:
    try:
        result=api('/api/printer-bridge/jobs/next?device_uid='+UID)
        job=result.get('job')
        if not job: time.sleep(POLL); continue
        try:
            raw=base64.b64decode(job['payload_base64'],validate=True)
            # CUPS raw mode sends the ESC/POS byte stream without text/PDF conversion.
            p=subprocess.run(['lp','-d',PRINTER,'-o','raw'],input=raw,capture_output=True,timeout=30)
            if p.returncode: raise RuntimeError((p.stderr or p.stdout).decode(errors='replace') or 'CUPS submission failed')
            api('/api/printer-bridge/jobs/'+str(job['id'])+'/ack?device_uid='+UID,'POST',{'status':'printed','message':'Submitted to local CUPS queue '+PRINTER+'.'})
        except Exception as e:
            try: api('/api/printer-bridge/jobs/'+str(job['id'])+'/ack?device_uid='+UID,'POST',{'status':'failed','message':str(e)[:1900]})
            except Exception: pass
            print('Job failed:',e,flush=True)
    except urllib.error.HTTPError as e:
        print('Cloud API HTTP error:',e.code,e.read().decode(errors='replace')[:500],flush=True);time.sleep(10)
    except Exception as e: print('Cloud connection error:',e,flush=True);time.sleep(10)
