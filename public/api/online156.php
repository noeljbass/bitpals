<?php
declare(strict_types=1);
// Run under the existing rewards save lock, after offline actions have synced.
function bb244_originals(array &$s):bool {
 $families=['satbit','veilkit','grainlet'];$changed=false;
 if(in_array($s['species'],$families,true)&&$s['color']!=='original'){
  $s['color']='original';$changed=true;
 }
 foreach($s['roster'] as &$p){
  if(in_array($p['species'],$families,true)&&$p['color']!=='original'){
   $p['color']='original';$changed=true;
  }
 }
 unset($p);
 foreach($families as $id){
  if(!isset($s['fieldGuide'][$id]))continue;
  $g=&$s['fieldGuide'][$id];$old=$g;
  $g['colors']=['original'];$g['variants']=[];$caught=[];
  foreach($g['forms']??range(0,$g['stage']) as $stage)$g['variants'][]=$stage.':original';
  foreach($g['caught']??[] as $variant=>$n){
   $key=explode(':',(string)$variant)[0].':original';
   $caught[$key]=($caught[$key]??0)+$n;
  }
  $g['caught']=$caught;
  if($old!==$g)$changed=true;
  unset($g);
 }
 return $changed;
}

function bb208_deliver(string $uid,array $row,array $paid):array{
 $db=bb_db();if(!$db->inTransaction())throw new LogicException('Save lock required');
 $s=json_decode($row['state_json'],true,64,JSON_THROW_ON_ERROR);$count=0;$full=false;
 if(($s['rulesVersion']??0)<51)return [0,false];
 $corrected=bb244_originals($s);
 foreach(array_intersect(['satbit','veilkit','grainlet'],$paid) as $id){
  if(in_array($id,array_column($s['roster'],'species'),true))continue;
  if(count($s['roster'])>=bb109_online_capacity($s,$uid)){$full=true;break;}
  $m=bb_monster($id);$pet=bb_fresh($id);
  $pet['hp']=$m['hp'];$pet['attack']=$m['atk'];$pet['defense']=$m['def'];$pet['strategy']=$m['tactic'];$pet['hat']='none';
  $s['roster'][]=bb_profile($pet);$s['favoritePets'][]=$pet['instanceId'];$count++;
 }
 if($count||$corrected){
  bb_checkpoint($s);
  $db->prepare('UPDATE bb9_saves SET state_json=?,revision=revision+1,updated_at=? WHERE user_id=?')->execute([bb_state_json($s),bb_now(),$uid]);
  bb_ownership($uid,$s,(int)$row['revision']+1);
 }
 return [$count,$full];
}
function bb156_rewards(string $uid,int $revision,bool $crypto=false): array {
 bb87_tick(bb_now());
 $db=bb_db();$db->beginTransaction();try{$row=bb_save_row($uid,true);if((int)$row['revision']!==$revision)throw new DomainException('Save changed; refresh before collecting rewards.');bb_boss_ready($row);$claimed=0;$full=false;
 $legacy=bb_reward_claim($uid,(int)$row['revision']);$claimed+=$legacy['claimed'];$full=$legacy['collectionFull'];$row=bb_save_row($uid,true);
 $q=$db->prepare("SELECT r.id FROM bb15_raids r JOIN bb15_members m ON m.raid_id=r.id WHERE m.user_id=? AND r.status='completed' AND NOT EXISTS(SELECT 1 FROM bb17_rewards w WHERE w.raid_id=r.id AND w.user_id=?) ORDER BY r.finished_at,r.id LIMIT 8");$q->execute([$uid,$uid]);foreach($q->fetchAll() as $r){$s=json_decode($row['state_json'],true);if(count($s['roster'])>=bb109_online_capacity($s,$uid)){$full=true;break;}$raid=bb_boss_row($r['id'],true);$reward=bb_boss_reward($uid,$row,$raid);$row=$reward['row'];if($reward['claimed'])$claimed++;}
 $q=$db->prepare("SELECT e.event_key FROM bb87_entries e JOIN bb87_competitions c ON c.event_key=e.event_key WHERE e.user_id=? AND e.claimed_at IS NULL AND e.reward_json IS NOT NULL AND c.status='completed' ORDER BY c.runs_at,c.event_key LIMIT 8");$q->execute([$uid]);foreach($q->fetchAll() as $e){$reward=bb156_competition_claim($uid,$e['event_key'],(int)$row['revision']);if($reward['claimed'])$claimed++;$row=bb_save_row($uid,true);}
 if($crypto){[$n,$wait]=bb208_deliver($uid,bb_save_row($uid,true),bb208_paid($uid));$claimed+=$n;$full=$full||$wait;}
 require_once __DIR__.'/visit236.php';
 $visitorEnergy=visit_energy245($uid,bb_save_row($uid,true));
 $pack=bb_pack(bb_save_row($uid,true));$db->commit();return ['ok'=>true,'claimed'=>$claimed,'visitorEnergy'=>$visitorEnergy,'collectionFull'=>$full,'save'=>$pack];}catch(Throwable $e){bb47_rollback($db);throw $e;}
}
function bb156_dispatch(string $action,string $method,string $uid): void {if($action!=='auto-rewards')return;if($method!=='POST')bb_error('Use POST.',405);$b=bb_body();if(array_diff(array_keys($b),['revision','crypto208'])||!is_int($b['revision']??null))throw new DomainException('Invalid reward request.');bb_json(bb156_rewards($uid,$b['revision'],($b['crypto208']??false)===true));}
