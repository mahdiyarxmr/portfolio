#!/usr/bin/env python3
"""Existing-install and inaccessible-storage checks on disposable fixtures only."""
import hashlib,json,os,pathlib,shutil,socket,subprocess,tempfile,time
import requests
ROOT=pathlib.Path(__file__).resolve().parents[1];passed=0;failed=0
def check(name,expected,actual):
 global passed,failed
 ok=expected==actual;passed+=ok;failed+=not ok;print(json.dumps({'test':name,'expected':expected,'actual':actual,'result':'PASS' if ok else 'FAIL','mode':'automated'}),flush=True)
def server_for(site):
 sock=socket.socket();sock.bind(('127.0.0.1',0));port=sock.getsockname()[1];sock.close();server=subprocess.Popen(['php','-S',f'127.0.0.1:{port}','-t',str(site)],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL);url=f'http://127.0.0.1:{port}/sitemap.php'
 for _ in range(100):
  try:return server,requests.get(url,timeout=.3)
  except requests.RequestException:time.sleep(.05)
 server.terminate();raise RuntimeError('failed to start')
with tempfile.TemporaryDirectory(prefix='portfolio-upgrade-') as d:
 base=pathlib.Path(d);site=base/'public';shutil.copytree(ROOT,site,ignore=shutil.ignore_patterns('.git','__pycache__'));priv=base/('.mahdiyar-private-'+hashlib.sha256(str(site).encode()).hexdigest()[:12]);priv.mkdir()
 for file in ['projects','settings','services','skills','techstack']:(priv/(file+'.json')).write_bytes((site/'seeds'/(file+'.json')).read_bytes())
 projects=json.loads((priv/'projects.json').read_text());projects[0]['title']='Custom administrator value';projects[0]['images']=['uploads/'+'a'*32+'.webp'];next(x for x in projects if x['id']=='lunaai')['published']=False;projects.append({'id':'personal','title':'Retained legacy','published':True});(priv/'projects.json').write_text(json.dumps(projects))
 for name,value in {'admin':{'username':'fixture-only','must_change':False},'contacts':[{'id':'custom-contact','message':'fixture'}],'visitors':[{'time':'invalid-time','custom':'must retain'}],'replies':[{'id':'custom-reply'}],'limits':{},'mail':{'host':'fixture.invalid','password':'fixture-only'},'translations':{'en':{'work_label':'Custom wording'}},'geolocation_cache':{}}.items():(priv/(name+'.json')).write_text(json.dumps(value))
 image=site/'uploads'/('a'*32+'.webp');image.write_bytes((site/'assets/images/icon.webp').read_bytes()); files=list(priv.glob('*.json'))+[image];before={str(f):hashlib.sha256(f.read_bytes()).hexdigest() for f in files}
 server,r=server_for(site);server.terminate();server.wait();after={str(f):hashlib.sha256(f.read_bytes()).hexdigest() for f in files};check('existing install boots',200,r.status_code);check('private JSON and uploaded media unchanged',True,before==after);check('LunaAI draft preserved',False,next(x for x in json.loads((priv/'projects.json').read_text()) if x['id']=='lunaai')['published']);check('legacy project retained',True,any(x['id']=='personal' for x in json.loads((priv/'projects.json').read_text())))
 # Remove the disposable lock to force an initialization create failure.
 (priv/'.init.lock').unlink()
 os.chmod(priv,0o500)
 try:
  server,r=server_for(site);server.terminate();server.wait();check('unwritable private directory fails closed',503,r.status_code)
 finally:os.chmod(priv,0o700)
with tempfile.TemporaryDirectory(prefix='portfolio-symlink-') as d:
 base=pathlib.Path(d);site=base/'public';shutil.copytree(ROOT,site,ignore=shutil.ignore_patterns('.git','__pycache__'));public_target=site/'trap';public_target.mkdir();priv=base/('.mahdiyar-private-'+hashlib.sha256(str(site).encode()).hexdigest()[:12]);priv.symlink_to(public_target,target_is_directory=True)
 server,r=server_for(site);server.terminate();server.wait();check('private symlink into document root rejected',503,r.status_code);check('public trap contains no private files',[],list(public_target.iterdir()))
print(json.dumps({'summary':{'pass':passed,'fail':failed}}))
if failed:raise SystemExit(1)
