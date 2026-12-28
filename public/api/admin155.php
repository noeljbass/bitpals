<?php
declare(strict_types=1);
function bb155_admin(array $u): bool {
 $c=bb_config();
 return !empty($c['admin_user_id'])&&!empty($c['admin_username'])
     &&($u['id']??null)===$c['admin_user_id']&&($u['username']??null)===$c['admin_username'];
}
function bb155_day(int $now): string {return (new DateTimeImmutable('@'.intdiv($now,1000)))->setTimezone(new DateTimeZone('America/New_York'))->format('Y-m-d');}
function bb155_activity(string $uid,float $seconds,int $now): void {
 $db=bb_db();$db->beginTransaction();try{$q=$db->prepare('SELECT id FROM bb9_users WHERE id=?'.($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));$q->execute([$uid]);if(!$q->fetchColumn())throw new DomainException('Account not found.');$q=$db->prepare('SELECT * FROM bb155_activity_users WHERE user_id=?');$q->execute([$uid]);$old=$q->fetch();$credit=$old?min($seconds,45,max(0,($now-(int)$old['last_seen'])/1000)):0;
 if($old&&$now-(int)$old['last_seen']<10000){$db->commit();return;}
 if($old)$db->prepare('UPDATE bb155_activity_users SET last_seen=?,total_seconds=total_seconds+? WHERE user_id=?')->execute([$now,$credit,$uid]);else $db->prepare('INSERT INTO bb155_activity_users(user_id,last_seen,total_seconds)VALUES(?,?,0)')->execute([$uid,$now]);
 $day=bb155_day($now);$q=$db->prepare('SELECT seconds FROM bb155_activity_days WHERE user_id=? AND day_key=?');$q->execute([$uid,$day]);if($q->fetch()!==false)$db->prepare('UPDATE bb155_activity_days SET seconds=seconds+? WHERE user_id=? AND day_key=?')->execute([$credit,$uid,$day]);else $db->prepare('INSERT INTO bb155_activity_days(user_id,day_key,seconds)VALUES(?,?,?)')->execute([$uid,$day,$credit]);
 $db->prepare('DELETE FROM bb155_activity_days WHERE user_id=? AND day_key<?')->execute([$uid,bb155_day($now-90*86400000)]);$db->commit();
 }catch(Throwable $e){bb47_rollback($db);throw $e;}
}
function bb155_stats(bool $excludeOwner,int $now): array {
 $db=bb_db();$users=[];$grants=bb_config()['supporter_user_ids']??[];$out=['players'=>0,'new7'=>0,'new30'=>0,'premium'=>0,'paidPlayers'=>0,'complimentary'=>0,'testOverrides'=>0,'paid7'=>0,'grossCents'=>0,'refundedCents'=>0,'checkouts7'=>0,'completedCheckouts7'=>0,'referrals'=>0,'partners'=>0,'chips'=>0,'activeToday'=>0,'active7'=>0,'active30'=>0,'onlineNow'=>0,'seconds7'=>0];
 foreach($db->query('SELECT id,username,created_at FROM bb9_users') as $u){if(bb41_deleted($u['id'])||$excludeOwner&&bb155_admin($u))continue;$uid=$u['id'];$users[$uid]=$u;$out['players']++;if((int)$u['created_at']>=$now-7*86400000)$out['new7']++;if((int)$u['created_at']>=$now-30*86400000)$out['new30']++;$users[$uid]['premium']=bb102_premium($uid);$users[$uid]['source']=in_array($uid,$grants,true)?'Complimentary':'Free';if($users[$uid]['premium'])$out['premium']++;if(in_array($uid,$grants,true))$out['complimentary']++;$users[$uid]['override']=bb103_test($uid)!==null;if($users[$uid]['override'])$out['testOverrides']++;}
 bb243_upgrades($db,$users,$out,$now);
 foreach($db->query("SELECT user_id FROM bb84_wearables WHERE owned_json LIKE '%bug-spotter%'") as $gift){
  if(isset($users[$gift['user_id']]))$users[$gift['user_id']]['bugSpotter']=true;
 }
 foreach($db->query('SELECT user_id,state_json FROM bb9_saves') as $r)if(isset($users[$r['user_id']])){$s=json_decode($r['state_json'],true);$out['partners']+=count($s['roster']??[]);$out['chips']+=count($s['chips']??[]);}
 foreach($db->query('SELECT referrer_id,referred_id FROM bb115_referrals') as $r)if(isset($users[$r['referred_id']]))$out['referrals']++;
 $days=[];for($i=13;$i>=0;$i--){$d=bb155_day($now-$i*86400000);$days[$d]=['day'=>$d,'newPlayers'=>0,'active'=>0,'seconds'=>0];}
 foreach($users as $u){$d=bb155_day((int)$u['created_at']);if(isset($days[$d]))$days[$d]['newPlayers']++;}
 $seen7=[];$seen30=[];$today=bb155_day($now);$day7=bb155_day($now-6*86400000);$day30=bb155_day($now-29*86400000);
 foreach($db->query('SELECT user_id,day_key,seconds FROM bb155_activity_days') as $r){if(!isset($users[$r['user_id']]))continue;$d=$r['day_key'];if($d===$today)$out['activeToday']++;if($d>=$day7){$seen7[$r['user_id']]=true;$out['seconds7']+=(float)$r['seconds'];}if($d>=$day30)$seen30[$r['user_id']]=true;if(isset($days[$d])){$days[$d]['active']++;$days[$d]['seconds']+=(float)$r['seconds'];}}
 foreach($db->query('SELECT user_id,last_seen FROM bb155_activity_users') as $r)if(isset($users[$r['user_id']])){$users[$r['user_id']]['lastSeen']=(int)$r['last_seen'];if((int)$r['last_seen']>=$now-90000)$out['onlineNow']++;}
 $out['active7']=count($seen7);$out['active30']=count($seen30);$out['averageMinutes7']=$out['active7']?round($out['seconds7']/60/$out['active7'],1):0;
 $out['averageMinutesPerActiveDay7']=0;$activeDays=0;foreach($days as $d)if($d['day']>=$day7)$activeDays+=$d['active'];if($activeDays)$out['averageMinutesPerActiveDay7']=round($out['seconds7']/60/$activeDays,1);
 uasort($users,fn($a,$b)=>($b['lastSeen']??0)<=>($a['lastSeen']??0)?:((int)$b['created_at']<=>(int)$a['created_at']));$recent=array_map(fn($u)=>['username'=>$u['username'],'bugSpotter'=>!empty($u['bugSpotter']),'joinedAt'=>(int)$u['created_at'],'lastSeen'=>$u['lastSeen']??null,'premium'=>$u['premium'],'source'=>$u['source'],'upgrades'=>$u['upgrades']],array_values($users));
 $q=$db->prepare('SELECT value FROM bb9_meta WHERE name=?');$q->execute(['activity-start155']);$started=$q->fetchColumn();$health=[];
 foreach($db->query("SELECT u.id,u.username,m.value FROM bb9_users u JOIN bb9_meta m ON m.name=".($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'?"'sync185:'||u.id":"CONCAT('sync185:',u.id)")) as $r){
  if(!isset($users[$r['id']]))continue;
  $v=explode(',',$r['value']);
  if(count($v)!==5)continue;
  $health[]=['username'=>$r['username'],'build'=>(int)$v[0],'status'=>$v[1],'pending'=>(int)$v[2],'minutes'=>(int)$v[3],'at'=>(int)$v[4]];
 }
 return ['economy'=>bb264_stats($users,$now),'giftFoods'=>array_column(bb_rules()['foods'],'name'),'syncHealth'=>$health,'database'=>bb176_dashboard($now),'at'=>$now,'excludeOwner'=>$excludeOwner,'trackingStartedAt'=>$started?(int)$started:null,'metrics'=>$out,'days'=>array_values($days),'recentPlayers'=>$recent];
}
function bb155_account_activity(string $uid): array {$q=bb_db()->prepare('SELECT last_seen,total_seconds FROM bb155_activity_users WHERE user_id=?');$q->execute([$uid]);$summary=$q->fetch()?:null;$q=bb_db()->prepare('SELECT day_key,seconds FROM bb155_activity_days WHERE user_id=? ORDER BY day_key');$q->execute([$uid]);return ['summary'=>$summary,'days'=>$q->fetchAll()];}
function bb155_dispatch(string $action,string $method,array $u): void {
 if($action==='admin-grant'){
  if(!bb155_admin($u))bb_error('Administrator access required.',403,'forbidden');
  $b=bb_body(2048);
  bb_rate('admin-grant',$u['id'],60,60);
  $food=$b['food']??null;$qty=$b['quantity']??null;$raw=$b['bytes']??'0';
  $amount=$raw==='0'?0:bb248_price($raw);
  if(!is_string($b['username']??null)||!is_int($b['joinedAt']??null)
    ||!is_string($b['requestId']??null)||!preg_match('/^[a-f0-9]{24}$/D',$b['requestId'])
    ||!is_int($qty)||($food===null?($qty!==0||!$amount):
    (!is_int($food)||!isset(bb_rules()['foods'][$food])||$qty<1||$qty>1000000)))
    throw new DomainException('Choose a player and a valid gift.');
  $db=bb_db();$db->beginTransaction();
  try{
   $q=$db->prepare('SELECT id,username FROM bb9_users WHERE username=? AND created_at=?'.bb248_lock());
   $q->execute([$b['username'],$b['joinedAt']]);$target=$q->fetch();
   if(!$target||$target['username']!==$b['username']||bb41_deleted($target['id']))throw new DomainException('Refresh the player list.');
   $uid=$target['id'];$key='g259:'.$uid.':'.$b['requestId'];
   $prior=bb248_read($key,true);
   if($prior!==null){
    if(array_slice($prior,1)!==[$food,$qty,$raw])throw new DomainException('This gift was already sent with different amounts.');
   }else{
    if($food!==null){
     if($food===11&&!bb102_premium($uid))throw new DomainException('Chroma Candy requires a Premium recipient.');
     $row=bb_save_row($uid,true);
     $s=json_decode($row['state_json'],true,64,JSON_THROW_ON_ERROR);
     if(!is_array($s['food']??null)||!is_int($s['food'][$food]??null))throw new DomainException('Ask the player to sync their playground first.');
     if($s['food'][$food]>1000000-$qty)throw new DomainException('That would exceed the food storage limit.');
     bb_sync_checkpoint($row);
     $s['food'][$food]+=$qty;
     $db->prepare('UPDATE bb9_saves SET state_json=?,revision=revision+1,updated_at=? WHERE user_id=?')->execute([bb_state_json($s),bb_now(),$uid]);
    }
    if($amount){
     try{bb247_post($uid,'admin-grant',$amount,1,['Admin gift']);}
     catch(OverflowException $e){throw new DomainException('That would exceed the wallet limit.');}
    }
    $db->prepare('INSERT INTO bb9_meta(name,value) VALUES (?,?)')->execute([$key,json_encode([bb_now(),$food,$qty,$raw],JSON_THROW_ON_ERROR)]);
   }
   $db->commit();
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
  bb_json(['ok'=>true,'alreadySent'=>$prior!==null]);
 }

 if($action==='admin-bug-spotter'){
  if(!bb155_admin($u))bb_error('Administrator access required.',403,'forbidden');
  $body=bb_body();
  if(!is_string($body['username']??null)||!is_int($body['joinedAt']??null))bb_error('Select a player.',400);
  $db=bb_db();
  $db->beginTransaction();
  try{
   $q=$db->prepare('SELECT id,username FROM bb9_users WHERE username=? AND created_at=?'.($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));
   $q->execute([$body['username'],$body['joinedAt']]);
   $target=$q->fetch();
   if(!$target||$target['username']!==$body['username'])throw new DomainException('Refresh the player list.');
   bb84_award_hat($target['id'],'bug-spotter');
   // One immutable delivery timestamp per account, including concurrent retries.
   $key='gift253:bug-spotter:'.$target['id'];
   $seen=$db->prepare('SELECT value FROM bb9_meta WHERE name=?');
   $seen->execute([$key]);
   if($seen->fetchColumn()===false)$db->prepare('INSERT INTO bb9_meta(name,value) VALUES(?,?)')->execute([$key,bb_now()]);
   $db->commit();
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
  bb_json(['ok'=>true]);
 }
 if(!in_array($action,['admin-stats','activity-heartbeat'],true))return;
 if($action==='admin-stats'){if(!bb155_admin($u))bb_error('Administrator access required.',403,'forbidden');if($method!=='GET')bb_error('Use GET.',405);bb_json(['ok'=>true,'dashboard'=>bb155_stats(($_GET['includeOwner']??'0')!=='1',bb_now())]);}
 if($method!=='POST')bb_error('Use POST.',405);$b=bb_body();if(array_diff(array_keys($b),['seconds','ownerId'])||($b['ownerId']??'')!==$u['id']||!is_numeric($b['seconds']??null)||!is_finite((float)$b['seconds'])||(float)$b['seconds']<0||(float)$b['seconds']>45)throw new DomainException('Invalid activity sample.');bb155_activity($u['id'],(float)$b['seconds'],bb_now());
 $sample=$_SERVER['HTTP_X_BB_HEALTH']??'';
 if(preg_match('/^[0-9]{1,5},(storage|tab|conflict|limited|version|syncing|pending|clear),[0-9]{1,4},[0-9]{1,6}$/D',$sample)){
  try{bb_db()->prepare('REPLACE INTO bb9_meta(name,value) VALUES (?,?)')->execute(['sync185:'.$u['id'],$sample.','.bb_now()]);}catch(Throwable $e){error_log('Sync health unavailable');}
 }
 bb_json(['ok'=>true]);
}
// Read-only. Access comes from the game, product labels from grants and completed orders.
function bb243_upgrades(PDO $db,array &$users,array &$out,int $now):void {
 $packs=bb202_packs();
 $catalog=['premium_once'=>['Premium','Premium'],'satbit'=>['Monster','Satbit'],'veilkit'=>['Monster','Veilkit'],'grainlet'=>['Monster','Grainlet'],'xsl-pack'=>['Accessories','Scruple pack']];
 foreach($packs as $sku=>$pack)$catalog[$sku]=['Accessories',$pack['name'].' pack'];
 $payers=[];$types=[];$routes=[];$items=[];$delivered=[];
 $add=function($uid,$sku,$provider,$at=0)use(&$items,&$payers,&$types,&$routes,$catalog){
  if(!isset($catalog[$sku]))return;
  [$type,$label]=$catalog[$sku];
  $key=$sku.'|'.$provider;
  if(($items[$uid][$key]['at']??-1)>=$at)return;
  $items[$uid][$key]=['type'=>$type,'label'=>$label,'provider'=>$provider,'at'=>$at];
  $types[$type][$uid]=true;
  if($provider!=='Complimentary'&&$provider!=='Bytes'){
   $routes[$provider==='Stripe'?'stripe':'bastion'][$uid]=true;
   if($at>0)$payers[$uid]=true;
  }
 };
 foreach($db->query("SELECT name FROM bb9_meta WHERE name LIKE 'gift-pack202-%' AND value='complimentary'") as $r){
  [$sku,$uid]=array_pad(explode(':',substr($r['name'],5),2),2,'');
  if(isset($users[$uid],$packs[$sku]))$add($uid,$sku,'Complimentary');
 }
 foreach($users as $uid=>$user)if($user['source']==='Complimentary')$add($uid,'premium_once','Complimentary');
 foreach($db->query("SELECT user_id,price_id,currency,amount,refunded_amount,paid_at,created_at,session_id,status,dispute_status FROM bb106_orders WHERE mode='live'") as $r){
  $uid=$r['user_id'];if(!isset($users[$uid]))continue;
  if($r['paid_at']){
   $out['grossCents']+=(int)$r['amount'];$out['refundedCents']+=(int)$r['refunded_amount'];
   if((int)$r['paid_at']>=$now-7*86400000)$out['paid7']++;
   if($r['status']==='paid'&&(int)$r['refunded_amount']<(int)$r['amount']&&in_array($r['dispute_status'],['','won'],true)){
    if((int)$r['amount']===499)$add($uid,'premium_once','Stripe',(int)$r['paid_at']);
    elseif((int)$r['amount']===199&&$r['currency']==='usd'&&isset($packs[$r['price_id']]))$add($uid,$r['price_id'],'Stripe',(int)$r['paid_at']);
   }
  }
  if($r['session_id']&&(int)$r['created_at']>=$now-7*86400000){
   $out['checkouts7']++;if($r['paid_at'])$out['completedCheckouts7']++;
  }
 }
 $tables=array_flip($db->query($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'?"SELECT name FROM sqlite_master WHERE type='table'":"SHOW TABLES LIKE 'bp_%'")->fetchAll(PDO::FETCH_COLUMN));
 foreach(['bp_lightning'=>'Lightning','bp_xmr'=>'Monero'] as $table=>$rail){
  if(!isset($tables[$table]))continue;
  foreach($db->query("SELECT player,sku,delivered FROM $table WHERE state='DELIVERED' AND delivered>0 ORDER BY delivered") as $r){
   if(isset($users[$r['player']]))$delivered[$r['player']][$r['sku']]=[$rail,(int)$r['delivered']*1000];
  }
 }
 foreach($db->query("SELECT name,value FROM bb9_meta WHERE name LIKE 'bp-%'") as $r){
  if(!preg_match('/^bp-([a-z0-9-]+):([a-f0-9]{32})$/D',$r['name'],$m))continue;
  $uid=$m[2];$premium=$m[1]==='premium';$sku=$premium?'premium_once':$m[1];
  if(!isset($users[$uid])||!($premium||isset($packs[$sku])||in_array($sku,['satbit','veilkit'],true)))continue;
  if(!preg_match('/^paid:bp-'.($premium?'premium':'pack').'-[0-9a-f]{24}$/D',$r['value']))continue;
  [$rail,$at]=$delivered[$uid][$sku]??['',0];
  $add($uid,$sku,'Bastion Pay'.($rail?' · '.$rail:''),$at);
 }
 if(isset($tables['bp_xsl_grants'])){
  $sql=isset($tables['bp_xsl_invoice'])?'SELECT g.buyer,g.sku,i.fulfilled FROM bp_xsl_grants g LEFT JOIN bp_xsl_invoice i ON i.id=g.invoice AND i.buyer=g.buyer AND i.sku=g.sku':'SELECT buyer,sku,0 AS fulfilled FROM bp_xsl_grants';
  foreach($db->query($sql) as $r){
   if(!isset($users[$r['buyer']]))continue;
   $sku=in_array($r['sku'],bb204_ids(),true)?'xsl-pack':$r['sku'];
   if(in_array($sku,['xsl-pack','grainlet'],true))$add($r['buyer'],$sku,'Bastion Pay · Scruple',(int)$r['fulfilled']*1000);
  }
 }
 foreach($db->query("SELECT name,value FROM bb9_meta WHERE name LIKE 'unlock264:%'") as $r){
  [, $id,$sku]=explode(':',$r['name'],3);
  if(isset($users[$id]))$add($id,$sku,'Bytes',(int)$r['value']);
 }
 foreach($users as $uid=>&$u){
  $u['upgrades']=array_values($items[$uid]??[]);
  usort($u['upgrades'],fn($a,$b)=>$b['at']<=>$a['at']);
  $sources=[];
  foreach($u['upgrades'] as $item)if($item['type']==='Premium')$sources[]=$item['provider'];
  $u['source']=$u['override']?'Test override':($u['premium']?(implode(' + ',$sources)?:'Other access'):'Free');
 }
 unset($u);
 $out['paidPlayers']=count($payers);
 $out['stripeAccounts']=count($routes['stripe']??[]);
 $out['bastionAccounts']=count($routes['bastion']??[]);
 $out['packAccounts']=count($types['Accessories']??[]);
 $out['monsterAccounts']=count($types['Monster']??[]);
 $out['netBeforeFeesCents']=$out['grossCents']-$out['refundedCents'];
}
