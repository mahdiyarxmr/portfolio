<?php
declare(strict_types=1);
/** One-time upgrade: fix previously conflated projects without replacing user-edited fields. */
function upgrade_projects_v3():void {
 $marker=PRIVATE_DIR.'/.project-fixes-v3';if(is_file($marker))return;
 $legacy=json_decode((string)file_get_contents(ROOT_DIR.'/seeds/legacy-mcexe-v2.json'),true,512,JSON_THROW_ON_ERROR);
 $defaults=json_decode((string)file_get_contents(ROOT_DIR.'/seeds/projects.json'),true,512,JSON_THROW_ON_ERROR);$seed=[];foreach($defaults as $p)$seed[$p['id']]=$p; $seed['mcexe']=$seed['mxhome'];
 $all=read_data('projects');$ids=array_column($all,'id');$changes=false;
 foreach($all as $p)if(($p['id']??'')==='mcexe'&&($p['title']??'')==='XMHome / Team MCEXE'){$changes=true;break;}
 if(!in_array('xmrtp',$ids,true)||!in_array('mcexe-team',$ids,true))$changes=true;
 if($changes)update_data('projects',function($items)use($legacy,$seed){
   $ids=array_column($items,'id');
   foreach($items as &$p){if(($p['id']??'')!=='mcexe'||($p['title']??'')!=='XMHome / Team MCEXE')continue;
     foreach(['title','group','category','description','status','tags','url','visual','role','goal'] as $field){
       if(in_array($field,['category','description','status','role','goal'],true)&&is_array($p[$field]??null)){
         foreach(['en','fa','ja'] as $locale)if(($p[$field][$locale]??null)===($legacy[$field][$locale]??null))$p[$field][$locale]=$seed['mcexe'][$field][$locale];
       }elseif(($p[$field]??null)===($legacy[$field]??null))$p[$field]=$seed['mcexe'][$field];
     }
     if(isset($p['extra_links'])&&is_array($p['extra_links']))$p['extra_links']=array_values(array_filter($p['extra_links'],fn($l)=>!in_array($l['url']??'', ['https://www.spigotmc.org/resources/mxhome.141110/','https://www.spigotmc.org/resources/xmrtp.135613/'],true)));
   }unset($p);
   foreach(['xmrtp','mcexe-team'] as $id)if(!in_array($id,$ids,true))$items[]=$seed[$id];return $items;
 },true);
 if(file_put_contents($marker,'1',LOCK_EX)===false)throw new RuntimeException('Cannot save project migration marker');@chmod($marker,0600);
}

/** Rename the formerly conflated ID, without replacing an existing custom mxhome. */
function upgrade_mxhome_id_v3():void {
 $marker=PRIVATE_DIR.'/.mxhome-id-v3';if(is_file($marker))return;
 $projects=read_data('projects');$ids=array_column($projects,'id');$rename=false;
 if(!in_array('mxhome',$ids,true))foreach($projects as $p)if(($p['id']??'')==='mcexe'&&($p['title']??'')==='MXHome'){$rename=true;break;}
 if($rename)update_data('projects',function($all){foreach($all as &$p)if(($p['id']??'')==='mcexe'&&($p['title']??'')==='MXHome')$p['id']='mxhome';unset($p);return $all;},true);
 if(file_put_contents($marker,'1',LOCK_EX)===false)throw new RuntimeException('Cannot save MXHome migration marker');@chmod($marker,0600);
}
