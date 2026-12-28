<?php
declare(strict_types=1);
function bb_hourly(int $now): array {
 static $config,$zone,$cache=[];
 $hour=3600000;
 $bucket=(int)floor($now/$hour);
 if(isset($cache[$bucket]))return $cache[$bucket];
 $config??=json_decode(file_get_contents(__DIR__.'/hourly89.json'),true,16,JSON_THROW_ON_ERROR);
 $zone??=new DateTimeZone('America/New_York');
 $cycle=$config['cycleHours']*$hour;
 $base=$config['anchor']+(int)floor(($now-$config['anchor'])/$cycle)*$cycle;
 $active=null;$next=[];
 for($i=0;$i<64;$i++){
  foreach($config['events'] as $e){
   $start=$base+$i*$cycle+$e['offset']*$hour;
   if($start+$hour<=$now)continue;
   $day=(int)(new DateTimeImmutable('@'.intdiv($start,1000)))->setTimezone($zone)->format('j');
   if($day<8||$day>14)continue;
   $event=$e+['startsAt'=>$start,'endsAt'=>$start+$hour,'key'=>'hour-'.$start];
   if($start<=$now)$active=$event;
   else $next[]=$event;
   if(count($next)===5)break 2;
  }
 }
 return $cache[$bucket]=['active'=>$active,'next'=>$next];
}
function bb_hour_swarm(int $at): array {$h=bb_hourly($at);$e=$h['active'];$r=bb_hunt_rules();$key=$e&&$e['kind']==='swarm'?$e['key']:'inactive';return ['enabled'=>$key!=='inactive','day'=>$key,'species'=>$r['wildPool'][bb_hash('swarm-species:v1:'.$key)%count($r['wildPool'])],'color'=>$r['swarmSkins'][bb_hash('swarm-skin:v1:'.$key)%count($r['swarmSkins'])],'chance'=>$r['swarmChance'],'pity'=>$r['swarmPity']];}
function bb_hour_swarm_roll(array &$s,string $code,int $at): ?array {$t=bb_hour_swarm($at);if(!$t['enabled'])return null;if(($s['swarmDay']??'')!==$t['day']){$s['swarmDay']=$t['day'];$s['swarmMisses']=0;}$s['swarmMisses']=0;if((bb_hash('swarm-find:v1:'.$t['day'].':'.$code)>>16)%100>=$t['chance'])return null;$s['swarmMisses']=0;return $t;}

function bb89_fusion_odds(int $count,bool $glam=false): array {$i=max(0,min(4,$count-2));$special=['legendary'=>(2000+1500*$i)*($glam?2:1),'ultra-rare'=>(5000+2000*$i)*($glam?2:1),'rare'=>(10000+2000*$i)*($glam?1.25:1)];return $special+['uncommon'=>(100000-array_sum($special))*.16];}
function bb89_fusion_color(string $seed,array $parents,bool $glam=false,bool $premium=false,bool $original=true): string {$odds=bb89_fusion_odds(count($parents),$glam);$roll=((bb_hash($seed.':skin')>>8)%10000)*10;if($roll<$odds['legendary'])return 'rainbow';if($roll<array_sum(array_slice($odds,0,2)))return 'prism';if($roll<$odds['legendary']+$odds['ultra-rare']+$odds['rare'])return 'gold';if((bb_hash($seed.':uncommon')>>16)%100<16&&$premium)return bb_uncommon_skin($seed,array_column($parents,'color'));$common=$original?['original','mint','peach','lavender','blue']:['mint','peach','lavender','blue'];$pool=array_values(array_diff($common,array_column($parents,'color')));if(!$pool)$pool=$common;return $pool[(bb_hash($seed.':ordinary')>>8)%count($pool)];}

function bb99_skin(string $seed,bool $glam=false,?string $featured=null,bool $premium=false,bool $original=true): string {$r=bb_hash($seed.':rarity99')%100000;$cuts=$glam?[50,300,1500,7000]:[20,200,1000,5000];$color=$r<$cuts[0]?'rainbow':($r<$cuts[1]?'prism':($r<$cuts[2]?'gold':($r<$cuts[3]?bb_uncommon_skin($seed):($original?['original','mint','peach','lavender','blue'][intdiv($r-$cuts[3],$glam?18600:19000)]:['mint','peach','lavender','blue'][(bb_hash($seed.':color')>>16)%4]))));if($featured!==null&&isset(bb_hunt_rules()['uncommon'][$color])&&isset(bb_hunt_rules()['uncommon'][$featured])&&bb_hash($seed.':featured99')%100<10)$color=$featured;return !$premium&&bb102_locked_skin($color)?bb102_plain_skin($seed):$color;}
