<?php
declare(strict_types=1);
function bb149_info(array $u): array {$uid=$u['id'];$root=json_decode(bb_save_row($uid)['state_json'],true);$public=bb148_data()['pets'];$champions=[];foreach($root['roster']??[] as $pet){$id=$pet['instanceId'];if(isset($public[$id]))$champions[$id]=['cupWins'=>$public[$id]['cupWins'],'bitballWins'=>$public[$id]['bitballWins'],'profileUrl'=>rtrim(bb_config()['origin'],'/').'/leaderboards/?pet='.$id];}return ['ownerId'=>$uid,'url'=>rtrim(bb_config()['origin'],'/').'/account/?mode=signup&ref='.bb115_code($uid),'champions'=>$champions];}
