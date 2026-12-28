<?php
declare(strict_types=1);
function bb204_ids():array{return ['xsl-pioneer','xsl-egg','xsl-aura','scroop'];}
function bb204_installed():bool{return is_file(dirname(__DIR__,2).'/private/bitpals-bastionpay/scruple.php');}
function bb204_visible(string $uid):bool{
 if(!bb204_installed())return false;
 try{
  $config=require dirname(__DIR__,2).'/private/bitpals-bastionpay/scruple.php';
  if(($config['public']??false)!==true&&!in_array($uid,$config['pilot']??[],true))return false;
  return (bool)bb_db()->query('SELECT active FROM bp_xsl_config WHERE id=1')->fetchColumn()&&is_file(dirname(__DIR__,2).'/private/bitpals-bastionpay/scruple.enabled');}catch(Throwable){return false;}
}
function bb202_items(): array {return array_merge(...array_column(bb202_packs(),'ids'));}
function bb84_wearable_ids(): array {
 static $ids;if($ids)return $ids;
 $heads=array_merge(bb204_ids(),['cup-crown','index-wizard','champion-cap','santa-hat-2026'],["ninja-headband", "samurai-helm", "straw-hat", "pulse-headset", "holo-mohawk", "frog-hat", "rubber-duck", "banana-peel", "bitcoin-beanie", "monero-cap"]);
 $faces=array_merge(['referral-shades','bug-spotter'],["shadow-mask", "neon-visor", "cyber-goggles", "googly-eyes", "laser-eyes", "matrix-shades"]);
 $ids=array_merge($heads,$faces);
 foreach($heads as $head)foreach($faces as $face)$ids[]=$head.'+'.$face;
 return $ids;
}
function bb101_hat_earners(string $uid): array {$out=['cup-crown'=>[]];$q=bb_db()->prepare('SELECT snapshot_json,reward_json FROM bb87_entries WHERE user_id=? AND claimed_at IS NOT NULL AND reward_json IS NOT NULL');$q->execute([$uid]);foreach($q->fetchAll() as $e){$reward=json_decode($e['reward_json'],true,32,JSON_THROW_ON_ERROR);$id=$reward['hat']??'';if(!isset($out[$id]))continue;$p=json_decode($e['snapshot_json'],true,64,JSON_THROW_ON_ERROR);$pets=[$p];foreach($pets as $pet)if(is_string($pet['petId']??null)&&preg_match('/^[a-f0-9]{32}$/D',$pet['petId']))$out[$id][]=$pet['petId'];}foreach($out as &$ids)$ids=array_values(array_unique($ids));return $out;}
function bb101_hat_allowed(array $p,string $pet,string $id): bool {if(!in_array($id,bb84_wearable_ids(),true))return false;if(str_contains($id,'+')){foreach(explode('+',$id) as $part)if(!bb101_hat_allowed($p,$pet,$part))return false;return true;}return in_array($id,$p['owned'],true)&&(in_array($id,bb204_ids(),true)||in_array($id,bb202_items(),true)||in_array($id,['index-wizard','referral-shades','bug-spotter','santa-hat-2026','champion-cap'],true)||in_array($pet,$p['earners'][$id]??[],true));}
// Keep the saved cap ID so existing outfits and old replays render unchanged.
function bb193_beta(string $uid): bool {
 static $members=null;
 if($members===null){
  $members=[];
  $q=bb_db()->query("SELECT name,value FROM bb9_meta WHERE name LIKE 'beta-gift108:%'");
  foreach($q as $r)if((json_decode($r['value'],true)['premium']??'')==='lifetime-beta')$members[substr($r['name'],strlen('beta-gift108:'))]=true;
 }
 return isset($members[$uid]);
}
function bb84_wearable_row(string $uid): array {$q=bb_db()->prepare('SELECT * FROM bb84_wearables WHERE user_id=?');$q->execute([$uid]);$r=$q->fetch();$p=$r?['owned'=>json_decode($r['owned_json'],true,16,JSON_THROW_ON_ERROR),'equipped'=>json_decode($r['equipped_json'],true,32,JSON_THROW_ON_ERROR),'revision'=>(int)$r['revision']]:['owned'=>[],'equipped'=>[],'revision'=>0];
 if(bb193_beta($uid)){
  if(!in_array('champion-cap',$p['owned'],true))$p['owned'][]='champion-cap';
 }else $p['owned']=array_values(array_diff($p['owned'],['champion-cap']));
 $p['owned']=array_values(array_diff($p['owned'],bb202_items(),bb204_ids()));
 if(bb204_installed()){
  $grants=bb_db()->prepare('SELECT sku FROM bp_xsl_grants WHERE buyer=?');$grants->execute([$uid]);
  if(array_intersect([...bb204_ids(),'xsl-pack'],$grants->fetchAll(PDO::FETCH_COLUMN)))$p['owned']=array_merge($p['owned'],bb204_ids());
 }
 foreach(bb202_owned($uid) as $sku)$p['owned']=array_merge($p['owned'],bb202_packs()[$sku]['ids']);
 $p['earners']=bb101_hat_earners($uid);$p['equipped']=array_filter($p['equipped'],fn($hat,$pet)=>bb101_hat_allowed($p,$pet,$hat),ARRAY_FILTER_USE_BOTH);return $p;}

