<?php
declare(strict_types=1);

function bb176_capacity(): int {
    $n=bb_config()['database_capacity_bytes']??2000000000;
    if(!is_int($n)||$n<1||$n>1000000000000000)throw new RuntimeException('Database capacity is not configured correctly');
    return $n;
}
function bb176_level(int $used,int $capacity): int {
    if($used<0||$used>1000000000000000||$capacity<1||$capacity>1000000000000000)throw new RuntimeException('Invalid storage measurement');
    foreach([90,75,60] as $level)if($used*100 >= $capacity*$level)return $level;
    return 0;
}
function bb176_ready(): bool {
    if(isset($GLOBALS['bb176_schema_ready']))return $GLOBALS['bb176_schema_ready'];
    $db=bb_db();$sql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?"SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('bb176_db_usage','bb176_db_alerts')":"SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name IN ('bb176_db_usage','bb176_db_alerts')";
    return $GLOBALS['bb176_schema_ready']=(int)$db->query($sql)->fetchColumn()===2;
}
function bb176_install(): array {
    $suffix=bb_db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci':'';
    bb_db()->exec('CREATE TABLE IF NOT EXISTS bb176_db_usage(day_key CHAR(10) PRIMARY KEY,sampled_at BIGINT NOT NULL,used_bytes BIGINT NOT NULL,data_bytes BIGINT NOT NULL,index_bytes BIGINT NOT NULL,free_bytes BIGINT NOT NULL,capacity_bytes BIGINT NOT NULL,table_count INT NOT NULL,details_json TEXT NOT NULL)'.$suffix);
    bb_db()->exec('CREATE TABLE IF NOT EXISTS bb176_db_alerts(id CHAR(32) PRIMARY KEY,created_at BIGINT NOT NULL,level INT NOT NULL,previous_level INT NOT NULL,used_bytes BIGINT NOT NULL,capacity_bytes BIGINT NOT NULL)'.$suffix);
    $GLOBALS['bb176_schema_ready']=true;
    return ['ok'=>true,'dailyRetentionDays'=>90,'alertLimit'=>200,'thresholds'=>[60,75,90]];
}
function bb176_latest(): ?array {
    $r=bb_db()->query('SELECT * FROM bb176_db_usage ORDER BY sampled_at DESC LIMIT 1')->fetch();return $r?:null;
}
function bb176_collect(int $now): array {
    $db=bb_db();if($db->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql')throw new RuntimeException('Live quota estimates require MySQL');
    $tables=$db->query('SELECT TABLE_NAME AS name,DATA_LENGTH AS data_bytes,INDEX_LENGTH AS index_bytes,DATA_FREE AS free_bytes FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchAll();
    $data=0;$indexes=0;$free=0;$game=0;$other=0;
    foreach($tables as &$r){$r['data_bytes']=(int)$r['data_bytes'];$r['index_bytes']=(int)$r['index_bytes'];$r['free_bytes']=(int)$r['free_bytes'];$r['bytes']=$r['data_bytes']+$r['index_bytes']+$r['free_bytes'];$data+=$r['data_bytes'];$indexes+=$r['index_bytes'];$free+=$r['free_bytes'];if(preg_match('/^bb[0-9]+_/D',$r['name']))$game+=$r['bytes'];else $other+=$r['bytes'];}unset($r);
    usort($tables,fn($a,$b)=>$b['bytes']<=>$a['bytes']);
    return ['at'=>$now,'used'=>$data+$indexes+$free,'data'=>$data,'indexes'=>$indexes,'free'=>$free,'capacity'=>bb176_capacity(),'count'=>count($tables),'details'=>['database'=>(string)$db->query('SELECT DATABASE()')->fetchColumn(),'game'=>$game,'other'=>$other,'tables'=>array_slice($tables,0,8)]];
}
function bb176_record(array $s,bool $force=false): array {
    $db=bb_db();if($db->inTransaction())throw new RuntimeException('Storage sampling needs its own transaction');
    foreach(['at','used','data','indexes','free','capacity','count'] as $key)if(!isset($s[$key])||!is_int($s[$key])||$s[$key]<0)throw new RuntimeException('Invalid storage sample');
    $level=bb176_level($s['used'],$s['capacity']);if($s['used']!==$s['data']+$s['indexes']+$s['free']||!is_array($s['details']??null))throw new RuntimeException('Invalid sample totals');
    $details=json_encode($s['details'],JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);if(strlen($details)>16000)throw new RuntimeException('Storage details too large');
    $db->beginTransaction();try{
        $sql=($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?'INSERT IGNORE':'INSERT OR IGNORE')." INTO bb9_meta(name,value) VALUES ('db-usage176-lock','1')";$db->exec($sql);
        $db->query("SELECT value FROM bb9_meta WHERE name='db-usage176-lock'".($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''))->fetchColumn();
        $previous=bb176_latest();
        if($previous&&((int)$previous['sampled_at']>$s['at']||(!$force&&$s['at']-(int)$previous['sampled_at']<300000&&(int)$previous['capacity_bytes']===$s['capacity']))){$db->commit();return $previous;}
        $previousLevel=$previous?bb176_level((int)$previous['used_bytes'],(int)$previous['capacity_bytes']):0;
        if($level!==$previousLevel)$db->prepare('INSERT INTO bb176_db_alerts(id,created_at,level,previous_level,used_bytes,capacity_bytes)VALUES(?,?,?,?,?,?)')->execute([bin2hex(random_bytes(16)),$s['at'],$level,$previousLevel,$s['used'],$s['capacity']]);
        $day=(new DateTimeImmutable('@'.intdiv($s['at'],1000)))->setTimezone(new DateTimeZone('America/New_York'))->format('Y-m-d');
        $q=$db->prepare('SELECT 1 FROM bb176_db_usage WHERE day_key=?');$q->execute([$day]);
        $values=[$s['at'],$s['used'],$s['data'],$s['indexes'],$s['free'],$s['capacity'],$s['count'],$details,$day];
        if($q->fetchColumn())$db->prepare('UPDATE bb176_db_usage SET sampled_at=?,used_bytes=?,data_bytes=?,index_bytes=?,free_bytes=?,capacity_bytes=?,table_count=?,details_json=? WHERE day_key=?')->execute($values);
        else $db->prepare('INSERT INTO bb176_db_usage(sampled_at,used_bytes,data_bytes,index_bytes,free_bytes,capacity_bytes,table_count,details_json,day_key)VALUES(?,?,?,?,?,?,?,?,?)')->execute($values);
        $cutoff=(new DateTimeImmutable('@'.intdiv($s['at'],1000)))->setTimezone(new DateTimeZone('America/New_York'))->modify('-89 days')->format('Y-m-d');
        $db->prepare('DELETE FROM bb176_db_usage WHERE day_key<?')->execute([$cutoff]);
        $db->prepare('DELETE FROM bb176_db_alerts WHERE created_at<?')->execute([$s['at']-90*86400000]);
        $ids=$db->query('SELECT id FROM bb176_db_alerts ORDER BY created_at DESC,id DESC LIMIT 1000 OFFSET 200')->fetchAll(PDO::FETCH_COLUMN);foreach($ids as $id)$db->prepare('DELETE FROM bb176_db_alerts WHERE id=?')->execute([$id]);
        $result=bb176_latest();$db->commit();return $result;
    }catch(Throwable $e){bb47_rollback($db);throw $e;}
}
function bb176_refresh(int $now,bool $force=false): ?array {
    if(!bb176_ready())return null;
    $latest=bb176_latest();if(!$force&&$latest&&$now>=(int)$latest['sampled_at']&&$now-(int)$latest['sampled_at']<300000&&(int)$latest['capacity_bytes']===bb176_capacity())return $latest;
    return bb176_record(bb176_collect($now),$force);
}
function bb176_growth(array $samples,int $capacity,int $used,int $now): array {
    $out=['bytesPerDay'=>null,'daysToFull'=>null,'daysObserved'=>0];
    $samples=array_values(array_filter($samples,fn($s)=>(int)$s['sampled_at']>=$now-7*86400000&&(int)$s['sampled_at']<=$now&&(int)$s['capacity_bytes']===$capacity));
    usort($samples,fn($a,$b)=>(int)$a['sampled_at']<=>(int)$b['sampled_at']);
    if(count($samples)<2)return $out;
    $first=$samples[0];$last=$samples[count($samples)-1];$span=(int)$last['sampled_at']-(int)$first['sampled_at'];if($span<86400000)return $out;
    $rate=((int)$last['used_bytes']-(int)$first['used_bytes'])*86400000/$span;
    $out=['bytesPerDay'=>round($rate),'daysToFull'=>$used>=$capacity?0:($rate>0?(int)ceil(($capacity-$used)/$rate):null),'daysObserved'=>round($span/86400000,1)];return $out;
}
function bb176_dashboard(int $now): array {
    if(!bb176_ready())return ['available'=>false,'reason'=>'Storage monitor is being installed.'];
    $stale=false;try{$row=bb176_refresh($now);}catch(Throwable $e){$row=bb176_latest();$stale=true;}
    if(!$row)return ['available'=>false,'reason'=>'Database usage could not be measured.'];
    $capacity=(int)$row['capacity_bytes'];$used=(int)$row['used_bytes'];$stale=$stale||$now-(int)$row['sampled_at']>7200000;
    $q=bb_db()->prepare('SELECT created_at,level,previous_level,used_bytes,capacity_bytes FROM bb176_db_alerts ORDER BY created_at DESC,id DESC LIMIT 5');$q->execute();$alerts=$q->fetchAll();
    foreach($alerts as &$a)foreach($a as &$v)$v=(int)$v;unset($a,$v);
    $days=bb_db()->query('SELECT day_key,sampled_at,used_bytes,capacity_bytes FROM bb176_db_usage ORDER BY sampled_at')->fetchAll();
    return ['available'=>true,'estimated'=>true,'sampledAt'=>(int)$row['sampled_at'],'stale'=>$stale,'usedBytes'=>$used,'capacityBytes'=>$capacity,'percent'=>round(100*$used/$capacity,2),'level'=>bb176_level($used,$capacity),'thresholds'=>[60,75,90],'dataBytes'=>(int)$row['data_bytes'],'indexBytes'=>(int)$row['index_bytes'],'freeBytes'=>(int)$row['free_bytes'],'tableCount'=>(int)$row['table_count'],'details'=>json_decode($row['details_json'],true,64,JSON_THROW_ON_ERROR),'alerts'=>$alerts,'history'=>array_map(fn($r)=>['day'=>$r['day_key'],'bytes'=>(int)$r['used_bytes']],array_slice($days,-14)),'growth'=>bb176_growth($days,$capacity,$used,$now)];
}
