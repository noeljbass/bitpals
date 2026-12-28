<?php
declare(strict_types=1);
function bb_hunt_rules(): array {static $r;return $r??=json_decode(file_get_contents(__DIR__.'/hunt-rules.json'),true,64,JSON_THROW_ON_ERROR);}
function bb_uncommon_skin(string $seed,array $exclude=[]): string {$pool=array_values(array_diff(array_keys(bb_hunt_rules()['uncommon']),$exclude));return $pool[(bb_hash($seed.':uncommon-pick')>>16)%count($pool)];}
function bb_hunt_day(int $at): string {return (new DateTimeImmutable('@'.(int)floor($at/1000)))->setTimezone(new DateTimeZone(bb_hunt_rules()['timezone']))->format('Y-m-d');}
function bb_swarm(int $at): array {$r=bb_hunt_rules();$day=bb_hunt_day($at);return ['enabled'=>!in_array(bb_hunt_weekday($at),['Mon','Wed','Fri'],true),'day'=>$day,'species'=>$r['wildPool'][bb_hash('swarm-species:v1:'.$day)%count($r['wildPool'])],'color'=>$r['swarmSkins'][bb_hash('swarm-skin:v1:'.$day)%count($r['swarmSkins'])],'chance'=>$r['swarmChance'],'pity'=>$r['swarmPity']];}
function bb_swarm_roll(array &$s,string $code,int $at): ?array {$target=bb_swarm($at);if(!$target['enabled'])return null;if(($s['swarmDay']??'')!==$target['day']){$s['swarmDay']=$target['day'];$s['swarmMisses']=0;}$s['swarmMisses']=min($target['pity'],($s['swarmMisses']??0)+1);if((bb_hash('swarm-find:v1:'.$target['day'].':'.$code)>>16)%100>=$target['chance']&&$s['swarmMisses']<$target['pity'])return null;$s['swarmMisses']=0;return $target;}

function bb_hunt_weekday(int $at): string {return (new DateTimeImmutable('@'.(int)floor($at/1000)))->setTimezone(new DateTimeZone(bb_hunt_rules()['timezone']))->format('D');}
