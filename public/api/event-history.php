<?php
declare(strict_types=1);
function bb55_insert_ignore(): string {return bb_db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'?'INSERT OR IGNORE':'INSERT IGNORE';}
function bb55_record_wins(array $r,bool $awardBytes=false): int {if($r['status']!=='completed')return 0;$cfg=bb_calendar_boss($r['event_key']);$q=bb_db()->prepare('SELECT user_id FROM bb15_members WHERE raid_id=? ORDER BY user_id');$q->execute([$r['id']]);$n=0;foreach($q->fetchAll(PDO::FETCH_COLUMN) as $uid){if(bb41_deleted($uid))continue;$s=bb_db()->prepare(bb55_insert_ignore().' INTO bb55_boss_history (raid_id,user_id,event_key,species,won_at) VALUES (?,?,?,?,?)');$s->execute([$r['id'],$uid,$r['event_key'],$cfg['species'],(int)($r['finished_at']??$r['created_at'])]);$n+=$s->rowCount();if($awardBytes&&$s->rowCount()===1)bb247_credit($uid,'legendary');}return $n;}
function bb55_backfill_wins(): array {$n=0;foreach(bb_db()->query("SELECT * FROM bb15_raids WHERE status='completed'")->fetchAll() as $r)$n+=bb55_record_wins($r);return ['ok'=>true,'winsAdded'=>$n];}
function bb55_boss_totals(string $uid): array {$q=bb_db()->prepare('SELECT species,COUNT(*) AS wins FROM bb55_boss_history WHERE user_id=? GROUP BY species');$q->execute([$uid]);$out=[];foreach($q->fetchAll() as $r)$out[$r['species']]=(int)$r['wins'];return $out;}
// Keep compact claim and XP proofs; old replays/entries are removable only after
// every active member's reward is claimed. No offline checkpoint expires here.
function bb55_event_retention(bool $apply=false,int $batch=40): array {
 $db=bb_db();$now=bb_now();$cutoff=$now-30*86400000;$out=['eventDaysKept'=>30,'cupRoomsPruned'=>0,'bossGroupsPruned'=>0,'bossReplayBytesFreed'=>0,'bossXPArchived'=>0,'cupRewardsArchived'=>0,'unclaimedRewardsProtected'=>true];
 foreach(['cup','boss'] as $kind){$table=$kind==='cup'?'bb10_rooms':'bb15_raids';$q=$db->prepare("SELECT id FROM $table WHERE (status='completed' AND COALESCE(finished_at,created_at)<?) OR (status='cancelled' AND created_at<?) OR (status='open' AND expires_at<?) ORDER BY created_at LIMIT ".max(1,min(200,$batch)));$q->execute([$cutoff,$cutoff,$cutoff]);$ids=$q->fetchAll(PDO::FETCH_COLUMN);
  foreach($ids as $id){$db->beginTransaction();try{
   $members=$kind==='cup'?'SELECT user_id FROM bb10_entries WHERE room_id=?':'SELECT user_id FROM bb15_members WHERE raid_id=?';$q=$db->prepare($members);$q->execute([$id]);$uids=$q->fetchAll(PDO::FETCH_COLUMN);sort($uids,SORT_STRING);foreach($uids as $uid){$q=$db->prepare('SELECT user_id FROM bb9_saves WHERE user_id=?'.($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));$q->execute([$uid]);$q->fetch();}
   $q=$db->prepare('SELECT * FROM '.$table.' WHERE id=?'.($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));$q->execute([$id]);$r=$q->fetch();if(!$r){$db->rollBack();continue;}
   if($r['status']==='completed'?(int)($r['finished_at']??$r['created_at'])>=$cutoff:($r['status']==='cancelled'?(int)$r['created_at']>=$cutoff:(int)$r['expires_at']>=$cutoff)){$db->rollBack();continue;}
   if($kind==='cup'){$q=$db->prepare('SELECT COUNT(*) FROM bb10_rewards WHERE room_id=? AND claimed_at IS NULL');$q->execute([$id]);}else{$q=$db->prepare("SELECT COUNT(*) FROM bb15_members m JOIN bb9_saves s ON s.user_id=m.user_id WHERE m.raid_id=? AND NOT EXISTS (SELECT 1 FROM bb17_rewards w WHERE w.raid_id=m.raid_id AND w.user_id=m.user_id)");$q->execute([$id]);}
   if(($kind==='cup'||$r['status']==='completed')&&(int)$q->fetchColumn()>0){$db->rollBack();continue;}
   if($kind==='cup'){
    $q=$db->prepare('SELECT * FROM bb10_rewards WHERE room_id=? AND claimed_at IS NOT NULL');$q->execute([$id]);foreach($q->fetchAll() as $w){$out['cupRewardsArchived']++;if($apply)$db->prepare(bb55_insert_ignore().' INTO bb55_cup_reward_archive (user_id,event_key,kind,item_id,room_id,claimed_at) VALUES (?,?,?,?,?,?)')->execute([$w['user_id'],$w['event_key'],$w['kind'],$w['item_id'],$id,$w['claimed_at']]);}$out['cupRoomsPruned']++;
   }else{
    $q=$db->prepare('SELECT COALESCE(SUM(LENGTH(match_json)),0) FROM bb15_contributions WHERE raid_id=?');$q->execute([$id]);$out['bossReplayBytesFreed']+=(int)$q->fetchColumn();
    $q=$db->prepare('SELECT x.* FROM bb31_boss_xp x JOIN bb15_contributions c ON c.id=x.contribution_id WHERE c.raid_id=?');$q->execute([$id]);foreach($q->fetchAll() as $xp){$out['bossXPArchived']++;if($apply)$db->prepare(bb55_insert_ignore().' INTO bb55_boss_xp_archive (contribution_id,user_id,pet_id,xp,save_revision,created_at) VALUES (?,?,?,?,?,?)')->execute([$xp['contribution_id'],$xp['user_id'],$xp['pet_id'],$xp['xp'],$xp['save_revision'],$xp['created_at']]);}
    if($apply){bb55_record_wins($r);$q=$db->prepare('SELECT * FROM bb17_rewards WHERE raid_id=?');$q->execute([$id]);foreach($q->fetchAll() as $w)$db->prepare('UPDATE bb55_boss_history SET pet_id=?,claimed_at=? WHERE raid_id=? AND user_id=?')->execute([$w['pet_id'],$w['claimed_at'],$id,$w['user_id']]);}$out['bossGroupsPruned']++;
   }
   if($apply){$db->prepare('DELETE FROM '.$table.' WHERE id=?')->execute([$id]);$db->commit();}else $db->rollBack();
  }catch(Throwable $e){bb47_rollback($db);throw $e;}}
 }
 return $out;
}
