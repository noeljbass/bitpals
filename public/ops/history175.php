<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
umask(0077);
$site=getenv('BB_SITE_PATH')?:dirname(__DIR__);require $site.'/api/bootstrap.php';
try{
    $mode=$argv[1]??'status';$db=bb_db();
    if($mode==='install')$out=bb175_install();
    elseif($mode==='status'){
        $out=['ok'=>true,'installed'=>bb175_available()];
        $out['receipts']=$db->query("SELECT COUNT(*) AS rows_count,SUM(LENGTH(response_json)) AS bytes,SUM(response_json LIKE '{\"bbReceiptEncoding\":\"chunks-v175\"%') AS deduplicated FROM bb9_sync_receipts")->fetch();
        $out['checkpoints']=$db->query("SELECT COUNT(*) AS rows_count,SUM(LENGTH(state_blob)) AS bytes FROM bb24_checkpoints")->fetch();
        if($out['installed'])$out['chunks']=$db->query('SELECT COUNT(*) AS rows_count,SUM(LENGTH(data_blob)) AS bytes FROM bb175_history_chunks')->fetch();
    }elseif($mode==='compact'||$mode==='dry-run'){
        if(!bb175_available())throw new RuntimeException('Install history storage first');
        $lock=fopen(dirname(bb_config()['session_path']).'/retention47.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('History maintenance is already running');
        $out=['ok'=>true,'dryRun'=>$mode==='dry-run','receipts'=>0,'checkpoints'=>0,'bytesBefore'=>0,'bytesAfter'=>0,'candidateBytes'=>0];
        foreach($db->query('SELECT user_id FROM bb9_saves ORDER BY user_id')->fetchAll(PDO::FETCH_COLUMN) as $uid){
            $db->beginTransaction();try{
                $q=$db->prepare('SELECT * FROM bb9_saves WHERE user_id=?'.($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':''));$q->execute([$uid]);$before=$q->fetch();if(!$before)throw new RuntimeException('Save disappeared');
                $r=bb175_compact($uid,(int)($argv[2]??40),$mode==='compact');foreach($r as $key=>$n)$out[$key]+=$n;
                $q->execute([$uid]);if($q->fetch()!==$before)throw new RuntimeException('Compaction changed current progress');
                $db->commit();
            }catch(Throwable $e){bb47_rollback($db);throw $e;}
        }
        flock($lock,LOCK_UN);fclose($lock);
    }else throw new RuntimeException('Use install, status, dry-run [batch], or compact [batch]');
    echo json_encode($out,JSON_THROW_ON_ERROR),"\n";
}catch(Throwable $e){fwrite(STDERR,'History storage failed: '.get_class($e).' '.$e->getMessage()."\n");exit(1);}
