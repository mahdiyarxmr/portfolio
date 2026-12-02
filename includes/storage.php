<?php
declare(strict_types=1);

function data_path(string $name): string {
 if (!preg_match('/^[a-z_]+$/', $name)) throw new RuntimeException('Invalid data name');
 return PRIVATE_DIR.'/'.$name.'.json';
}

function read_unlocked(string $path, bool $allowMissing=false): array {
 if (is_link($path)) throw new RuntimeException('Symbolic link storage is not allowed');
 if (!is_file($path)) {
  if (!$allowMissing || file_exists($path) || is_link($path)) throw new RuntimeException('Missing or invalid storage path');
  return [];
 }
 $raw=file_get_contents($path);
 if ($raw===false) throw new RuntimeException('Cannot read storage');
 $data=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
 if (!is_array($data)) throw new RuntimeException('Invalid JSON storage');
 return $data;
}

function read_data(string $name): array {
 $path=data_path($name);
 $lock=fopen($path.'.lock','c');
 if (!$lock || !flock($lock,LOCK_SH)) throw new RuntimeException('Storage lock failed');
 try { return read_unlocked($path); }
 finally { flock($lock,LOCK_UN); fclose($lock); }
}

function update_data(string $name, callable $fn, bool $backup=false, bool $allowCreate=false): array {
 $path=data_path($name);
 $lock=fopen($path.'.lock','c');
 if (!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException('Storage lock failed');
 $tmp=null;
 try {
  $old=read_unlocked($path,$allowCreate);
  $new=$fn($old);
  if (!is_array($new)) throw new RuntimeException('Invalid storage update');
  $json=json_encode($new,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
  if ($backup && is_file($path)) {
   $dir=PRIVATE_DIR.'/backups';
   if (!is_dir($dir) && !mkdir($dir,0700,true) && !is_dir($dir)) throw new RuntimeException('Cannot create backup');
   if (!copy($path,$dir.'/'.$name.'-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json')) throw new RuntimeException('Backup failed');
  }
  $tmp=tempnam(PRIVATE_DIR,'.tmp-');
  if ($tmp===false) throw new RuntimeException('Temporary file failed');
  // tempnam may silently fall back to the system directory: never write private data there.
  if (realpath(dirname($tmp))!==realpath(PRIVATE_DIR)) throw new RuntimeException('Temporary file outside private storage');
  if (!chmod($tmp,0600)) throw new RuntimeException('Cannot protect temporary file');
  $written=file_put_contents($tmp,$json,LOCK_EX);
  if ($written===false || $written!==strlen($json)) throw new RuntimeException('Incomplete storage write');
  if (!rename($tmp,$path)) throw new RuntimeException('Atomic storage rename failed');
  $tmp=null;
  @chmod($path,0600);
  return $new;
 } finally {
  if (is_string($tmp)) @unlink($tmp);
  flock($lock,LOCK_UN); fclose($lock);
 }
}

function save_data(string $name,array $data,bool $backup=false):array {
 return update_data($name,fn($old)=>$data,$backup);
}

// Only the explicit fresh-install path may create a missing store.
function initialize_data(string $name,array $data):array {
 return update_data($name,function($old)use($name,$data){if(file_exists(data_path($name))||is_link(data_path($name)))throw new RuntimeException('Storage already exists');return $data;},false,true);
}
