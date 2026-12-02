<?php
declare(strict_types=1);
require_once __DIR__.'/devices.php';
function track_view(string $page,array $settings):void {
 $ua=mb_substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,400);
 if(!empty($settings['bot_filter']) && preg_match('/bot|crawler|spider|slurp|bingpreview/i',$ua))return;
 $now=time();if(empty($_SESSION['visit_id'])||$now-(int)($_SESSION['visit_last']??0)>1800)$_SESSION['visit_id']=bin2hex(random_bytes(16));$_SESSION['visit_last']=$now;
 $browser=match(true){str_contains($ua,'Edg/')=>'Edge',str_contains($ua,'OPR/')=>'Opera',str_contains($ua,'Firefox/')=>'Firefox',str_contains($ua,'Chrome/')=>'Chrome',str_contains($ua,'Safari/')=>'Safari',default=>'Unknown'};
 $os=match(true){str_contains($ua,'Android')=>'Android',preg_match('/iPhone|iPad|iPod/',$ua)===1=>'iOS',str_contains($ua,'Windows')=>'Windows',str_contains($ua,'Mac OS')=>'macOS',str_contains($ua,'Linux')=>'Linux',default=>'Unknown'};
 $ref=(string)($_SERVER['HTTP_REFERER']??'');$refHost=parse_url($ref,PHP_URL_HOST);$ref=is_string($refHost)?mb_substr($refHost,0,200):'';
 $ip=client_ip();$country='Unknown';$city='Unknown';
 if(!empty($settings['local_geoip']))$country=visitor_country();
 elseif(cloudflare_trusted()){ $cc=(string)($_SERVER['HTTP_CF_IPCOUNTRY']??'');if(preg_match('/^[A-Z]{2}$/',$cc)&&$cc!=='XX'&&$cc!=='T1')$country=$cc;}
 $row=['visit_id'=>$_SESSION['visit_id'],'time'=>gmdate('c',$now),'ip'=>$ip,'page'=>mb_substr($page,0,200),'referrer'=>$ref,'browser'=>$browser,'os'=>$os,'device'=>device_type($ua),'user_agent'=>$ua,'country'=>$country,'city'=>$city];
 $days=max(1,min(3650,(int)($settings['analytics_retention_days']??90)));$cut=$now-$days*86400;
 update_data('visitors',function($events)use($row,$cut){$events=array_values(array_filter($events,fn($e)=>!is_array($e)||($timestamp=strtotime((string)($e['time']??'')))===false||$timestamp >= $cut));$events[]=$row;return $events;});
}
