<?php
declare(strict_types=1);
// Listing records point to the actual owned profile. No second pet inventory.
function bb248_lock():string {
    return bb_db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':'';
}
function bb248_locks(string $uid,bool $current):array {
    $db=bb_db();
    $join=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?"CONCAT('m248:',p.id)":"'m248:'||p.id";
    $q=$db->prepare("SELECT m.value,p.id FROM bb11_pets p JOIN bb9_meta m ON m.name=$join WHERE p.user_id=?".($current&&$db->inTransaction()?bb248_lock():''));
    $q->execute([$uid]);$out=[];
    foreach($q as $row){
        $v=json_decode($row['value'],true);
        if($v[0]===$uid)$out[]=['petId'=>$row['id'],'eventKey'=>'market','lockedAt'=>$v[3],'releasesAt'=>8640000000000000,'attemptId'=>''];
    }
    return $out;
}
function bb248_card(array $p,array $v,string $uid):array {
    $m=bb_monster($p['species']);
    $view=['id'=>$p['instanceId'],'species'=>$p['species'],'form'=>$m['names'][$p['evolutionSeen']],'stage'=>$p['evolutionSeen'],'color'=>$p['color'],
        'level'=>bb_pet_level($p),'hp'=>$p['hp'],'attack'=>$p['attack'],'defense'=>$p['defense'],'discipline'=>$p['discipline'],
        'element'=>bb_signature($p)['element']??'','price'=>(string)$v[1],'mine'=>$uid===$v[0],'at'=>$v[3]];
    $view['quote']=hash('sha256',$v[2].json_encode($view,JSON_THROW_ON_ERROR));
    return $view;
}
function bb248_browse(string $uid):array {
    $db=bb_db();
    $rows=$db->query("SELECT m.value,p.profile_json,p.user_id FROM bb9_meta m JOIN bb11_pets p ON p.id=substr(m.name,6) WHERE m.name LIKE 'm248:%'");
    $cards=[];
    foreach($rows as $row){
        $v=json_decode($row['value'],true);
        if($v[0]!==$row['user_id'])continue;
        $cards[]=bb248_card(json_decode($row['profile_json'],true),$v,$uid);
    }
    usort($cards,fn($a,$b)=>$b['at']<=>$a['at']);
    return ['ownerId'=>$uid,'cards'=>$cards,'foodCards'=>bb256_food_cards($uid),'wallet'=>bb247_summary($uid),'cupLocks'=>bb141_locks($uid)];
}
function bb248_price($s):int {
    if(!is_string($s)||!preg_match('/^[1-9][0-9]{0,18}$/D',$s)||(string)(int)$s!==$s)throw new DomainException('Enter a positive whole number of Bytes.');
    return (int)$s;
}
function bb248_read(string $key,bool $lock):?array {
    $q=bb_db()->prepare('SELECT value FROM bb9_meta WHERE name=?'.($lock?bb248_lock():''));
    $q->execute([$key]);return json_decode($q->fetchColumn()?:'null',true);
}
function bb248_change(string $uid,array $b):array {
    $db=bb_db();$id=$b['id']??null;$op=$b['op']??null;
    if(!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)||!in_array($op,['list','price','withdraw','buy'],true))throw new DomainException('Invalid listing.');
    $key='m248:'.$id;
    $seller=$op==='buy'?(bb248_read($key,false)[0]??null):$uid;
    if(!$seller||($op==='buy'&&$seller===$uid))throw new DomainException('That listing is unavailable.');
    $ids=array_unique([$seller,$uid]);sort($ids,SORT_STRING);
    $db->beginTransaction();
    try{
        foreach($ids as $owner){
            $rows[$owner]=bb_save_row($owner,true);
            if(bb41_deleted($owner))throw new DomainException('Account unavailable.');
        }
        $v=bb248_read($key,true);
        if(($b['revision']??null)!==(int)$rows[$uid]['revision'])throw new DomainException('Progress changed. Sync and reopen the market.');
        $s=bb_trade_state($rows[$seller]);
        $pet=array_column($s['roster'],null,'instanceId')[$id]??null;
        if(!$pet)throw new DomainException('That partner is no longer available.');
        if($op==='list'){
            if($v)throw new DomainException('This partner is already listed.');
            if($s['instanceId']===$id)throw new DomainException('Equip a different partner first.');
            bb141_assert($uid,[$id]);
            bb_offer($s,['pets'=>[$id]]);
            $q=$db->prepare('SELECT user_id FROM bb11_pets WHERE id=?'.bb248_lock());
            $q->execute([$id]);if($q->fetchColumn()!==$uid)throw new DomainException('Sync this partner first.');
        }else{
            if(!$v||$v[0]!==$seller||bb248_card($pet,$v,$uid)['quote']!==($b['quote']??null))throw new DomainException('Listing changed or sold. Refresh before trying again.');
            $db->prepare('DELETE FROM bb9_meta WHERE name=?')->execute([$key]);
        }
        if(in_array($op,['list','price'],true)){
            $price=bb248_price($b['price']??null);
            $db->prepare('INSERT INTO bb9_meta(name,value) VALUES(?,?)')->execute([$key,json_encode([$uid,$price,bin2hex(random_bytes(16)),bb_now()])]);
        }elseif($op==='buy'){
            if($s['instanceId']===$id)throw new DomainException('This partner is currently equipped.');
            $buyer=bb_trade_state($rows[$uid]);
            if(in_array($id,array_column($buyer['roster'],'instanceId'),true))throw new DomainException('Already owned.');
            $give=bb_offer($s,['pets'=>[$id]]);
            bb102_receive($uid,[$pet]);
            $empty=bb_trade_empty();
            $next=[$seller=>bb_trade_apply($s,$give,$empty,$seller),$uid=>bb_trade_apply($buyer,$empty,$give,$uid)];
            $price=$v[1];$label=bb_monster($pet['species'])['names'][$pet['evolutionSeen']];
            foreach($ids as $owner){
                $buy=$owner===$uid;
                bb247_post($owner,$buy?'purchase':'sale',$buy?-$price:$price-intdiv($price,20),1,[$label]);
            }
            bb264_market($price,intdiv($price,20),$pet);
            // Keep sale evidence as long as the corresponding sync checkpoints,
            // independently of the player's 24 most recent wallet entries.
            $prefix='sold248:'.$seller.':';
            $db->prepare('INSERT INTO bb9_meta(name,value) VALUES(?,?)')->execute([$prefix.((int)$rows[$seller]['revision']+1),$id]);
            $min=$db->prepare('SELECT MIN(revision) FROM bb24_checkpoints WHERE user_id=?');
            $min->execute([$seller]);$floor=(int)$min->fetchColumn();
            if($floor>0){
                $old=$db->prepare('SELECT name FROM bb9_meta WHERE name LIKE ?');
                $old->execute([$prefix.'%']);
                foreach($old->fetchAll(PDO::FETCH_COLUMN) as $name)if((int)substr($name,strlen($prefix))<=$floor)
                    $db->prepare('DELETE FROM bb9_meta WHERE name=?')->execute([$name]);
            }
            $q=$db->prepare('UPDATE bb11_pets SET user_id=? WHERE id=? AND user_id=?');
            $q->execute([$uid,$id,$seller]);
            if($q->rowCount()!==1)throw new DomainException('Ownership changed.');
            $db->prepare('DELETE FROM bb9_meta WHERE name=?')->execute(['visit236:'.substr(hash('sha256',$id),0,32)]);
            foreach($next as $owner=>$state){
                $revision=(int)$rows[$owner]['revision']+1;
                $db->prepare('UPDATE bb9_saves SET state_json=?,revision=?,updated_at=? WHERE user_id=?')->execute([bb_state_json($state),$revision,bb_now(),$owner]);
                bb_ownership($owner,$state,$revision);
            }
        }
        $pack=bb_pack(bb_save_row($uid,true));
        $db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    if($op==='buy'&&is_dir(bb41_private().'/habitat-gifs')){
        require_once __DIR__.'/visit236.php';@unlink(gif237_path($seller,$id));
    }
    return ['save'=>$pack];
}
function bb248_dispatch(string $uid,string $method):void {
    if($method==='GET'){bb_rate('market-view',$uid,90,60);bb_json(['ok'=>true]+bb248_browse($uid));}
    $b=bb_body(2048);
    if(($b['owner']??null)!==$uid)bb_error('Account changed. Reopen the playground.',403);
    bb_rate('market-write',$uid,45,60);
    bb_json(['ok'=>true]+(isset($b['food'])?bb256_food_change($uid,$b):bb248_change($uid,$b)));
}
// A seller can still train other pets offline. Only remove unchanged sold copies
// with a matching server receipt in this exact revision interval.
function bb248_sold(array $missing,array $credits):void {
    $ctx=$credits['market']??null;
    if($ctx){
        [$uid,$after,$through]=$ctx;
        $prefix='sold248:'.$uid.':';
        $q=bb_db()->prepare('SELECT name,value FROM bb9_meta WHERE name LIKE ?');
        $q->execute([$prefix.'%']);
        foreach($q as $row){
            $rev=(int)substr($row['name'],strlen($prefix));
            if($rev>$after&&$rev<=$through)unset($missing[$row['value']]);
        }
    }
    if($missing)bb_sync_review('A pet was traded or consumed on the server.');
}

