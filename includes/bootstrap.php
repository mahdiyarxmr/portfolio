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
// A missing document root or missing installation must never silently create a new identity.
$docroot=realpath((string)($_SERVER['DOCUMENT_ROOT']??''));
$appRoot=realpath(dirname(__DIR__));
if(!$docroot||!$appRoot||!is_dir($docroot)){http_response_code(503);exit('Cannot resolve document root. Contact the hosting administrator.');}
$private=dirname($docroot).'/.mahdiyar-private-'.substr(hash('sha256',$appRoot),0,12);
$fresh=false;$claim=null;
if(is_link($private)){http_response_code(503);exit('Private storage cannot be a symbolic link. Contact the hosting administrator.');}
if(!is_dir($private)){
 // A deliberate, one-use, operator-created marker is required for a new installation.
 $flag=$appRoot.'/.allow-new-install';$claim=$appRoot.'/.allow-new-install.claimed';
 if(file_exists($private)||is_link($private)||!is_file($flag)||is_link($flag)||file_exists($claim)||is_link($claim)||trim((string)@file_get_contents($flag))!=='CONFIRM FRESH INSTALL'){
  http_response_code(503);exit('Existing private storage not found. Stop and check the original document root and path. For a new installation follow the fresh-install instructions.');
 }
 if(!@rename($flag,$claim)){http_response_code(503);exit('Fresh install confirmation could not be claimed.');}
 if(!@mkdir($private,0700,false)){http_response_code(503);exit('Private storage creation failed. Do not retry setup without checking the location.');}
 $fresh=true;
}
$realPrivate=realpath($private);
if(!$realPrivate||$realPrivate===$docroot||str_starts_with($realPrivate,$docroot.DIRECTORY_SEPARATOR)){http_response_code(503);exit('Private storage must be outside the public document root.');}
define('PRIVATE_DIR',$realPrivate);define('ROOT_DIR',$appRoot);
require_once __DIR__.'/storage.php';require_once __DIR__.'/security.php';
$initLock=@fopen(PRIVATE_DIR.'/.init.lock','c');
if(!$initLock||!flock($initLock,LOCK_EX)){http_response_code(503);exit('Storage initialization unavailable.');}
try {
 $seedNames=['projects','settings','services','skills','techstack'];
 $emptyNames=['contacts','visitors','replies','limits','mail','translations','geolocation_cache'];
 if($fresh){
  $key=bin2hex(random_bytes(24));$password=bin2hex(random_bytes(24));
  foreach(['setup-key.txt'=>$key,'setup-password.txt'=>$password] as $file=>$secret){
   $path=PRIVATE_DIR.'/'.$file;$written=@file_put_contents($path,$secret,LOCK_EX);
   if($written!==strlen($secret)||!@chmod($path,0600))throw new RuntimeException('Cannot write private setup credentials');
  }
  initialize_data('admin',['username'=>'mahdiyarxmr','password_hash'=>password_hash($password,PASSWORD_DEFAULT),'must_change'=>true,'setup_hash'=>password_hash($key,PASSWORD_DEFAULT)]);
  foreach($seedNames as $name)initialize_data($name,json_decode((string)file_get_contents(ROOT_DIR.'/seeds/'.$name.'.json'),true,512,JSON_THROW_ON_ERROR));
  foreach($emptyNames as $name)initialize_data($name,[]);
  if($claim!==null&&!@unlink($claim))error_log('Remove the used fresh-install marker manually.');
 }else{
  // Never seed or reset a pre-existing installation if any store is missing or unsafe.
  foreach(array_merge(['admin'],$seedNames,$emptyNames) as $name){$path=PRIVATE_DIR.'/'.$name.'.json';if(is_link($path)||!is_file($path)||!is_readable($path))throw new RuntimeException('Private store missing, unsafe or unreadable: '.$name);}
 }
} catch (Throwable $e) {error_log($e->getMessage());http_response_code(503);exit('Private data is unavailable or incomplete. Stop and restore or check the original storage path; do not rerun setup.');}
finally {flock($initLock,LOCK_UN);fclose($initLock);}
// Bind all authenticated sessions to the current credential hash. Legacy sessions are reauthenticated.
if(!empty($_SESSION['admin'])){
 try{$account=read_data('admin');$currentVersion=hash('sha256',(string)($account['password_hash']??''));$savedVersion=$_SESSION['admin_auth_version']??null;
  if(!is_string($savedVersion)||empty($account['password_hash'])||!hash_equals($currentVersion,$savedVersion)||!isset($_SESSION['admin_last'])||time()-(int)$_SESSION['admin_last']>1800){
   unset($_SESSION['admin'],$_SESSION['admin_last'],$_SESSION['admin_auth_version']);session_regenerate_id(true);
  }else $_SESSION['admin_last']=time();
 }catch(Throwable $e){error_log($e->getMessage());http_response_code(503);exit('Authentication storage unavailable.');}
}
$settings = read_data('settings'); require_once __DIR__.'/geo.php';
$explicit=$_GET['lang']??null; $saved=$_COOKIE['mt_lang']??null;
if(is_string($explicit)&&in_array($explicit,['en','fa','ja'],true)) {
 $lang=$explicit;setcookie('mt_lang',$lang,['expires'=>time()+31536000,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
} elseif(is_string($saved)&&in_array($saved,['en','fa','ja'],true)) {$lang=$saved;}
else {$lang=automatic_language(visitor_country());}
$t = require ROOT_DIR.'/languages/'.$lang.'.php';
$overrides=read_data('translations'); if (isset($overrides[$lang]) && is_array($overrides[$lang])) foreach($overrides[$lang] as $k=>$v) if(array_key_exists($k,$t) && is_string($v)) $t[$k]=$v;

// Update only exact historic defaults at display time; preserve private user edits.
if($lang==='fa'&&($t['intro']??'')==='من مهدیارم؛ توسعه‌دهنده‌ای که وب‌سایت، سیستم بازی و جهان سه‌بعدی را ایده به ایده می‌سازد.')$t['intro']='من مهدیارم؛ توسعه‌دهنده‌ای که ایده‌ها را در قالب وب‌سایت، سیستم بازی و دنیای سه‌بعدی به واقعیت تبدیل می‌کند.';

if($lang==='fa'&&($t['concept']??'')==='طرح مفهومی ساخت هوش مصنوعی · خیالی')$t['concept']='تصویر مفهومی تولیدشده با هوش مصنوعی · خیالی';
if($lang==='ja'&&($t['work_label']??'')==='セレクト作品')$t['work_label']='主な制作作品';
