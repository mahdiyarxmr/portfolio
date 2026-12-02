<?php
declare(strict_types=1);
require_once __DIR__.'/vendor/PHPMailer/src/Exception.php';require_once __DIR__.'/vendor/PHPMailer/src/PHPMailer.php';require_once __DIR__.'/vendor/PHPMailer/src/SMTP.php';
function smtp_send(array $config,string $recipient,string $subject,string $body):void {
 if(empty($config['host'])||empty($config['username'])||empty($config['password'])||empty($config['from_email']))throw new RuntimeException('SMTP is not configured. Draft saved.');
 if(!filter_var($recipient,FILTER_VALIDATE_EMAIL)||!filter_var($config['from_email'],FILTER_VALIDATE_EMAIL))throw new RuntimeException('Invalid email address.');
 $m=new PHPMailer\PHPMailer\PHPMailer(true);$m->isSMTP();$m->Host=$config['host'];$m->SMTPAuth=true;$m->Username=$config['username'];$m->Password=$config['password'];$m->Port=(int)($config['port']??587);$m->SMTPSecure=($config['encryption']??'tls')==='ssl'?PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS:PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;$m->Timeout=15;$m->CharSet='UTF-8';$m->setFrom($config['from_email'],$config['from_name']??'Mahdiyar Tavakoli');$m->addAddress($recipient);$m->Subject=str_replace(["\r","\n"],' ',$subject);$m->Body=$body;$m->send();
}
