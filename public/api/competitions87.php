<?php
declare(strict_types=1);
// Calendar competitions: immutable entries, server settlement, durable replay/reward receipts.
function bb87_schedule(string $kind,string $month): array {
 if($kind==='bitball'&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$month)){return bb132_daily_ball_schedule($month);}
 if(!in_array($kind,['cup','bitball'],true)||!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$month))throw new DomainException('Unknown competition.');
 if($kind==='cup')return bb196_cup_schedule(bb_calendar_window($month,1));
 $day=21;$open=15;
 return ['key'=>'competition-'.$kind.'-'.$month,'kind'=>$kind,'month'=>$month,'startsAt'=>bb_calendar_window($month,$open),'runsAt'=>(new DateTimeImmutable($month.'-'.sprintf('%02d',$day).' 12:00:00',new DateTimeZone('America/New_York')))->getTimestamp()*1000,'timezone'=>'America/New_York'];
}
function bb132_daily_ball_schedule(string $day): array {$tz=new DateTimeZone('America/New_York');$d=DateTimeImmutable::createFromFormat('!Y-m-d',$day,$tz);if(!$d||$d->format('Y-m-d')!==$day)throw new DomainException('Unknown championship date.');return ['key'=>'competition-bitball-'.$day,'kind'=>'bitball','day'=>$day,'month'=>$d->format('Y-m'),'startsAt'=>$d->getTimestamp()*1000,'runsAt'=>$d->modify('+1 day')->getTimestamp()*1000,'timezone'=>'America/New_York'];}
function bb196_cup_schedule(int $now): array {
 $start=bb_calendar_date($now)->setTime(0,0);
 if((int)$start->format('j')>7)$start=$start->modify('first day of next month');
 return ['key'=>'competition-cup-'.$start->format('Y-m-d'),'kind'=>'cup','month'=>$start->format('Y-m'),
  'startsAt'=>$start->getTimestamp()*1000,'runsAt'=>$start->modify('+1 day')->getTimestamp()*1000,'timezone'=>'America/New_York'];
}
function bb87_ensure(string $kind,int $now): void {
 if($kind!=='cup')return;
 $s=bb196_cup_schedule($now);
 $sql=bb_db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?'INSERT IGNORE':'INSERT OR IGNORE';
 bb_db()->prepare($sql." INTO bb87_competitions (event_key,kind,starts_at,runs_at,status) VALUES (?,?,?,?,'open')")->execute([$s['key'],$kind,$s['startsAt'],$s['runsAt']]);
 bb141_register($s['key'],$now);
}
function bb87_event(string $key,bool $lock=false): array {$q=bb_db()->prepare('SELECT * FROM bb87_competitions WHERE event_key=?'.($lock&&bb_db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));$q->execute([$key]);return $q->fetch()?:throw new DomainException('Competition not found.');}
function bb87_run_profile(string $uid): array {$q=bb_db()->prepare('SELECT COUNT(*) AS samples,COALESCE(AVG(taps),20) AS average FROM bb87_runs WHERE user_id=?');$q->execute([$uid]);$r=$q->fetch();$average=max(0,(float)$r['average']);return ['samples'=>(int)$r['samples'],'averageTaps'=>$average,'distance'=>bb71_run_steps($average/40),'window'=>100,'defaultTaps'=>20];}
function bb87_run_record(string $uid,string $room,int $turn,array $inputs,int $now): void {
 if(!bb_db()->inTransaction())throw new RuntimeException('Run receipt requires a transaction.');$sql=bb_db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?'INSERT IGNORE':'INSERT OR IGNORE';
 bb_db()->prepare($sql.' INTO bb87_runs (user_id,room_id,turn_no,taps,created_at) VALUES (?,?,?,?,?)')->execute([$uid,$room,$turn,count($inputs),$now]);
 $q=bb_db()->prepare('SELECT room_id,turn_no FROM bb87_runs WHERE user_id=? ORDER BY created_at DESC,room_id,turn_no DESC');$q->execute([$uid]);foreach(array_slice($q->fetchAll(),100) as $r)bb_db()->prepare('DELETE FROM bb87_runs WHERE user_id=? AND room_id=? AND turn_no=?')->execute([$uid,$r['room_id'],$r['turn_no']]);
}
function bb87_bot_pet(int $level,int $n): array {
 $pool=array_values(array_filter(bb_rules()['monsters'],fn($m)=>empty($m['legendary'])&&empty($m['calendarMonth'])));$m=$pool[$n%count($pool)];$p=bb_fresh($m['id']);$p['xp']=bb_level_xp($level);$p['evolutionSeen']=$level>=50?2:($level>=25?1:0);$c=bb_caps($p);$scale=.75+($n%4)*.05;
 return ['userId'=>'bot-'.$n,'username'=>'Cup Bot '.($n+1),'bot'=>true,'petId'=>'bot-'.$n,'species'=>$m['id'],'name'=>$m['names'][$p['evolutionSeen']],'stage'=>$p['evolutionSeen'],'color'=>['mint','peach','lavender','blue'][$n%4],'hat'=>'none','wearable'=>'','personality'=>'steady','hp'=>(int)round($c['health']*$scale),'atk'=>max(1,(int)round($c['attack']*$scale)),'def'=>max(1,(int)round($c['defense']*$scale)),'discipline'=>85,'level'=>$level,'rules'=>39,'strategy'=>$m['tactic'],'chips'=>array_slice(array_column(bb_rules()['chips'],'id'),$n%6,2)];
}
function bb87_auto_move(array $g,int $side,string $style): array {
 // Existing computer policy is written from coral's perspective; mirror blue.
 if($side===1){$g['cpu']=$style;return bb68_bot($g);}
 $g['teams']=array_reverse($g['teams']);$g['offense']=1-$g['offense'];$g['pos']=array_reverse($g['pos']);foreach($g['pos'] as &$team)foreach($team as &$pos)$pos[0]=8-$pos[0];unset($team,$pos);$g['cpu']=$style;$m=bb68_bot($g);$m['dirs']=array_map(fn($d)=>$d==='left'?'right':($d==='right'?'left':$d),$m['dirs']);return $m;
}
function bb87_ball_match(array $a,array $b,string $seed,string $round,bool $statNeutral=false): array {
 $g=bb67_new($a['team'],$a['username'],0);$g['version']=isset($a['strategies'])||isset($b['strategies'])?4:3;$g['seed']=$seed;$g['teams'][]=$b['team'];$g['names'][]=$b['username'];$g['plans']=[bb72_plan($a['play']??null),bb72_plan($b['play']??null)];if($g['version']>=4)$g['strategies']=[bb137_strategies($a['strategies']??null,$a['play']??null),bb137_strategies($b['strategies']??null,$b['play']??null)];$g['planned']=[false,false];if($statNeutral){$g['statNeutral']=true;foreach($g['teams'] as &$team)foreach($team as &$pet)$pet['discipline']=75;unset($pet,$team);}bb67_start($g,0);
 for($turn=1;$turn<=10;$turn++){$g['turn']=$turn;$g['phase']='choose';$g['moves']=[null,null];$g['planned']=[false,false];bb72_queue($g);
  foreach([$a,$b] as $side=>$entry){$g['moves'][$side]??=bb87_auto_move($g,$side,$entry['style']??'guard');$type=$side===$g['offense']?($g['moves'][$side]['action']==='pass'?'pass':'run'):($g['moves'][$side]['action']==='cover'?'catch':'run');$g['skills'][$side]=['score'=>$type==='run'?min(1,$entry['run']['averageTaps']/40):($entry['skills'][$type]['accuracy']??2/3),'inputs'=>[]];}
  bb67_resolve($g);
 }
 bb67_finish($g,'Ten automated plays');$winner=$g['winner'];$progress=[0,0];$intercepts=[0,0];foreach($g['history'] as $h){$off=$h['offenseBefore'];if($h['offenseAfter']===$off){$from=$h['before'][$off][$h['carrierBefore']][0];$to=$h['after'][$off][$h['carrierAfter']][0];$progress[$off]+=max(0,($to-$from)*($off===0?1:-1));}if($h['intercepted'])$intercepts[1-$off]++;}
 $decision='score';$advancement=$winner;if($winner===null){if($progress[0]!==$progress[1]){$advancement=$progress[0]>$progress[1]?0:1;$decision='field-progress';}elseif($intercepts[0]!==$intercepts[1]){$advancement=$intercepts[0]>$intercepts[1]?0:1;$decision='interceptions';}else{$advancement=bb_hash($seed.':tie')%2;$decision='seeded-draw-break';}}
 return ['kind'=>'bitball','round'=>$round,'players'=>[$a,$b],'winner'=>$winner,'advance'=>$advancement,'decision'=>$decision,'tiebreak'=>['progress'=>$progress,'interceptions'=>$intercepts],'game'=>$g];
}
function bb87_bracket(array $entries,string $kind,string $key,int $tier): array {
 $level=$kind==='cup'?(int)round(array_sum(array_column($entries,'level'))/count($entries)):20;$count=8;while($count<count($entries))$count*=2;$humans=count($entries);
 for($i=$humans;$i<$count;$i++){if($kind==='cup')$entries[]=bb87_bot_pet($level,$i+$tier);else{$p=bb87_bot_pet(20,$i*2);$q=bb87_bot_pet(20,$i*2+1);$entries[]=['userId'=>'bot-'.$i,'username'=>'Bit Ball Bot '.($i+1),'bot'=>true,'team'=>[$p,$q],'play'=>null,'style'=>['rush','pass','guard'][$i%3],'run'=>['averageTaps'=>25,'samples'=>0]];}}
 // Server-secret seed; entrants cannot choose a favorable pairing by changing pets.
 usort($entries,fn($a,$b)=>strcmp(hash_hmac('sha256',$key.':'.$tier.':'.$a['userId'],bb_config()['rate_secret']),hash_hmac('sha256',$key.':'.$tier.':'.$b['userId'],bb_config()['rate_secret'])));
 $initial=$entries;$matches=[];$round=$entries;$depth=1;while(count($round)>1){$next=[];for($i=0;$i<count($round);$i+=2){$label=count($round)===2?'Final':(count($round)===4?'Semifinal':'Round '.$depth).' · '.(int)($i/2+1);if($kind==='cup'){$m=bb_cup_advancement(bb_match($round[$i],$round[$i+1],$label));$win=$m['winner']??$m['advancement']['index'];}else{$seed=hash_hmac('sha256',$key.':'.$depth.':'.$i,bb_config()['rate_secret']);$m=bb87_ball_match($round[$i],$round[$i+1],$seed,$label,true);$win=$m['advance'];}$m['bracketTier']=$tier;$matches[]=$m;$next[]=$round[$i+$win];}$round=$next;$depth++;}
 return ['tier'=>$tier,'humanCount'=>$humans,'capacity'=>$count,'entries'=>$initial,'champion'=>$round[0],'matches'=>$matches];
}
function bb87_settle(string $key,int $now): bool {if(!str_starts_with($key,'competition-cup-'))return false;
 if(bb141_is_cup($key))return bb141_settle($key,$now);
 $db=bb_db();$db->beginTransaction();try{$r=bb87_event($key,true);if($r['status']!=='open'||$now<(int)$r['runs_at']){$db->commit();return false;}
  $q=$db->prepare('SELECT user_id,snapshot_json FROM bb87_entries WHERE event_key=? ORDER BY user_id');$q->execute([$key]);$groups=[];foreach($q->fetchAll() as $e){if(bb41_deleted($e['user_id']))continue;$p=json_decode($e['snapshot_json'],true,64,JSON_THROW_ON_ERROR);$tier=$r['kind']==='cup'?bb_level_tier($p['level'])['min']:0;$groups[$tier][]=$p;}ksort($groups);$brackets=[];
  foreach($groups as $tier=>$entries){$bracket=bb87_bracket($entries,$r['kind'],$key,(int)$tier);$brackets[]=$bracket;$champ=$bracket['champion'];if(empty($champ['bot'])){$month=substr($key,strlen('competition-cup-'),7);$reward=$r['kind']==='cup'?['hat'=>'cup-crown','chip'=>bb_cup_prize('cup-'.$month)['id']]:['hat'=>'champion-cap'];if(bb89_test_info($key,''))unset($reward['chip']);elseif($r['kind']==='cup')bb247_credit($champ['userId'],'cup');$db->prepare('UPDATE bb87_entries SET reward_json=? WHERE event_key=? AND user_id=?')->execute([json_encode($reward,JSON_THROW_ON_ERROR),$key,$champ['userId']]);}}
  $result=['format'=>1,'brackets'=>$brackets,'rules'=>'At least eight entrants per bracket; empty slots use bots. Cup draws use seeded advancement. Bit Ball ties use field progress, then interceptions, then seeded advancement.'];$db->prepare("UPDATE bb87_competitions SET status='completed',result_json=?,finished_at=? WHERE event_key=?")->execute([json_encode($result,JSON_THROW_ON_ERROR),$now,$key]);$db->commit();return true;
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function bb87_tick(int $now): int {$q=bb_db()->prepare("SELECT event_key FROM bb87_competitions WHERE kind='cup' AND status='open' AND runs_at<=? ORDER BY runs_at,event_key LIMIT 4");$q->execute([$now]);$n=0;foreach($q->fetchAll() as $r)$n+=(int)bb87_settle($r['event_key'],$now);return $n;}
function bb87_public(array $r,string $uid,bool $detail=false): array {
 $q=bb_db()->prepare('SELECT snapshot_json,reward_json,claimed_at FROM bb87_entries WHERE event_key=? AND user_id=?');$q->execute([$r['event_key'],$uid]);$own=$q->fetch();$q=bb_db()->prepare('SELECT COUNT(*) FROM bb87_entries WHERE event_key=?');$q->execute([$r['event_key']]);$out=['key'=>$r['event_key'],'kind'=>$r['kind'],'startsAt'=>(int)$r['starts_at'],'runsAt'=>(int)$r['runs_at'],'status'=>$r['status'],'entryCount'=>(int)$q->fetchColumn(),'entry'=>$own?json_decode($own['snapshot_json'],true):null,'reward'=>$own&&$own['reward_json']?json_decode($own['reward_json'],true):null,'claimed'=>!empty($own['claimed_at'])];
 if($detail&&$r['status']==='completed'){$result=json_decode($r['result_json'],true);$out['result']=$result;}
 $out['test']=bb89_test_info($r['event_key'],$uid);if(bb141_is_cup($r['event_key']))$out['hill']=bb141_public($r,$uid,$detail);return bb41_public($out);
}
function bb87_enter(array $u,string $key,array $b,int $now): array {
 if(preg_match('/^competition-cup-[0-9]{4}-[0-9]{2}$/D',$key)&&!bb89_test_info($key,''))throw new DomainException('Open the current daily Cup to challenge.');
 if(preg_match('/^competition-cup-[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$key)&&!bb141_is_cup($key))throw new DomainException('Refresh the daily Cup before entering.');
 if(bb141_is_cup($key))return bb141_enter($u,$key,$b,$now);
 $db=bb_db();$db->beginTransaction();try{$r=bb87_event($key,true);if($r['status']!=='open'||$now<(int)$r['starts_at']||$now>=(int)$r['runs_at'])throw new DomainException('Entries are closed for this competition.');$q=$db->prepare('SELECT 1 FROM bb87_entries WHERE event_key=? AND user_id=?');$q->execute([$key,$u['id']]);if(!$q->fetchColumn()){if($r['kind']==='bitball'&&preg_match('/^competition-bitball-\d{4}-\d{2}-\d{2}$/D',$key)&&!bb89_test_info($key,$u['id']))throw new DomainException('Daily championships have ended. Enter during Bit Ball week, the 15th–21st.');$p=$r['kind']==='cup'?bb_snapshot($u,$b):['userId'=>$u['id'],'username'=>$u['username'],'team'=>bb67_team($u,$b),'play'=>($v=bb72_plan($b['play']??null))?['steps'=>$v['steps']]:null,'style'=>in_array($b['style']??'', ['rush','pass','guard'],true)?$b['style']:'guard','run'=>bb87_run_profile($u['id']),'skills'=>bb89_skills($u['id']),'strategies'=>array_map(fn($p)=>$p?['steps'=>$p['steps']]:null,bb137_strategies($b['strategies']??null,$b['play']??null))];$db->prepare('INSERT INTO bb87_entries (event_key,user_id,snapshot_json,created_at) VALUES (?,?,?,?)')->execute([$key,$u['id'],json_encode($p,JSON_THROW_ON_ERROR),$now]);}$out=bb87_public($r,$u['id']);$db->commit();return $out;}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function bb156_competition_claim(string $uid,string $key,int $revision): array {if(!bb_db()->inTransaction())throw new RuntimeException('Reward transaction required.');$db=bb_db();$r=bb87_event($key,true);$q=$db->prepare('SELECT reward_json,claimed_at FROM bb87_entries WHERE event_key=? AND user_id=?');$q->execute([$key,$uid]);$e=$q->fetch();if(!$e||!$e['reward_json']||$r['status']!=='completed')throw new DomainException('No champion prize is waiting.');if($e['claimed_at']){return ['claimed'=>false];}$row=bb_save_row($uid,true);if((int)$row['revision']!==$revision)throw new DomainException('Your save changed. Save your playground progress, then refresh.');$reward=json_decode($e['reward_json'],true);$test=bb89_test_info($key,$uid);if($test){$sql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?'INSERT IGNORE':'INSERT OR IGNORE';$db->prepare($sql.' INTO bb89_test_rewards (event_key,user_id,hat,already_owned,created_at) VALUES (?,?,?,?,?)')->execute([$key,$uid,$reward['hat'],(int)in_array($reward['hat'],bb84_wearable_row($uid)['owned'],true),bb_now()]);}bb84_award_hat($uid,$reward['hat']);if(isset($reward['chip'])){$s=json_decode($row['state_json'],true);if(!in_array($reward['chip'],$s['chips'],true)){$s['chips'][]=$reward['chip'];bb_checkpoint($s);$db->prepare('UPDATE bb9_saves SET state_json=?,revision=revision+1,updated_at=? WHERE user_id=?')->execute([bb_state_json($s),bb_now(),$uid]);}}$db->prepare('UPDATE bb87_entries SET claimed_at=? WHERE event_key=? AND user_id=?')->execute([bb_now(),$key,$uid]);$save=bb_pack(bb_save_row($uid));return ['claimed'=>true,'save'=>$save,'reward'=>$reward];}
function bb87_claim(string $uid,string $key,int $revision): array {$db=bb_db();$db->beginTransaction();try{$out=bb156_competition_claim($uid,$key,$revision);$db->commit();return $out;}catch(Throwable $e){bb47_rollback($db);throw $e;}}
function bb87_dispatch(string $action,array $u,string $method): never {
 if(($_GET['kind']??'cup')!=='cup'||str_contains((string)($_GET['key']??''),'bitball'))bb_error('This event has retired. Open Monster Hunt in Play.',410);
 $uid=$u['id'];$now=bb_now();if($method==='GET'){
  if($action==='competition-hill-history'){$key=(string)($_GET['key']??'');$before=filter_var($_GET['before']??null,FILTER_VALIDATE_INT);$id=(string)($_GET['beforeId']??'');if(!$before||!preg_match('/^[a-f0-9]{32}$/D',$id)||!bb141_is_cup($key))throw new DomainException('Invalid history page.');bb_json(['ok'=>true,'history'=>bb141_result_headers($key,$before,30,$id)]);}
  if($action==='competition-hill-match'){$q=bb_db()->prepare('SELECT match_json FROM bb141_duels WHERE id=?');$q->execute([(string)($_GET['id']??'')]);$json=$q->fetchColumn();if(!$json)throw new DomainException('This Cup replay was not found.');bb_json(['ok'=>true,'match'=>bb41_public(json_decode($json,true))]);}
  if($action==='competition-list'){$kind=(string)($_GET['kind']??'cup');bb87_ensure($kind,$now);bb87_tick($now);$q=bb_db()->prepare('SELECT * FROM bb87_competitions WHERE kind=? AND (runs_at>? OR event_key IN (SELECT event_key FROM bb87_entries WHERE user_id=?)) ORDER BY CASE WHEN status=\'open\' AND starts_at<=? AND runs_at>? THEN 0 WHEN event_key IN (SELECT event_key FROM bb87_entries WHERE user_id=? AND reward_json IS NOT NULL AND claimed_at IS NULL) THEN 1 ELSE 2 END,starts_at DESC LIMIT 12');$q->execute([$kind,$now-62*86400000,$uid,$now,$now,$uid]);$events=array_values(array_filter(array_map(fn($r)=>bb87_public($r,$uid),$q->fetchAll()),fn($e)=>($e['status']!=='open'||$e['test']||!preg_match('/^competition-cup-[0-9]{4}-[0-9]{2}$/D',$e['key']))&&($kind!=='bitball'||!preg_match('/^competition-bitball-\d{4}-\d{2}-\d{2}$/D',$e['key'])||$e['entry']||$e['test'])));bb_json(['ok'=>true,'events'=>$events,'run'=>bb87_run_profile($uid),'skills'=>bb89_skills($uid),'serverAt'=>$now]);}
  if($action==='competition-open'){$key=(string)($_GET['key']??'');bb87_tick($now);bb_json(['ok'=>true,'event'=>bb87_public(bb87_event($key),$uid,true)]);}
  throw new DomainException('Unsupported competition request.');
 }
 $b=bb_body();if(array_diff(array_keys($b),['key','petId','revision','pets','play','style','strategies','requestId'])||!is_string($b['key']??null))throw new DomainException('Invalid competition entry.');$key=$b['key'];if(!str_starts_with($key,'competition-cup-'))bb_error('This event has retired.',410);
 if($action==='competition-enter'){bb87_tick($now);if(bb141_is_cup($key)&&(int)($_SERVER['HTTP_X_BB_CLIENT']??0)<141)bb_error('Refresh the Cup for the new challenge format.',426,'update_required');$event=bb87_enter($u,$key,$b,$now);bb_json(['ok'=>true,'event'=>$event,'cupLocks'=>bb141_locks($uid),'save'=>bb141_is_cup($key)?bb_pack(bb_save_row($uid)):null]);}
 if($action==='competition-claim'){if(!is_int($b['revision']??null))throw new DomainException('Refresh your synced save.');bb_json(['ok'=>true]+bb87_claim($uid,$key,$b['revision']));}
 if($action==='competition-withdraw'){if(bb141_is_cup($key))throw new DomainException('A defending partner returns when defeated or when the Cup closes.');$db=bb_db();$db->beginTransaction();try{$r=bb87_event($key,true);if($r['status']!=='open'||$now>=(int)$r['runs_at'])throw new DomainException('Entries are locked.');$db->prepare('DELETE FROM bb87_entries WHERE event_key=? AND user_id=?')->execute([$key,$uid]);$db->commit();bb_json(['ok'=>true]);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}}
 throw new DomainException('Unsupported competition request.');
}

function bb87_account_entries(string $uid): array {$q=bb_db()->prepare('SELECT event_key,snapshot_json,reward_json,claimed_at,created_at FROM bb87_entries WHERE user_id=? ORDER BY created_at');$q->execute([$uid]);return $q->fetchAll();}
