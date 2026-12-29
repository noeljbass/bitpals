<?php
declare(strict_types=1);
// A wallet is outside the replayable save. Its counter and the 24 most recent
// credits live in bb9_meta. The source transaction is the idempotency boundary.
const BB247_HISTORY=24;
function bb247_key(string $uid):string {
    if(!preg_match('/^[a-f0-9]{32}$/D',$uid))throw new LogicException('Invalid wallet owner');
    return 'bytes247:'.$uid;
}
function bb247_totals($raw):array {
    if($raw===false)return [0,0];
    $v=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
    if(!is_int($v[0]??null)||!is_int($v[1]??null)||min($v)<0)throw new RuntimeException('Invalid wallet record');
    return $v;
}
function bb247_summary(string $uid):array {
    $q=bb_db()->prepare('SELECT value FROM bb9_meta WHERE name=?');
    $q->execute([bb247_key($uid)]);
    [$balance,$version]=bb247_totals($q->fetchColumn());
    return ['bytes'=>(string)$balance,'version'=>$version];
}
function bb247_wallet(string $uid):array {
    $key=bb247_key($uid);
    $q=bb_db()->prepare('SELECT name,value FROM bb9_meta WHERE name=? OR name LIKE ?');
    $q->execute([$key,$key.':%']);
    $v=$q->fetchAll(PDO::FETCH_KEY_PAIR);
    [$balance,$version]=bb247_totals($v[$key]??false);
    $history=[];
    for($n=$version;$n>max(0,$version-BB247_HISTORY);$n--){
        $record=$v[$key.':'.($n%BB247_HISTORY)]??null;
        if($record===null)continue;
        [$seq,$kind,$amount,$count,$at]=json_decode($record,true,8,JSON_THROW_ON_ERROR);
        if($seq===$n){$entry=compact('kind','amount','count','at');if(isset($record[5])){$entry['item']=$record[5];$entry['amount']=(string)$amount;}$history[]=$entry;}
    }
    return ['ownerId'=>$uid,'bytes'=>(string)$balance,'version'=>$version,'history'=>$history];
}
function bb247_credit(string $uid,string $kind,int $count=1):void {
    $db=bb_db();
    if(!$db->inTransaction()||$count<1||($kind!=='scan'&&$count!==1))throw new LogicException('Invalid Byte award');
    $amount=match($kind){'scan'=>0,'cup'=>25000,'legendary'=>5000};
    if($kind==='scan')for($i=0;$i<$count;$i++)$amount+=random_int(10,50);
    bb247_post($uid,$kind,$amount,$count);
}
function bb247_post(string $uid,string $kind,int $amount,int $count,array $details=[]):void {
    $db=bb_db();
    if(!$db->inTransaction()||!$amount||($amount<0)!==in_array($kind,['purchase','trade-out','upgrade'],true))throw new LogicException('Invalid wallet operation');
    $key=bb247_key($uid);
    $mysql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
    // Serialize simultaneous credits, including the first award for this account.
    $db->prepare('INSERT INTO bb9_meta(name,value) VALUES (?,?) '.($mysql?'ON DUPLICATE KEY UPDATE name=name':'ON CONFLICT(name) DO NOTHING'))->execute([$key,'[0,0]']);
    $q=$db->prepare('SELECT value FROM bb9_meta WHERE name=?'.($mysql?' FOR UPDATE':''));
    $q->execute([$key]);
    [$balance,$version]=bb247_totals($q->fetchColumn());
    if($amount<0&&$balance< -$amount)throw new DomainException('Not enough Bytes.');
    if($amount>PHP_INT_MAX-$balance)throw new OverflowException();
    if(in_array($kind,['scan','cup','legendary','treasure','admin-grant','upgrade'],true))bb264_meter($kind,abs($amount),$count);
    $version++;
    $db->prepare('UPDATE bb9_meta SET value=? WHERE name=?')->execute([json_encode([$balance+$amount,$version]),$key]);
    $db->prepare('REPLACE INTO bb9_meta(name,value) VALUES (?,?)')->execute([$key.':'.($version%BB247_HISTORY),json_encode([$version,$kind,$amount,$count,bb_now(),...$details])]);
}

