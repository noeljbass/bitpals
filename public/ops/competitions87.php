<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}umask(0077);
$site=getenv('BB_SITE_PATH')?:dirname(__DIR__);require $site.'/api/bootstrap.php';require $site.'/api/arena.php';require $site.'/api/bitball.php';
$lock=fopen(dirname(bb_config()['session_path']).'/competitions87.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){echo "Already running\n";exit;}
try{$now=bb_now();bb87_ensure('cup',$now);bb87_ensure('bitball',$now);echo json_encode(['ok'=>true,'settled'=>bb87_tick($now),'at'=>$now],JSON_THROW_ON_ERROR)."\n";}catch(Throwable $e){fwrite(STDERR,'Competition settlement failed: '.get_class($e)."\n");exit(1);}
