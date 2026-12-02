#!/usr/bin/env python3
"""Destructive tests run only on a disposable copy. Dev-only: requests and beautifulsoup4."""
import hashlib, json, os, pathlib, secrets, shutil, socket, subprocess, tempfile, time
import requests
from bs4 import BeautifulSoup
ROOT=pathlib.Path(__file__).resolve().parents[1]; passed=0; failed=0
def check(name,expected,actual):
 global passed,failed
 ok=expected==actual;passed+=ok;failed+=not ok
 print(json.dumps({'test':name,'expected':expected,'actual':actual,'result':'PASS' if ok else 'FAIL','mode':'automated'},ensure_ascii=False),flush=True)
def soup(r):return BeautifulSoup(r.text,'html.parser')
def csrf(r):
 el=soup(r).select_one('[name=csrf]')
 if not el:raise ValueError('CSRF token missing at '+r.url)
 return el.get('value')
def form_data(form):
 d={}
 for el in form.select('input,textarea,select'):
  name=el.get('name');typ=el.get('type','')
  if not name or el.has_attr('disabled') or typ in ['submit','file','button'] or (typ in ['checkbox','radio'] and not el.has_attr('checked')):continue
  if el.name=='textarea':d[name]=el.text
  elif el.name=='select':
   option=el.select_one('option[selected]') or el.select_one('option');d[name]=option.get('value',option.text) if option else ''
  else:d[name]=el.get('value','on')
 return d
def hash_pw(value):
 env=os.environ.copy();env['TEST_ONLY_VALUE']=value
 return subprocess.check_output(['php','-r','echo password_hash(getenv("TEST_ONLY_VALUE"), PASSWORD_DEFAULT);'],env=env,text=True)
