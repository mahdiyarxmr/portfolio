<?php
declare(strict_types=1);
/** Approximate device class from User-Agent; not a hardware identifier. */
function device_type(string $ua):string {
 if ($ua==='' || preg_match('/bot|crawler|spider|slurp|headless|facebookexternalhit|curl|wget/i',$ua)) return 'Unknown';
 if (preg_match('/ipad|tablet|kindle|silk|playbook/i',$ua) || (stripos($ua,'Android')!==false && stripos($ua,'Mobile')===false)) return 'Tablet';
 if (preg_match('/mobile|iphone|ipod|android|iemobile|opera mini/i',$ua)) return 'Mobile';
 if (preg_match('/windows|macintosh|mac os x|x11|linux|cros/i',$ua)) return 'Desktop';
 return 'Unknown';
}
function event_device(array $event):string {
 $stored=$event['device']??null;
 return is_string($stored)&&in_array($stored,['Mobile','Desktop','Tablet','Unknown'],true)?$stored:device_type((string)($event['user_agent']??''));
}
