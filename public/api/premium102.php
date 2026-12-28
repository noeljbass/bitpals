<?php
declare(strict_types=1);
function bb_bp_premium(string $uid):bool {
    if(!preg_match('/^[0-9a-f]{32}$/D',$uid))return false;
    $q=bb_db()->prepare('SELECT value FROM bb9_meta WHERE name=?');
    $q->execute(['bp-premium:'.$uid]);
    $value=$q->fetchColumn();
    return is_string($value)&&preg_match('/^paid:bp-premium-[0-9a-f]{24}$/D',$value)===1;
}
function bb102_premium(string $uid): bool {$test=bb103_test($uid);return $test!==null?$test['premium']:($uid!==''&&(in_array($uid,bb_config()['supporter_user_ids']??[],true)||bb264_has($uid,'premium_once')||bb106_paid($uid)||bb_bp_premium($uid)));}
function bb102_access(string $uid): array {return ['noticeReset'=>bb114_notice_reset($uid),'ownerId'=>$uid,'premium'=>bb102_premium($uid),'checkoutAvailable'=>bb106_public($uid)['available'],'test'=>['canToggle'=>bb103_can_test($uid),'override'=>bb103_test($uid)]];}
function bb102_locked_skin(string $color): bool {return isset(bb_hunt_rules()['uncommon'][$color]);}
function bb102_plain_skin(string $seed): string {return ['mint','peach','lavender','blue'][(bb_hash($seed.':color')>>16)%4];}
function bb102_receive(string $uid,array $pets): void {if(bb102_premium($uid))return;foreach($pets as $p)if(in_array($p['species'],bb_hunt_rules()['rarePool'],true)||!empty(bb_monster($p['species'])['premiumOnly'])||bb102_locked_skin($p['color']))throw new DomainException('Premium is required to receive this monster or skin. Open Premium in Settings to upgrade.');}

function bb103_can_test(string $uid): bool {
 return $uid!==''&&in_array($uid,bb_config()['premium_test_user_ids']??[],true);
}
function bb103_test(string $uid): ?array {if(!bb103_can_test($uid))return null;$q=bb_db()->prepare('SELECT value FROM bb9_meta WHERE name=?');$q->execute(['premium-test103:'.$uid]);$raw=$q->fetchColumn();$v=$raw?json_decode($raw,true):null;return is_array($v)&&is_bool($v['premium']??null)&&($v['expiresAt']??0)>bb_now()?$v:null;}
function bb103_set_test(string $uid,?bool $premium,int $revision,string $stream,int $seq): array {if(!bb103_can_test($uid))throw new DomainException('Premium testing is restricted to the owner account.');$db=bb_db();$db->beginTransaction();try{$row=bb_save_row($uid,true);if((int)$row['revision']!==$revision||$row['stream_nonce']!==$stream||(int)$row['next_seq']!==$seq)throw new DomainException('Your save changed. Sync before switching test mode.');$key='premium-test103:'.$uid;if($premium===null)$db->prepare('DELETE FROM bb9_meta WHERE name=?')->execute([$key]);else{$sql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'?'INSERT INTO bb9_meta (name,value) VALUES (?,?) ON CONFLICT(name) DO UPDATE SET value=excluded.value':'INSERT INTO bb9_meta (name,value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)';$db->prepare($sql)->execute([$key,json_encode(['premium'=>$premium,'expiresAt'=>bb_now()+14*86400000],JSON_THROW_ON_ERROR)]);}$s=json_decode($row['state_json'],true,64,JSON_THROW_ON_ERROR);bb_upgrade($s);$s['premiumAccess']=bb102_premium($uid);bb_settle($s,bb_now());$db->prepare('UPDATE bb9_saves SET state_json=?,revision=revision+1,updated_at=? WHERE user_id=?')->execute([bb_state_json($s),bb_now(),$uid]);$pack=bb_pack(bb_save_row($uid));$db->commit();return ['ok'=>true,'save'=>$pack,'features'=>['autoBattle'=>bb102_premium($uid)]];}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}}
function bb103_dispatch(string $action,string $method,string $uid): void {if($action!=='premium-test')return;if($method!=='POST')bb_error('Unsupported method.',405);$b=bb_body();if(array_diff(array_keys($b),['premium','revision','stream','nextSeq'])||!array_key_exists('premium',$b)||($b['premium']!==null&&!is_bool($b['premium']))||!is_int($b['revision']??null)||!is_string($b['stream']??null)||!preg_match('/^[a-f0-9]{32}$/D',$b['stream'])||!is_int($b['nextSeq']??null))throw new DomainException('Invalid premium test request.');bb_json(bb103_set_test($uid,$b['premium'],$b['revision'],$b['stream'],$b['nextSeq']));}

function bb109_capacity(array $s,?string $uid=null): int {if($uid!==null){if(PHP_SAPI!=='cli'&&(int)($_SERVER['HTTP_X_BB_CLIENT']??0)<109)return 200;return bb102_premium($uid)?500:200;}return ($s['rulesVersion']??0)>=44&&($s['premiumAccess']??false)===true?500:200;}
function bb109_online_capacity(array &$s,string $uid): int {$limit=bb109_capacity($s,$uid);if($limit===500){$s['rulesVersion']=max(44,$s['rulesVersion']??0);$s['premiumAccess']=true;}return $limit;}

function bb114_notice_reset(string $uid): string {if($uid==='')return ''; $q=bb_db()->prepare('SELECT value FROM bb9_meta WHERE name=?');$q->execute(['premium-notice-reset114:'.$uid]);return (string)($q->fetchColumn()?:'');}
