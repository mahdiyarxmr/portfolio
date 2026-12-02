<?php
declare(strict_types=1);
function local_text(mixed $value,string $lang):string {if(!is_array($value))return (string)$value;$localized=$value[$lang]??'';if(is_string($localized)&&trim($localized)!==''){
 if($lang==='fa'){
  $defaults=[
   'منتشرشده در SpigotMC؛ توضیح قابلیت‌ها بر اساس صفحه عمومی پروژه است.'=>'منتشرشده در SpigotMC.',
   'سازنده: Mahdiyarxmr؛ ساخته‌شده توسط تیم MCEXE، طبق صفحه پروژه.'=>'سازنده: Mahdiyarxmr؛ پروژه‌ای از تیم MCEXE.'
  ];
  if(isset($defaults[$localized]))return $defaults[$localized];
 }
 return $localized;
 }return is_string($value['en']??null)?$value['en']:'';}
function img_path(string $p):bool {return (bool)preg_match('~^uploads/[a-f0-9]{32}\.webp$~',$p);}
function project_has_image(array $p):bool {$im=$p['images'][0]??'';return is_string($im)&&img_path($im)&&is_file(ROOT_DIR.'/'.$im);}
/** Keep user data intact: suppress only known legacy placeholder values at render time. */
function meaningful_project_text(mixed $value,string $lang):string {
 $text=trim(local_text($value,$lang));
 $known=[
 'Project contribution details are awaiting confirmation.','Project goals and scope are awaiting confirmation.','Details and implementation status are awaiting confirmation.','Individual projects and their status can be added later.','Individual works and implementation details await confirmation.',
 'جزئیات نقش در پروژه در انتظار تأیید است.','هدف و محدوده پروژه در انتظار تأیید است.','جزئیات و وضعیت پیاده‌سازی نیازمند تأیید است.','پروژه‌ها و وضعیت هرکدام بعداً اضافه می‌شوند.','جزئیات هر اثر و وضعیت پیاده‌سازی در انتظار تأیید است.',
 'プロジェクトでの役割は確認待ちです。','プロジェクトの目標と範囲は確認待ちです。','詳細と実装状況は確認待ちです。','個別の作品と状況は後から追加できます。','個別作品と実装の詳細は確認待ちです。'];
 return in_array($text,$known,true)?'':$text;
}
function conceptual_art_label(array $project,array $strings,string $lang):string {
 if(in_array(($project['id']??''),['creative','marketing'],true))return (string)$strings['concept'];
 return (string)$strings[($project['id']??'')==='mint'?'mint_visual':'concept_visual'];
}
/** Safe attributes for local images; dimensions reduce layout shift. */
function image_dimensions(string $path):string {
 static $cache=[];if(!isset($cache[$path])){$size=@getimagesize(ROOT_DIR.'/'.$path);$cache[$path]=is_array($size)?' width="'.(int)$size[0].'" height="'.(int)$size[1].'"':'';}return $cache[$path];
}
function responsive_image(string $path,string $sizes):string {
 if(!str_starts_with($path,'assets/images/')||!str_ends_with($path,'.webp'))return '';
 $small=substr($path,0,-5).'-640.webp';if(!is_file(ROOT_DIR.'/'.$small))return '';
 $large=@getimagesize(ROOT_DIR.'/'.$path);$thumb=@getimagesize(ROOT_DIR.'/'.$small);if(!is_array($large)||!is_array($thumb))return '';
 return ' srcset="'.h($small).' '.(int)$thumb[0].'w, '.h($path).' '.(int)$large[0].'w" sizes="'.h($sizes).'"';
}
function bundled_art_path(string $id):string {
 $map=['mxhome'=>'mxhome-v5.webp','mcexe-team'=>'mcexe-concept-v4.webp','xmrtp'=>'xmrtp-v5.webp','xmbedwars'=>'bedwars-v5.webp','marketing'=>'marketing-concept-v4.webp','chat'=>'chat-concept-v4.webp','creative'=>'creative-concept-v4.webp','mint'=>'mint-hero-v5.webp','imensaz'=>'imensaz-concept.webp','milan'=>'milan-concept.webp'];
 return isset($map[$id])?'assets/images/'.$map[$id]:'';
}
function site_base(array $settings):string {
 $configured=rtrim((string)($settings['site_url']??''),'/');if($configured!==''&&valid_base_url($configured))return $configured;
 $host=(string)($_SERVER['HTTP_HOST']??'');if(!preg_match('/^[a-zA-Z0-9.\-]+(?::[0-9]{1,5})?$/',$host))return '';
 $secure=!empty($_SERVER['HTTPS'])&&strtolower((string)$_SERVER['HTTPS'])!=='off';$dir=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/.' );
 return ($secure?'https':'http').'://'.$host.$dir;
}
function project_og_image(?array $project):string {if($project&&project_has_image($project))return $project['images'][0];$asset=$project?bundled_art_path((string)($project['id']??'')):'';return $asset!==''?$asset:'assets/images/hero-orb.webp';}
function render_art(array $p,string $alt,string $sizes="(max-width: 700px) 100vw, 50vw"):void {
 $im=$p['images'][0]??'';
 if(is_string($im)&&img_path($im)&&is_file(ROOT_DIR.'/'.$im)){echo '<img class="project-image" loading="lazy" decoding="async" src="'.h($im).'" alt="'.h($alt).'"'.image_dimensions($im).'>';return;}
 $file=bundled_art_path((string)($p['id']??''));
 if($file!==''){echo '<img class="project-image concept-image'.(($p['id']??'')==='mint'?' mint-image':'').'" loading="lazy" decoding="async" src="'.h($file).'" alt="'.h($alt).'"'.image_dimensions($file).responsive_image($file,$sizes).'>';return;}
 // A restrained editorial cover rather than an unrelated pretend screenshot.
 echo '<div class="editorial-cover"><span aria-hidden="true">✳</span><strong>'.h($p['title']??'').'</strong><small>'.h(implode(' / ',array_slice($p['tags']??[],0,3))).'</small></div>';
}
function social_icon(string $name):string {
 $svg=['github'=>'<path d="M12 2a10 10 0 0 0-3.16 19.49c.5.09.68-.21.68-.48v-1.7c-2.78.6-3.37-1.18-3.37-1.18-.45-1.15-1.1-1.46-1.1-1.46-.91-.62.07-.61.07-.61 1 .07 1.53 1.03 1.53 1.03.89 1.52 2.34 1.08 2.91.83.09-.65.35-1.09.63-1.34-2.22-.25-4.56-1.11-4.56-4.94 0-1.09.39-1.98 1.03-2.68-.1-.25-.45-1.28.1-2.65 0 0 .84-.27 2.75 1.02a9.5 9.5 0 0 1 5 0c1.91-1.29 2.75-1.02 2.75-1.02.55 1.37.2 2.4.1 2.65.64.7 1.03 1.59 1.03 2.68 0 3.84-2.34 4.68-4.57 4.93.36.31.68.92.68 1.85v2.59c0 .27.18.58.69.48A10 10 0 0 0 12 2Z" fill="currentColor"/>','instagram'=>'<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".7" fill="currentColor"/>','telegram'=>'<path d="m21 4-3.2 16-5.1-4-2.6 2 .4-4.1L18 7.5 8.2 13 3 11.2 21 4Z" stroke-linejoin="round"/>','youtube'=>'<rect x="2.5" y="5" width="19" height="14" rx="4"/><path d="m10 9 5 3-5 3V9Z" fill="currentColor" stroke="none"/>'];
 $body=$svg[strtolower($name)]??'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c-4 5-4 13 0 18M12 3c4 5 4 13 0 18"/>';
 return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">'.$body.'</svg>';
}

