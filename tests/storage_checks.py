#!/usr/bin/env python3
"""Isolated JSON storage regression checks; requires only Python 3 and PHP CLI."""
import json, os, pathlib, resource, subprocess, tempfile
ROOT=pathlib.Path(__file__).resolve().parents[1]
passed=0; failed=0
def check(name, expected, actual):
 global passed,failed
 ok=(actual==expected); passed+=ok; failed+=not ok
 print(json.dumps({'test':name,'expected':expected,'actual':actual,'result':'PASS' if ok else 'FAIL','mode':'automated'},ensure_ascii=False))
def run(code, private, *args):
 return subprocess.run(['php','-r',code,str(private),*args],cwd=ROOT,text=True,capture_output=True)
with tempfile.TemporaryDirectory(prefix='portfolio-storage-') as temp:
 p=pathlib.Path(temp); base="define('PRIVATE_DIR',$argv[1]);require 'includes/storage.php';"
 (p/'counter.json').write_text('[0]')
 code=base+"for($i=0;$i<100;$i++){update_data('counter',function($x){$x[0]++;return $x;});}"
 procs=[subprocess.Popen(['php','-r',code,str(p)],cwd=ROOT,stdout=subprocess.PIPE,stderr=subprocess.PIPE) for _ in range(8)]
 statuses=[x.wait(timeout=30) for x in procs]
 check('8 parallel writers complete', [0]*8,statuses)
 check('atomic locked counter',800,json.loads((p/'counter.json').read_text())[0])
 code=base+"update_data('counter',fn($x)=>[900],true);"
 r=run(code,p);backups=list((p/'backups').glob('counter-*.json'))
 check('backup write',0,r.returncode);check('backup holds previous data',[800],json.loads(backups[0].read_text()) if backups else None)
 check('new data after write',[900],json.loads((p/'counter.json').read_text()))
 # Restore only this disposable fixture.
 (p/'counter.json').write_bytes(backups[0].read_bytes());check('restore disposable backup',[800],json.loads((p/'counter.json').read_text()))
 (p/'counter.json').write_text('{invalid');before=(p/'counter.json').read_bytes();r=run(code,p)
 check('corrupt JSON rejects update',True,r.returncode!=0);check('corrupt JSON unchanged',True,(p/'counter.json').read_bytes()==before)
 (p/'counter.json').unlink();(p/'counter.json').symlink_to(p/'missing.json');r=run(code,p)
 check('broken symlink rejects update',True,r.returncode!=0);check('broken symlink unchanged',True,(p/'counter.json').is_symlink())
 (p/'counter.json').unlink();(p/'counter.json').write_text('[77]');old=(p/'counter.json').read_bytes()
 # A callback error must never replace old content.
 r=run(base+"update_data('counter',function($x){throw new RuntimeException('injected failure');});",p)
 check('failed transaction preserves old data',True,r.returncode!=0 and (p/'counter.json').read_bytes()==old)
 # Limit the disposable process' output-file size to provoke a short/failed write.
 def limit_output(): resource.setrlimit(resource.RLIMIT_FSIZE,(1024,1024))
 r=subprocess.run(['php','-r',base+"update_data('counter',fn($x)=>[str_repeat('x',20000)]);",str(p)],cwd=ROOT,text=True,capture_output=True,preexec_fn=limit_output)
 check('interrupted or partial temp write preserves old JSON',True,r.returncode!=0 and (p/'counter.json').read_bytes()==old)
 print(json.dumps({'summary':{'pass':passed,'fail':failed}}))
if failed: raise SystemExit(1)