function bb256_food_card(string $id,array $v,string $uid):array {
    return ['id'=>$id,'food'=>$v[4],'quantity'=>$v[5],'price'=>(string)$v[1],'at'=>$v[3],'mine'=>$uid===$v[0],'quote'=>$v[2]];
}
function bb256_food_cards(string $uid):array {
    $cards=[];
    foreach(bb_db()->query("SELECT name,value FROM bb9_meta WHERE name LIKE 'f256:%'") as $r)
        $cards[]=bb256_food_card(substr($r['name'],5),json_decode($r['value'],true,8,JSON_THROW_ON_ERROR),$uid);
    usort($cards,fn($a,$b)=>$b['at']<=>$a['at']);
    return $cards;
}
// One reserved stack per seller and food. The buyer receives only the quantity
// removed from the stack. Selling doesn't touch the seller's offline save.
function bb256_food_change(string $uid,array $b):array {
    $op=$b['op']??null;$food=$b['food'];$db=bb_db();
    if(!is_int($food)||!isset(bb_rules()['foods'][$food])||!in_array($op,['list','withdraw','buy','price'],true))throw new DomainException('Invalid food listing.');
    $id=$op==='list'?substr(hash('sha256',$uid.':'.$food),0,32):($b['id']??null);
    if(!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id))throw new DomainException('Invalid listing.');
    $key='f256:'.$id;
    $seller=$op==='buy'?(bb248_read($key,false)[0]??null):$uid;
    if(!$seller||($op==='buy'&&$seller===$uid))throw new DomainException('Listing unavailable.');
    $ids=array_unique([$seller,$uid]);sort($ids,SORT_STRING);
    $db->beginTransaction();
    try{
        foreach($ids as $who){
            $rows[$who]=bb_save_row($who,true);
            if(bb41_deleted($who))throw new DomainException('Account unavailable.');
        }
        $row=$rows[$uid];$s=bb_trade_state($row);
        if(($b['revision']??null)!==(int)$row['revision'])throw new DomainException('Sync and reopen the market.');
        $v=bb248_read($key,true);
        if($op==='list'){
            if($v)throw new DomainException('Withdraw your existing stack first.');
            $v=[$uid,0,'',bb_now(),$food,0,0];
        }elseif(!$v||$v[0]!==$seller||$v[4]!==$food||$v[2]!==($b['quote']??null))throw new DomainException('Listing changed. Refresh and review it.');
        $n=$op==='withdraw'?$v[5]:($b['quantity']??0);
        if($op!=='price'&&(!is_int($n)||$n<1||$n>1000000))throw new DomainException('Choose a whole quantity.');
        $have=$s['food'][$food]??0;
        if($op==='list'){
            if($n>$have)throw new DomainException('Not enough food.');
            $v[5]=$n;
        }elseif($op==='withdraw')$v[5]=0;
        elseif($op==='buy'){
            if($n>$v[5])throw new DomainException('Not enough left.');
            if($food===11&&!bb102_premium($uid))throw new DomainException('Chroma Candy requires Premium.');
            $v[5]-=$n;
            $total=$n*$v[1];
            // Carry the fee remainder across partial purchases.
            $rem=$v[6]+$total%20;
            $fee=intdiv($total,20)+intdiv($rem,20);$v[6]=$rem%20;
            $label=bb_rules()['foods'][$food]['name'].' ×'.$n;
            foreach($ids as $who){
                $buy=$who===$uid;$delta=$buy?-$total:$total-$fee;
                if($delta)bb247_post($who,$buy?'purchase':'sale',$delta,$n,[$label]);
            }
            bb264_market($total,$fee);
        }
        if($op==='price'||$op==='list'){
            $v[1]=bb248_price($b['price']??null);
            if($v[1]>intdiv(PHP_INT_MAX,$v[5]))throw new DomainException('Total price too large.');
        }
        if($op!=='price'){
            $s['food'][$food]=$have+($op==='list'?-$n:$n);
            if($s['food'][$food]>1000000)throw new DomainException('Make room in your food inventory first.');
            bb_sync_checkpoint($row);
            $db->prepare('UPDATE bb9_saves SET state_json=?,revision=revision+1,updated_at=? WHERE user_id=?')->execute([bb_state_json($s),bb_now(),$uid]);
        }
        if($v[5]){
            $v[2]=bin2hex(random_bytes(16));
            $db->prepare('REPLACE INTO bb9_meta(name,value) VALUES(?,?)')->execute([$key,json_encode($v,JSON_THROW_ON_ERROR)]);
        }else $db->prepare('DELETE FROM bb9_meta WHERE name=?')->execute([$key]);
        $pack=bb_pack(bb_save_row($uid,true));$db->commit();
        return ['save'=>$pack];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}

