<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$nonce=base64_encode(random_bytes(18));
header("Content-Security-Policy: default-src 'self'; script-src 'nonce-$nonce'; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
function safeText($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
try{
    if(($_SERVER['HTTPS']??'')!=='on'||$_SERVER['HTTP_HOST']!=='bitpals.net')throw new RuntimeException();
    $dir=dirname(__DIR__,2).'/private/bitpals-bastionpay';
    require "$dir/player.php";
    $uid=playerForShop();
    $browser=$_COOKIE['__Host-Tickets']??'';
    if(!preg_match('/^[a-f0-9]{64}$/D',$browser)){
        $browser=bin2hex(random_bytes(32));
        setcookie('__Host-Tickets',$browser,['expires'=>time()+2592000,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
    }
    $owner=hash('sha256',$uid?'account:'.$uid:'browser:'.$browser);
    $csrf=hash_hmac('sha256',$owner,$browser);
    $topics=['Lightning payment','Cash payment','Premium missing','Account access','Save or progress','Game issue','Other'];
    $database=new PDO("sqlite:$dir/support.sqlite");
    $database->exec('PRAGMA busy_timeout=2000');
    $run=static function($sql,...$args)use($database){$s=$database->prepare($sql);$s->execute($args);return $s;};
    if($_SERVER['REQUEST_METHOD']==='POST'){
        $topic=$_POST['topic']??'';
        $text=trim($_POST['message']??'');
        if(!hash_equals($csrf,$_POST['csrf']??'')||!in_array($topic,$topics,true)||strlen($text)>2000||!preg_match('//u',$text))throw new RuntimeException();
        $ip=hash_hmac('sha256',$_SERVER['REMOTE_ADDR'],file_get_contents("$dir/ticket.key"));
        $database->exec('BEGIN IMMEDIATE');
        // Serialize retries with inserts, including concurrent submissions from the same browser.
        $existing=$run('SELECT id FROM tickets WHERE owner=? AND topic=? AND message=? AND created>=? ORDER BY created DESC LIMIT 1',$owner,$topic,$text,time()-300)->fetchColumn();
        if($existing!==false){
            $database->exec('COMMIT');
            header('Location: /support/ticket.php?submitted='.$existing,true,303);exit;
        }
        if($run('SELECT count(*) FROM tickets WHERE (owner=? OR ip=?) AND created>?',$owner,$ip,time()-3600)->fetchColumn()>=5){
            $database->exec('ROLLBACK');http_response_code(429);exit('Please try later or email info@bitpals.net.');
        }
        $id=strtoupper(bin2hex(random_bytes(6)));
        $run('INSERT INTO tickets(id,owner,player,ip,created,topic,message) VALUES(?,?,?,?,?,?,?)',$id,$owner,$uid,$ip,time(),$topic,$text);
        $database->exec('COMMIT');
        // Send only allowlisted metadata. A mail failure must never undo an accepted ticket.
        try{
            $sent=@mail('info@bitpals.net','[BitPals support] '.$topic.' #'.$id,
                "New BitPals ticket #$id\nTopic: $topic\nOpen BitPals support in the Bastion Pay admin dashboard to read and reply.",
                'From: BitPals Support <info@bitpals.net>');
        }catch(Throwable){$sent=false;}
        if(!$sent)error_log('BitPals ticket alert failed #'.$id);
        header('Location: /support/ticket.php?submitted='.$id,true,303);exit;
    }
    $rows=$run('SELECT id,topic,reply,created FROM tickets WHERE owner=? ORDER BY created DESC LIMIT 20',$owner)->fetchAll();
}catch(Throwable){http_response_code(400);exit('Unable to load tickets. Reload the form or contact info@bitpals.net.');}
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>BitPals support</title><link rel="stylesheet" href="/assets/site.css?v=11">
<style>main{max-width:38rem;margin:4vh auto;padding:20px}textarea,select{display:block;width:100%;font:inherit;padding:12px;border-radius:10px;margin:8px 0 18px}article{padding:14px;background:#fff;border-radius:12px;margin:12px 0;overflow-wrap:anywhere}</style>
<main><a href="/play/">Back to BitPals</a><h1>Support</h1>
<?php foreach($rows as $row):?><article>
<strong><?=$row['id']===($_GET['submitted']??'')?'Ticket submitted · ':''?>#<?=safeText($row['id'])?> · <?=safeText($row['topic'])?></strong>
<p><?=safeText($row['reply']?:'Waiting for support')?></p></article><?php endforeach?>
<p>Check here for replies <?=$uid?'when signed in.':'on this browser. Sign in before submitting for account help.'?></p>
<form method="post" action="/support/ticket.php"><input type="hidden" name="csrf" value="<?=$csrf?>">
<label>What went wrong?<select name="topic"><?php foreach($topics as $topic):?><option><?=safeText($topic)?></option><?php endforeach?></select></label>
<p>Ask a grown-up to help. Include the order reference if available. Never send passwords, personal details, recovery words or payment codes.</p>
<label>Details (optional)<textarea name="message" rows="5" maxlength="500"></textarea></label>
<button class="button">Submit ticket</button></form><script nonce="<?=$nonce?>">
const ticketForm=document.querySelector('form'),send=ticketForm.querySelector('button');
ticketForm.addEventListener('submit',event=>{
 if(send.disabled){event.preventDefault();return}
 send.disabled=true;send.textContent='Submitting…';
});
window.addEventListener('pageshow',()=>{send.disabled=false;send.textContent='Submit ticket'});
</script><p><a href="/support/">Other ways to contact us</a></p></main></html>