with tempfile.TemporaryDirectory(prefix='portfolio-http-') as temp:
 temp=pathlib.Path(temp);site=temp/'site';shutil.copytree(ROOT,site,ignore=shutil.ignore_patterns('.git','__pycache__'))
 sessions=temp/'sessions';sessions.mkdir();private=temp/('.mahdiyar-private-'+hashlib.sha256(str(site).encode()).hexdigest()[:12]);
 sock=socket.socket();sock.bind(('127.0.0.1',0));port=sock.getsockname()[1];sock.close();base=f'http://127.0.0.1:{port}/'
 with open(temp/'php.log','w') as log:
  server=subprocess.Popen(['php','-d',f'session.save_path={sessions}','-S',f'127.0.0.1:{port}','-t',str(site)],stdout=log,stderr=log)
  try:
   for _ in range(100):
    try:r=requests.get(base,timeout=.3);break
    except requests.RequestException:time.sleep(.05)
   else:raise RuntimeError('test server did not start')
   check('fresh installation HTTP',200,r.status_code)
   check('fresh private directory outside document root',True,private.is_dir() and not str(private).startswith(str(site)+'/'))
   check('fresh setup key exists',True,(private/'setup-key.txt').is_file())
   seeds=json.loads((private/'projects.json').read_text());check('fresh LunaAI draft',False,next(x for x in seeds if x['id']=='lunaai')['published'])
   # Only disposable test fixture credentials; no production password or key is used.
   password='Test-'+secrets.token_hex(16);newpass='Changed-'+secrets.token_hex(16);key=secrets.token_hex(24)
   (private/'admin.json').write_text(json.dumps({'username':'test-admin','password_hash':hash_pw(password),'must_change':True,'setup_hash':hash_pw(key)}));(private/'setup-key.txt').write_text(key)
   s=requests.Session();
   endpoints=['dashboard.php','projects.php','contacts.php','analytics.php','settings.php','hosting.php','media.php','content.php?type=skills','content.php?type=services','techstack.php','translations.php','password.php','export.php','analytics-data.php']
   for path in endpoints:
    res=s.get(base+'admin/'+path,allow_redirects=False);check('unauthorized '+path,True,res.status_code in (302,403))
   res=s.get(base+'admin/');res=s.post(base+'admin/',data={'csrf':csrf(res),'username':'test-admin','password':'bad','setup_key':key},allow_redirects=False);check('invalid login rejected',True,res.status_code==200 and 'Invalid' in res.text)
   res=s.get(base+'admin/');res=s.post(base+'admin/',data={'csrf':csrf(res),'username':'test-admin','password':password,'setup_key':'wrong'},allow_redirects=False);check('setup key required',True,res.status_code==200 and 'Invalid' in res.text)
   old_id=next((c.value for c in s.cookies if c.name.startswith('mt_') and c.name!='mt_lang'),None)
   res=s.get(base+'admin/');res=s.post(base+'admin/',data={'csrf':csrf(res),'username':'test-admin','password':password,'setup_key':key},allow_redirects=False);new_id=next((c.value for c in s.cookies if c.name.startswith('mt_') and c.name!='mt_lang'),None)
   check('login forces password change',True,res.status_code==302 and 'password.php' in res.headers.get('Location',''))
   check('session ID rotated on login',True,old_id and new_id and old_id!=new_id)
   res=s.get(base+'admin/dashboard.php',allow_redirects=False);check('forced-change blocks dashboard',True,res.status_code==302 and 'password.php' in res.headers.get('Location',''))
   res=s.get(base+'admin/password.php');res=s.post(base+'admin/password.php',data={'csrf':csrf(res),'current':password,'password':newpass,'confirm':newpass},allow_redirects=False)
   check('change password succeeds',302,res.status_code);check('setup key removed',False,(private/'setup-key.txt').exists());check('setup hash removed',False,'setup_hash' in json.loads((private/'admin.json').read_text()))
   for path in endpoints:
    res=s.get(base+'admin/'+path);check('authenticated '+path,200,res.status_code)
   res=s.post(base+'admin/projects.php',data={'action':'delete','id':'mxhome'},allow_redirects=False);check('CSRF rejection',403,res.status_code)
   for lang in ['en','fa','ja']:
    res=s.get(base,params={'lang':lang});check('locale '+lang,True,res.status_code==200 and f'lang="{lang}"' in res.text and ('dir="rtl"' in res.text)==(lang=='fa'))
   check('draft URL not public',404,s.get(base,params={'project':'lunaai'}).status_code);check('draft excluded from sitemap',False,'lunaai' in s.get(base+'sitemap.php').text)
   res=s.get(base+'admin/projects.php?edit=new');d={'csrf':csrf(res),'action':'save','existing':'0','id':'test-only','title':'<script>bad()</script>','group':'web','category_en':'Test','description_en':'Example','published':'on','order':'99','visual':'abstract'};res=s.post(base+'admin/projects.php?edit=new',data=d,allow_redirects=False);check('project create',302,res.status_code)
   res=s.get(base,params={'project':'test-only','lang':'ja'});check('project XSS escaped',True,'&lt;script&gt;' in res.text and '<script>bad()</script>' not in res.text);check('empty translation falls back to English',True,'Example' in res.text)
   res=s.get(base+'admin/projects.php?edit=test-only');f=soup(res).select_one('input[name=id]').find_parent('form');d=form_data(f);d['title']='Edit test';res=s.post(base+'admin/projects.php?edit=test-only',data=d,allow_redirects=False);check('project edit',302,res.status_code)
   res=s.get(base+'admin/projects.php');res=s.post(base+'admin/projects.php',data={'csrf':csrf(res),'action':'delete','id':'test-only'});check('project delete requires server-side confirmation',True,'Confirm the deletion' in res.text and s.get(base,params={'project':'test-only'}).status_code==200)
   res=s.get(base+'admin/projects.php');res=s.post(base+'admin/projects.php',data={'csrf':csrf(res),'action':'delete','id':'test-only','confirm_delete':'1'},allow_redirects=False);check('project delete',True,res.status_code==302 and s.get(base,params={'project':'test-only'}).status_code==404)
   res=s.get(base+'admin/media.php');res=s.post(base+'admin/media.php',data={'csrf':csrf(res),'action':'upload'},files={'image':('bad.webp',b'<?php echo 1;?>','image/webp')});check('invalid fake WebP rejected',True,'Invalid WebP' in res.text)
   res=s.get(base+'admin/media.php');res=s.post(base+'admin/media.php',data={'csrf':csrf(res),'action':'delete','file':'../seeds/projects.json','confirm_delete':'1'});check('upload traversal rejected',True,'Invalid file name' in res.text)
   res=s.get(base+'admin/media.php');
   with open(site/'assets/images/icon.webp','rb') as fp:res=s.post(base+'admin/media.php',data={'csrf':csrf(res),'action':'upload'},files={'image':('test.webp',fp,'image/webp')},allow_redirects=False)
   paths=list((site/'uploads').glob('*.webp'));check('valid WebP upload',True,res.status_code==302 and len(paths)==1)
   res=s.get(base+'admin/media.php');res=s.post(base+'admin/media.php',data={'csrf':csrf(res),'action':'delete','file':paths[0].name});check('media delete requires server-side confirmation',True,'Confirm the deletion' in res.text and paths[0].exists())
   res=s.get(base+'admin/media.php');res=s.post(base+'admin/media.php',data={'csrf':csrf(res),'action':'delete','file':paths[0].name,'confirm_delete':'1'},allow_redirects=False);check('uploaded WebP delete with backup',True,res.status_code==302 and not paths[0].exists() and bool(list((private/'backups').glob('media-*.webp'))))
   for path in ['admin/translations.php?lang=en','admin/content.php?type=skills']:
    res=s.get(base+path);res=s.post(base+path,data={'csrf':csrf(res),'json':'{broken sample'});check('invalid JSON preserves input '+path,True,'{broken sample' in res.text)
   res=s.get(base);token=csrf(res);res=s.post(base+'contact.php',data={'csrf':token,'name':'','email':'invalid','subject':'Test','message':'hello'},allow_redirects=False);check('invalid contact rejected',True,'notice=error' in res.headers.get('Location',''))
   for i in range(5):
    res=s.get(base);res=s.post(base+'contact.php',data={'csrf':csrf(res),'name':'Test','email':'test@example.org','subject':'Hello','message':'Fixture message'},allow_redirects=False)
   check('contact rate limit',True,'notice=rate' in res.headers.get('Location',''))
   contacts=json.loads((private/'contacts.json').read_text());check('valid contact stored',True,len(contacts)>0)
   if contacts:
    cid=contacts[-1]['id'];res=s.get(base+'admin/contacts.php?id='+cid);check('contact view',True,'Fixture message' in res.text)
    res=s.post(base+'admin/contacts.php?id='+cid,data={'csrf':csrf(res),'id':cid,'action':'send','reply_subject':'Response','reply':'draft test'});check('SMTP absent retains draft',True,'Draft saved' in res.text and json.loads((private/'contacts.json').read_text())[-1]['draft']=='draft test')
   res=s.get(base+'admin/export.php?type=events');check('CSV export',True,res.status_code==200 and 'text/csv' in res.headers.get('Content-Type',''))
   res=s.get(base+'admin/settings.php');d={'csrf':csrf(res),'action':'settings','site_name':'Unsaved site','display_name':'Test','username':'test','email':'bad-email','retention':'90'};res=s.post(base+'admin/settings.php',data=d);check('invalid settings retain input',True,'Unsaved site' in res.text)
   res=s.get(base+'admin/settings.php');d={'csrf':csrf(res),'action':'mail','smtp_host':'mail.test','smtp_port':'0','smtp_encryption':'tls','smtp_username':'test','smtp_password':'should-not-be-echoed','smtp_from':'test@example.org'};res=s.post(base+'admin/settings.php',data=d);check('SMTP validation does not echo password',True,'should-not-be-echoed' not in res.text and 'mail.test' in res.text)
   res=s.get(base+'admin/techstack.php');d={'csrf':csrf(res),'name[0]':'New unsaved skill','percent[0]':'101'};res=s.post(base+'admin/techstack.php',data=d);check('invalid tech entry retained',True,'New unsaved skill' in res.text and '101' in res.text)
   res=s.get(base+'admin/projects.php?edit=lunaai');d=form_data(soup(res).select_one('input[name=id]').find_parent('form'));d['published']='on';res=s.post(base+'admin/projects.php?edit=lunaai',data=d,allow_redirects=False);check('explicitly publish draft',True,res.status_code==302 and s.get(base,params={'project':'lunaai'}).status_code==200)
   res=s.get(base+'admin/projects.php?edit=lunaai');d=form_data(soup(res).select_one('input[name=id]').find_parent('form'));d.pop('published',None);res=s.post(base+'admin/projects.php?edit=lunaai',data=d,allow_redirects=False);check('return project to draft',True,res.status_code==302 and s.get(base,params={'project':'lunaai'}).status_code==404)
   visitor_file=private/'visitors.json';events=json.loads(visitor_file.read_text());events.append({'time':'not-a-date','custom':'preserve-me'});visitor_file.write_text(json.dumps(events));s.get(base);check('invalid event timestamp not silently removed',True,any(x.get('custom')=='preserve-me' for x in json.loads(visitor_file.read_text())))
   res=s.get(base+'admin/settings.php');f=soup(res).select_one('input[name=site_name]').find_parent('form');d=form_data(f);d['site_name']='Fixture portfolio';res=s.post(base+'admin/settings.php',data=d,allow_redirects=False);check('website settings save',True,res.status_code==302 and json.loads((private/'settings.json').read_text())['site_name']=='Fixture portfolio')
   res=s.get(base+'admin/settings.php');d={'csrf':csrf(res),'action':'mail','smtp_host':'smtp.example.org','smtp_port':'587','smtp_encryption':'tls','smtp_username':'fixture','smtp_password':'fixture-only-secret','smtp_from':'test@example.org','smtp_name':'Fixture'};res=s.post(base+'admin/settings.php',data=d,allow_redirects=False);check('SMTP settings save without sending',True,res.status_code==302 and json.loads((private/'mail.json').read_text()).get('host')=='smtp.example.org')
   res=s.get(base+'admin/translations.php?lang=en');form=soup(res).select_one('textarea[name=json]').find_parent('form');d=form_data(form);data=json.loads(d['json']);data['work_label']='Fixture selected work';d['json']=json.dumps(data);res=s.post(base+'admin/translations.php?lang=en',data=d,allow_redirects=False);check('translation editor save',True,res.status_code==302 and json.loads((private/'translations.json').read_text())['en']['work_label']=='Fixture selected work')
   for typ in ['skills','services']:
    res=s.get(base+'admin/content.php?type='+typ);form=soup(res).select_one('textarea[name=json]').find_parent('form');d=form_data(form);data=json.loads(d['json']);data[0]['title']['en']='Fixture '+typ;d['json']=json.dumps(data);res=s.post(base+'admin/content.php?type='+typ,data=d,allow_redirects=False);check(typ+' editor save',True,res.status_code==302 and json.loads((private/(typ+'.json')).read_text())[0]['title']['en']=='Fixture '+typ)
   res=s.get(base+'admin/techstack.php');form=soup(res).select_one('input[name="name[0]"]').find_parent('form');d=form_data(form);d['percent[0]']='46';res=s.post(base+'admin/techstack.php',data=d,allow_redirects=False);check('tech stack save',True,res.status_code==302 and json.loads((private/'techstack.json').read_text())[0]['percent']==46)
   if contacts:
    res=s.get(base+'admin/contacts.php?id='+cid);res=s.post(base+'admin/contacts.php?id='+cid,data={'csrf':csrf(res),'id':cid,'action':'read'},allow_redirects=False);check('mark contact read',True,res.status_code==302 and any(x['id']==cid and x['read'] for x in json.loads((private/'contacts.json').read_text())))
    res=s.get(base+'admin/contacts.php?id='+cid);res=s.post(base+'admin/contacts.php?id='+cid,data={'csrf':csrf(res),'id':cid,'action':'notes','notes':'fixture note'},allow_redirects=False);check('save contact note',True,res.status_code==302 and any(x['id']==cid and x['notes']=='fixture note' for x in json.loads((private/'contacts.json').read_text())))
    res=s.get(base+'admin/contacts.php?id='+cid);res=s.post(base+'admin/contacts.php?id='+cid,data={'csrf':csrf(res),'id':cid,'action':'delete'});check('contact delete requires server-side confirmation',True,'Confirm the deletion' in res.text and any(x['id']==cid for x in json.loads((private/'contacts.json').read_text())))
    res=s.get(base+'admin/contacts.php?id='+cid);res=s.post(base+'admin/contacts.php?id='+cid,data={'csrf':csrf(res),'id':cid,'action':'delete','confirm_delete':'1'},allow_redirects=False);check('delete contact creates backup',True,res.status_code==302 and not any(x['id']==cid for x in json.loads((private/'contacts.json').read_text())) and bool(list((private/'backups').glob('contacts-*.json'))))
   res=s.get(base+'admin/analytics.php');res=s.post(base+'admin/analytics.php',data={'csrf':csrf(res),'action':'clear'},allow_redirects=False);check('analytics clear requires server-side confirmation',400,res.status_code)
   before_contacts=(private/'contacts.json').read_bytes();res=s.get(base+'admin/analytics.php');res=s.post(base+'admin/analytics.php',data={'csrf':csrf(res),'action':'clear','confirm_delete':'1'},allow_redirects=False);check('clear analytics does not alter contacts',True,res.status_code==302 and json.loads((private/'visitors.json').read_text())==[] and (private/'contacts.json').read_bytes()==before_contacts)
   res=s.get(base+'admin/dashboard.php');res=s.post(base+'admin/logout.php',data={'csrf':csrf(res)},allow_redirects=False);check('logout protects admin',True,res.status_code==302 and s.get(base+'admin/dashboard.php',allow_redirects=False).status_code==302)
   res=s.get(base+'admin/');res=s.post(base+'admin/',data={'csrf':csrf(res),'username':'test-admin','password':newpass},allow_redirects=False);sid=next(c.value for c in s.cookies if c.name.startswith('mt_') and c.name!='mt_lang')
   subprocess.run(['php','-d',f'session.save_path={sessions}','-r','session_id($argv[1]);session_start();$_SESSION["admin_last"]=time()-1900;session_write_close();',sid],check=True)
   res=s.get(base+'admin/dashboard.php',allow_redirects=False);check('idle session timeout',302,res.status_code)
   blocked=False
   for _ in range(10):
    res=s.get(base+'admin/');res=s.post(base+'admin/',data={'csrf':csrf(res),'username':'test-admin','password':'invalid'},allow_redirects=False)
    if 'Too many attempts' in res.text:blocked=True;break
   check('login rate limit',True,blocked)
  finally:
   server.terminate();server.wait(timeout=5)
print(json.dumps({'summary':{'pass':passed,'fail':failed}},ensure_ascii=False))
if failed:raise SystemExit(1)
