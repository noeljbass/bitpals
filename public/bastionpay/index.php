<?php
declare(strict_types=1);
// All payment and inventory writes are confined to the sandbox.
ini_set('display_errors','0');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self' https://pay.bastiontech.org");
header('X-Content-Type-Options: nosniff');
function stopDemo(int $code): never {
    http_response_code($code);
    exit('Sandbox request unavailable.');
}
if (($_SERVER['HTTP_HOST']??'')!=='bitpals.net'||($_SERVER['HTTPS']??'')!=='on') stopDemo(404);
$dir=dirname(__DIR__,2).'/private/bitpals-bastionpay';
if(isset($_GET['proof'])){
    header('Content-Type: text/plain');
    if(!is_file("$dir/proof"))stopDemo(404);
    readfile("$dir/proof");
    exit;
}
if(!is_file("$dir/config.json"))stopDemo(503);
try{
    $config=json_decode(file_get_contents("$dir/config.json"),true,16,JSON_THROW_ON_ERROR);
    if(!str_starts_with($config['key'],'bp_test_')||strlen($config['secret'])!==64)stopDemo(503);
    $db=new PDO("sqlite:$dir/demo.sqlite",null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA busy_timeout=3000');
    $db->exec('CREATE TABLE IF NOT EXISTS demo_orders(ref TEXT PRIMARY KEY,invoice TEXT UNIQUE,receipt TEXT UNIQUE,created INTEGER)');
    $db->exec('CREATE TABLE IF NOT EXISTS demo_limits(bucket TEXT PRIMARY KEY,hits INTEGER,minute INTEGER)');
    function queryDemo(string $sql,...$params): PDOStatement {
        global $db;
        $stmt=$db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
    require "$dir/BastionPayClient.php";
    require "$dir/SandboxShop.php";
    $catalog=[
        'supporter_pack'=>['Supporter pack','2.99','A founder badge and a bonus inventory slot.','&#9733;'],
        'premium_month'=>['Premium pass','4.99','30 days of sandbox premium access.','&#9819;'],
        'shield_cosmetic'=>['Amber shield','1.99','A collectible shield for your test collection.','&#9670;'],
        'inventory_slot'=>['Inventory slot','0.99','One extra space in your test inventory.','&#8862;'],
        'voucher_5_usd'=>['Gift voucher','5.00','A $5 test voucher with no cash value.','&#9993;']
    ];
    $catalog['premium_once']=['BitPals Premium','4990','One-time sandbox upgrade',''];
    $shop=new SandboxShop($db,$catalog);
    if(isset($_GET['event'])){
        if($_SERVER['REQUEST_METHOD']!=='POST')stopDemo(405);
        $raw=file_get_contents('php://input',false,null,0,16385);
        if(strlen($raw)>16384)stopDemo(413);
        http_response_code($shop->receive($raw,$_SERVER['HTTP_BP_TIMESTAMP']??'',$_SERVER['HTTP_BP_SIGNATURE']??'',$config['secret']));
        exit;
    }
    require "$dir/player.php";
    $player=playerForShop();
    $cookie=$_COOKIE['__Host-BPShop']??'';
    if(!preg_match('/^[0-9a-f]{64}$/D',$cookie)){
        $cookie=bin2hex(random_bytes(32));
        setcookie('__Host-BPShop',$cookie,['expires'=>time()+2592000,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
    }
    $owner=hash('sha256',$player===null?'guest:'.$cookie:'player:'.$player);
    $back='https://bitpals.net/bastionpay/';
    $nonce=bin2hex(random_bytes(16));
    $sign=fn($n,$sku)=>hash_hmac('sha256',"shop:$owner:$cookie:$n:$sku",$config['secret']);
    if($_SERVER['REQUEST_METHOD']==='POST'){
        $nonce=$_POST['nonce']??'';
        $sku=$_POST['sku']??'';
        if($sku==='premium_once'){
            if($player===null||!isset($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],$_POST['csrf']??'')
                ||!preg_match('/^[a-f0-9]{32}$/D',$nonce)||($_POST['account']??'')!==$player)stopDemo(403);
            $billing=bb106_public($player);
            if($billing['purchased']||$billing['entitled'])stopDemo(409);
        } elseif(!isset($catalog[$sku])||!preg_match('/^[a-f0-9]{32}$/D',$nonce)||!hash_equals($sign($nonce,$sku),$_POST['csrf']??''))stopDemo(403);
        $minute=intdiv(time(),60);
        foreach([['all',25],[$_SERVER['REMOTE_ADDR'],4]] as [$ip,$limit]){
            $bucket=hash_hmac('sha256',$ip.$minute,$config['secret']);
            queryDemo('INSERT INTO demo_limits VALUES (?,1,?) ON CONFLICT(bucket) DO UPDATE SET hits=hits+1',$bucket,$minute);
            if(queryDemo('SELECT hits FROM demo_limits WHERE bucket=?',$bucket)->fetchColumn()>$limit)stopDemo(429);
        }
        queryDemo('DELETE FROM demo_limits WHERE minute<?',$minute-5);
        $ref='bp-'.substr(hash('sha256',$owner.$nonce.$sku),0,32);
        $client=new BastionPayClient($config['key'],'https://pay.bastiontech.org');
        $invoice=$shop->checkout($owner,$ref,$sku,$back,$client->createInvoice(...));
        header('Location: https://pay.bastiontech.org/checkout/'.$invoice,true,303);exit;
    }
    $orders=$shop->history($owner);
    $receipt=null;
    if(isset($_GET['receipt'])){
        $receipt=$shop->find($owner,$_GET['receipt']);
        if(!$receipt||!$receipt['granted'])stopDemo(404);
    }
    $once=false;
    $slots=$badges=$shields=$gifts=$premium=0;
    $waiting=false;
    foreach(array_reverse($orders) as $o){
        if($o['state']==='PENDING' && time()<$o['expires']+300)$waiting=true;
        if($o['state']!=='FULFILLED')continue;
        switch($o['sku']){
            case 'supporter_pack':$badges++;$slots++;break;
            case 'inventory_slot':$slots++;break;
            case 'shield_cosmetic':$shields++;break;
            case 'voucher_5_usd':$gifts++;break;
            case 'premium_once':$once=true;break;
            case 'premium_month':$premium=max($premium,$o['granted'])+2592000;break;
        }
    }
    $version=hash('sha256',json_encode($orders));
    if(isset($_GET['version'])){header('Content-Type: text/plain');exit($version);}
}catch(Throwable){stopDemo(503);}
function esc($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function shopPrice($o){
    return $o['sku']==='premium_once'?'4,990 sats':'$'.esc($o['amount']).' USD';
}
function whenShop($t){return gmdate('M j, Y H:i',$t).' UTC';}
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>BitPals | Sandbox store</title><link rel="stylesheet" href="demo.css?v=3">
<main><nav><a href="./">BitPals <b>Store</b></a><a href="./#history">Purchases</a><a href="/">Game</a></nav>
<?php if($receipt): ?>
<article class="paper"><small>BitPals &middot; Sandbox receipt</small><h1><?=esc($receipt['label'])?></h1>
<strong><?=shopPrice($receipt)?></strong>
<p>Simulated Lightning &middot; <?=esc($receipt['state'])?></p>
<dl><?php foreach(['Order'=>$receipt['ref'],'Invoice'=>$receipt['invoice'],'Paid'=>whenShop($receipt['paid']),'Delivered'=>whenShop($receipt['granted'])] as $k=>$v):?>
<dt><?=$k?></dt><dd><?=esc($v)?></dd><?php endforeach?></dl>
<p>No funds moved. This receipt has no monetary value.</p><button id="print">Print / Save PDF</button></article>
<?php else: ?>
<header><small>Sandbox &middot; <?=$player===null?'Guest':'BitPals account'?></small><h1>BitPals store</h1>
<p>Try a Lightning checkout with test funds. Items stay in this sandbox and never affect your game save.</p>
<?php if($player===null):?><p>Guest history uses this browserâ€™s 30-day cookie. <a href="/account/">Sign in</a> before buying for account-linked history.</p><?php endif?></header>
<section class="bag"><h2>Your test inventory</h2>
<p>Founder badges: <?=$badges?> &middot; Extra slots: <?=$slots?> &middot; Shields: <?=$shields?> &middot; Vouchers: <?=$gifts?></p>
<?php if($orders && $orders[0]['state']==='FULFILLED'):?>
<p><?=esc($orders[0]['label'])?> delivered. <a href="?receipt=<?=$orders[0]['ref']?>">View receipt</a></p>
<?php endif?>
<?php if($once):?><p>One-time Premium test complete. Your game account is unchanged. <a href="/premium/">Return to Premium</a></p><?php endif?>
<?php if($premium>time()):?><p>Premium through <?=whenShop($premium)?></p><?php endif?></section>
<?php if($waiting):?><p role="status" data-version="<?=$version?>">Waiting for payment confirmation. This page updates automatically. <a href="#history">View orders</a></p><?php endif?>
<h2>Shop</h2><div class="grid">
<?php foreach($catalog as $sku=>[$name,$price,$detail,$icon]):if($sku==="premium_once")continue;?>
<form method="post" action="./"><span aria-hidden="true"><?=$icon?></span><h3><?=esc($name)?></h3><p><?=esc($detail)?></p>
<input type="hidden" name="csrf" value="<?=$sign($nonce,$sku)?>"><input type="hidden" name="nonce" value="<?=$nonce?>"><input type="hidden" name="sku" value="<?=$sku?>">
<button aria-label="Checkout <?=esc($name)?> for <?=$price?> USD">Checkout &middot; $<?=$price?></button></form>
<?php endforeach?></div>
<h2 id="history">Purchase history</h2>
<?php if(!$orders):?><p>Your first test purchase will appear here.</p><?php endif?>
<?php foreach($orders as $o):?>
<article><div><b><?=esc($o['label'])?> &middot; <?=shopPrice($o)?></b><p><?=whenShop($o['created'])?></p></div>
<?php if($o['granted']):?><a href="?receipt=<?=$o['ref']?>"><?=$o['state']==='REFUNDED'?'Refunded':'Delivered'?> &middot; Receipt</a>
<?php elseif($o['state']==='PENDING' && $o['expires']>time()):?><a href="https://pay.bastiontech.org/checkout/<?=$o['invoice']?>">Resume checkout</a>
<?php else:?><?=esc(match($o['state']){'PENDING'=>'Checkout closed','CREATING'=>'Checkout incomplete',default=>ucfirst(strtolower($o['state']))})?><?php endif?></article>
<?php endforeach;endif?>
<footer>Payments simulated by BastionPay</footer></main><script src="store.js" defer></script></html>
