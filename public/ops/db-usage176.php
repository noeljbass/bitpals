<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
umask(0077);$site=getenv('BB_SITE_PATH')?:dirname(__DIR__);require $site.'/api/bootstrap.php';
try{
    $mode=$argv[1]??'sample';
    if($mode==='install')$out=bb176_install();
    elseif($mode==='sample'){$r=bb176_refresh(bb_now(),true);$out=['ok'=>$r!==null,'sampledAt'=>$r?(int)$r['sampled_at']:null,'estimatedBytes'=>$r?(int)$r['used_bytes']:null,'capacityBytes'=>$r?(int)$r['capacity_bytes']:null];}
    elseif($mode==='status')$out=['ok'=>true,'database'=>bb176_dashboard(bb_now())];
    else throw new RuntimeException('Use install, sample, or status');
    echo json_encode($out,JSON_THROW_ON_ERROR),"\n";
}catch(Throwable $e){fwrite(STDERR,'Database monitoring failed: '.get_class($e)."\n");exit(1);}
