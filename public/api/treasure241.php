<?php
declare(strict_types=1);
// One campaign at a time. No client save, sync receipt or public cache contains a prize.
function huntCheck(bool $ok,string $why='Use an unlocked CashuB sat token with the exact prize amount.'):void {
    if(!$ok)throw new DomainException($why);
}
function huntKey(string $purpose):string {
    $secret=bb_config()['rate_secret'];
    if(!is_string($secret)||strlen($secret)<16)throw new RuntimeException('Missing key');
    return hash_hmac('sha256','bitpals/treasure/v1/'.$purpose,$secret,true);
}
// Bounded CBOR subset for NUT-00 v4. Distinguish byte strings, text, lists and maps.
final class HuntReader {
    private int $pos=0;
    public function __construct(private string $raw){}
    private function take(int $n):string {
        huntCheck($n>=0&&$n<=strlen($this->raw)-$this->pos);
        $this->pos+=$n;
        return substr($this->raw,$this->pos-$n,$n);
    }
    public function value(int $depth=0){
        huntCheck($depth<10);
        $b=ord($this->take(1));$type=$b>>5;$n=$b&31;
        huntCheck($n<=26);
        if($n>=24)$n=unpack([24=>'C',25=>'n',26=>'N'][$n],$this->take(1<<($n-24)))[1];
        if(!$type)return $n;
        if($type===2)return (object)['bytes'=>$this->take($n)];
        if($type===3){$s=$this->take($n);huntCheck(preg_match('//u',$s)===1);return $s;}
        huntCheck(($type===4||$type===5)&&$n<=256);
        $a=[];
        while($n--){
            $k=$type===4?count($a):$this->value($depth+1);
            huntCheck($type===4||(is_string($k)&&preg_match('/^[a-zA-Z]+$/D',$k)&&!isset($a[$k])));
            $a[$k]=$this->value($depth+1);
        }
        return $type===4?$a:(object)$a;
    }
    public function done():bool{return strlen($this->raw)===$this->pos;}
}
function huntFund(string $id,string $token,int $amount):array {
    huntCheck(function_exists('sodium_crypto_secretbox'),'Encryption unavailable. Funding disabled.');
    $token=preg_replace('/^cashu:/','',trim($token));
    huntCheck(strlen($token)<=32768&&preg_match('/^cashuB([A-Za-z0-9_-]+)={0,2}$/D',$token,$m)===1);
    $raw=base64_decode(strtr($m[1],'-_','+/'),true);
    huntCheck(is_string($raw)&&rtrim(strtr(base64_encode($raw),'+/','-_'),'=')===$m[1]);
    $r=new HuntReader($raw);$v=$r->value();
    huntCheck($r->done()&&($v->u??null)==='sat'&&is_string($v->m??null)&&filter_var($v->m,FILTER_VALIDATE_URL)&&str_starts_with($v->m,'https://')&&!str_contains($v->m,'@')&&is_array($v->t??null));
    $total=0;$tags=[];
    foreach($v->t as $g){
        huntCheck(is_string($g->i->bytes??null)&&in_array(strlen($g->i->bytes),[8,33],true)&&is_array($g->p??null)&&count($g->p)>0);
        foreach($g->p as $p){
            $s=$p->s??null;$c=$p->c->bytes??null;
            huntCheck(is_string($s)&&trim($s)!==''&&!str_starts_with(ltrim($s),'[')&&!isset($p->w)&&!isset($p->si)&&is_string($c)&&strlen($c)===33&&in_array(ord($c[0]),[2,3],true)&&is_int($p->a??null)&&$p->a>0);
            $tag=hash_hmac('sha256',$s,huntKey('proof'));
            huntCheck(!isset($tags[$tag]));$tags[$tag]=true;$total+=$p->a;
        }
    }
    huntCheck($total===$amount);
    $nonce=random_bytes(24);
    return ['box'=>base64_encode($nonce.sodium_crypto_secretbox($token,$nonce,huntKey($id))),'tags'=>array_keys($tags)];
}
function huntOptions():array {
    $r=bb_rules();
    return ['badges'=>array_diff_key(array_column($r['achievements'],'name','id'),array_flip(['teamPlayer','cleanPasser','ballHawk'])),'chips'=>array_column($r['chips'],'name','id')];
}
function huntCreate(array $b):array {
    $opt=huntOptions();
    foreach(['title'=>60,'clue'=>240] as $k=>$n)huntCheck(is_string($b[$k]??null)&&strlen($b[$k])<=$n&&($k==='clue'||trim($b[$k])!==''),'Check title and clue length.');
    foreach(['amount'=>[1,1000000],'taps'=>[1,60],'forms'=>[0,200],'level'=>[0,100],'tier'=>[0,4]] as $k=>[$min,$max])
        huntCheck(is_int($b[$k]??null)&&$b[$k]>=$min&&$b[$k]<=$max,'Invalid '.$k);
    huntCheck(is_string($b['badge']??null)&&isset($opt['badges'][$b['badge']])&&is_array($b['chips']??null)&&count($b['chips'])<=2,'Choose a medal and up to two chips.');
    foreach($b['chips'] as $chip)huntCheck(is_string($chip)&&isset($opt['chips'][$chip]),'Unknown chip.');
    huntCheck(count(array_unique($b['chips']))===count($b['chips'])&&is_bool($b['practice']??null),'Check mode and chip choices.');
    $h=array_intersect_key($b,array_flip(['title','clue','amount','practice','badge','taps','forms','level','tier','chips']));
    $h+=['id'=>bin2hex(random_bytes(16)),'status'=>'paused','created'=>bb_now(),'epoch'=>0];
    if(!$h['practice']){
        huntCheck(($b['verified']??false)===true&&is_string($b['token']??null),'Verify your prize in your wallet first.');
        $h+=huntFund($h['id'],$b['token'],$h['amount']);
    }else huntCheck(empty($b['token']),'Remove the token for a rehearsal.');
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
    if($op==='admin'){
        huntCheck($admin,'Access denied.');
        $cmd=$b['cmd']??'read';
        if($cmd!=='read'){
            huntCheck(($b['id']??null)===$id,'Refresh the dashboard first.');
            if($cmd==='create'){
                huntCheck($new!==null&&!in_array($h['status']??'',['paused','active']),'Close the previous hunt first.');
                foreach($rows as $prior)huntCheck(!array_intersect($prior['tags']??[],$new['tags']??[]),'A proof was already used. Supply a fresh token.');
                $rows[$new['id']]=$new;
            }else{
                $state=$h['status']??'';
                huntCheck(in_array($cmd,['active'=>['paused','retired'],'paused'=>['active','retired']][$state]??[],true)&&($b['epoch']??null)===$h['epoch'],'Refresh the dashboard first.');
                if($cmd==='active'&&!$h['practice']){
                    $sealed=base64_decode($h['box'],true);
                    huntCheck(sodium_crypto_secretbox_open(substr($sealed,24),substr($sealed,0,24),huntKey($id))!==false,'Cannot open the sealed prize. Activation blocked.');
                }
                $rows[$id]['status']=$cmd;$rows[$id]['epoch']++;
                if($cmd==='retired')unset($rows[$id]['box']);
            }
        }
        return huntOptions()+['history'=>array_map(fn($x)=>array_diff_key($x,['box'=>1,'tags'=>1]),array_reverse(array_values($rows))),'defaults'=>['badge'=>'species','amount'=>21000,'taps'=>21,'forms'=>21,'level'=>21,'tier'=>1,'chips'=>['pulse','shield']]];
    }
    $public=array_flip(['id','title','clue','amount','practice']);
    if($op==='reveal'){
        $win=$rows[(string)($b['id']??'')]??[];
        huntCheck(($win['winner']??null)===$uid&&isset($win['box']),'Prize unavailable.');
        $bytes=base64_decode($win['box'],true);
        $token=sodium_crypto_secretbox_open(substr($bytes,24),substr($bytes,0,24),huntKey($win['id']));
        if($token===false)throw new RuntimeException();
        return ['token'=>$token];
    }
    $live=$h&&$h['status']==='active'&&(!$h['practice']||$admin);
    if($op==='view'){
        $wins=[];
        foreach(array_reverse($rows) as $x)if(($x['winner']??null)===$uid&&!$x['practice'])$wins[]=array_intersect_key($x,$public);
        return ['live'=>$live?array_intersect_key($h,$public):null,'wins'=>$wins];
    }
    huntCheck($op==='tap'&&$live&&($b['id']??null)===$id,'This hunt is closed. Reopen Medals.');
    $badge=$b['badge']??null;
    huntCheck(is_string($badge)&&isset(huntOptions()['badges'][$badge]),'Invalid medal.');
    $now=bb_now();$key=$uid.':'.$id.':'.$h['epoch'].':'.$badge;
    $prev=$_SESSION['treasure241']??[];
    $same=($prev['key']??null)===$key&&$now-$prev['at']<=10000&&($b['chain']??null)===$prev['chain'];
    $n=$same?$prev['n']+1:1;
    $chain=bin2hex(random_bytes(16));
    $_SESSION['treasure241']=['key'=>$key,'at'=>$now,'chain'=>$chain,'n'=>$n];
    if($n%$h['taps']===0&&$badge===$h['badge']&&huntEligible($h,json_decode(bb_save_row($uid)['state_json'],true,64,JSON_THROW_ON_ERROR))){
        $rows[$id]['winner']=$uid;$rows[$id]['wonAt']=$now;$rows[$id]['status']='won';
        return ['won'=>array_intersect_key($h,$public)];
    }
    return ['chain'=>$chain];
}
function bb241_dispatch(string $action,string $method,array $u):void {
    $op=substr($action,9);$uid=$u['id'];$admin=bb155_admin($u);
    if(!in_array($op,['admin','view','tap','reveal'],true)||($op==='admin'&&!$admin))bb_error('Access denied.',403);
    $b=$op==='view'?[]:bb_body(40000);
    if($op==='view')bb_rate('hunt-view',$uid,120,60);
    if($op!=='view')bb_rate('hunt-'.$op,$uid,$op==='tap'?180:20,60);
    $new=$op==='admin'&&($b['cmd']??'')==='create'?huntCreate($b):null;
    $result=huntStore(fn(&$rows)=>huntRun($rows,$op,$b,$uid,$admin,$new));
    bb_json(['ok'=>true]+$result);
}
