<?php
declare(strict_types=1);
// One campaign at a time. No client save, sync receipt or public cache contains a prize.
function huntCheck(bool $ok,string $why='Invalid treasure request.'):void {
    if(!$ok)throw new DomainException($why);
}
function huntKey(string $purpose):string {
    $secret=bb_config()['rate_secret'];
    if(!is_string($secret)||strlen($secret)<16)throw new RuntimeException('Missing key');
    return hash_hmac('sha256','bitpals/treasure/v1/'.$purpose,$secret,true);
}
// A receipt lives beyond the rolling wallet history. Epoch changes never reset it.
function huntReceiptKey(string $uid,string $id):string {
    return 'win274:'.$uid.':'.substr(hash('sha256',$id),0,24);
}
function huntReceipts(string $uid):array {
    $q=bb_db()->prepare('SELECT value FROM bb9_meta WHERE name LIKE ?');
    $q->execute(['win274:'.$uid.':%']);
    return array_fill_keys($q->fetchAll(PDO::FETCH_COLUMN),true);
}
function huntCredit(array $h,string $uid):void {
    $db=bb_db();
    $own=!$db->inTransaction();
    if($own)$db->beginTransaction();
    try{
        bb_save_row($uid,true);
        huntCheck(!bb41_deleted($uid),'Account unavailable.');
        $key=huntReceiptKey($uid,$h['id']);
        $read=$db->prepare('SELECT value FROM bb9_meta WHERE name=?');
        $read->execute([$key]);
        $prior=$read->fetchColumn();
        if($prior===false){
            $db->prepare('INSERT INTO bb9_meta(name,value) VALUES (?,?)')->execute([$key,$h['id']]);
            bb247_post($uid,'treasure',$h['amount'],1);
            // Anonymous shared event. No account ID, solution, or player-specific receipt.
            $at=bb_now();
            $db->prepare('INSERT INTO bb9_meta(name,value) VALUES (?,?)')->execute([
                'found275:'.$at.':'.bin2hex(random_bytes(10)),(string)$at
            ]);
        }else huntCheck($prior===$h['id'],'Reward unavailable.');
        if($own)$db->commit();
    }catch(Throwable $e){
        if($own&&$db->inTransaction())$db->rollBack();
        throw $e;
    }
}
function huntHistory(array $rows):array {
    $counts=bb_db()->query("SELECT value,COUNT(*) FROM bb9_meta WHERE name LIKE 'win274:%' GROUP BY value")->fetchAll(PDO::FETCH_KEY_PAIR);
    $out=[];
    foreach(array_reverse($rows) as $h){
        unset($h['box'],$h['tags']);
        $h['solvers']=(int)($counts[$h['id']]??0);
        $out[]=$h;
    }
    return $out;
}

