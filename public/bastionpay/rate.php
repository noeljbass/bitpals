<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json');
header('Cache-Control: no-store');
try{
    $data=json_decode(file_get_contents(dirname(__DIR__,2).'/private/bitpals-bastionpay/btc-estimate.json'),true,4,JSON_THROW_ON_ERROR);
    if(!is_int($data['sats'])||$data['sats']<1||$data['asof']<time()-120||$data['asof']>time()+10)throw new RuntimeException();
    echo json_encode(['sats'=>$data['sats'],'asof'=>$data['asof']]);
}catch(Throwable){http_response_code(503);echo '{}';}
