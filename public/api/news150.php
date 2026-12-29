<?php
declare(strict_types=1);
// Provider timestamps are seconds. Pet ownership and News use milliseconds.
function bb233_deliveries(string $uid,int $since):array {
 if(!preg_match('/^[a-f0-9]{32}$/D',$uid))return [];
 $db=bb_db();$out=[];
 $add=static function(string $coin,string $sku,int $at)use(&$out,$db,$uid,$since){
  $pet=in_array($sku,['veilkit','grainlet'],true);
  if($pet){
   $q=$db->prepare('SELECT created_at FROM bb11_pets WHERE user_id=? AND species=? LIMIT 1');
   $q->execute([$uid,$sku]);$created=$q->fetchColumn();
   if(!$created)return; // A confirmed purchase can still be waiting for roster space.
   $at=max($at,(int)$created);
  }
  if($at<$since||isset($out[$sku]))return;
  $name=$pet?bb_monster($sku)['names'][0]:($sku==='xsl-pack'?'Scruple':bb202_packs()[$sku]['name']);
  $out[$sku]=['id'=>'delivery:'.$sku,'kind'=>'delivery','at'=>$at,'itemType'=>$pet?'pet':'pack',
    'title'=>$pet?$name.' joined your collection!':$name.' accessories unlocked!',
    'text'=>$coin.' payment confirmed. '.($pet?'Find your new partner in Collection → Pets.':'Open a partner’s story to equip your four accessories.')];
 };
 if(bb203_enabled()){
  $q=$db->prepare("SELECT sku,delivered FROM bp_xmr WHERE player=? AND state='DELIVERED' AND delivered>0 AND sku<>'premium_once' ORDER BY delivered ASC");
  $q->execute([$uid]);$packs=null;
  foreach($q->fetchAll() as $r){
   $sku=$r['sku'];
   if($sku==='veilkit'||in_array($sku,$packs??=bb203_owned($uid),true))$add('Monero',$sku,(int)$r['delivered']*1000);
  }
 }
 if(bb204_installed()){
  $q=$db->prepare('SELECT g.sku,i.fulfilled FROM bp_xsl_grants g JOIN bp_xsl_invoice i ON i.id=g.invoice AND i.buyer=g.buyer WHERE g.buyer=? AND i.fulfilled>0 ORDER BY i.fulfilled ASC');
  $q->execute([$uid]);
  foreach($q->fetchAll() as $r){
   $sku=$r['sku'];
   if(in_array($sku,[...bb204_ids(),'xsl-pack'],true))$sku='xsl-pack';
   if(in_array($sku,['grainlet','xsl-pack'],true))$add('Scruple',$sku,(int)$r['fulfilled']*1000);
  }
 }
 return array_values($out);
}
// Read the atomically replaced private ledger. Only emit public announcement fields.
function bb272_treasure(int $since,int $now):array {
 $path=bb41_private().'/treasure241/ledger.json';
 if(!is_file($path))return [];
 $rows=json_decode(@file_get_contents($path)?:'[]',true);
 if(!is_array($rows))return [];
 $out=[];
 foreach($rows as $h){
  if($h['practice']??true)continue;
  $amount=number_format($h['amount']).' sats';
  if($h['status']==='won'&&$h['wonAt']>=$since){
   $out[]=['id'=>'treasure:'.$h['id'],'kind'=>'delivery','itemType'=>'treasure','at'=>$h['wonAt'],'title'=>'The treasure has been found!','text'=>$h['title'].' · A player solved the hunt and won '.$amount.'.'];
  }
  if($h['status']==='active'&&$h['created']===1798498812839){
   $start=(new DateTimeImmutable('2026-12-29 00:00',new DateTimeZone('America/New_York')))->getTimestamp()*1000;
   if($now>=$start&&$now<$start+86400000)
    $out[]=['id'=>'hint:'.$h['id'],'kind'=>'delivery','itemType'=>'huntHint','at'=>$start,'title'=>'A new treasure hunt clue','text'=>'A hint for the '.$amount.' hunt is on Nostr.'];
  }
 }
 return $out;
}

