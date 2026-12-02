<?php
declare(strict_types=1);
/** Country-level offline lookup. No external service receives a visitor's IP. */
function country_from_ip(string $ip):string {
 if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))return 'Unknown';
 $addr=@inet_pton($ip);if($addr===false)return 'Unknown';$len=strlen($addr);if($len!==4&&$len!==16)return 'Unknown';
 $path=__DIR__.'/geoip/iptoasn-country-v'.($len===4?'4':'6').'.bin';$file=@fopen($path,'rb');if(!$file)return 'Unknown';
 try{$stat=fstat($file);$record=2*$len+2;if(!$stat||$stat['size']%$record!==0)return 'Unknown';$left=0;$right=intdiv((int)$stat['size'],$record)-1;
  while($left<=$right){$mid=intdiv($left+$right,2);if(fseek($file,$mid*$record)!==0)return 'Unknown';$row=fread($file,$record);if(strlen($row)!==$record)return 'Unknown';
   if(strcmp($addr,substr($row,0,$len))<0)$right=$mid-1;elseif(strcmp($addr,substr($row,$len,$len))>0)$left=$mid+1;
   else{$cc=substr($row,2*$len,2);return preg_match('/^[A-Z]{2}$/',$cc)?$cc:'Unknown';}}
  return 'Unknown';
 }finally{fclose($file);}
}
/** Never trust proxy country headers unless connection is from a configured trusted proxy. */
function visitor_country():string {
 if(cloudflare_trusted()){ $cc=(string)($_SERVER['HTTP_CF_IPCOUNTRY']??'');if(preg_match('/^[A-Z]{2}$/',$cc)&&!in_array($cc,['XX','T1'],true))return $cc;}
 return country_from_ip(client_ip());
}
function automatic_language(string $country):string {return match($country){'IR'=>'fa','JP'=>'ja',default=>'en'};}
