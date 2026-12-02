<?php
declare(strict_types=1);
require_once __DIR__.'/devices.php';
function filter_events(array $events,array $query):array {$page=is_string($query['page']??null)?$query['page']:'';$ip=is_string($query['ip']??null)?$query['ip']:'';$country=is_string($query['country']??null)?$query['country']:'';$from=is_string($query['from']??null)?$query['from']:'';$to=is_string($query['to']??null)?$query['to']:'';return array_values(array_filter($events,function($r)use($page,$ip,$country,$from,$to){$date=substr((string)($r['time']??''),0,10);return (!$page||($r['page']??'')===$page)&&(!$ip||stripos((string)($r['ip']??''),$ip)!==false)&&(!$country||stripos((string)($r['country']??''),$country)!==false)&&(!$from||$date>=$from)&&(!$to||$date<=$to);}));}
function analytics_summary(array $e):array{$today=gmdate('Y-m-d');$week=gmdate('Y-m-d',time()-6*86400);$visits=[];$todayIds=[];$weekIds=[];$ips=[];foreach($e as $r){$id=(string)($r['visit_id']??'');if($id!=='')$visits[$id]=true;$date=substr((string)($r['time']??''),0,10);if($date===$today)$todayIds[$id]=true;if($date>=$week)$weekIds[$id]=true;if(($r['ip']??'unknown')!=='unknown')$ips[$r['ip']]=true;}return ['visits'=>count($visits),'views'=>count($e),'today'=>count($todayIds),'week'=>count($weekIds),'ips'=>count($ips)];}

/** The first recorded device per visit is used for visit counts, avoiding double counting. Page views retain their observed category. */
function device_summary(array $events):array {
 $stats=[];foreach(['Mobile','Desktop','Tablet','Unknown'] as $kind)$stats[$kind]=['visits'=>0,'views'=>0];
 $first=[];foreach($events as $event){$type=event_device($event);$stats[$type]['views']++;$id=(string)($event['visit_id']??'');if($id!==''&&!isset($first[$id])){$first[$id]=true;$stats[$type]['visits']++;}}
 return $stats;
}
