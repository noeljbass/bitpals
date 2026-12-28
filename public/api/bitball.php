<?php
declare(strict_types=1);
// Friendly matches never mutate saves or grant rewards. All match state is locked
// in one row; hidden choices and challenges are filtered from every response.
function bb79_opponents(): array {return ['friendly'=>['name'=>'Pocket Learners','hint'=>'Learning · Gentle runs and occasional missed plays.','species'=>['moss','shell']],'rush'=>['name'=>'Dash Duo','hint'=>'Running · Fast carries and aggressive tags.','species'=>['volt','fang']],'pass'=>['name'=>'Sky Passers','hint'=>'Passing · Spread routes and accurate throws.','species'=>['kite','echo']],'guard'=>['name'=>'Gatekeepers','hint'=>'Defense · Watch their coverage before passing.','species'=>['pebble','prickle']]];}
function bb79_cpu_skill(array $g,string $type): float {$roll=bb_hash($g['seed'].':style:'.$g['turn'])%6;$style=$g['cpu'];if($type==='run')return $style==='friendly'?($roll<2?.25:.5):($style==='rush'?($roll<2?.75:1):($roll===0?.5:.75));$hits=$style==='friendly'?($roll<2?1:2):($style==='pass'?($roll<2?2:3):($roll===0?1:($roll===5?3:2)));return $hits/3;}
function bb68_bot(array $g): array {
 $side=1;$off=$g['offense'];$carrier=$g['carrier'];$dirs=[];$action='run';
 if($off===1){$receiver=1-$carrier;$a=$g['pos'][1][$carrier];$b=$g['pos'][1][$receiver];$line=bb67_line($a,$b);$clear=true;foreach($line as $cell)if(in_array($cell,$g['pos'][0],true))$clear=false;$action=$b[0]<$a[0]&&count($line)<=6&&$clear?'pass':'run';foreach($g['pos'][1] as $i=>$pos){$next=[max(0,$pos[0]-1),$pos[1]];$blocked=in_array($next,$g['pos'][0],true);$dirs[]=$blocked?($pos[1]<2?'down':'up'):'left';}}
 else{$ball=$g['pos'][0][$carrier];$receiver=$g['pos'][0][1-$carrier];$line=bb67_line($ball,$receiver);$action='chase';foreach($g['pos'][1] as $pos)foreach($line as $cell)if(abs($pos[0]-$cell[0])+abs($pos[1]-$cell[1])<=1)$action='cover';foreach($g['pos'][1] as $i=>$pos){$target=$i===0?$ball:$receiver;$dx=$target[0]-$pos[0];$dy=$target[1]-$pos[1];$dirs[]=abs($dx)>=abs($dy)&&$dx!==0?($dx>0?'right':'left'):($dy!==0?($dy>0?'down':'up'):'stay');}}
 if(isset($g['cpu'])){if($g['cpu']==='rush'&&$off===1)$action='run';if($g['cpu']==='friendly'&&bb_hash($g['seed'].':pause:'.$g['turn'])%6===0)$dirs[1]='stay';if($g['cpu']==='pass'&&$off===1){if($action==='pass')$dirs[$carrier]='stay';elseif($b[0]>=$a[0]){$action='run';$dirs[$carrier]=$a[1]<2?'down':'up';$dirs[1-$carrier]='left';}}if($g['cpu']==='guard'&&$off===0){foreach($g['pos'][1] as $pos)foreach($line as $cell)if(abs($pos[0]-$cell[0])+abs($pos[1]-$cell[1])<=2)$action='cover';}}
 return ['action'=>$action,'dirs'=>$dirs];
}
function bb68_practice(array &$g,int $now,?string $opponent=null): void {
 if($opponent!==null){if(!isset(bb79_opponents()[$opponent]))throw new DomainException('Choose a practice opponent.');$g['cpu']=$opponent;}
 $g['practice']=true;$profile=$opponent!==null?bb79_opponents()[$opponent]:null;$g['names'][]=$profile['name']??'Practice bots';$bots=[];foreach($g['teams'][0] as $i=>$p){$species=$profile['species'][$i]??($i===0?'moss':'echo');$p['species']=$species;$p['name']=bb_monster($species)['names'][$p['stage']];$p['color']=$i===0?'mint':'lavender';$p['hat']='none';$p['discipline']=85;$p['userId']='computer';$p['petId']='computer-'.$i;$bots[]=$p;}$g['teams'][]=$bots;bb67_start($g,$now);
}
function bb72_plan($value): ?array {
 if($value===null)return null;if(!is_array($value)||array_keys($value)!==['steps']||!is_array($value['steps'])||count($value['steps'])<1||count($value['steps'])>5||array_keys($value['steps'])!==range(0,count($value['steps'])-1))throw new DomainException('Choose one to five preset steps.');
 foreach($value['steps'] as $step)if(!is_array($step)||array_diff(array_keys($step),['action','dirs'])||!in_array($step['action']??'', ['run','pass'],true)||!is_array($step['dirs']??null)||array_keys($step['dirs'])!==[0,1]||count(array_filter($step['dirs'],'is_string'))!==2||array_diff($step['dirs'],['forward','back','up','down','stay']))throw new DomainException('Choose a run or pass and two directions for every preset step.');
 return ['steps'=>$value['steps'],'cursor'=>0,'state'=>'waiting','reason'=>''];
}
function bb72_queue(array &$g): void {
 if(($g['version']??1)>=4){bb137_queue($g);return;}
 if(($g['version']??1)<3||$g['phase']!=='choose')return;$g['planned']??=[false,false];$side=$g['offense'];$plan=&$g['plans'][$side];if(!$plan||!in_array($plan['state'],['waiting','active'],true)||$g['moves'][$side]!==null)return;
 if($plan['cursor']>=count($plan['steps'])){$plan['state']='finished';$plan['reason']='Preset finished';return;}$plan['state']='active';$step=$plan['steps'][$plan['cursor']];$step['dirs']=array_map(fn($d)=>$d==='forward'?($side===0?'right':'left'):($d==='back'?($side===0?'left':'right'):$d),$step['dirs']);$g['moves'][$side]=$step;$g['planned'][$side]=true;
}
function bb72_after_play(array &$g,int $off,?int $point,string $event): void {
 if(($g['version']??1)>=4){bb137_after_play($g,$off);return;}
 if(($g['version']??1)<3)return;$plan=&$g['plans'][$off];if(!$plan||$plan['state']!=='active')return;if(!empty($g['planned'][$off]))$plan['cursor']++;
 $last=$g['history'][count($g['history'])-1];if($last['offenseAfter']!==$off){$plan['state']='stopped';$plan['reason']=$event;}elseif($point!==null){$plan['state']='finished';$plan['reason']='Touchdown';}elseif($g['offense']!==$off){$plan['state']='stopped';$plan['reason']='Half-time';}elseif($plan['cursor']>=count($plan['steps'])){$plan['state']='finished';$plan['reason']='Preset finished';}
}
function bb137_strategy($value,string $role): ?array {
 if($value===null)return null;
 if(!is_array($value)||array_keys($value)!==['steps']||!is_array($value['steps'])||array_keys($value['steps'])!==range(0,count($value['steps'])-1)||count($value['steps'])<1||count($value['steps'])>10)throw new DomainException('Choose one to ten steps per strategy.');
 foreach($value['steps'] as $step)if(!is_array($step)||array_diff(array_keys($step),['action','dirs'])||!in_array($step['action']??'', $role==='offense'?['run','pass']:['chase','cover'],true)||!is_array($step['dirs']??null)||array_keys($step['dirs'])!==[0,1]||count(array_filter($step['dirs'],'is_string'))!==2||array_diff($step['dirs'],['forward','back','up','down','stay']))throw new DomainException('Choose a valid action and two directions for each strategy step.');
 return ['steps'=>$value['steps'],'cursor'=>0,'state'=>'waiting','reason'=>''];
}
function bb137_strategies($value,$legacy=null): array {
 if($value===null){$p=bb72_plan($legacy);return ['offense'=>$p,'defense'=>null];}
 if(!is_array($value)||array_diff(array_keys($value),['offense','defense']))throw new DomainException('Choose offensive and defensive strategies.');
 return ['offense'=>bb137_strategy($value['offense']??null,'offense'),'defense'=>bb137_strategy($value['defense']??null,'defense')];
}
function bb137_queue(array &$g): void {
 if($g['phase']!=='choose')return;$g['planned']??=[false,false];
 foreach([0,1] as $side){$role=$side===$g['offense']?'offense':'defense';$plan=&$g['strategies'][$side][$role];if(!$plan||!in_array($plan['state'],['waiting','active'],true)||$g['moves'][$side]!==null)continue;
 if($plan['cursor']>=count($plan['steps'])){$plan['state']='finished';continue;}
 $plan['state']='active';$step=$plan['steps'][$plan['cursor']];$step['dirs']=array_map(fn($d)=>$d==='forward'?($side===0?'right':'left'):($d==='back'?($side===0?'left':'right'):$d),$step['dirs']);$g['moves'][$side]=$step;$g['planned'][$side]=true;
 }unset($plan);
}
function bb137_after_play(array &$g,int $off): void {
 foreach([0,1] as $side){$role=$side===$off?'offense':'defense';$plan=&$g['strategies'][$side][$role];if($plan&&!empty($g['planned'][$side])){ $plan['cursor']++;if($plan['cursor']>=count($plan['steps']))$plan['state']='finished';} }unset($plan);
}
function bb71_run_steps(float $score): int {return $score>=1?4:($score>=.75?3:($score>=.5?2:1));}
function bb67_team(array $u,array $b): array {
 $ids=$b['pets']??null;if(!is_array($ids)||count($ids)!==2||count(array_unique($ids))!==2)throw new DomainException('Choose two different Bit Pals.');
 $team=[];foreach($ids as $id)$team[]=bb_snapshot($u,['petId'=>$id,'revision'=>$b['revision']??null]);return $team;
}
function bb67_reset(array &$g,int $side): void {$g['offense']=$side;$g['carrier']=0;$g['pos']=[[[1,1],[1,3]],[[7,1],[7,3]]];}
function bb67_new(array $team,string $name,int $now): array {return ['version'=>1,'teams'=>[$team],'names'=>[$name],'score'=>[0,0],'turn'=>1,'phase'=>'waiting','deadline'=>$now+86400000,'started'=>0,'ends'=>0,'moves'=>[null,null],'skills'=>[null,null],'challenges'=>[],'history'=>[],'winner'=>null,'reason'=>'','seed'=>bin2hex(random_bytes(16))];}
function bb67_start(array &$g,int $now): void {$g['started']=$now;$g['ends']=$now+240000;$g['phase']='choose';$g['deadline']=$now+10000;bb67_reset($g,0);}
function bb67_finish(array &$g,string $reason): void {$g['phase']='complete';$g['reason']=$reason;$g['winner']=$g['score'][0]===$g['score'][1]?null:($g['score'][0]>$g['score'][1]?0:1);$g['moves']=[null,null];$g['challenges']=[];}
function bb67_challenges(array &$g,int $at): void {
 $g['phase']='skill';$g['skillStart']=$at;$g['deadline']=$at+8000;$g['challenges']=[];
 for($i=0;$i<2;$i++){$move=$g['moves'][$i];$type=$i===$g['offense']?($move['action']==='pass'?'pass':'run'):($move['action']==='cover'?'catch':'run');$centers=[];for($j=0;$j<3;$j++)$centers[]=random_int(25,75)/100;$g['challenges'][]=['token'=>bin2hex(random_bytes(16)),'type'=>$type,'centers'=>$centers,'width'=>$type!=='run'&&($g['timingVersion']??0)>=95?17/300:.17,'motion'=>$type!=='run'&&($g['timingVersion']??0)>=95?'training-final-v1':'legacy','period'=>$type==='run'?900:(($g['timingVersion']??0)>=95?2890:1100),'offset'=>$type!=='run'&&($g['timingVersion']??0)>=95?0:random_int(0,$type==='run'?899:1099),'runWindowMs'=>5000,'runTiers'=>($g['version']??1)>=2,'fullMarker'=>($g['timingVersion']??0)>=153];}
 if(!empty($g['practice'])){$roll=bb_hash($g['seed'].':cpu:'.$g['turn'])%6;$g['skills'][1]=['score'=>$g['challenges'][1]['type']==='run'?($roll===0?.5:.75):($roll===0?1/3:($roll===5?1:2/3)),'inputs'=>[]];if(isset($g['cpu']))$g['skills'][1]['score']=bb79_cpu_skill($g,$g['challenges'][1]['type']);}
}
function bb95_marker(array $c,int $t): float {if(($c['motion']??'')==='training-final-v1')return (sin((($t%2000)+($c['offset']??0))/460)+1)*.48;$phase=(($t+$c['offset'])%$c['period'])/$c['period'];return 1-abs(2*$phase-1);}
function bb67_skill(array $challenge,array $input): float {
 if(array_keys($input)!==($input?range(0,count($input)-1):[])||count($input)>($challenge['type']==='run'?10000:3))throw new DomainException('Invalid minigame inputs.');$last=-100;$stages=[];$hits=0;
 foreach($input as $t){if(!is_int($t)||$t<0||$t>=($challenge['type']==='run'?($challenge['runWindowMs']??6000):6000)||$t-$last<($challenge['type']==='run'?0:80))throw new DomainException('Invalid minigame timing.');$last=$t;if($challenge['type']==='run')continue;$stage=intdiv($t,2000);if(isset($stages[$stage]))throw new DomainException('One attempt per star.');$stages[$stage]=true;$marker=bb95_marker($challenge,$t);if(abs($marker-$challenge['centers'][$stage])+(!empty($challenge['fullMarker'])?.01:0)<=$challenge['width']/2+(!empty($challenge['fullMarker'])?0:1e-9))$hits++;}
 return $challenge['type']==='run'?min(1,count($input)/(!empty($challenge['runTiers'])?40:16)):$hits/3;
}
function bb67_move(array $b,bool $offense): array {$action=$b['action']??'';$dirs=$b['dirs']??null;if(!in_array($action,$offense?['run','pass']:['chase','cover'],true)||!is_array($dirs)||count($dirs)!==2||array_keys($dirs)!==[0,1]||array_diff($dirs,['up','down','left','right','stay']))throw new DomainException('Choose a move for each Bit Pal.');return ['action'=>$action,'dirs'=>$dirs];}
function bb67_line(array $a,array $b): array {$out=[];[$x,$y]=$a;[$xx,$yy]=$b;$dx=abs($xx-$x);$sx=$x<$xx?1:-1;$dy=-abs($yy-$y);$sy=$y<$yy?1:-1;$err=$dx+$dy;while(true){$out[]=[$x,$y];if($x===$xx&&$y===$yy)break;$e=2*$err;if($e>=$dy){$err+=$dy;$x+=$sx;}if($e<=$dx){$err+=$dx;$y+=$sy;}}return $out;}
function bb67_resolve(array &$g): void {
 $before=$g['pos'];$off=$g['offense'];$def=1-$off;$carrier=$g['carrier'];$scores=array_map(fn($s)=>(float)($s['score']??0),$g['skills']);$paths=[];$tiered=($g['version']??1)>=2;$maxSteps=$tiered?4:2;$vectors=['up'=>[0,-1],'down'=>[0,1],'left'=>[-1,0],'right'=>[1,0],'stay'=>[0,0]];
 for($side=0;$side<2;$side++)for($p=0;$p<2;$p++){$pos=$before[$side][$p];$paths[$side][$p]=[$pos];$dir=$vectors[$g['moves'][$side]['dirs'][$p]];$running=in_array($g['moves'][$side]['action'],['run','chase'],true);$distance=$tiered?($running?bb71_run_steps($scores[$side]):1):(($running&&$scores[$side]>=.6&&($side!==$off||$p===$carrier))?2:1);for($step=0;$step<$maxSteps;$step++){if($step<$distance)$pos=[max(0,min(8,$pos[0]+$dir[0])),max(0,min(4,$pos[1]+$dir[1]))];$paths[$side][$p][]=$pos;}$g['pos'][$side][$p]=$pos;}
 // A blocked teammate holds; paths stay padded for every collision substep.
 for($side=0;$side<2;$side++)if($g['pos'][$side][0]===$g['pos'][$side][1]){$g['pos'][$side][1]=$before[$side][1];$paths[$side][1]=array_fill(0,$maxSteps+1,$before[$side][1]);if($g['pos'][$side][0]===$g['pos'][$side][1]){$g['pos'][$side][0]=$before[$side][0];$paths[$side][0]=array_fill(0,$maxSteps+1,$before[$side][0]);}}
 $event='Run';$route=[];$tag=null;$tagStep=null;for($step=1;$step<=$maxSteps;$step++)for($p=0;$p<2;$p++)if($paths[$off][$carrier][$step-1]!==$paths[$def][$p][$step-1]&&($paths[$off][$carrier][$step]===$paths[$def][$p][$step]||($paths[$off][$carrier][$step]===$paths[$def][$p][$step-1]&&$paths[$def][$p][$step]===$paths[$off][$carrier][$step-1]))){if($tag===null){$tag=$p;$tagStep=$step;}}
 $goalStep=null;if($tiered)for($step=1;$step<=$maxSteps;$step++)if($paths[$off][$carrier][$step][0]===($off===0?8:0)){$goalStep=$step;break;}
 $earlyGoal=$goalStep!==null&&($tagStep===null||$goalStep<$tagStep);$stop=$tiered?($earlyGoal?$goalStep:$tagStep):null;if($stop!==null)for($side=0;$side<2;$side++)for($p=0;$p<2;$p++)$g['pos'][$side][$p]=$paths[$side][$p][$stop];
 if($earlyGoal){$event='Run';}
 elseif($tag!==null){$g['offense']=$def;$g['carrier']=$tag;$event='Tag! Possession changes.';}
 elseif($g['moves'][$off]['action']==='pass'){
  $receiver=1-$carrier;$route=bb67_line($g['pos'][$off][$carrier],$g['pos'][$off][$receiver]);$throw=$scores[$off];$interceptor=null;
  foreach($route as $cell)for($p=0;$p<2;$p++)if($cell===$g['pos'][$def][$p]&&$g['moves'][$def]['action']==='cover'&&$scores[$def]+min(.06,max(0,($g['teams'][$def][$p]['discipline']-75)/400))>=max(.35,$throw-.10))if($interceptor===null)$interceptor=$p;
  if($interceptor!==null){$g['offense']=$def;$g['carrier']=$interceptor;$event='Intercepted!';}
  elseif(count($route)<=6&&$throw+min(.06,max(0,($g['teams'][$off][$receiver]['discipline']-75)/400))>=.4){$g['carrier']=$receiver;$event='Pass caught!';}
  else{$g['offense']=$def;$g['carrier']=abs($g['pos'][$def][0][0]-$g['pos'][$off][$receiver][0])+abs($g['pos'][$def][0][1]-$g['pos'][$off][$receiver][1])<=abs($g['pos'][$def][1][0]-$g['pos'][$off][$receiver][0])+abs($g['pos'][$def][1][1]-$g['pos'][$off][$receiver][1])?0:1;$event='Incomplete pass. Possession changes.';}
 }
 if($event==='Pass caught!')foreach($g['pos'][$def] as $p=>$pos)if($pos===$g['pos'][$off][$g['carrier']]){$g['offense']=$def;$g['carrier']=$p;$event='Caught, then tagged!';break;}
 $passCaught=in_array($event,['Pass caught!','Caught, then tagged!'],true);$intercepted=$event==='Intercepted!';$after=$g['pos'];$ball=$g['pos'][$g['offense']][$g['carrier']];$point=null;if($ball[0]===($g['offense']===0?8:0)){$point=$g['offense'];$g['score'][$point]++;$event='Touchdown!';}
 $g['history'][]=['tagStep'=>$earlyGoal?null:$tagStep,'stoppedAt'=>$stop,'stopReason'=>$stop!==null?($earlyGoal?'touchdown':'tag'):null,'passCaught'=>$passCaught,'intercepted'=>$intercepted,'participated'=>array_map(fn($s)=>!empty($s['inputs']),$g['skills']),'turn'=>$g['turn'],'before'=>$before,'after'=>$after,'offenseBefore'=>$off,'carrierBefore'=>$carrier,'offenseAfter'=>$g['offense'],'carrierAfter'=>$g['carrier'],'moves'=>$g['moves'],'skill'=>$scores,'route'=>$route,'event'=>$event,'point'=>$point,'score'=>$g['score']];
 if($point!==null)bb67_reset($g,1-$point);if($g['turn']===5)bb67_reset($g,1);bb72_after_play($g,$off,$point,$event);
}
function bb67_tick(array &$g,int $now): void {
 if(in_array($g['phase'],['waiting','complete'],true))return;if($now>=$g['ends']){bb67_finish($g,'Time is up');return;}
 for($n=0;$n<32;$n++){
  bb72_queue($g);
  if(!empty($g['practice'])&&$g['phase']==='choose'&&$g['moves'][1]===null)$g['moves'][1]=bb68_bot($g);
  if($g['phase']==='choose'&&(($g['moves'][0]!==null&&$g['moves'][1]!==null)||$now>=$g['deadline'])){$at=($g['moves'][0]!==null&&$g['moves'][1]!==null)?$now+800:$g['deadline'];for($i=0;$i<2;$i++)$g['moves'][$i]??=['action'=>$i===$g['offense']?'run':'chase','dirs'=>['stay','stay']];bb67_challenges($g,$at);}
  elseif($g['phase']==='skill'&&$now>=$g['deadline']){$at=$g['deadline'];bb67_resolve($g);$g['phase']='reveal';$g['deadline']=$at+2000;}
  elseif($g['phase']==='reveal'&&$now>=$g['deadline']){if($g['turn']>=10){bb67_finish($g,'Ten plays complete');break;}$g['turn']++;$g['phase']='choose';$g['deadline']+=10000;$g['moves']=[null,null];$g['skills']=[null,null];$g['challenges']=[];$g['planned']=[false,false];}
  else break;
 }
}
function bb67_public(array $r,array $g,string $uid,int $now): array {
 $side=$r['creator_id']===$uid?0:($r['partner_id']===$uid?1:null);if($side===null&&$g['phase']!=='waiting')throw new DomainException('Only the two players can open this match.');
 $out=['dualStrategiesEnabled'=>($g['version']??1)>=4,'playbooksEnabled'=>($g['version']??1)>=3,'runWindowMs'=>5000,'runTiers'=>($g['version']??1)>=2,'practice'=>!empty($g['practice']),'opponent'=>isset($g['cpu'])?['id'=>$g['cpu']]+bb79_opponents()[$g['cpu']]:null,'id'=>$r['id'],'side'=>$side,'serverAt'=>$now,'phase'=>$g['phase'],'deadline'=>$g['deadline'],'ends'=>$g['ends'],'turn'=>$g['turn'],'teams'=>$g['teams'],'names'=>$g['names'],'score'=>$g['score'],'history'=>$g['history'],'winner'=>$g['winner'],'reason'=>$g['reason'],'expired'=>$g['phase']==='waiting'&&(int)$r['expires_at']<=$now];
 if($side!==null&&$g['moves'][$side]!==null)$out['ownMove']=$g['moves'][$side];if(isset($g['pos']))foreach(['pos','offense','carrier'] as $k)$out[$k]=$g[$k];$out['locked']=$side!==null&&$g['moves'][$side]!==null;$out['otherLocked']=$side!==null&&$g['moves'][1-$side]!==null;$out['submitted']=$side!==null&&$g['skills'][$side]!==null;
 if($side!==null&&($g['version']??1)>=3)$out['playbook']=$g['plans'][$side]??null;if($side!==null&&($g['version']??1)>=4)$out['strategies']=$g['strategies'][$side]??null;
 if($g['phase']==='skill'&&$side!==null){$out['challenge']=$g['challenges'][$side];$out['skillStart']=$g['skillStart'];}return $out;
}
function bb147_config($v,string $role): array {
 if(!is_array($v)||array_diff(array_keys($v),['mode','steps','custom'])||!in_array($v['mode']??'', $role==='offense'?['manual','straight','wide','pass','custom']:['manual','chase','cover','split','custom'],true))throw new DomainException('Invalid saved strategy.');
 $s=bb137_strategy(['steps'=>$v['steps']??null],$role);$c=bb137_strategy(['steps'=>$v['custom']??null],$role);return ['mode'=>$v['mode'],'steps'=>$s['steps'],'custom'=>$c['steps']];
}
function bb147_read(string $uid): array {$q=bb_db()->prepare('SELECT data_json,revision FROM bb147_playbooks WHERE user_id=?');$q->execute([$uid]);$r=$q->fetch();return ['document'=>$r?json_decode($r['data_json'],true):['config'=>[],'library'=>[],'deleted'=>[]],'revision'=>$r?(int)$r['revision']:0];}
function bb147_apply(string $uid,array $ops): array {
 if(($ops&&array_keys($ops)!==range(0,count($ops)-1))||count($ops)>50)throw new DomainException('Too many playbook changes.');$db=bb_db();$db->beginTransaction();try{
 // Serialize on the account even before the first document exists.
 $lock=$db->prepare('SELECT id FROM bb9_users WHERE id=?'.($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));$lock->execute([$uid]);if(!$lock->fetchColumn())throw new DomainException('Sign in again.');$current=bb147_read($uid);$doc=$current['document'];$changed=false;
 foreach($ops as $op){if(!is_array($op)||!is_string($op['id']??null)||!preg_match('/^[a-f0-9-]{36}$/D',$op['id']))throw new DomainException('Invalid playbook change.');$hash=hash('sha256',json_encode($op,JSON_THROW_ON_ERROR));$q=$db->prepare('SELECT digest FROM bb147_playbook_ops WHERE user_id=? AND op_id=?');$q->execute([$uid,$op['id']]);if($old=$q->fetchColumn()){if(!hash_equals($old,$hash))throw new DomainException('This playbook change was already used.');continue;}
 $type=$op['type']??'';
 if(in_array($type,['config','config-import'],true)){$role=$op['role']??'';if(!in_array($role,['offense','defense'],true))throw new DomainException('Invalid strategy role.');$value=bb147_config($op['value']??null,$role);if($type==='config'||!isset($doc['config'][$role]))$doc['config'][$role]=$value;}
 elseif(in_array($type,['put','import'],true)){$p=$op['value']??null;if(!is_array($p)||!is_string($p['id']??null)||!preg_match('/^[a-f0-9-]{36}$/D',$p['id'])||!is_string($p['name']??null)||trim($p['name'])===''||strlen($p['name'])>192||!is_string($p['source']??'')||strlen($p['source']??'')>200)throw new DomainException('Invalid saved play.');$strategies=[];foreach(['offense','defense'] as $role){$v=bb137_strategy($p['strategies'][$role]??null,$role);$strategies[$role]=$v?['steps'=>$v['steps']]:null;}if(!array_filter($strategies))throw new DomainException('Choose a strategy first.');$p=['id'=>$p['id'],'name'=>trim($p['name']),'source'=>$p['source']??'','strategies'=>$strategies];if($type==='put'||(!in_array($p['id'],$doc['deleted']??[],true)&&!array_filter($doc['library'],fn($x)=>$x['id']===$p['id']))){$doc['library']=array_values(array_filter($doc['library'],fn($x)=>$x['id']!==$p['id']));array_unshift($doc['library'],$p);}if(count($doc['library'])>100)throw new DomainException('Your playbook has 100 saved plays. Delete one before saving another.');}
 elseif($type==='delete'){if(!is_string($op['playId']??null)||!preg_match('/^[a-f0-9-]{36}$/D',$op['playId']))throw new DomainException('Invalid saved play.');$doc['library']=array_values(array_filter($doc['library'],fn($p)=>$p['id']!==$op['playId']));$doc['deleted']=array_values(array_unique(array_merge($doc['deleted']??[],[$op['playId']])));}
 else throw new DomainException('Invalid playbook change.');
 $db->prepare('INSERT INTO bb147_playbook_ops(user_id,op_id,digest,created_at)VALUES(?,?,?,?)')->execute([$uid,$op['id'],$hash,bb_now()]);$changed=true;
 }
 if($changed){$json=json_encode($doc,JSON_THROW_ON_ERROR);$revision=$current['revision']+1;if($current['revision'])$db->prepare('UPDATE bb147_playbooks SET data_json=?,revision=?,updated_at=? WHERE user_id=?')->execute([$json,$revision,bb_now(),$uid]);else $db->prepare('INSERT INTO bb147_playbooks(user_id,data_json,revision,updated_at)VALUES(?,?,?,?)')->execute([$uid,$json,$revision,bb_now()]);}
 $out=bb147_read($uid);$db->commit();return $out;
 }catch(Throwable $e){bb47_rollback($db);throw $e;}
}

