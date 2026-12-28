<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self' https://pay.bastiontech.org");
function unavailable(string $message):never{
    http_response_code(409);
    if(($_SERVER['HTTP_X_BITPALS_WALLET']??'')==='1'){
        header('Content-Type: application/json');exit(json_encode(['error'=>$message]));
    }
    exit($message.' <a href="/support/ticket.php">Contact support</a> · <a href="/play/">Back to BitPals</a>');
}
try{
    $dir=dirname(__DIR__,2).'/private/bitpals-bastionpay';
    if(($_SERVER['HTTPS']??'')!=='on'||$_SERVER['HTTP_HOST']!=='bitpals.net'||$_SERVER['REQUEST_METHOD']!=='POST'
        ||!is_file("$dir/xmr-worker.enabled"))unavailable('Monero is unavailable.');
    require "$dir/player.php";
    $uid=playerForShop();
    if(!$uid||!bb_xmr_access($uid)||!isset($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],$_POST['csrf']??'')
        ||($_POST['account']??'')!==$uid)unavailable('Sign in again.');
    $sku=$_POST['sku']??'';
    if(!is_string($sku))unavailable('Invalid item.');
    if(bb203_enabled()){
        if(!bb203_routes($uid)['monero'])unavailable('Wallet unavailable.');
        if(in_array($sku,['satbit','veilkit'],true)&&!bb208_enabled())unavailable('Monster checkout is paused.');
        $token=bb232_start($uid,$sku,'monero');
        header("Location: https://pay.bastiontech.org/monero/$token",true,303);
        exit;
    }
    if($sku!=='premium_once')unavailable('Pack checkout is not available.');
    $billing=bb106_public($uid);
    if($billing['purchased']||$billing['entitled']||bb103_test($uid)!==null)unavailable('Check your Premium status.');
    $game=bb_db();
    $game->beginTransaction();
    $query=static function($sql,...$params)use($game){$s=$game->prepare($sql);$s->execute($params);return $s;};
    $name=$query('SELECT username FROM bb9_users WHERE id=? FOR UPDATE',$uid)->fetchColumn();
    if(!$name||bb41_deleted($uid)||bb102_premium($uid)||bb106_paid($uid))unavailable('Account unavailable or already Premium.');
    if($query("SELECT 1 FROM bp_lightning WHERE player=? AND state IN ('ISSUING','PENDING','VERIFIED','REVIEW')",$uid)->fetchColumn())unavailable('Finish your existing Lightning order first.');
    $token=$query("SELECT token FROM bp_xmr WHERE player=? AND state NOT IN ('EXPIRED','DELIVERED') ORDER BY created DESC LIMIT 1",$uid)->fetchColumn();
    if(!$token){
        if($query("SELECT 1 FROM bb106_orders WHERE user_id=? AND mode='live' AND amount=499 AND status='pending' AND created_at>?",$uid,bb_now()-36*60000)->fetchColumn())unavailable('A cash checkout is still open. Finish it or wait 36 minutes.');
        if($query('SELECT COUNT(*) FROM bp_xmr WHERE player=? AND created>?',$uid,time()-3600)->fetchColumn()>=5)unavailable('Please try again later.');
        $token=bin2hex(random_bytes(32));
        $query("INSERT INTO bp_xmr(token,player,username,created,state) VALUES(?,?,?,?,'READY')",$token,$uid,$name,time());
    }
    $game->commit();
    header("Location: https://pay.bastiontech.org/monero/$token",true,303);
}catch(DomainException $e){unavailable(htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8'));}catch(Throwable){unavailable('Cannot open checkout right now.');}
