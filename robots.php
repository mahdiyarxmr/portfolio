<?php
declare(strict_types=1);require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/helpers.php';
$base=site_base($settings);$path=$base!==''?(string)(parse_url($base,PHP_URL_PATH)??''):'';$path='/'.trim($path,'/');if($path==='/')$path='';
header('Content-Type: text/plain; charset=utf-8');echo "User-agent: *\nAllow: /\n";foreach(['admin','includes','seeds','languages'] as $dir)echo 'Disallow: '.$path.'/'.$dir."/\n";if($base!=='')echo 'Sitemap: '.$base."/sitemap.php\n";