// Only validated server actions can advance a route. No client-supplied step numbers.
function huntChoices():array {
    $families=[];
    foreach(bb_rules()['monsters'] as $m){
        if(empty($m['eventOnly'])&&empty($m['legendary']))$families[$m['id']]=$m['names'][0];
    }
    asort($families);
    return [
        'scan'=>['Scan or Data Dive',['any'=>'Any accepted discovery']],
        'feed'=>['Feed',['any'=>'Any food']],
        'train'=>['Complete training',['attack'=>'Attack','defense'=>'Defense','health'=>'Health','discipline'=>'Discipline']],
        'equip'=>['Equip chip',array_column(bb_rules()['chips'],'name','id')],
        'win'=>['Win a practice or wild battle',['aggressive'=>'Aggressive','defensive'=>'Defensive']],
        'catch'=>['Catch a wild family',$families]
    ];
}
function huntSteps($steps):array {
    huntCheck(is_array($steps)&&array_keys($steps)===range(0,count($steps)-1)&&count($steps)>=1&&count($steps)<=12,'Choose 1–12 ordered actions.');
    $choices=huntChoices();$out=[];
    foreach($steps as $step){
        $kind=$step['kind']??null;$value=$step['value']??null;
        huntCheck(is_string($kind)&&is_string($value)&&isset($choices[$kind][1][$value]),'Choose a valid action and target.');
        $out[]=compact('kind','value');
    }
    return $out;
}
function huntProgress(string $uid,array $h,?string &$stamp=null):int {
    $q=bb_db()->prepare('SELECT value FROM bb9_meta WHERE name=?');
    $q->execute(['route270:'.$uid]);
    $p=json_decode($q->fetchColumn()?:'[]',true);
    $stamp=$h['id'].':'.$h['epoch'].':'.($p[3]??'');
    return ($p[0]??null)===$h['id']&&($p[1]??null)===$h['epoch']?(int)$p[2]:0;
}
function huntRoute(string $uid):?array {
    // The ledger is atomically replaced. Never wait on its writer while holding save locks.
    $path=bb41_private().'/treasure241/ledger.json';
    if(!is_file($path)||!bb_db()->inTransaction())return null;
    $rows=json_decode(file_get_contents($path),true,32,JSON_THROW_ON_ERROR);
    $h=end($rows);
    if(!$h||$h['status']!=='active'||empty($h['steps']))return null;
    if($h['practice']){
        $q=bb_db()->prepare('SELECT id,username FROM bb9_users WHERE id=?');
        $q->execute([$uid]);
        if(!bb155_admin($q->fetch(PDO::FETCH_ASSOC)?:[]))return null;
    }
    if(isset(huntReceipts($uid)[$h['id']]))return null;
    $h['sounds']='';
    $h['cursor']=$h['initial']=huntProgress($uid,$h);
    return $h;
}
function huntAdvance(array &$h,string $type,array $data,array $before,array $after,int $at):void {
    $step=$h['steps'][$h['cursor']]??null;
    if($at<$h['started'])return;
    $action=match($type){
        'scan'=>bb_scan_total($after)>bb_scan_total($before),
        'feed'=>array_sum($after['food'])<array_sum($before['food']),
        'train'=>$after['training']>$before['training'],
        'equip'=>(bool)array_diff($after['equipped'],$before['equipped']),
        'battle'=>true,
        default=>false
    };
    if(!$action)return;
    $v=$step['value']??null;
    $ok=match($step['kind']??null){
        'scan'=>$type==='scan'&&bb_scan_total($after)>bb_scan_total($before),
        'feed'=>$type==='feed'&&array_sum($after['food'])<array_sum($before['food']),
        'train'=>$type==='train'&&($data['drill']??null)===$v&&$after['training']>$before['training'],
        'equip'=>$type==='equip'&&!in_array($v,$before['equipped'],true)&&in_array($v,$after['equipped'],true),
        'win'=>$type==='battle'&&$after['wins']>$before['wins']&&$before['strategy']===$v,
        'catch'=>$type==='battle'&&count($after['roster'])>count($before['roster'])&&end($after['roster'])['species']===$v,
        default=>false
    };
    if($ok){
        ++$h['cursor'];$h['sounds'].='+';
    }elseif($h['cursor']>0){
        $h['cursor']=0;$h['sounds'].='-';
    }
}
function huntSaveRoute(string $uid,array $h):void {
    if($h['cursor']===$h['initial']&&empty($h['sounds']))return;
    bb_db()->prepare('REPLACE INTO bb9_meta(name,value) VALUES (?,?)')->execute(['route270:'.$uid,json_encode([$h['id'],$h['epoch'],$h['cursor'],bin2hex(random_bytes(8))],JSON_THROW_ON_ERROR)]);
}

