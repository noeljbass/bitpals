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
    if(!$db->inTransaction()||!$amount||($amount<0)!==in_array($kind,['purchase','trade-out'],true))throw new LogicException('Invalid wallet operation');
    $key=bb247_key($uid);
    $mysql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
    // Serialize simultaneous credits, including the first award for this account.
    $db->prepare('INSERT INTO bb9_meta(name,value) VALUES (?,?) '.($mysql?'ON DUPLICATE KEY UPDATE name=name':'ON CONFLICT(name) DO NOTHING'))->execute([$key,'[0,0]']);
    $q=$db->prepare('SELECT value FROM bb9_meta WHERE name=?'.($mysql?' FOR UPDATE':''));
    $q->execute([$key]);
    [$balance,$version]=bb247_totals($q->fetchColumn());
    if($amount<0&&$balance< -$amount)throw new DomainException('Not enough Bytes.');
    if($amount>PHP_INT_MAX-$balance)throw new OverflowException();
    $version++;
    $db->prepare('UPDATE bb9_meta SET value=? WHERE name=?')->execute([json_encode([$balance+$amount,$version]),$key]);
    $db->prepare('REPLACE INTO bb9_meta(name,value) VALUES (?,?)')->execute([$key.':'.($version%BB247_HISTORY),json_encode([$version,$kind,$amount,$count,bb_now(),...$details])]);
}