function bb150_items(string $uid,?int $since=null): array {
 if(!bb_db()->inTransaction())bb87_tick(bb_now());
 $db=bb_db();if($since===null){$q=$db->prepare('SELECT value FROM bb9_meta WHERE name=?');$q->execute(['news150-start']);$since=(int)($q->fetchColumn()?:0);}$since=max($since,bb_now()-90*86400000);$out=array_merge(bb233_deliveries($uid,$since),bb272_treasure($since,bb_now()));
 $gift=$db->prepare('SELECT value FROM bb9_meta WHERE name=?');
 $grants=$db->prepare('SELECT name,value FROM bb9_meta WHERE name LIKE ?');
 $grants->execute(['g259:'.$uid.':%']);
 foreach($grants as $grant){
  [$at,$food,$qty,$bytes]=json_decode($grant['value'],true);
  if($at<$since)continue;
  $parts=[];
  if($qty)$parts[]=number_format($qty).' × '.bb_rules()['foods'][$food]['name'];
  if($bytes!=='0')$parts[]=preg_replace('/(?<=\d)(?=(?:\d{3})+$)/',',',$bytes).' Bytes';
  $out[]=['id'=>'gift:'.substr($grant['name'],-24),'kind'=>'delivery','itemType'=>'gift','gift'=>true,'at'=>$at,'title'=>'A gift from BitPals!','text'=>'You received '.implode(' and ',$parts).'.'];
 }
 $gift->execute(['gift253:bug-spotter:'.$uid]);
 $given=(int)$gift->fetchColumn();
 if($given>0&&$given>=$since)$out[]=[
  'id'=>'gift:bug-spotter','kind'=>'delivery','itemType'=>'pack','gift'=>true,'at'=>$given,
  'title'=>'You earned Bug Spotter Glasses!',
  'text'=>'Thanks for reporting a bug! Open a partner’s story in Collection → Pets to equip your glasses.'
 ];
 $q=$db->prepare('SELECT d.id,d.event_key,d.match_json,d.created_at,a.snapshot_json FROM bb141_duels d JOIN bb141_attempts a ON a.id=d.defender_id WHERE a.user_id=? AND d.created_at>=? ORDER BY d.created_at DESC,d.id DESC');$q->execute([$uid,$since]);foreach($q as $r){$m=json_decode($r['match_json'],true);if(($m['winner']??null)!==1)continue;$p=json_decode($r['snapshot_json'],true);$monster=bb_monster($p['species']);$name=$monster['names'][max(0,min(2,(int)$p['stage']))];$out[]=['id'=>'dethroned:'.$r['id'],'kind'=>'dethroned','at'=>(int)$r['created_at'],'title'=>$name.' was dethroned','text'=>'Your partner is available again. See the challenge replay.','url'=>'/events/?result='.rawurlencode($r['event_key']).'&challenge='.$r['id']];}
 $q=$db->prepare("SELECT c.event_key,c.kind,c.finished_at,c.runs_at FROM bb87_competitions c JOIN bb87_entries e ON e.event_key=c.event_key WHERE e.user_id=? AND c.kind='cup' AND c.status='completed' AND (c.finished_at>=? OR(c.finished_at IS NULL AND c.runs_at>=?)) ORDER BY c.runs_at DESC");$q->execute([$uid,$since,$since]);foreach($q as $r){$out[]=['id'=>'finished:'.$r['event_key'],'kind'=>'finished','at'=>(int)($r['finished_at']?:$r['runs_at']),'title'=>($r['kind']==='cup'?'Cup':'Bit Ball championship').' results are ready','text'=>'Your event has finished. View the results and replays.','url'=>($r['kind']==='cup'?'/events/':'/bitball/').'?result='.rawurlencode($r['event_key'])];}
 $q=$db->prepare("SELECT r.id,r.finished_at FROM bb15_raids r JOIN bb15_members m ON m.raid_id=r.id WHERE m.user_id=? AND r.status='completed' AND r.finished_at>=?");$q->execute([$uid,$since]);foreach($q as $r)$out[]=['id'=>'boss:'.$r['id'],'kind'=>'boss','at'=>(int)$r['finished_at'],'title'=>'Your legendary group won','text'=>'Your group finished the encounter. View the result and reward.','url'=>'/events/?raid='.$r['id']];
 $q=$db->prepare('SELECT notification_id FROM bb150_news_reads WHERE user_id=?');$q->execute([$uid]);$read=array_fill_keys($q->fetchAll(PDO::FETCH_COLUMN),true);foreach($out as &$n)$n['read']=isset($read[$n['id']]);unset($n);usort($out,fn($a,$b)=>$b['at']<=>$a['at']?:strcmp($a['id'],$b['id']));return $out;
}
function bb150_ack(string $uid,array $ids): void {if(count($ids)>100||count(array_filter($ids,'is_string'))!==count($ids))throw new DomainException('Invalid notifications.');$valid=array_fill_keys(array_column(bb150_items($uid),'id'),true);foreach($ids as $id)if(!isset($valid[$id]))throw new DomainException('This notification is not available on your account.');$db=bb_db();$db->beginTransaction();try{$sql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?'INSERT IGNORE':'INSERT OR IGNORE';foreach(array_unique($ids) as $id)$db->prepare($sql.' INTO bb150_news_reads(user_id,notification_id,read_at)VALUES(?,?,?)')->execute([$uid,$id,bb_now()]);$db->prepare('DELETE FROM bb150_news_reads WHERE user_id=? AND read_at<?')->execute([$uid,bb_now()-120*86400000]);$db->commit();}catch(Throwable $e){bb47_rollback($db);throw $e;}}
function bb150_dispatch(string $action,string $method,string $uid): void {if(!in_array($action,['news-inbox','news-read'],true))return;if($action==='news-read'){if($method!=='POST')bb_error('Use POST.',405);$b=bb_body();if(!is_array($b['ids']??null)||array_diff(array_keys($b),['ids']))throw new DomainException('Invalid notifications.');bb150_ack($uid,$b['ids']);}elseif($method!=='GET')bb_error('Use GET.',405);$items=bb150_items($uid);bb_json(['ok'=>true,'ownerId'=>$uid,'items'=>$items,'unread'=>count(array_filter($items,fn($n)=>!$n['read']))]);}