function bb84_wearable_store(string $uid,array $p): void {$q=bb_db()->prepare('SELECT 1 FROM bb84_wearables WHERE user_id=?');$q->execute([$uid]);$v=[json_encode(array_values(array_diff($p['owned'],bb202_items(),bb204_ids())),JSON_THROW_ON_ERROR),json_encode((object)$p['equipped'],JSON_THROW_ON_ERROR),$p['revision'],bb_now(),$uid];if($q->fetchColumn())bb_db()->prepare('UPDATE bb84_wearables SET owned_json=?,equipped_json=?,revision=?,updated_at=? WHERE user_id=?')->execute($v);else bb_db()->prepare('INSERT INTO bb84_wearables (owned_json,equipped_json,revision,updated_at,user_id) VALUES (?,?,?,?,?)')->execute($v);}
function bb191_core_ids(): array {return array_column(array_filter(bb_rules()['monsters'],fn($m)=>empty($m['huntOnly'])&&empty($m['cryptoOnly'])&&empty($m['communityOnly'])),'id');}
function bb84_index_complete(array $s): bool {foreach(bb_rules()['monsters'] as $m)if(empty($m['cryptoOnly'])&&empty($m['communityOnly'])&&empty($m['huntOnly'])&&array_diff([0,1,2],$s['fieldGuide'][$m['id']]['forms']??[]))return false;return true;}
function bb84_wearable_pack(string $uid,array $s): array {if(!bb_db()->inTransaction())throw new RuntimeException('Wearables require a transaction.');$q=bb_db()->prepare('SELECT id FROM bb9_users WHERE id=?'.(bb_db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));$q->execute([$uid]);if(!$q->fetchColumn())throw new DomainException('Account not found.');$p=bb84_wearable_row($uid);$before=$p;if(in_array('santa-hat-2026',$s['seasonalWearables']??[],true)&&!in_array('santa-hat-2026',$p['owned'],true))$p['owned'][]='santa-hat-2026';if(!in_array('referral-shades',$p['owned'],true)&&bb115_count($uid)>=10)$p['owned'][]='referral-shades';$pets=array_column($s['roster'],'instanceId');$p['equipped']=array_filter($p['equipped'],fn($id,$pet)=>in_array($pet,$pets,true)&&bb101_hat_allowed($p,$pet,$id),ARRAY_FILTER_USE_BOTH);if(!in_array('index-wizard',$p['owned'],true)&&bb84_index_complete($s))$p['owned'][]='index-wizard';if($p!==$before){$p['revision']++;bb84_wearable_store($uid,$p);}return $p+['ownerId'=>$uid,'pets'=>$pets,'indexCount'=>array_sum(array_map(fn($g)=>count(array_intersect([0,1,2],$g['forms']??[])),array_intersect_key($s['fieldGuide']??[],array_flip(bb191_core_ids())))),'indexTotal'=>count(bb191_core_ids())*3];}
// Future scheduled championship settlement calls this only after proving the winner.
function bb84_award_hat(string $uid,string $id): void {if($id==='champion-cap')return;if(!bb_db()->inTransaction())throw new RuntimeException('Championship award requires its event transaction.');$q=bb_db()->prepare('SELECT id FROM bb9_users WHERE id=?'.(bb_db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));$q->execute([$uid]);if(!$q->fetchColumn())throw new DomainException('Account not found.');$p=bb84_wearable_row($uid);if(!in_array($id,$p['owned'],true)){$p['owned'][]=$id;$p['revision']++;bb84_wearable_store($uid,$p);}}

function bb84_cup_crown(string $uid): void {bb84_award_hat($uid,'cup-crown');}
function bb84_wearable_dispatch(string $action,string $method,string $uid): void {if(!in_array($action,['wearables','wearable-equip'],true))return;if(($action==='wearables'&&$method!=='GET')||($action==='wearable-equip'&&$method!=='POST'))bb_error('Unsupported method.',405);$b=$action==='wearable-equip'?bb_body():[];if($b&&(array_diff(array_keys($b),['changes','revision'])||!is_array($b['changes']??null)||count($b['changes'])>500||!is_int($b['revision']??null)))throw new DomainException('Invalid wearable selection.');$db=bb_db();$db->beginTransaction();try{$row=bb_save_row($uid,true);$s=json_decode($row['state_json'],true,64,JSON_THROW_ON_ERROR);$p=bb84_wearable_pack($uid,$s);if($action==='wearable-equip'){if(($b['revision']??null)!==$p['revision']){$db->rollBack();bb_error('Your wearables changed. Latest choices loaded.',409,'wearable_conflict');}$next=$p['equipped'];foreach($b['changes'] as $pet=>$id){bb141_assert($uid,[$pet]);if(!is_string($pet)||!in_array($pet,$p['pets'],true)||!is_string($id)||($id!==''&&!bb101_hat_allowed($p,$pet,$id)))throw new DomainException('Earn this accessory before equipping it on this monster.');if($id==='')unset($next[$pet]);else $next[$pet]=$id;}if($next!==$p['equipped']){$p['equipped']=$next;$p['revision']++;bb84_wearable_store($uid,$p);}}$db->commit();$p['equipped']=(object)$p['equipped'];bb_json(['ok'=>true,'wearables'=>$p]);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}}