function language_flag(string $lang):string {
 if($lang==='fa') return '<svg width="24" height="16" viewBox="0 0 30 20" aria-hidden="true"><path fill="#239f40" d="M0 0h30v6.67H0z"/><path fill="#fff" d="M0 6.67h30v6.66H0z"/><path fill="#da0000" d="M0 13.33h30V20H0z"/><path fill="#da0000" d="M15 7.5l.5.7-.5.5-.5-.5zm-.45 1.4h.9v4h-.9zM13 8.9c-.3 1.4.3 2.8 1.2 3.2-.3-1.1-.2-2.2.1-3.1-1.3 1-1.2 2.5-.5 3.3-1.8-.5-2.2-2.4-.8-3.4zm4 0c.3 1.4-.3 2.8-1.2 3.2.3-1.1.2-2.2-.1-3.1 1.3 1 1.2 2.5.5 3.3 1.8-.5 2.2-2.4.8-3.4z"/></svg>';
 if($lang==='ja') return '<svg width="24" height="16" viewBox="0 0 30 20" aria-hidden="true"><path fill="#fff" d="M0 0h30v20H0z"/><circle fill="#bc002d" cx="15" cy="10" r="5"/></svg>';
 return '<svg width="24" height="16" viewBox="0 0 30 20" aria-hidden="true"><path fill="#012169" d="M0 0h30v20H0z"/><path stroke="#fff" stroke-width="4" d="M0 0l30 20M30 0L0 20"/><path stroke="#c8102e" stroke-width="2" d="M0 0l30 20M30 0L0 20"/><path stroke="#fff" stroke-width="6" d="M15 0v20M0 10h30"/><path stroke="#c8102e" stroke-width="3" d="M15 0v20M0 10h30"/></svg>';
}

/** Escape text and isolate embedded Latin runs in Persian without trusting stored HTML. */
function bidi_text(string $text,string $lang):string {
 if($lang!=='fa')return h($text);
 $parts=preg_split('/([A-Za-z][A-Za-z0-9+#]*(?:\.(?=\s|$))?)/u',$text,-1,PREG_SPLIT_DELIM_CAPTURE);
 if($parts===false)return h($text);
 foreach($parts as $i=>$part)$parts[$i]=$i%2?'<bdi dir="ltr">'.h($part).'</bdi>':h($part);
 return implode('',$parts);
}
function toolbox_tag(string $tag,string $lang):string {
 if($lang!=='fa')return $tag;
 return ['3D Modeling'=>'مدل‌سازی سه‌بعدی','UI / UX'=>'رابط و تجربه کاربری','Game servers'=>'سرورهای بازی','Spigot API'=>'رابط برنامه‌نویسی Spigot'][$tag]??$tag;
}
