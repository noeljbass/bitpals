<?php
// This is a shared community invitation, not a proof of a Nostr identity.
function bb240_claim(string $uid,array $body):array{
    $gift=$body['gift']??null;
    if(!is_string($gift)||!hash_equals((string)(bb_config()['nostlet_gift_sha256']??''),hash('sha256',$gift)))throw new DomainException('Open the original Nostlet invitation or scan its QR code.');
    if(($body['owner']??null)!==$uid)throw new DomainException('Account changed. Refresh before claiming.');
    $db=bb_db();$db->beginTransaction();
    try{
        $row=bb_save_row($uid,true);
        $key='nostlet240:'.$uid;
        $q=$db->prepare('SELECT value FROM bb9_meta WHERE name=?');
        $q->execute([$key]);
        if($q->fetchColumn()!==false){$db->commit();return ['ok'=>true,'already'=>true];}
        $s=json_decode($row['state_json'],true,64,JSON_THROW_ON_ERROR);
        if(($s['rulesVersion']??0)<51||!empty($s['pendingBattle']))throw new DomainException('Finish any battle and sync your playground, then return to claim Nostlet.');
        if(count($s['roster'])>=bb109_online_capacity($s,$uid))throw new DomainException('Your playground is full. Make room for one pet, then try again.');
        $pet=bb_fresh('nostlet');
        $pet['hat']='none';
        $m=bb_monster('nostlet');
        foreach(['attack'=>'atk','defense'=>'def','hp'=>'hp','strategy'=>'tactic'] as $field=>$prop)$pet[$field]=$m[$prop];
        $s['roster'][]=bb_profile($pet);
        $s['favoritePets'][]=$pet['instanceId'];
        bb_record_catch($s,$pet);
        bb_checkpoint($s);
        $db->prepare('INSERT INTO bb9_meta(name,value) VALUES (?,?)')->execute([$key,$pet['instanceId']]);
        $db->prepare('UPDATE bb9_saves SET state_json=?,revision=revision+1,updated_at=? WHERE user_id=?')->execute([bb_state_json($s),bb_now(),$uid]);
        bb_ownership($uid,$s,(int)$row['revision']+1);
        bb_sync_checkpoint(bb_save_row($uid,true));
        $db->commit();return ['ok'=>true,'already'=>false];
    }catch(Throwable $e){bb47_rollback($db);throw $e;}
}