// Scan ordinals come from replaying the existing UTC discovery log, before
// offline batches are grouped into a single wallet receipt.
function bb264_scan(int $ordinal,int $base):int {
    $pct=match(true){$ordinal<=100=>100,$ordinal<=250=>75,$ordinal<=500=>50,$ordinal<=1000=>25,default=>10};
    return intdiv($base*$pct+50,100);
}
// Same daily sequence as the offline reveal. A player cannot reroll by changing files.
function bb266_award(string $uid,int $day,int $n):int {
    return bb264_scan($n,10+bb50f_hash("bytes:$uid:$day:$n")%41);
}
function bb264_scans(string $uid,array $ordinals):void {
    if(!$ordinals)return;
    $sum=0;
    $spares=[];
    foreach($ordinals as [$day,$n,$chip]){
        $sum+=bb266_award($uid,$day,$n);
        if($chip!==null)$spares[]=$chip;
    }
    if($spares)bb267_move($uid,[],$spares,$spares);
    bb247_post($uid,'scan',$sum,count($ordinals));
}
function bb264_cost(string $sku):int {
    return $sku==='premium_once'?1000000:(in_array($sku,['pack202-shadow','pack202-cyber','pack202-silly','pack202-crypto'],true)?400000:0);
}
function bb264_has(string $uid,string $sku):bool {
    if(!$uid)return false;
    $q=bb_db()->prepare('SELECT 1 FROM bb9_meta WHERE name=?');
    $q->execute(['unlock264:'.$uid.':'.$sku]);
    return (bool)$q->fetchColumn();
}
function bb264_buy(string $uid,array $b):array {
    $sku=$b['sku']??null;
    if(($b['owner']??null)!==$uid||!is_string($sku)||!($cost=bb264_cost($sku))||($b['price']??null)!==$cost)
        throw new DomainException('Refresh the shop and check the account and price.');
    $db=bb_db();$db->beginTransaction();
    try{
        // Same account lock as Stripe and Bastion Pay. One permanent receipt per SKU.
        $lock=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':'';
        $q=$db->prepare('SELECT id FROM bb9_users WHERE id=?'.$lock);
        $q->execute([$uid]);
        if(!$q->fetchColumn()||bb41_deleted($uid))throw new DomainException('Sign in again.');
        $paid=bb264_has($uid,$sku);
        $premium=$sku==='premium_once';
        if(!$paid){
            if($premium?(bb103_test($uid)!==null||bb102_premium($uid)||bb106_paid($uid)):in_array($sku,bb202_owned($uid),true))
                throw new DomainException('Already unlocked or in test mode. Refresh your account.');
            $q=$db->prepare("SELECT 1 FROM bb106_orders WHERE user_id=? AND (price_id=? OR (?='premium_once' AND amount=499)) AND mode=? AND status='pending' AND created_at>? AND (session_id IS NOT NULL OR created_at>?)");
            $q->execute([$uid,$sku,$sku,bb106_mode(),bb_now()-36*60000,bb_now()-4*60000]);
            if($q->fetchColumn()||isset(bb234_orders($uid)[$sku]))throw new DomainException('Another checkout is open for this item. Finish it or wait for it to expire.');
            if(bb203_enabled())foreach(['bp_lightning','bp_xmr'] as $table){
                $q=$db->prepare("SELECT 1 FROM $table WHERE player=? AND sku=? AND state='READY' AND created>?");
                $q->execute([$uid,$sku,time()-900]);
                if($q->fetchColumn())throw new DomainException('Wallet checkout in progress. Try again later.');
            }
            $label=$premium?'Lifetime Premium':bb202_packs()[$sku]['name'].' pack';
            bb247_post($uid,'upgrade',-$cost,1,[$label]);
            $db->prepare('INSERT INTO bb9_meta(name,value) VALUES (?,?)')->execute(['unlock264:'.$uid.':'.$sku,(string)bb_now()]);
        }
        $result=['ok'=>true,'sku'=>$sku,'alreadyPurchased'=>$paid,'wallet'=>bb247_summary($uid)];
        $db->commit();return $result;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
// Exact nonnegative decimal addition for turnover across multiple large wallets.
function bb264_add(string $a,string $b):string {
    $sum='';$carry=0;
    for($i=strlen($a)-1,$j=strlen($b)-1;$i>=0||$j>=0||$carry;$i--,$j--){
        $v=($i>=0?(int)$a[$i]:0)+($j>=0?(int)$b[$j]:0)+$carry;
        $sum=($v%10).$sum;$carry=intdiv($v,10);
    }
    return $sum;
}
// Thirty rotating UTC buckets per metric. No player identities or event logs.
function bb264_meter(string $metric,int $amount,int $count=1):void {
    $db=bb_db();$day=intdiv(bb_now(),86400000);
    $key='econ264:'.($day%30).':'.$metric;
    $mysql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
    $db->prepare('INSERT INTO bb9_meta(name,value) VALUES (?,?) '.($mysql?'ON DUPLICATE KEY UPDATE name=name':'ON CONFLICT(name) DO NOTHING'))->execute([$key,'[]']);
    $q=$db->prepare('SELECT value FROM bb9_meta WHERE name=?'.($mysql?' FOR UPDATE':''));
    $q->execute([$key]);$v=json_decode($q->fetchColumn(),true,8,JSON_THROW_ON_ERROR);
    if(($v[0]??null)!==$day)$v=[$day,'0',0];
    $v[1]=bb264_add($v[1],(string)$amount);$v[2]+=$count;
    $db->prepare('UPDATE bb9_meta SET value=? WHERE name=?')->execute([json_encode($v),$key]);
}
function bb264_market(int $volume,int $fee,?array $pet=null):void {
    bb264_meter('fees',$fee);
    bb264_meter('volume',$volume);
    if($pet){
        bb264_meter('species:'.$pet['species'],$volume);
        bb264_meter('skin:'.$pet['color'],$volume);
    }
}
function bb264_stats(array $users,int $now):array {
    $db=bb_db();$day=intdiv($now,86400000);$daily=[];$balances=array_fill_keys(array_keys($users),'0');
    foreach($db->query("SELECT name,value FROM bb9_meta WHERE name LIKE 'bytes247:%' AND LENGTH(name)=41") as $r){
        $id=substr($r['name'],9);
        if(isset($balances[$id]))$balances[$id]=(string)bb247_totals($r['value'])[0];
    }
    foreach($db->query("SELECT name,value FROM bb9_meta WHERE name LIKE 'econ264:%'") as $r){
        [$d,$amount,$count]=json_decode($r['value'],true,8,JSON_THROW_ON_ERROR);
        if($d<=$day&&$d>$day-30){
            $k=explode(':',$r['name'],3)[2];
            if(str_starts_with($k,'species:'))$k='species:'.bb_monster(substr($k,8))['names'][0];
            $daily[$day-$d][$k]=[$amount,$count];
        }
    }
    return ['balances'=>array_values($balances),'days'=>$daily];
}


function bb264_prices():array {
    $prices=['premium_once'=>1000000];
    foreach(bb202_packs() as $sku=>$pack)if($price=bb264_cost($sku))$prices[$sku]=$price;
    return $prices;
}


// Only spare copies are transferable. All mutations hold the owner's save-row lock.
function bb267_spares(string $uid):array {
    $db=bb_db();
    $lock=$db->inTransaction()&&$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':'';
    $q=$db->prepare('SELECT value FROM bb9_meta WHERE name=?'.$lock);
    $q->execute(['spares267:'.$uid]);
    return json_decode($q->fetchColumn()?:'{}',true,8,JSON_THROW_ON_ERROR);
}
function bb267_require(array $copies,array $give):void {
    foreach($give as $id)if(empty($copies[$id]))throw new DomainException('You keep your first chip. This offer needs a spare copy.');
}
function bb267_move(string $uid,array $give,array $receive,array $owned):void {
    if(!$give&&!$receive)return;
    if(!bb_db()->inTransaction())throw new LogicException('A transaction is required.');
    $copies=bb267_spares($uid);
    bb267_require($copies,$give);
    foreach($give as $id)if(--$copies[$id]===0)unset($copies[$id]);
    foreach($receive as $id)if(in_array($id,$owned,true))$copies[$id]=($copies[$id]??0)+1;
    bb267_store_spares($uid,$copies);
}
function bb267_store_spares(string $uid,array $copies):void {
    if(!bb_db()->inTransaction())throw new LogicException('A transaction is required.');
    bb_db()->prepare('REPLACE INTO bb9_meta(name,value) VALUES (?,?)')->execute(['spares267:'.$uid,json_encode($copies,JSON_THROW_ON_ERROR)]);
}
function bb268_ids():array {
    static $ids;
    return $ids??=array_column(array_filter(bb_rules()['chips'],fn($chip)=>!empty($chip['rareScan'])),'id');
}
function bb267_scan(array &$after,array $before,string $uid,bool $rare=false):?string {
    $core=['pulse','shield','dash','spark','comet'];
    if(array_diff($core,$before['chips']))return null;
    $seed=$uid.':'.$after['scanDay'].':'.count($after['scans']);
    $roll=(bb50f_hash('spare:'.$seed)>>8)%200;
    $rare=$rare&&!empty($before['premiumAccess'])&&$roll===1;
    if(!$rare&&$roll%100!==0)return null;
    foreach($after['food'] as $i=>$count){
        if($count===($before['food'][$i]??0)+1){
            $after['food'][$i]--;
            // Replacing this food with a chip must not reduce later food odds.
            if($i>=5){
                if(isset($before['foodLuck276']))$after['foodLuck276']=$before['foodLuck276'];
                else unset($after['foodLuck276']);
            }
            if($rare){
                $pool=bb268_ids();
                $id=$pool[(bb50f_hash('rare-chip:'.$seed)>>8)%count($pool)];
                if(in_array($id,$after['chips'],true))return $id;
                $after['chips'][]=$id;
                return null;
            }
            return $core[(bb50f_hash('copy:'.$seed)>>8)%5];
        }
    }
    return null;
}