function huntOptions():array {
    $r=bb_rules();
    return ['choices'=>huntChoices(),'badges'=>array_diff_key(array_column($r['achievements'],'name','id'),array_flip(['teamPlayer','cleanPasser','ballHawk'])),'chips'=>array_column($r['chips'],'name','id')];
}
function huntCreate(array $b):array {
    huntCheck(($b['currency']??null)==='bytes'&&!isset($b['token']),'Reload the Byte hunt editor.');
    $b['clue']='';
    $opt=huntOptions();
    foreach(['title'=>60,'clue'=>240] as $k=>$n)huntCheck(is_string($b[$k]??null)&&strlen($b[$k])<=$n&&($k==='clue'||trim($b[$k])!==''),'Check title and clue length.');
    foreach(['amount'=>[1,1000000],'taps'=>[1,60],'forms'=>[0,200],'level'=>[0,100],'tier'=>[0,4]] as $k=>[$min,$max])
        huntCheck(is_int($b[$k]??null)&&$b[$k]>=$min&&$b[$k]<=$max,'Invalid '.$k);
    huntCheck(is_string($b['badge']??null)&&isset($opt['badges'][$b['badge']])&&is_array($b['chips']??null)&&count($b['chips'])<=2,'Choose a medal and up to two chips.');
    foreach($b['chips'] as $chip)huntCheck(is_string($chip)&&isset($opt['chips'][$chip]),'Unknown chip.');
    huntCheck(count(array_unique($b['chips']))===count($b['chips'])&&is_bool($b['practice']??null),'Check mode and chip choices.');
    $h=array_intersect_key($b,array_flip(['title','clue','amount','practice','badge','taps','forms','level','tier','chips']));
    $h['steps']=huntSteps($b['steps']??null);
    $h+=['id'=>bin2hex(random_bytes(16)),'status'=>'paused','created'=>bb_now(),'epoch'=>0];
    $h['currency']='bytes';
    return $h;
}
function huntEligible(array $h,array $s):bool {
    return (!$h['level']||bb_pet_level($s)===$h['level'])
        &&(!$h['forms']||bb_ach_progress($s)['species']>=$h['forms'])
        &&($s['achievements']['unlocked'][$h['badge']]??0)>=$h['tier']
        &&!array_diff($h['chips'],$s['equipped']??[]);
}
// Lock a stable file, never the data inode replaced by rename.
function huntStore(callable $fn):array {
    $dir=bb41_private().'/treasure241';
    if(!is_dir($dir)&&!@mkdir($dir,0700)&&!is_dir($dir))throw new RuntimeException();
    $lock=fopen($dir.'/lock','c');
    if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException();
    try{
        $path=$dir.'/ledger.json';
        clearstatcache(true,$path);
        $old=is_file($path)?file_get_contents($path):'[]';
        $rows=json_decode($old,true,32,JSON_THROW_ON_ERROR);
        if(!is_array($rows))throw new RuntimeException();
        $result=$fn($rows);
        $json=json_encode($rows,JSON_THROW_ON_ERROR);
        if($old!==$json){
            $tmp=$dir.'/'.bin2hex(random_bytes(12)).'.tmp';
            if(file_put_contents($tmp,$json)!==strlen($json)||!rename($tmp,$path))throw new RuntimeException();
        }
        return $result;
    }finally{
        if(isset($tmp)&&file_exists($tmp))unlink($tmp);
        flock($lock,LOCK_UN);fclose($lock);
    }
}
function huntRun(array &$rows,string $op,array $b,string $uid,bool $admin,?array $new=null):array {
    $h=end($rows)?:null;$id=$h['id']??'';
    if($op==='intro'){
        huntCheck(($b['owner']??null)===$uid,'Account changed.');
        if(!$h||$h['status']!=='active'||$h['practice']||($h['currency']??null)!=='bytes'||
           $h['created']!==1798563831786||$h['amount']!==400000||isset(huntReceipts($uid)[$id]))return ['invite'=>null];
        $key='intro277:'.$uid;
        if(($b['seen']??null)===$id){
            bb_db()->prepare('REPLACE INTO bb9_meta(name,value) VALUES (?,?)')->execute([$key,$id]);
            return ['invite'=>null];
        }
        $q=bb_db()->prepare('SELECT value FROM bb9_meta WHERE name=?');
        $q->execute([$key]);
        return ['invite'=>$q->fetchColumn()===$id?null:$id];
    }
    if($op==='admin'){
        huntCheck($admin,'Access denied.');
        $cmd=$b['cmd']??'read';
        if($cmd!=='read'){
            huntCheck(($b['id']??null)===$id,'Refresh the dashboard first.');
            if($cmd==='create'){
                huntCheck($new!==null&&!in_array($h['status']??'',['paused','active']),'Close the previous hunt first.');
                $rows[$new['id']]=$new;
            }else{
                $state=$h['status']??'';
                huntCheck(in_array($cmd,['active'=>['paused','retired'],'paused'=>['active','retired']][$state]??[],true)&&($b['epoch']??null)===$h['epoch'],'Refresh the dashboard first.');
                if($cmd==='active'){
                    huntCheck(!empty($h['steps']),'Create a hunt with a private route first.');
                    $rows[$id]['started']=bb_now();
                }
                if($cmd==='active')huntCheck(($h['currency']??null)==='bytes','Only Byte hunts can open.');
                $rows[$id]['status']=$cmd;$rows[$id]['epoch']++;
                if($cmd==='retired')unset($rows[$id]['box']);
            }
        }
        return huntOptions()+['history'=>huntHistory($rows)];
    }
    $public=array_flip(['id','title','amount','practice','currency']);
    if($op==='reveal'){
        $win=$rows[(string)($b['id']??'')]??[];
        huntCheck(($win['winner']??null)===$uid&&isset($win['box']),'Prize unavailable.');
        $bytes=base64_decode($win['box'],true);
        $token=sodium_crypto_secretbox_open(substr($bytes,24),substr($bytes,0,24),huntKey($win['id']));
        if($token===false)throw new RuntimeException();
        return ['token'=>$token];
    }
    $live=$h&&($h['currency']??null)==='bytes'&&!empty($h['steps'])&&$h['status']==='active'&&(!$h['practice']||$admin);
    if($op==='view'||$op==='discover'){
        $wins=[];
        $claims=$op==='discover'?huntReceipts($uid):[];
        foreach(array_reverse($rows) as $x){
            if(!$x['practice']&&(($x['winner']??null)===$uid||isset($claims[$x['id']])))$wins[]=array_intersect_key($x,$public);
        }
        return ['live'=>$op==='discover'&&$live&&!isset($claims[$id])?['id'=>$id]:null,'wins'=>$wins];
    }
    huntCheck($op==='tap'&&$live&&($b['id']??null)===$id,'This hunt is closed. Reopen Medals.');
    $badge=$b['badge']??null;
    huntCheck(is_string($badge)&&isset(huntOptions()['badges'][$badge]),'Invalid medal.');
    $now=bb_now();
    $prev=$_SESSION['treasure241']??[];
    $same=($prev['hunt']??null)===$id&&($prev['uid']??null)===$uid&&($prev['badge']??null)===$badge
        &&$now-$prev['at']<=10000&&($b['chain']??null)===$prev['chain'];
    if(!$same)bb_rate('hunt-series',$uid,12,60);
    $chain=bin2hex(random_bytes(16));
    $db=bb_db();$db->beginTransaction();
    try{
        $row=bb_save_row($uid,true);
        if(isset(huntReceipts($uid)[$id])){
            $db->commit();
            return ['chain'=>$chain];
        }
        $stamp='';
        $cursor=huntProgress($uid,$h,$stamp);
        $ready=$cursor===count($h['steps'])&&$badge===$h['badge']&&huntEligible($h,json_decode($row['state_json'],true,64,JSON_THROW_ON_ERROR));
        $continued=$same&&$prev['stamp']===$stamp;
        $n=$continued?$prev['n']+1:1;
        $signal='';
        if($cursor&&!$ready){
            $db->prepare('DELETE FROM bb9_meta WHERE name=?')->execute(['route270:'.$uid]);
            $signal='-';
        }elseif($ready&&!$continued&&($prev['qualified']??false)&&($prev['stamp']??null)===$stamp){
            $signal='-';
        }
        $result=['chain'=>$chain];
        if($ready&&$n===$h['taps']){
            if(!$h['practice']){
                huntCredit($h,$uid);
                $result['wallet']=bb247_summary($uid);
            }else{
                $rows[$id]['winner']=$uid;$rows[$id]['wonAt']=$now;$rows[$id]['status']='won';
            }
            $result['won']=array_intersect_key($h,$public);
            $signal='+';
        }
        $db->commit();
        $_SESSION['treasure241']=compact('uid','badge','chain','n','stamp')+['hunt'=>$id,'at'=>$now,'qualified'=>$ready];
        if($signal!=='')$result['huntSound']=$signal;
        return $result;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function bb241_dispatch(string $action,string $method,array $u):void {
    $op=substr($action,9);$uid=$u['id'];$admin=bb155_admin($u);
    if(!in_array($op,['admin','intro','view','discover','tap','reveal'],true)||($op==='admin'&&!$admin))bb_error('Access denied.',403);
    $view=in_array($op,['view','discover'],true);
    $b=$view?[]:bb_body(40000);
    if($view)bb_rate('hunt-view',$uid,120,60);
    if(!$view)bb_rate('hunt-'.$op,$uid,$op==='tap'?180:20,60);
    $new=$op==='admin'&&($b['cmd']??'')==='create'?huntCreate($b):null;
    $result=huntStore(fn(&$rows)=>huntRun($rows,$op,$b,$uid,$admin,$new));
    bb_json(['ok'=>true]+$result);
}
