<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
function bb108_beta_gift(string $uid): array {
 $db=bb_db();$db->beginTransaction();try{
  $row=bb_save_row($uid,true);$key='beta-gift108:'.$uid;$q=$db->prepare('SELECT value FROM bb9_meta WHERE name=?');$q->execute([$key]);if($raw=$q->fetchColumn()){$db->commit();return json_decode($raw,true)+['repeated'=>true];}
  if(!in_array($uid,bb_config()['supporter_user_ids']??[],true))throw new DomainException('Permanent beta entitlement must be installed first.');
  $state=json_decode($row['state_json'],true,64,JSON_THROW_ON_ERROR);if(count($state['roster'])>=200)throw new DomainException('Collection is full; gift has not been consumed.');
  bb_sync_checkpoint($row);$pool=bb_hunt_rules()['rarePool'];if(count($pool)!==6)throw new DomainException('Unexpected rare family pool.');$species=$pool[random_int(0,count($pool)-1)];$pet=bb_fresh($species);bb_traits($pet,bin2hex(random_bytes(32)),false,true);$pet['color']='rainbow';$pet['energy']=100;
  $state['roster'][]=bb_profile($pet);bb_record_catch($state,$pet);$state['premiumAccess']=true;
  bb_checkpoint($state);$db->prepare('UPDATE bb9_saves SET state_json=?,revision=revision+1,updated_at=? WHERE user_id=?')->execute([bb_state_json($state),bb_now(),$uid]);$updated=bb_save_row($uid);bb_pack($updated);$gift=['petId'=>$pet['instanceId'],'species'=>$species,'color'=>'rainbow','level'=>1,'premium'=>'lifetime-beta','grantedAt'=>bb_now()];$db->prepare('INSERT INTO bb9_meta (name,value) VALUES (?,?)')->execute([$key,json_encode($gift,JSON_THROW_ON_ERROR)]);$db->commit();return $gift+['repeated'=>false];
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
if(getenv('BB_BETA108_RUN')==='1'){
 require (getenv('BB_SITE_PATH')?:dirname(__DIR__)).'/api/bootstrap.php';
 $manifest=json_decode(file_get_contents($argv[1]??''),true,64,JSON_THROW_ON_ERROR);if(count($manifest)!==6)throw new RuntimeException('Expected frozen six-account beta list.');
 foreach($manifest as $u){$q=bb_db()->prepare('SELECT username FROM bb9_users WHERE id=?');$q->execute([$u['id']]);if($q->fetchColumn()!==$u['username'])throw new RuntimeException('Beta account identity changed.');$gift=bb108_beta_gift($u['id']);echo json_encode(['username'=>$u['username']]+$gift)."\n";}
}
