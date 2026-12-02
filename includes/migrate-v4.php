<?php
declare(strict_types=1);
/** Apply requested portfolio changes once, while keeping private backups. */
function upgrade_projects_v4():void {
 $marker=PRIVATE_DIR.'/.project-edits-v4';if(is_file($marker))return;
 $all=read_data('projects');$changed=false;
 foreach($all as $p)if(($p['id']??'')==='personal'||(($p['id']??'')==='3d'&&!empty($p['published']))||(($p['id']??'')==='xmbedwars'&&($p['title']??'')==='XmBedwars')){$changed=true;break;}
 if($changed)update_data('projects',function($projects){$out=[];foreach($projects as $p){if(($p['id']??'')==='personal')continue;if(($p['id']??'')==='3d')$p['published']=false;if(($p['id']??'')==='xmbedwars'&&($p['title']??'')==='XmBedwars')$p['title']='XMBedwars';$out[]=$p;}return $out;},true);
 if(file_put_contents($marker,'1',LOCK_EX)===false)throw new RuntimeException('Cannot save v4 project migration marker');@chmod($marker,0600);
}
