<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/helpers.php';
$base=site_base($settings);if($base===''){http_response_code(400);exit('Invalid public host');}
$index=$base.'/index.php';$projects=array_values(array_filter(read_data('projects'),fn($p)=>!empty($p['published'])));
$ids=array_merge([''],array_map(fn($p)=>(string)$p['id'],$projects));$esc=fn($s)=>htmlspecialchars($s,ENT_XML1|ENT_QUOTES,'UTF-8');
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">';
foreach($ids as $id){$url=fn($l)=>$index.'?'.http_build_query(array_filter(['project'=>$id?:null,'lang'=>$l]));foreach(['en','fa','ja'] as $l){echo '<url><loc>'.$esc($url($l)).'</loc>';foreach(['en','fa','ja','x-default'] as $alt){$other=$alt==='x-default'?'en':$alt;echo '<xhtml:link rel="alternate" hreflang="'.$alt.'" href="'.$esc($url($other)).'"/>';}echo '</url>';}}
echo '</urlset>';
