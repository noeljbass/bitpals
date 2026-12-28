<?php
require_once __DIR__.'/../api/bootstrap.php';
require_once __DIR__.'/../api/visit236.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');
header("Content-Security-Policy: default-src 'none'; sandbox");
$token=$_GET['id']??'';
if(is_string($token)&&preg_match('/^[a-f0-9]{64}$/D',$token)&&in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true)){
    $r=visit_read('visit236:'.substr($token,0,32),false);
    if($r&&hash_equals($r[2],substr($token,32))&&visit_profile($r[0],$r[1])&&!bb41_deleted($r[0])){
        $file=@fopen(gif237_path($r[0],$r[1]),'rb');
        if($file){
            header('Content-Type: image/gif');
            header('Content-Length: '.fstat($file)['size']);
            if($_SERVER['REQUEST_METHOD']==='GET')fpassthru($file);
            fclose($file);exit;
        }
    }
}
http_response_code(404);
