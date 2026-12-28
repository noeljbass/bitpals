<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}umask(0077);
$site=getenv('BB_SITE_PATH')?:dirname(__DIR__);require $site.'/api/bootstrap.php';
$maintenanceLock=fopen(dirname(bb_config()['session_path']).'/retention47.lock','c');if(!$maintenanceLock||!flock($maintenanceLock,LOCK_EX|LOCK_NB)){echo json_encode(['ok'=>true,'skipped'=>'already running'])."\n";exit;}
try{$mode=$argv[1]??'dry-run';$result=$mode==='install'?bb47_install_indexes():($mode==='dry-run'||$mode==='run'?bb47_retention($mode==='run',(int)($argv[2]??40)):throw new RuntimeException('Use install, dry-run [batch], or run [batch]'));echo json_encode($result,JSON_THROW_ON_ERROR)."\n";}catch(Throwable $e){fwrite(STDERR,'Bit Pals database maintenance failed: '.get_class($e)."\n");exit(1);}