function bb67_dispatch(string $action,array $u,string $method): never {
 $db=bb_db();$uid=$u['id'];$now=bb_now();$b=$method==='GET'?[]:bb_body();
 if($action==='bitball-playbook'&&in_array($method,['GET','POST'],true)){bb_json(['ok'=>true]+($method==='GET'?bb147_read($uid):bb147_apply($uid,$b['ops']??[])));}
 if($action==='bitball-list'&&$method==='GET'){
 $at=isset($_GET['before'])?filter_var($_GET['before'],FILTER_VALIDATE_INT):PHP_INT_MAX;$id=(string)($_GET['beforeId']??'');if($at===false||($id!==''&&!preg_match('/^[a-f0-9]{32}$/D',$id)))throw new DomainException('Invalid match page.');
 $q=$db->prepare('SELECT id,status,created_at,data_json FROM bb67_bitball_rooms WHERE (creator_id=? OR partner_id=?) AND (created_at<? OR (created_at=? AND id<?)) ORDER BY created_at DESC,id DESC LIMIT 21');$q->execute([$uid,$uid,$at,$at,$id]);$rows=$q->fetchAll();$more=count($rows)>20;$rows=array_slice($rows,0,20);$rooms=[];foreach($rows as $r){$g=json_decode($r['data_json'],true);$rooms[]=['id'=>$r['id'],'status'=>$r['status'],'created_at'=>(int)$r['created_at'],'names'=>$g['names'],'score'=>$g['score'],'practice'=>!empty($g['practice'])];}$last=end($rooms);bb_json(['ok'=>true,'rooms'=>$rooms,'next'=>$more?['before'=>$last['created_at'],'beforeId'=>$last['id']]:null]);
 }
 if(!in_array($action,['bitball-create','bitball-practice','bitball-join','bitball-open','bitball-move','bitball-skill','bitball-plan-stop','bitball-leave'],true)||($method==='GET')!==($action==='bitball-open'))throw new DomainException('Unsupported Bit Ball request.');
 $db->beginTransaction();try{
  if(in_array($action,['bitball-create','bitball-practice'],true)){
   if(!is_string($b['requestId']??null)||!preg_match('/^[a-f0-9-]{36}$/D',$b['requestId']))throw new DomainException('Invalid invitation request.');
   bb_save_row($uid,true);$q=$db->prepare('SELECT * FROM bb67_bitball_rooms WHERE creator_id=? AND request_id=?');$q->execute([$uid,$b['requestId']]);$r=$q->fetch();
   if(!$r){bb_rate('bitball-create',$uid,60,3600);$q=$db->prepare("SELECT COUNT(*) FROM bb67_bitball_rooms WHERE creator_id=? AND status IN ('waiting','choose','skill','reveal') AND expires_at>?");$q->execute([$uid,$now]);if((int)$q->fetchColumn()>=3)throw new DomainException('Finish or cancel an existing Bit Ball invite first.');$team=bb67_team($u,$b);$g=bb67_new($team,$u['username'],$now);$g['timingVersion']=(int)($_SERVER['HTTP_X_BB_CLIENT']??0)>=153?153:95;if((int)($_SERVER['HTTP_X_BB_CLIENT']??0)>=137){$g['version']=4;$g['strategies']=[bb137_strategies($b['strategies']??null,$b['play']??null),['offense'=>null,'defense'=>null]];$g['planned']=[false,false];}elseif((int)($_SERVER['HTTP_X_BB_CLIENT']??0)>=72){$g['version']=3;$g['plans']=[bb72_plan($b['play']??null),null];$g['planned']=[false,false];}elseif((int)($_SERVER['HTTP_X_BB_CLIENT']??0)>=71)$g['version']=2;if($action==='bitball-practice')bb68_practice($g,$now,isset($b['opponent'])?(is_string($b['opponent'])?$b['opponent']:'invalid'):null);$id=bin2hex(random_bytes(16));$r=['id'=>$id,'creator_id'=>$uid,'partner_id'=>null,'expires_at'=>$action==='bitball-practice'?$g['ends']:$now+86400000];$db->prepare('INSERT INTO bb67_bitball_rooms (id,creator_id,partner_id,request_id,status,data_json,created_at,updated_at,expires_at) VALUES (?,?,NULL,?,?,?,?,?,?)')->execute([$id,$uid,$b['requestId'],$g['phase'],json_encode($g,JSON_THROW_ON_ERROR),$now,$now,$r['expires_at']]);}else{$g=json_decode($r['data_json'],true);if(!empty($g['practice'])!==($action==='bitball-practice'))throw new DomainException('Start a new invite for a different game mode.');if($action==='bitball-practice'&&($g['cpu']??null)!==($b['opponent']??null))throw new DomainException('This saved request belongs to a different computer team. Start a new practice match.');}
  }else{
   $id=$method==='GET'?($_GET['id']??''):($b['id']??'');if(!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id))throw new DomainException('Invalid Bit Ball invite.');$q=$db->prepare('SELECT * FROM bb67_bitball_rooms WHERE id=?'.($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));$q->execute([$id]);$r=$q->fetch();if(!$r)throw new DomainException('This Bit Ball match is no longer available.');$g=json_decode($r['data_json'],true);if(($g['timingVersion']??0)>=153&&$g['phase']!=='complete'&&(int)($_SERVER['HTTP_X_BB_CLIENT']??0)<153)bb_error('Refresh Bit Ball for aligned timing bars.',426,'update_required');if(($g['timingVersion']??0)>=95&&$g['phase']!=='complete'&&(int)($_SERVER['HTTP_X_BB_CLIENT']??0)<95)bb_error('Refresh Bit Ball for the corrected timing.',426,'update_required');if(($g['version']??1)>=4&&$g['phase']!=='complete'&&(int)($_SERVER['HTTP_X_BB_CLIENT']??0)<137)bb_error('Refresh Bit Ball for offense and defense strategies.',426,'update_required');if(($g['version']??1)>=3&&(int)($_SERVER['HTTP_X_BB_CLIENT']??0)<72)throw new DomainException('Refresh Bit Ball for preset plays.');if(($g['version']??1)>=2&&(int)($_SERVER['HTTP_X_BB_CLIENT']??0)<71)throw new DomainException('Refresh Bit Ball for the new running distances.');$side=$r['creator_id']===$uid?0:($r['partner_id']===$uid?1:null);
   if($action==='bitball-join'&&$side===null){if($g['phase']!=='waiting'||$r['partner_id']!==null||(int)$r['expires_at']<=$now)throw new DomainException('This invite is closed.');$owners=[$r['creator_id'],$uid];sort($owners,SORT_STRING);foreach($owners as $owner)bb_save_row($owner,true);$waitingPets=array_column($g['teams'][0],'petId');if(array_filter(bb141_locks($r['creator_id'],true),fn($l)=>in_array($l['petId'],$waitingPets,true)))throw new DomainException('A partner in this invitation is defending the Cup. Try after it returns.');$g['teams'][]=bb67_team($u,$b);if(($g['version']??1)>=4)$g['strategies'][1]=bb137_strategies($b['strategies']??null,$b['play']??null);elseif(($g['version']??1)>=3)$g['plans'][1]=bb72_plan($b['play']??null);$g['names'][]=$u['username'];$r['partner_id']=$uid;bb67_start($g,$now);$r['expires_at']=$g['ends'];}
   elseif($action!=='bitball-open'&&$action!=='bitball-join'){
    if($side===null)throw new DomainException('Only match players can submit.');if(in_array($action,['bitball-move','bitball-skill'],true)&&$g['phase']!=='complete')bb141_assert($uid,array_column($g['teams'][$side],'petId'));bb67_tick($g,$now);
    if($action==='bitball-plan-stop'){if(($g['version']??1)<3)throw new DomainException('This match has no preset play.');if(($g['version']??1)>=4){foreach(['offense','defense'] as $role)if($g['strategies'][$side][$role])$g['strategies'][$side][$role]['state']='stopped';if($g['phase']==='choose'&&!empty($g['planned'][$side])){$g['moves'][$side]=null;$g['planned'][$side]=false;}}elseif(isset($g['plans'][$side])&&in_array($g['plans'][$side]['state'],['waiting','active'],true)){$g['plans'][$side]['state']='stopped';$g['plans'][$side]['reason']='You took control';if($g['phase']==='choose'&&!empty($g['planned'][$side])){$g['moves'][$side]=null;$g['planned'][$side]=false;}}}
    elseif($action==='bitball-leave'){if($g['phase']!=='complete'){$g['phase']='complete';$g['winner']=$r['partner_id']===null&&empty($g['practice'])?null:1-$side;$g['reason']=$r['partner_id']===null&&empty($g['practice'])?'Invitation cancelled':'Player left';$g['challenges']=[];$g['moves']=[null,null];}}
    elseif($action==='bitball-move'){
     if($g['phase']==='choose'&&($b['turn']??null)===$g['turn']){$m=bb67_move($b,$side===$g['offense']);if($g['moves'][$side]!==null&&$g['moves'][$side]!==$m)throw new DomainException('Your move is already locked.');$g['moves'][$side]=$m;}
     elseif(($b['turn']??null)!==$g['turn']||!in_array($g['phase'],['skill','reveal','complete'],true))throw new DomainException('That play has ended. Refresh the match.');
    }elseif($action==='bitball-skill'){
     if($g['phase']==='skill'&&($b['turn']??null)===$g['turn']){if(!hash_equals($g['challenges'][$side]['token'],(string)($b['token']??'')))throw new DomainException('This minigame has changed.');$inputs=$b['inputs']??null;if(!is_array($inputs)||$now<$g['skillStart']+5000)throw new DomainException('Finish the minigame first.');$score=bb67_skill($g['challenges'][$side],$inputs);if($inputs&&max($inputs)>$now-$g['skillStart']+100)throw new DomainException('Invalid future input.');if($g['skills'][$side]!==null&&$g['skills'][$side]['inputs']!==$inputs)throw new DomainException('Minigame already submitted.');$g['skills'][$side]=['score'=>$score,'inputs'=>$inputs];if(in_array($g['challenges'][$side]['type'],['pass','catch'],true))bb89_skill_record($uid,$r['id'].':'.$g['turn'],$g['challenges'][$side]['type'],(int)round($score*3),$now);if($g['challenges'][$side]['type']==='run'&&function_exists('bb87_run_record'))bb87_run_record($uid,$r['id'],$g['turn'],$inputs,$now);}
     elseif(($b['turn']??null)!==$g['turn']||!in_array($g['phase'],['reveal','complete','choose'],true))throw new DomainException('That minigame has ended.');
    }
   }
  }
  bb67_tick($g,$now);bb84_bitball($r,$g);$public=bb67_public($r,$g,$uid,$now);$db->prepare('UPDATE bb67_bitball_rooms SET partner_id=?,status=?,data_json=?,updated_at=?,expires_at=? WHERE id=?')->execute([$r['partner_id'],$g['phase'],json_encode($g,JSON_THROW_ON_ERROR),$now,$r['expires_at'],$r['id']]);$db->commit();bb_json(['ok'=>true,'match'=>$public]);
 }catch(Throwable $e){bb47_rollback($db);throw $e;}
}
