<?php
declare(strict_types=1);

// Internal storage only. No client/save format changes and no expiring retry proofs.
function bb175_available(): bool {
    if(isset($GLOBALS['bb175_schema_ready']))return $GLOBALS['bb175_schema_ready'];
    $db=bb_db();
    if($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql')
        return $GLOBALS['bb175_schema_ready']=(bool)$db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='bb175_history_chunks'")->fetchColumn();
    return $GLOBALS['bb175_schema_ready']=(bool)$db->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='bb175_history_chunks'")->fetchColumn();
}
function bb175_install(): array {
    $sql="CREATE TABLE IF NOT EXISTS bb175_history_chunks (user_id CHAR(32) NOT NULL,chunk_hash CHAR(64) NOT NULL,data_blob MEDIUMBLOB NOT NULL,raw_length INT NOT NULL,PRIMARY KEY(user_id,chunk_hash),FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE)";
    if(bb_db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql')$sql.=' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC';
    bb_db()->exec($sql);
    $GLOBALS['bb175_schema_ready']=true;
    return ['ok'=>true,'storage'=>'account-scoped content chunks','wireFormatChanged'=>false];
}
function bb175_chunks(string $plain): array {
    // Content-defined boundaries resynchronize after small insertions/removals.
    static $gear=null;
    if($gear===null){$gear=[];for($i=0;$i<256;$i++)$gear[$i]=unpack('N',substr(hash('sha256',chr($i),true),0,4))[1];}
    $length=strlen($plain);if($length>8000000)throw new RuntimeException('History payload too large');
    $out=[];$start=0;$rolling=0;
    for($i=0;$i<$length;$i++){
        $rolling=(($rolling<<1)+$gear[ord($plain[$i])])&0xffffffff;$size=$i-$start+1;
        if($size>=8192||($size>=1024&&($rolling&2047)===0)){$out[]=substr($plain,$start,$size);$start=$i+1;$rolling=0;}
    }
    if($start<$length)$out[]=substr($plain,$start);
    return $out;
}
function bb175_store(string $uid,string $plain): array {
    if(!preg_match('/^[a-f0-9]{32}$/D',$uid))throw new RuntimeException('Invalid history owner');
    $ids=[];$unique=[];
    foreach(bb175_chunks($plain) as $bytes){$hash=hash('sha256',$bytes);$ids[]=$hash;$unique[$hash]=$bytes;}
    if($unique){
        $sql=(bb_db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?'INSERT IGNORE':'INSERT OR IGNORE').' INTO bb175_history_chunks(user_id,chunk_hash,data_blob,raw_length) VALUES ';
        $args=[];$values=[];foreach($unique as $hash=>$bytes){$encoded=gzencode($bytes,6);if($encoded===false)throw new RuntimeException('History compression failed');$values[]='(?,?,?,?)';array_push($args,$uid,$hash,$encoded,strlen($bytes));}
        bb_db()->prepare($sql.implode(',',$values))->execute($args);
    }
    return ['owner'=>$uid,'sha256'=>hash('sha256',$plain),'bytes'=>strlen($plain),'chunks'=>$ids];
}
function bb175_load(array $ref,string $uid=''): string {
    $owner=$ref['owner']??'';$ids=$ref['chunks']??null;$bytes=$ref['bytes']??null;$hash=$ref['sha256']??'';
    if(!is_string($owner)||!preg_match('/^[a-f0-9]{32}$/D',$owner)||($uid!==''&&!hash_equals($uid,$owner))||!is_array($ids)||count($ids)>8192||array_keys($ids)!==($ids?range(0,count($ids)-1):[])||!is_int($bytes)||$bytes<0||$bytes>8000000||!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/D',$hash))throw new RuntimeException('Invalid history reference');
    foreach($ids as $id)if(!is_string($id)||!preg_match('/^[a-f0-9]{64}$/D',$id))throw new RuntimeException('Invalid history chunk');
    $chunks=[];
    if($ids){$unique=array_values(array_unique($ids));$q=bb_db()->prepare('SELECT chunk_hash,data_blob,raw_length FROM bb175_history_chunks WHERE user_id=? AND chunk_hash IN ('.implode(',',array_fill(0,count($unique),'?')).')');$q->execute(array_merge([$owner],$unique));foreach($q->fetchAll() as $row){$plain=gzdecode($row['data_blob'],8193);if(!is_string($plain)||strlen($plain)!==(int)$row['raw_length']||!hash_equals($row['chunk_hash'],hash('sha256',$plain)))throw new RuntimeException('History chunk could not be verified');$chunks[$row['chunk_hash']]=$plain;}}
    $plain='';foreach($ids as $id){if(!isset($chunks[$id]))throw new RuntimeException('History chunk unavailable');$plain.=$chunks[$id];if(strlen($plain)>$bytes)throw new RuntimeException('History length mismatch');}
    if(strlen($plain)!==$bytes||!hash_equals($hash,hash('sha256',$plain)))throw new RuntimeException('History payload could not be verified');
    return $plain;
}
function bb175_checkpoint_encode(string $uid,string $plain): string {
    return "BBH175\n".json_encode(bb175_store($uid,$plain),JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
}
function bb175_checkpoint_decode(string $uid,string $blob): string {
    if(str_starts_with($blob,"BBH175\n"))return bb175_load(json_decode(substr($blob,7),true,64,JSON_THROW_ON_ERROR),$uid);
    $plain=gzdecode($blob,8000000);if(!is_string($plain))throw new RuntimeException('Original checkpoint unavailable');return $plain;
}
function bb175_receipt_reference(array $response): string {
    $uid=bb_unsign($response['save']['ticket']??'','sync-ticket')['uid']??'';
    $plain=json_encode($response,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    return json_encode(['bbReceiptEncoding'=>'chunks-v175','revision'=>$response['save']['revision']??null,'ref'=>bb175_store($uid,$plain)],JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
}
function bb175_receipt_plain(array $envelope): string {
    $plain=bb175_load($envelope['ref']??[]);$response=json_decode($plain,true,64,JSON_THROW_ON_ERROR);
    $uid=bb_unsign($response['save']['ticket']??'','sync-ticket')['uid']??'';
    if(!hash_equals($envelope['ref']['owner']??'',$uid)||($envelope['revision']??null)!==($response['save']['revision']??null))throw new RuntimeException('History receipt owner or revision mismatch');
    return $plain;
}
// Caller holds this owner's save-row lock. Converted rows remain retryable forever.
function bb175_compact(string $uid,int $batch,bool $apply): array {
    $batch=max(1,min(200,$batch));$db=bb_db();
    if($apply&&!$db->inTransaction())throw new RuntimeException('History compaction requires a transaction');
    $out=['receipts'=>0,'checkpoints'=>0,'bytesBefore'=>0,'bytesAfter'=>0,'candidateBytes'=>0];
    $q=$db->prepare('SELECT request_id,response_json FROM bb9_sync_receipts WHERE user_id=? AND response_json NOT LIKE ? ORDER BY created_at,request_id LIMIT '.$batch);
    $q->execute([$uid,'{"bbReceiptEncoding":"chunks-v175"%']);
    foreach($q->fetchAll() as $row){$out['receipts']++;$out['candidateBytes']+=strlen($row['response_json']);if(!$apply)continue;
        $response=bb47_receipt_decode($row['response_json']);$encoded=bb175_receipt_reference($response);
        if($response!==bb47_receipt_decode($encoded))throw new RuntimeException('Receipt compaction verification failed');
        $db->prepare('UPDATE bb9_sync_receipts SET response_json=? WHERE user_id=? AND request_id=?')->execute([$encoded,$uid,$row['request_id']]);
        $out['bytesBefore']+=strlen($row['response_json']);$out['bytesAfter']+=strlen($encoded);
    }
    $q=$db->prepare('SELECT revision,state_blob FROM bb24_checkpoints WHERE user_id=? AND SUBSTR(state_blob,1,7)<>? ORDER BY revision LIMIT '.$batch);
    $q->execute([$uid,"BBH175\n"]);
    foreach($q->fetchAll() as $row){$out['checkpoints']++;$out['candidateBytes']+=strlen($row['state_blob']);if(!$apply)continue;
        $plain=bb175_checkpoint_decode($uid,$row['state_blob']);$encoded=bb175_checkpoint_encode($uid,$plain);
        if(!hash_equals(hash('sha256',$plain),hash('sha256',bb175_checkpoint_decode($uid,$encoded))))throw new RuntimeException('Checkpoint compaction verification failed');
        $db->prepare('UPDATE bb24_checkpoints SET state_blob=? WHERE user_id=? AND revision=?')->execute([$encoded,$uid,$row['revision']]);
        $out['bytesBefore']+=strlen($row['state_blob']);$out['bytesAfter']+=strlen($encoded);
    }
    return $out;
}
