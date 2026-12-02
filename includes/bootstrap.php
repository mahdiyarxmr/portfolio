<?php
declare(strict_types=1);
if (PHP_VERSION_ID < 80200) { http_response_code(500); exit('PHP 8.2 or later is required.'); }
foreach (['json','session','mbstring','fileinfo','openssl'] as $extension) if(!extension_loaded($extension)){http_response_code(503);exit('Required PHP extension missing: '.htmlspecialchars($extension,ENT_QUOTES,'UTF-8'));}
ini_set('display_errors','0'); ini_set('log_errors','1');
$secure = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
ini_set('session.use_strict_mode','1'); ini_set('session.use_only_cookies','1');
session_name('mt_'.substr(hash('sha256',realpath(dirname(__DIR__))?:dirname(__DIR__)),0,12)); session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
session_start();
header('Cache-Control: private, no-store, max-age=0'); header('Vary: Cookie');
header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY'); header('Referrer-Policy: strict-origin-when-cross-origin'); header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
if(str_contains((string)($_SERVER['SCRIPT_NAME']??''),'/admin/'))header('X-Robots-Tag: noindex, nofollow');
if ($secure) header('Strict-Transport-Security: max-age=31536000');
$docroot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: realpath(dirname(__DIR__));
$private = dirname($docroot).'/.mahdiyar-private-'.substr(hash('sha256', realpath(dirname(__DIR__)) ?: dirname(__DIR__)),0,12);
if (!is_dir($private) && !@mkdir($private,0700,true) && !is_dir($private)) { http_response_code(503); exit('Private storage is unavailable. Ask your host to allow PHP to create a directory above the document root.'); }
$realPrivate = realpath($private); if (!$realPrivate || $realPrivate === $docroot || str_starts_with($realPrivate, $docroot.DIRECTORY_SEPARATOR)) { http_response_code(503); exit('Private storage must be outside the public document root.'); }
define('PRIVATE_DIR', $realPrivate); define('ROOT_DIR', dirname(__DIR__));
require_once __DIR__.'/storage.php'; require_once __DIR__.'/security.php';
$initLock = fopen(PRIVATE_DIR.'/.init.lock','c'); if (!$initLock || !flock($initLock,LOCK_EX)) { http_response_code(503); exit('Storage initialization unavailable.'); }
try {
 if (!file_exists(PRIVATE_DIR.'/admin.json')) {
  $key=bin2hex(random_bytes(24));
  file_put_contents(PRIVATE_DIR.'/setup-key.txt',$key,LOCK_EX); @chmod(PRIVATE_DIR.'/setup-key.txt',0600);
  save_data('admin',['username'=>'mahdiyarxmr','password_hash'=>'$2y$12$ukPlAHnuE3EeNgjZ0h20m.oowjptXAHfMuzOHZ3boxSq57fWXhyey','must_change'=>true,'setup_hash'=>password_hash($key,PASSWORD_DEFAULT)]);
 }
 foreach (['projects','settings','services','skills','techstack'] as $name) if (!file_exists(PRIVATE_DIR.'/'.$name.'.json')) save_data($name, json_decode((string)file_get_contents(ROOT_DIR.'/seeds/'.$name.'.json'),true,512,JSON_THROW_ON_ERROR));
 foreach (['contacts','visitors','replies','limits','mail','translations','geolocation_cache'] as $name) if (!file_exists(PRIVATE_DIR.'/'.$name.'.json')) save_data($name, []);
 // One-time upgrade: user requested that existing LunaAI records become drafts.
 $migration=PRIVATE_DIR.'/.luna-draft-v2';
 if (!is_file($migration)) {
  $existingProjects=read_data('projects'); $needsDraft=false; foreach($existingProjects as $p) if(($p['id']??'')==='lunaai' && !empty($p['published'])) {$needsDraft=true;break;}
  if($needsDraft) update_data('projects',function($all){foreach($all as &$p)if(($p['id']??'')==='lunaai')$p['published']=false;unset($p);return $all;},true);
  if(file_put_contents($migration,'1',LOCK_EX)===false) throw new RuntimeException('Cannot lock LunaAI draft migration'); @chmod($migration,0600);
 }
 $skillsMigration=PRIVATE_DIR.'/.server-skill-v2';
 if (!is_file($skillsMigration)) {
  $groups=read_data('skills');$hasServer=false;foreach($groups as $group)if(($group['id']??'')==='server-admin'||mb_strtolower((string)($group['title']['en']??''))==='server administration'){$hasServer=true;break;}
  if(!$hasServer)update_data('skills',function($all){$all[]=['id'=>'server-admin','title'=>['en'=>'Server administration','fa'=>'مدیریت سرور','ja'=>'サーバー管理'],'items'=>['Minecraft','MTA','Game servers']];return $all;},true);
  if(file_put_contents($skillsMigration,'1',LOCK_EX)===false)throw new RuntimeException('Cannot lock skills migration');@chmod($skillsMigration,0600);
 }
 require_once __DIR__.'/migrate-v3.php'; upgrade_projects_v3(); upgrade_mxhome_id_v3(); require_once __DIR__.'/migrate-v4.php'; upgrade_projects_v4();
} catch (Throwable $e) { error_log($e->getMessage()); http_response_code(503); exit('Storage initialization failed. Check private directory permissions.'); } finally { flock($initLock,LOCK_UN); fclose($initLock); }
if (isset($_SESSION['admin_last']) && time()-(int)$_SESSION['admin_last']>1800) { unset($_SESSION['admin'],$_SESSION['admin_last']); session_regenerate_id(true); }
if (!empty($_SESSION['admin'])) $_SESSION['admin_last']=time();
$settings = read_data('settings'); require_once __DIR__.'/geo.php';
$explicit=$_GET['lang']??null; $saved=$_COOKIE['mt_lang']??null;
if(is_string($explicit)&&in_array($explicit,['en','fa','ja'],true)) {
 $lang=$explicit;setcookie('mt_lang',$lang,['expires'=>time()+31536000,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
} elseif(is_string($saved)&&in_array($saved,['en','fa','ja'],true)) {$lang=$saved;}
else {$lang=automatic_language(visitor_country());}
$t = require ROOT_DIR.'/languages/'.$lang.'.php';
$overrides=read_data('translations'); if (isset($overrides[$lang]) && is_array($overrides[$lang])) foreach($overrides[$lang] as $k=>$v) if(array_key_exists($k,$t) && is_string($v)) $t[$k]=$v;
