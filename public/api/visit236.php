<?php
// A single revocable share per pet. Visits never write to the player's save.
function visit_key($id){return 'visit236:'.substr(hash('sha256',$id),0,32);}
function visit_read($key,$lock=true){
    $db=bb_db();
    $q=$db->prepare('SELECT value FROM bb9_meta WHERE name=?'.($lock&&$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));
    $q->execute([$key]);return json_decode($q->fetchColumn()?:'null',true);
}
function visit_profile($uid,$id,$lock=false){
    $db=bb_db();
    $q=$db->prepare('SELECT profile_json FROM bb11_pets WHERE user_id=? AND id=?'.($lock&&$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));
    $q->execute([$uid,$id]);return json_decode($q->fetchColumn()?:'null',true);
}
function visit_manage($uid,$b){
    $id=$b['petId']??'';$op=$b['op']??'';
    if(!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)||!in_array($op,['publish','stop','status'],true))bb_error('Invalid request.');
    bb_rate('habitat-share',$uid,60,60);
    $db=bb_db();$db->beginTransaction();
    if(!visit_profile($uid,$id,true)){$db->rollBack();bb_error('Sync this BitPal before sharing.',404);}
    $key=visit_key($id);$r=visit_read($key);
    if($op==='stop'||($r&&$r[0]!==$uid)){
        $db->prepare('DELETE FROM bb9_meta WHERE name=?')->execute([$key]);@unlink(gif237_path($r[0],$id));$r=null;
    }
    if(!$r&&$op==='publish'){
        bb115_code($uid);
        $r=[$uid,$id,bin2hex(random_bytes(16)),0,0,[0,0,0],0];
        $db->prepare('INSERT INTO bb9_meta(name,value) VALUES (?,?)')->execute([$key,json_encode($r)]);
    }
    $db->commit();
    bb_json(['ok'=>true,'url'=>$r?rtrim(bb_config()['origin'],'/').'/pet/?id='.substr($key,9).$r[2]:'','feeds'=>$r[3]??0,'pats'=>$r[4]??0]);
}
// Store the time each stack will be full. One snack returns every 30 seconds.
function visit_tick(&$r,$action,$now,$energy=100){
    $gain=0;
    $accepted=false;
    if($action==='pet'&&$r[6]<$now){$r[4]++;$r[6]=$now;$accepted=true;}
    foreach($r[5] as $i=>$full){
        if($action==='feed'.$i&&$full-$now<=60){
            $r[5][$i]=max($now,$full)+30;$r[3]++;$accepted=true;
            $pending=$r[7]??0;
            $gain=max(0,min(5,100-$energy-$pending));
            $r[7]=$pending+$gain;
        }
    }
    return ['accepted'=>$accepted,'energyGain'=>$gain,'feeds'=>$r[3],'pats'=>$r[4],'seconds'=>array_map(fn($t)=>max(0,$t-$now),$r[5])];
}

// Consume visitor snacks only in the owner's locked rewards transaction.
// The public handler never revises a save or interrupts an offline action queue.
function visit_energy245(string $uid,array $row):int {
    $db=bb_db();
    if(!$db->inTransaction()||$row['user_id']!==$uid)throw new LogicException('Locked owner save required');
    $q=$db->prepare("SELECT name,value FROM bb9_meta WHERE name LIKE 'visit236:%' AND value LIKE ? ORDER BY name");
    $q->execute(['["'.$uid.'",%']);
    $pending=[];
    foreach($q as $record){
        $r=json_decode($record['value'],true);
        if(($r[7]??0)>0&&$r[0]===$uid&&visit_key($r[1])===$record['name'])$pending[$record['name']]=$r;
    }
    if(!$pending)return 0;
    $s=json_decode($row['state_json'],true,64,JSON_THROW_ON_ERROR);
    $slots=array_flip(array_column($s['roster'],'instanceId'));
    $total=0;
    foreach($pending as $key=>$seen){
        $id=$seen[1];
        if(!isset($slots[$id])||!visit_profile($uid,$id,true))continue;
        $r=visit_read($key);
        if(!$r||$r[0]!==$uid||$r[1]!==$id||$r[2]!==$seen[2]||($r[7]??0)<=0)continue;
        $pet=&$s['roster'][$slots[$id]];
        $active=$s['instanceId']===$id;
        $energy=$active?$s['energy']:$pet['energy'];
        $gain=max(0,min(100-$energy,(int)$r[7]));
        $r[7]=0;
        $db->prepare('UPDATE bb9_meta SET value=? WHERE name=?')->execute([json_encode($r,JSON_THROW_ON_ERROR),$key]);
        if($gain){
            $pet['energy']=$energy+$gain;
            if($active)$s['energy']=$pet['energy'];
            // bb_pack refreshes the pet profiles in the same transaction.
            $total+=$gain;
        }
        unset($pet);
    }
    if($total){
        $db->prepare('UPDATE bb9_saves SET state_json=?,revision=revision+1,updated_at=? WHERE user_id=?')
            ->execute([bb_state_json($s),bb_now(),$uid]);
    }
    return $total;
}

// Only accept the looping, full-frame stream produced by the card renderer.
// No comments, external references, variable dimensions, or trailing data.
function gif237_valid(string $s): bool {
    $size=strlen($s);
    if($size<1000||$size>3600000||substr($s,0,13)!=="GIF89a\xd0\x02\xe0\x01\xf7\0\0"||
       substr($s,781,19)!=="!\xff\x0bNETSCAPE2.0\x03\x01\0\0\0")return false;
    $offset=800;
    $frame="!\xf9\x04\0\x0c\0\0\0,\0\0\0\0\xd0\x02\xe0\x01\0\x08";
    for($i=0;$i<30;$i++){
        if(substr($s,$offset,19)!==$frame)return false;
        $offset+=19;
        if(($s[$offset]??'')!=="\xfe")return false;
        while($offset<$size&&($n=ord($s[$offset++]))!==0)$offset+=$n;
    }
    return $offset===$size-1&&$s[$offset]===';';
}
function gif237_dir($uid){return bb41_private().'/habitat-gifs/'.hash('sha256',$uid);}
function gif237_path($uid,$id){return gif237_dir($uid).'/'.hash('sha256',$id).'.gif';}
function gif237_upload($uid,$b){
    bb_rate('habitat-gif',$uid,12,60);
    $id=$b['petId']??'';$raw=$b['gif']??'';
    if(!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)||!is_string($raw)||
       !gif237_valid(base64_decode($raw,true)?:''))bb_error('Could not read the BitPal animation.');
    $db=bb_db();$db->beginTransaction();
    $key=visit_key($id);
    $owned=visit_profile($uid,$id,true);$r=visit_read($key);
    if(!$owned||!$r||$r[0]!==$uid||$r[1]!==$id||($b['token']??null)!==substr($key,9).$r[2]){
        $db->rollBack();bb_error('Reopen your habitat to share it.',403);
    }
    $dir=gif237_dir($uid);$path=gif237_path($uid,$id);
    if(!is_dir($dir)&&!@mkdir($dir,0700,true)&&!is_dir($dir))throw new RuntimeException('Habitat storage unavailable.');
    $tmp=$path.'.'.bin2hex(random_bytes(8));
    try{
        $bytes=base64_decode($raw,true);
        if(file_put_contents($tmp,$bytes)!==strlen($bytes)||!rename($tmp,$path))throw new RuntimeException('GIF could not be saved.');
        $db->commit();
    }finally{if(is_file($tmp))@unlink($tmp);}
    bb_json(['ok'=>true]);
}
