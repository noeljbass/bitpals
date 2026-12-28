<?php
declare(strict_types=1);
function bb202_packs(): array {
 static $packs;
 return $packs??=json_decode('{"pack202-shadow":{"name":"Shadow Clan","ids":["ninja-headband","samurai-helm","shadow-mask","straw-hat"]},"pack202-cyber":{"name":"Cyberpunk","ids":["neon-visor","cyber-goggles","pulse-headset","holo-mohawk"]},"pack202-silly":{"name":"Silly Pals","ids":["frog-hat","rubber-duck","banana-peel","googly-eyes"]},"pack202-crypto":{"name":"Crypto Collection","ids":["bitcoin-beanie","laser-eyes","monero-cap","matrix-shades"]}}',true,16,JSON_THROW_ON_ERROR);
}
function bb208_enabled():bool{return is_file(dirname(__DIR__,2).'/private/bitpals-bastionpay/monsters208.enabled');}
function bb208_paid(string $uid):array{
 if(!preg_match('/^[a-f0-9]{32}$/D',$uid))return [];
 $out=[];$db=bb_db();
 $q=$db->prepare('SELECT value FROM bb9_meta WHERE name=?');
 foreach(['satbit','veilkit'] as $id){
  $q->execute(['bp-'.$id.':'.$uid]);
  if(preg_match('/^paid:bp-pack-[0-9a-f]{24}$/D',(string)$q->fetchColumn()))$out[]=$id;
 }
 if(bb204_installed()){
  $q=$db->prepare("SELECT 1 FROM bp_xsl_grants WHERE buyer=? AND sku='grainlet'");
  $q->execute([$uid]);if($q->fetchColumn())$out[]='grainlet';
 }
 return $out;
}
function bb203_enabled():bool {
 return is_file(dirname(__DIR__,2).'/private/bitpals-bastionpay/packs203.enabled');
}
function bb203_routes(string $uid):array {
 $active=bb203_enabled()&&$uid!=='';
 $dir=dirname(__DIR__,2).'/private/bitpals-bastionpay/';
 return ['lightning'=>$active&&is_file($dir.'lightning.enabled')&&is_file($dir.'lightning.health')&&filemtime($dir.'lightning.health')>time()-360&&file_get_contents($dir.'lightning.health')==='OK',
 'monero'=>$active&&is_file($dir.'xmr-worker.enabled')&&bb_xmr_access($uid)];
}
function bb203_owned(string $uid):array {
 if(!preg_match('/^[a-f0-9]{32}$/D',$uid))return [];
 $keys=[];
 foreach(bb202_packs() as $sku=>$pack)$keys['bp-'.$sku.':'.$uid]=$sku;
 $q=bb_db()->prepare('SELECT name,value FROM bb9_meta WHERE name IN ('.implode(',',array_fill(0,count($keys),'?')).')');
 $q->execute(array_keys($keys));$owned=[];
 foreach($q as $r)if(isset($keys[$r['name']])&&preg_match('/^paid:bp-pack-[0-9a-f]{24}$/D',$r['value']))$owned[]=$keys[$r['name']];
 return $owned;
}
function bb202_owned(string $uid): array {
 $coins=bb203_owned($uid);
 if($uid!==''){
  $owned=bb_db()->prepare("SELECT name FROM bb9_meta WHERE name LIKE ?");
  $owned->execute(['unlock264:'.$uid.':pack202-%']);
  foreach($owned->fetchAll(PDO::FETCH_COLUMN) as $key){
   $sku=explode(':',$key,3)[2];
   if(isset(bb202_packs()[$sku])&&!in_array($sku,$coins,true))$coins[]=$sku;
  }
 }
 if($uid!==''){
  $keys=[];
  foreach(bb202_packs() as $sku=>$pack)$keys['gift-'.$sku.':'.$uid]=$sku;
  if($keys){
   $gift=bb_db()->prepare("SELECT name FROM bb9_meta WHERE value='complimentary' AND name IN (".implode(',',array_fill(0,count($keys),'?')).")");
   $gift->execute(array_keys($keys));
   foreach($gift->fetchAll(PDO::FETCH_COLUMN) as $key)if(isset($keys[$key])&&!in_array($keys[$key],$coins,true))$coins[]=$keys[$key];
  }
 }
 if(!$uid||!in_array(bb106_config()['mode']??'', ['test','live'],true)||(bb106_mode()==='test'&&!bb103_can_test($uid)))return $coins;
 $q=bb_db()->prepare("SELECT DISTINCT price_id FROM bb106_orders WHERE user_id=? AND mode=? AND amount=199 AND currency='usd' AND status='paid' AND refunded_amount<amount AND dispute_status IN ('','won')");
 $q->execute([$uid,bb106_mode()]);
 return array_values(array_unique(array_merge($coins,array_intersect(array_keys(bb202_packs()),$q->fetchAll(PDO::FETCH_COLUMN)))));
}
function bb202_product(array $order): string {
 return isset(bb202_packs()[$order['price_id']])?$order['price_id']:'premium-v1';
}
function bb202_line(string $sku): array {
 $pack=bb202_packs()[$sku]??throw new DomainException('Unknown accessory pack.');
 return ['quantity'=>1,'price_data'=>['currency'=>'usd','unit_amount'=>199,'product_data'=>['name'=>'BitPals · '.$pack['name'].' Pack','description'=>'Four permanent cosmetic accessories for your account.']]];
}
function bb106_config(): array {$file=dirname(bb_config()['session_path']).'/stripe.php';return is_file($file)?require $file:[];}
function bb106_ready(): bool {$c=bb106_config();return !empty($c['enabled'])&&in_array($c['mode']??'', ['test','live'],true)&&preg_match('/^pk_'.($c['mode']??'').'_[A-Za-z0-9]+$/',$c['publishable_key']??'')&&preg_match('/^(?:sk|rk)_'.($c['mode']??'').'_[A-Za-z0-9]+$/',$c['secret_key']??'')&&str_starts_with($c['webhook_secret']??'','whsec_')&&str_starts_with($c['price_id']??'','price_');}
function bb106_mode(): string {return bb106_config()['mode']??'test';}
function bb106_paid(string $uid): bool {if($uid===''||!in_array(bb106_config()['mode']??'', ['test','live'],true))return false;$mode=bb106_mode();if($mode==='test'&&!bb103_can_test($uid))return false;$q=bb_db()->prepare("SELECT 1 FROM bb106_orders WHERE user_id=? AND mode=? AND amount=499 AND status='paid' AND refunded_amount<amount AND dispute_status IN ('','won') LIMIT 1");$q->execute([$uid,$mode]);return (bool)$q->fetchColumn();}
function bb_xmr_access(string $uid):bool{
 if(!preg_match('/^[0-9a-f]{32}$/D',$uid))return false;
 $file=dirname(__DIR__,2).'/private/bitpals-bastionpay/monero.enabled';
 if(!is_file($file))return false;
 $scope=trim((string)file_get_contents($file));
 return $scope==='public'||hash_equals($scope,$uid);
}
// No payment request was ever published for this specific Lightning issuance failure.
function bb234_clear_failed(string $uid,string $sku):void {
 bb_db()->prepare("UPDATE bp_lightning SET state='EXPIRED' WHERE player=? AND sku=? AND state='REVIEW' AND sealed IS NULL AND fingerprint IS NULL AND expires IS NULL AND verified IS NULL AND delivered IS NULL")->execute([$uid,$sku]);
}
function bb234_status(array $r,string $route):array {
 $state=$r['state'];$progress=$r['progress']??'PENDING';
 $resume=$state==='PENDING'&&$progress==='PENDING'&&empty($r['depth'])&&((int)($r['expires']??0)>time());
 $name=['monero'=>'Monero','lightning'=>'Lightning','scruple'=>'Scruple'][$route];
 $text=match(true){
  $state==='ISSUING'=>'Preparing your invoice…',
  $state==='VERIFIED'=>'Payment confirmed. Unlocking your purchase…',
  $state==='REVIEW'||in_array($progress,['UNDERPAID','OVERPAID','REVIEW','LATE_REVIEW'],true)=>'Payment needs review. Contact support before paying again.',
  $resume=>'Continue your open '.$name.' invoice.',
  $progress==='PENDING'&&empty($r['depth'])=>'Checking invoice status. Please wait.',
  default=>'Payment detected. Waiting for confirmation. Do not pay again.'
 };
 return ['route'=>$route,'resume'=>$resume,'text'=>$text];
}
function bb234_orders(string $uid):array {
 if(!$uid)return [];
 $out=[];$db=bb_db();
 if(bb203_enabled())foreach(['lightning'=>'bp_lightning','monero'=>'bp_xmr'] as $route=>$table){
  $extra=$route==='monero'?',progress,depth':'';
  $filter=$route==='lightning'?" AND NOT (state='REVIEW' AND sealed IS NULL AND fingerprint IS NULL AND expires IS NULL AND verified IS NULL AND delivered IS NULL)":'';
  $q=$db->prepare("SELECT sku,state,expires$extra FROM $table WHERE player=? AND state IN ('ISSUING','PENDING','VERIFIED','REVIEW')$filter");
  $q->execute([$uid]);
  foreach($q as $r)$out[$r['sku']]=bb234_status($r,$route);
 }
 if(bb204_installed()){
  $q=$db->prepare("SELECT sku,state,received,expires FROM bp_xsl_invoice WHERE merchant='bitpals' AND buyer=? AND sku IN ('grainlet','xsl-pack') AND COALESCE(fulfilled,0)=0 AND state NOT IN ('expired','cancelled','unrelated')");
  $q->execute([$uid]);
  foreach($q as $r){
   $r['progress']=$r['received']>0?'DETECTED':'PENDING';
   $r['state']=match($r['state']){'paid'=>'VERIFIED','pending','confirming','detected'=>'PENDING',default=>'REVIEW'};
   $out[$r['sku']]=bb234_status($r,'scruple');
  }
 }
 return $out;
}
function bb106_public(string $uid=''): array {$available=bb106_ready()&&(bb106_mode()==='live'||$uid!==''&&bb103_can_test($uid));return ['byteShop'=>$uid===''?null:['owner'=>$uid,'balance'=>bb247_summary($uid)['bytes'],'prices'=>bb264_prices()],'lightning'=>bb203_routes($uid)['lightning'],'walletOrders'=>bb234_orders($uid),'cryptoLive'=>bb208_enabled(),'cryptoOwned'=>bb208_paid($uid),'scruple'=>bb204_visible($uid),'packRoutes'=>bb203_routes($uid),'monero'=>bb_xmr_access($uid),'available'=>$available,'mode'=>bb106_mode(),'amount'=>499,'currency'=>'usd','purchased'=>$uid!==''&&(bb264_has($uid,'premium_once')||bb_bp_premium($uid)||bb106_paid($uid)),'entitled'=>$uid!==''&&bb102_premium($uid),'publishableKey'=>$available?bb106_config()['publishable_key']:null];}
function bb106_stripe(string $method,string $path,array $params=[],string $idempotency=''): array {if(!preg_match('~^/v1/(?:checkout/sessions(?:/[A-Za-z0-9_]+(?:/expire)?)?|payment_intents/[A-Za-z0-9_]+|charges/[A-Za-z0-9_]+|disputes/[A-Za-z0-9_]+)$~D',$path))throw new RuntimeException('Unsupported payment API path.');$c=bb106_config();$url='https://api.stripe.com'.$path;if($method==='GET'&&$params)$url.='?'.http_build_query($params);$h=curl_init($url);$headers=['Authorization: Bearer '.$c['secret_key'],'Stripe-Version: 2026-11-18.endive'];if($idempotency!=='')$headers[]='Idempotency-Key: '.$idempotency;curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>$headers,CURLOPT_CUSTOMREQUEST=>$method]);if($method==='POST')curl_setopt($h,CURLOPT_POSTFIELDS,http_build_query($params));$raw=curl_exec($h);$status=curl_getinfo($h,CURLINFO_RESPONSE_CODE);$failed=$raw===false;curl_close($h);if($failed||$status>=500)throw new RuntimeException('Payment service is temporarily unavailable. Try again shortly.');$data=json_decode((string)$raw,true);if($status<200||$status>=300||!is_array($data)){error_log('BitPals Stripe request failed HTTP '.(int)$status.' '.($data['error']['code']??'unknown'));throw new RuntimeException('Checkout could not be opened. Please try again or contact support.');}return $data;}
function bb106_order(string $id): ?array {$q=bb_db()->prepare('SELECT * FROM bb106_orders WHERE id=?');$q->execute([$id]);return $q->fetch()?:null;}
function bb106_checkout(string $uid,string $product='premium-v1'): array {
 $pack=isset(bb202_packs()[$product]);
 if(!$pack&&$product!=='premium-v1')throw new DomainException('Unknown accessory pack.');
 $price=$pack?$product:bb106_config()['price_id']??'';
 $amount=$pack?199:499;
 if(!bb106_ready()||bb106_mode()==='test'&&!bb103_can_test($uid))throw new DomainException('Purchasing is not available yet.');if($pack?in_array($product,bb202_owned($uid),true):(bb264_has($uid,'premium_once')||bb_bp_premium($uid)||bb106_paid($uid)||in_array($uid,bb_config()['supporter_user_ids']??[],true)))return ['alreadyPurchased'=>true];$db=bb_db();$db->beginTransaction();try{$q=$db->prepare('SELECT id FROM bb9_users WHERE id=?'.($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));$q->execute([$uid]);if(!$q->fetchColumn())throw new DomainException('Account not found.');if(bb203_enabled()){
 bb234_clear_failed($uid,$pack?$product:'premium_once');
 foreach(['bp_xmr','bp_lightning'] as $table){
  $pending=$db->prepare("SELECT 1 FROM $table WHERE player=? AND sku=? AND state IN ('ISSUING','PENDING','VERIFIED','REVIEW') LIMIT 1");
  $pending->execute([$uid,$pack?$product:'premium_once']);
  if($pending->fetchColumn())throw new DomainException('Finish your existing wallet checkout for this item first.');
 }
}
if(!$pack&&!bb203_enabled()&&is_file(dirname(__DIR__,2).'/private/bitpals-bastionpay/xmr-worker.enabled')){
 $x=$db->prepare("SELECT 1 FROM bp_xmr WHERE player=? AND state IN ('ISSUING','PENDING','VERIFIED','REVIEW') LIMIT 1");
 $x->execute([$uid]);
 if($x->fetchColumn())throw new DomainException('A Monero order is open. Return to Monero checkout or contact support.');
}
if(!$pack&&!bb203_enabled()&&is_file(dirname(__DIR__,2).'/private/bitpals-bastionpay/lightning.enabled')){
 $bp=$db->prepare("SELECT 1 FROM bp_lightning WHERE player=? AND state IN ('ISSUING','PENDING','VERIFIED','REVIEW') LIMIT 1");
 $bp->execute([$uid]);
 if($bp->fetchColumn())throw new DomainException('A Lightning order is open. Return to Bitcoin checkout or contact support.');
}
$mode=bb106_mode();if($pack?in_array($product,bb202_owned($uid),true):(bb264_has($uid,'premium_once')||bb_bp_premium($uid)||bb106_paid($uid)||in_array($uid,bb_config()['supporter_user_ids']??[],true))){$db->commit();return ['alreadyPurchased'=>true];}$q=$db->prepare("SELECT * FROM bb106_orders WHERE user_id=? AND mode=? AND price_id=? AND status='pending' AND created_at>? AND (session_id IS NOT NULL OR created_at>?) ORDER BY created_at DESC LIMIT 1");$q->execute([$uid,$mode,$price,bb_now()-35*60000,bb_now()-4*60000]);$order=$q->fetch();if(!$order){$id=bin2hex(random_bytes(16));$now=bb_now();$db->prepare("INSERT INTO bb106_orders (id,user_id,mode,price_id,amount,currency,status,refunded_amount,dispute_status,created_at,updated_at) VALUES (?,?,?,?,?,'usd','pending',0,'',?,?)")->execute([$id,$uid,$mode,$price,$amount,$now,$now]);$order=bb106_order($id);}$db->commit();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 $c=bb106_config();if($order['session_id'])$s=bb106_stripe('GET','/v1/checkout/sessions/'.$order['session_id']);else{$params=['mode'=>'payment','ui_mode'=>'embedded_page','redirect_on_completion'=>'never','allowed_payment_method_types'=>['card'],'line_items'=>[$pack?bb202_line($product):['price'=>$order['price_id'],'quantity'=>1]],'client_reference_id'=>$order['id'],'metadata'=>['bitpals_order'=>$order['id'],'bitpals_product'=>$product],'payment_intent_data'=>['metadata'=>['bitpals_order'=>$order['id'],'bitpals_product'=>$product]],'expires_at'=>(int)floor(((int)$order['created_at']+35*60000)/1000)];$s=bb106_stripe('POST','/v1/checkout/sessions',$params,'bitpals-premium-'.$order['id']);if(!preg_match('/^cs_(?:test_|live_)?[A-Za-z0-9]+$/D',$s['id']??''))throw new RuntimeException('Unexpected checkout response.');$db->prepare('UPDATE bb106_orders SET session_id=?,updated_at=? WHERE id=? AND session_id IS NULL')->execute([$s['id'],bb_now(),$order['id']]);}
 if(($s['livemode']??null)!==($mode==='live'))throw new RuntimeException('Payment mode mismatch.');if(($s['status']??'')==='complete')return ['orderId'=>$order['id'],'completed'=>true];if(($s['status']??'')!=='open'||!is_string($s['client_secret']??null))throw new RuntimeException('This checkout expired. Please try again.');return ['orderId'=>$order['id'],'clientSecret'=>$s['client_secret'],'publishableKey'=>$c['publishable_key'],'mode'=>$mode];}
function bb106_apply_session(array $s,array $pi): void {$id=$s['client_reference_id']??'';$order=bb106_order($id);if(!$order)throw new DomainException('Unknown checkout order.');$c=bb106_config();$product=bb202_product($order);
 $pack=$product!=='premium-v1';$amount=$pack?199:499;
 if((int)$order['amount']!==$amount||$order['currency']!=='usd'||$order['mode']!==bb106_mode())throw new DomainException('Order mismatch.');
 $lines=$s['line_items']['data']??[];if(($s['id']??'')!==$order['session_id']||($s['livemode']??null)!==($order['mode']==='live')||($s['mode']??'')!=='payment'||($s['currency']??'')!=='usd'||($s['amount_total']??0)!==$amount||count($lines)!==1||($pack?(($lines[0]['price']['unit_amount']??0)!==$amount||($lines[0]['price']['currency']??'')!=='usd'||($pi['metadata']['bitpals_product']??'')!==$product):($lines[0]['price']['id']??'')!==$order['price_id'])||($lines[0]['quantity']??0)!==1||($s['metadata']['bitpals_order']??'')!==$id||($s['metadata']['bitpals_product']??'')!==$product||($pi['metadata']['bitpals_order']??'')!==$id||($pi['currency']??'')!=='usd'||($pi['amount']??0)!==$amount||($pi['id']??'')!==$s['payment_intent']['id'])throw new DomainException('Payment details do not match this order.');if(($s['payment_status']??'')!=='paid'||($pi['status']??'')!=='succeeded')return;if(($pi['amount_received']??0)<$amount)throw new DomainException('Payment has not been received in full.');$charge=$pi['latest_charge']??null;if(!is_array($charge))throw new RuntimeException('Payment confirmation is incomplete.');$refund=max(0,(int)($charge['amount_refunded']??0));$db=bb_db();$db->beginTransaction();try{$q=$db->prepare('SELECT * FROM bb106_orders WHERE id=?'.($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));$q->execute([$id]);$row=$q->fetch();if(!empty($charge['disputed'])&&$row['dispute_status']===''){$row['dispute_status']='under_review';$db->prepare('UPDATE bb106_orders SET dispute_status=? WHERE id=?')->execute(['under_review',$id]);}$refund=max($refund,(int)$row['refunded_amount']);$status=$refund>=$amount?'refunded':(!in_array($row['dispute_status'],['','won'],true)?'disputed':'paid');$db->prepare('UPDATE bb106_orders SET payment_intent=?,status=?,refunded_amount=?,paid_at=COALESCE(paid_at,?),updated_at=? WHERE id=?')->execute([$pi['id'],$status,$refund,bb_now(),bb_now(),$id]);$db->commit();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}}
function bb106_fulfill(string $session): void {$s=bb106_stripe('GET','/v1/checkout/sessions/'.$session,['expand'=>['line_items','payment_intent.latest_charge']]);$pi=$s['payment_intent']??null;if(!is_array($pi))return;bb106_apply_session($s,$pi);}
function bb106_signature(string $raw,string $header,string $secret,int $now): bool {$time=null;$signatures=[];foreach(explode(',',$header) as $part){$pair=explode('=',trim($part),2);if(count($pair)!==2)continue;if($pair[0]==='t'&&ctype_digit($pair[1]))$time=(int)$pair[1];if($pair[0]==='v1')$signatures[]=$pair[1];}if($time===null||abs($now-$time)>300)return false;$expected=hash_hmac('sha256',$time.'.'.$raw,$secret);foreach($signatures as $s)if(hash_equals($expected,$s))return true;return false;}
function bb106_handle_event(array $e): void {$type=$e['type']??'';$obj=$e['data']['object']??[];if(($e['livemode']??null)!==(bb106_mode()==='live'))throw new DomainException('Payment environment mismatch.');if(in_array($type,['checkout.session.completed','checkout.session.async_payment_succeeded'],true)){if(in_array($obj['metadata']['bitpals_product']??'',array_merge(['premium-v1'],array_keys(bb202_packs())),true)&&is_string($obj['id']??null)&&str_starts_with($obj['id'],'cs_'))bb106_fulfill($obj['id']);return;}
 if(!in_array($type,['charge.refunded','charge.dispute.created','charge.dispute.closed'],true))return;$dispute='';if(str_starts_with($type,'charge.dispute.')){$d=bb106_stripe('GET','/v1/disputes/'.$obj['id']);$dispute=$d['status']??'needs_response';$charge=bb106_stripe('GET','/v1/charges/'.$d['charge']);}else $charge=bb106_stripe('GET','/v1/charges/'.$obj['id']);$pi=$charge['payment_intent']??'';if(!is_string($pi))return;$q=bb_db()->prepare('SELECT id FROM bb106_orders WHERE payment_intent=? AND mode=?');$q->execute([$pi,bb106_mode()]);$id=$q->fetchColumn();if(!$id){$intent=bb106_stripe('GET','/v1/payment_intents/'.$pi);$candidate=$intent['metadata']['bitpals_order']??'';$order=is_string($candidate)?bb106_order($candidate):null;if(!$order||$order['mode']!==bb106_mode()||($intent['metadata']['bitpals_product']??'')!==bb202_product($order)||($intent['amount']??0)!==(int)$order['amount']||($intent['currency']??'')!=='usd')return;$linked=bb106_stripe('GET','/v1/checkout/sessions/'.$order['session_id']);$linkedPi=$linked['payment_intent']??'';if(is_array($linkedPi))$linkedPi=$linkedPi['id']??'';if($linkedPi!==$pi)return;$id=$order['id'];}bb106_apply_adjustment($id,(int)($charge['amount_refunded']??0),$dispute);}
function bb106_apply_adjustment(string $id,int $refund,string $dispute=''): void {$db=bb_db();$db->beginTransaction();try{$q=$db->prepare('SELECT * FROM bb106_orders WHERE id=?'.($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));$q->execute([$id]);$r=$q->fetch();if(!$r){$db->commit();return;}$refund=max($refund,(int)$r['refunded_amount']);if($dispute==='')$dispute=$r['dispute_status'];$status=$refund>=(int)$r['amount']?'refunded':(!in_array($dispute,['','won'],true)?'disputed':($r['paid_at']?'paid':$r['status']));$db->prepare('UPDATE bb106_orders SET status=?,refunded_amount=?,dispute_status=?,updated_at=? WHERE id=?')->execute([$status,$refund,$dispute,bb_now(),$id]);$db->commit();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}}
function bb106_dispatch(string $action,string $method,string $uid): void {if(!in_array($action,['billing-info','billing-create','billing-status'],true))return;if($action==='billing-info'&&$method==='GET')bb_json(['ok'=>true,'billing'=>bb106_public($uid)]);if($action==='billing-create'&&$method==='POST'){$body=bb_body();$sku=$body['pack']??'premium-v1';
 if($body&&(array_keys($body)!==['pack']||!is_string($sku)||!isset(bb202_packs()[$sku])))throw new DomainException('Invalid pack selection.');bb_rate('billing-create',$uid,20,3600);bb_json(['ok'=>true,'checkout'=>bb106_checkout($uid,$sku)]);}if($action==='billing-status'&&$method==='POST'){$b=bb_body();if(array_diff(array_keys($b),['orderId'])||!is_string($b['orderId']??null)||!preg_match('/^[a-f0-9]{32}$/D',$b['orderId']))throw new DomainException('Invalid order.');$r=bb106_order($b['orderId']);if(!$r||$r['user_id']!==$uid)bb_error('Order not found.',404);if($r['status']==='pending'&&$r['session_id']&&bb106_ready()){$q=bb_db()->prepare('UPDATE bb106_orders SET checked_at=? WHERE id=? AND checked_at<?');$q->execute([bb_now(),$r['id'],bb_now()-2000]);if($q->rowCount())bb106_fulfill($r['session_id']);}$r=bb106_order($b['orderId']);bb_json(['ok'=>true,'status'=>$r['status'],'product'=>bb202_product($r),'purchased'=>bb106_paid($uid),'access'=>bb102_access($uid)]);}bb_error('Unsupported method.',405);}

// A wallet switch applies only to the specific card session the buyer confirmed.
function bb232_switch(string $uid,string $sku,string $orderId):void {
 if(!preg_match('/^[a-f0-9]{32}$/D',$orderId))throw new DomainException('Reopen checkout.');
 $o=bb106_order($orderId);
 if(!$o||$o['user_id']!==$uid||$o['mode']!=='live'||bb106_mode()!=='live'||$o['status']!=='pending'||!empty($o['paid_at'])||
    ($sku==='premium_once'?((int)$o['amount']!==499||bb202_product($o)!=='premium-v1'):(!isset(bb202_packs()[$sku])||$o['price_id']!==$sku))||
    !preg_match('/^cs_live_[A-Za-z0-9]+$/D',$o['session_id']??''))throw new DomainException('Check the order status and reopen checkout.');
 $path='/v1/checkout/sessions/'.$o['session_id'];
 $matches=static fn($s)=>($s['id']??null)===$o['session_id']&&($s['livemode']??null)===true&&($s['client_reference_id']??null)===$orderId&&
    ($s['payment_status']??null)==='unpaid'&&($s['amount_total']??null)===(int)$o['amount']&&($s['currency']??null)==='usd';
 $s=bb106_stripe('GET',$path);
 if($matches($s)&&($s['status']??null)==='open')$s=bb106_stripe('POST',$path.'/expire',[],'expire-bitpals-'.$orderId);
 if(!$matches($s)||($s['status']??null)!=='expired')throw new DomainException('Check the card payment before trying again.');
 $q=bb_db()->prepare("UPDATE bb106_orders SET status='expired',updated_at=? WHERE id=? AND user_id=? AND session_id=? AND status='pending' AND paid_at IS NULL");
 $q->execute([bb_now(),$orderId,$uid,$o['session_id']]);
 if(!$q->rowCount())throw new DomainException('Order changed. Check your purchases.');
}
function bb232_start(string $uid,string $sku,string $route):string {
 $json=($_SERVER['HTTP_X_BITPALS_WALLET']??'')==='1';
 if($json){
  header('Content-Type: application/json');
  if(isset($_POST['expireCard']))bb232_switch($uid,$sku,(string)$_POST['expireCard']);
 }
 try{$token=bb203_reserve($uid,$sku,$route);}
 catch(DomainException $e){
  if(!$json)throw $e;
  http_response_code(409);
  $out=['error'=>$e->getMessage()];
  if(str_starts_with($e->getMessage(),'A card checkout is still open')){
   $q=bb_db()->prepare("SELECT id FROM bb106_orders WHERE user_id=? AND (price_id=? OR (?='premium_once' AND amount=499)) AND mode='live' AND status='pending' AND created_at>? AND session_id IS NOT NULL AND paid_at IS NULL ORDER BY created_at DESC LIMIT 1");
   $q->execute([$uid,$sku,$sku,bb_now()-36*60000]);
   $out['card']=$q->fetchColumn();
   $out['error']='Card checkout is open. Finish it or switch payment methods.';
  }
  exit(json_encode($out));
 }
 if($json)exit(json_encode(['token'=>$token]));
 return $token;
}
// Reserve a single product under the same account lock used for card checkout.
function bb203_reserve(string $uid,string $sku,string $route):string {
 $wallet=['satbit'=>'lightning','veilkit'=>'monero'][$sku]??null;
 if($wallet&&($route!==$wallet))throw new DomainException('Unavailable payment route.');
 $pack=$wallet||isset(bb202_packs()[$sku]);
 if(!$pack&&$sku!=='premium_once')throw new DomainException('Choose a valid item.');
 [$table,$other]=match($route){'lightning'=>['bp_lightning','bp_xmr'],'monero'=>['bp_xmr','bp_lightning'],default=>throw new DomainException('Unknown wallet.')};
 $db=bb_db();$db->beginTransaction();
 try{
  $query=static function($sql,...$params)use($db){$s=$db->prepare($sql);$s->execute($params);return $s;};
  $name=$query('SELECT username FROM bb9_users WHERE id=?'.($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''),$uid)->fetchColumn();
  if(!$name||bb41_deleted($uid))throw new DomainException('Sign in again.');
  if($pack?in_array($sku,$wallet?bb208_paid($uid):bb202_owned($uid),true):(bb103_test($uid)!==null||bb102_premium($uid)||bb106_paid($uid)))throw new DomainException('This item is already unlocked or unavailable for this account.');
  bb234_clear_failed($uid,$sku);
  if($query("SELECT 1 FROM $other WHERE player=? AND sku=? AND state IN ('ISSUING','PENDING','VERIFIED','REVIEW')",$uid,$sku)->fetchColumn())throw new DomainException('Finish your other wallet payment for this item first.');
  $extra=$route==='monero'?',progress,depth':'';
  $active=$query("SELECT token,state,expires$extra FROM $table WHERE player=? AND sku=? AND (state IN ('ISSUING','PENDING','VERIFIED','REVIEW') OR (state='READY' AND created>?)) ORDER BY (state='READY'),created DESC LIMIT 1",$uid,$sku,time()-900)->fetch();
  if($active&&$active['state']!=='READY'){
   $status=bb234_status($active,$route);
   if(!$status['resume'])throw new DomainException($status['text']);
  }
  $token=$active['token']??null;
  if(!$token){
   if($query("SELECT 1 FROM bb106_orders WHERE user_id=? AND (price_id=? OR (?='premium_once' AND amount=499)) AND mode='live' AND status='pending' AND created_at>?",$uid,$sku,$sku,bb_now()-36*60000)->fetchColumn())throw new DomainException('A card checkout is still open for this item. Finish it or wait 36 minutes.');
   if($query("SELECT COUNT(*) FROM $table WHERE player=? AND created>?",$uid,time()-3600)->fetchColumn()>=5)throw new DomainException('Please try again later.');
   $token=bin2hex(random_bytes(32));
   $query("INSERT INTO $table(token,player,username,created,state,sku) VALUES(?,?,?,?,'READY',?)",$token,$uid,$name,time(),$sku);
  }
  $db->commit();return $token;
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
