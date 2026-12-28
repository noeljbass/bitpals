<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Cache-Control: no-store');
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/admin155.php';
try{
    if(!bb204_installed()||($_SERVER['HTTPS']??'')!=='on'||($_SERVER['HTTP_HOST']??'')!=='bitpals.net'){http_response_code(404);exit;}
    bb_session();
    $user=bb_user();$uid=$user['id'];$body=bb_body();
    if(($body['owner']??'')!==$uid)bb_error('Sign in again.',403);
    bb_rate('xsl204',$uid,30,60);
    $op=$body['op']??'';
    if(!in_array($op,['shop','status'],true))bb_rate('xsl-write',$uid,12,600);
    session_write_close();
    $dir=dirname(__DIR__,2).'/private/bitpals-bastionpay';
    $cfg=require $dir.'/scruple.php';
    require_once $cfg['app'].'/ScrupleShop.php';
    $shop=new ScrupleShop(bb_db(),$cfg,is_file($dir.'/scruple.enabled'));
    if($op==='admin'){
        if(!bb155_admin($user))bb_error('Unavailable.',403);
        $body['actor']=$uid;
        bb_json(['ok'=>true,'admin'=>$shop->admin($body)]);
    }
    bb_json(['ok'=>true,'result'=>$shop->player($uid,$body)]);
}catch(Throwable $e){
    bb_error('Scruple unavailable. Check existing orders before trying again.',409);
}