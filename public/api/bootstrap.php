<?php

declare(strict_types=1);

ini_set('display_errors','0');

require_once __DIR__.'/engine10.php';

require_once __DIR__.'/engine11.php';

require_once __DIR__.'/engine12.php';

require_once __DIR__.'/engine13.php';

require_once __DIR__.'/engine14.php';

require_once __DIR__.'/engine15.php';

require_once __DIR__.'/engine16.php';

require_once __DIR__.'/engine17.php';

require_once __DIR__.'/engine18.php';

require_once __DIR__.'/engine19.php';

require_once __DIR__.'/engine20.php';

require_once __DIR__.'/engine21.php';

require_once __DIR__.'/engine22.php';

require_once __DIR__.'/engine23.php';
require_once __DIR__.'/engine24.php';
require_once __DIR__.'/engine25.php';
require_once __DIR__.'/engine26.php';
require_once __DIR__.'/engine27.php';
require_once __DIR__.'/engine28.php';
require_once __DIR__.'/engine29.php';
require_once __DIR__.'/engine30.php';
require_once __DIR__.'/engine31.php';
require_once __DIR__.'/engine32.php';
require_once __DIR__.'/engine33.php';
require_once __DIR__.'/engine34.php';
require_once __DIR__.'/engine35.php';
require_once __DIR__.'/engine36.php';
require_once __DIR__.'/engine37.php';
require_once __DIR__.'/engine38.php';
require_once __DIR__.'/hourly89.php';
require_once __DIR__.'/engine39.php';
require_once __DIR__.'/engine40.php';
require_once __DIR__.'/engine41.php';
require_once __DIR__.'/engine42.php';
require_once __DIR__.'/engine43.php';
require_once __DIR__.'/engine44.php';
require_once __DIR__.'/engine45.php';
require_once __DIR__.'/engine46.php';
require_once __DIR__.'/engine47.php';
require_once __DIR__.'/engine48.php';
require_once __DIR__.'/engine49.php';
require_once __DIR__.'/engine50.php';
require_once __DIR__.'/bytes247.php';
require_once __DIR__.'/market248.php';
require_once __DIR__.'/premium102.php';
require_once __DIR__.'/billing106.php';
require_once __DIR__.'/referrals115.php';
require_once __DIR__.'/engine.php';
require_once __DIR__.'/habitats.php';
require_once __DIR__.'/rewards84.php';
require_once __DIR__.'/wearables84.php';
require_once __DIR__.'/competitions87.php';
require_once __DIR__.'/cup141.php';
require_once __DIR__.'/dexterity89.php';

require_once __DIR__.'/account-security.php';
require_once __DIR__.'/diagnostics.php';
require_once __DIR__.'/parents.php';
require_once __DIR__.'/operations.php';
require_once __DIR__.'/history175.php';
require_once __DIR__.'/db-usage176.php';
require_once __DIR__.'/event-history.php';
require_once __DIR__.'/signup-privacy.php';

function bb_config(): array {static $c;if($c)return $c;$file=getenv('BB_CONFIG')?:dirname(__DIR__,2).'/.byte-buddy-private/config.php';if(!is_file($file))throw new RuntimeException('Service configuration missing.');return $c=require $file;}

function bb_db(): PDO {static $db;if($db)return $db;$c=bb_config();$db=new PDO($c['dsn'],$c['db_user']??null,$c['db_password']??null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);if($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'){$db->exec('PRAGMA foreign_keys=ON');$db->exec('PRAGMA busy_timeout=5000');}return $db;}

function bb_now(): int {return (int)floor(microtime(true)*1000);}

function bb_b64(string $s): string {return rtrim(strtr(base64_encode($s),'+/','-_'),'=');}

function bb_unb64(string $s): string {if(!preg_match('/^[A-Za-z0-9_-]*$/D',$s))throw new DomainException('Invalid signed code.');$v=base64_decode(strtr($s,'-_','+/'),true);if($v===false)throw new DomainException('Invalid signed code.');return $v;}

function bb_sign(array $payload): string {$json=json_encode($payload,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);$key=base64_decode(bb_config()['sign_secret'],true);return 'BB1.'.bb_b64($json).'.'.bb_b64(sodium_crypto_sign_detached($json,$key));}

function bb_unsign(string $token,string $kind): array {if(strlen($token)>($kind==='verified-save'?262144:16384))throw new DomainException('Invalid signed code.');$parts=explode('.',$token);if(count($parts)!==3||$parts[0]!=='BB1')throw new DomainException('Invalid signed code.');$data=bb_unb64($parts[1]);$sig=bb_unb64($parts[2]);if(strlen($sig)!==SODIUM_CRYPTO_SIGN_BYTES||!sodium_crypto_sign_verify_detached($sig,$data,base64_decode(bb_config()['sign_public'],true)))throw new DomainException('Signature does not match.');$p=json_decode($data,true,32,JSON_THROW_ON_ERROR);if(!is_array($p)||($p['kind']??'')!==$kind||!in_array($p['rules']??0,[9,10,11,12,13,14,15,16,17,18,19,20,21,22,23,24,25,26,27,28,29,30,31,32,33,34,35,36,37,38,39,40,41,42,43,44,45,46,47,48,49,50,51],true))throw new DomainException('Unsupported signed code.');return $p;}

function bb_json(array $value,int $status=200): never {if(preg_match('/^(arena-|boss-|trade-)/',(string)($_GET['action']??'')))$value=bb41_public($value);if(in_array($_GET['action']??'',['signup','login','sync','sync-merge','sync-continuation','boss-claim','arena-claim','diagnostics'],true)){$value['reference']=bb_support_ref();bb_diagnostic($value,$status);}http_response_code($status);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');echo json_encode($value,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;}

function bb_error(string $message,int $status=400,string $code='invalid_request'): never {bb_json(['ok'=>false,'error'=>$message,'code'=>$code],$status);}

function bb_session(): void {if(session_status()===PHP_SESSION_ACTIVE)return;$c=bb_config();if(!is_dir($c['session_path']))mkdir($c['session_path'],0700,true);session_save_path($c['session_path']);ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');ini_set('session.gc_maxlifetime','2592000');session_name('bb_sid');session_set_cookie_params(['lifetime'=>2592000,'path'=>'/','secure'=>$c['secure_cookies']??true,'httponly'=>true,'samesite'=>'Lax']);session_start();$_SESSION['csrf']??=bin2hex(random_bytes(24));if(isset($_SESSION['last_seen'])&&time()-$_SESSION['last_seen']>1209600){$_SESSION=[];session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(24));}$_SESSION['last_seen']=time();}

function bb_user(bool $required=true): ?array {if(empty($_SESSION['uid']))bb_device_restore();if(empty($_SESSION['uid'])){if($required)bb_error('Sign in to continue.',401,'auth_required');return null;}$q=bb_db()->prepare('SELECT id,username,auth_version,created_at FROM bb9_users WHERE id=?');$q->execute([$_SESSION['uid']]);$u=$q->fetch();if($u&&bb41_deleted($u['id'])){$GLOBALS['bb_deleted_session_uid']=$u['id'];unset($_SESSION['uid'],$_SESSION['auth_version']);bb_device_revoke();if($required)bb_error('This account was deleted.',410,'account_deleted');return null;}if(!$u||(int)$u['auth_version']!==($_SESSION['auth_version']??0)){unset($_SESSION['uid']);if($required)bb_error('Please sign in again.',401,'auth_required');return null;}if(!bb_device_touch($u))bb_device_issue($u);return $u;}

function bb_login(array $u): void {if(bb41_deleted($u['id']))bb_error('This account was deleted.',410,'account_deleted');session_regenerate_id(true);$_SESSION['uid']=$u['id'];$_SESSION['auth_version']=(int)$u['auth_version'];$_SESSION['csrf']=bin2hex(random_bytes(24));bb_device_issue($u);}

function bb_body(int $maxBytes=2000000): array {if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST')bb_error('Use POST for this action.',405);$origin=$_SERVER['HTTP_ORIGIN']??null;if($origin!==null&&!in_array($origin,bb_config()['allowed_origins']??[bb_config()['origin']],true))bb_error('Request origin rejected.',403);if(($_SERVER['HTTP_SEC_FETCH_SITE']??'')==='cross-site')bb_error('Cross-site request rejected.',403);if(!hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF_TOKEN']??''))bb_error('Refresh the page and try again.',403,'csrf');if((int)($_SERVER['CONTENT_LENGTH']??0)>$maxBytes)bb_error('Upload is too large.',413);$raw=file_get_contents('php://input',false,null,0,$maxBytes+1);if(strlen($raw)>$maxBytes)bb_error('Upload is too large.',413);$body=json_decode($raw,true,64,JSON_THROW_ON_ERROR);if(!is_array($body))bb_error('Invalid request.');bb_diagnostic_body($body);return $body;}

function bb_rate(string $scope,string $identity,int $limit,int $window,?string $message=null): void {$key=hash_hmac('sha256',$scope.':'.$identity,bb_config()['rate_secret']);$bucket=(int)floor(time()/$window);$db=bb_db();$rateMarker=$key.':'.$bucket;if(($GLOBALS['bb47_attempt']??0)>0&&isset($GLOBALS['bb47_committed_rates'][$rateMarker]))return;$outsideTransaction=!$db->inTransaction();$driver=$db->getAttribute(PDO::ATTR_DRIVER_NAME);if($driver==='sqlite')$sql='INSERT INTO bb9_rate_limits (bucket_key,bucket,hits,expires_at) VALUES (?,?,1,?) ON CONFLICT(bucket_key,bucket) DO UPDATE SET hits=hits+1';else $sql='INSERT INTO bb9_rate_limits (bucket_key,bucket,hits,expires_at) VALUES (?,?,1,?) ON DUPLICATE KEY UPDATE hits=hits+1';$db->prepare($sql)->execute([$key,$bucket,time()+$window*2]);$q=$db->prepare('SELECT hits FROM bb9_rate_limits WHERE bucket_key=? AND bucket=?');$q->execute([$key,$bucket]);if((int)$q->fetchColumn()>$limit){header('Retry-After: '.($window-time()%$window));bb_error($message!==null?$message.' Try again in '.max(1,(int)ceil(($window-time()%$window)/60)).' minute(s).':'Too many attempts. Please try again later.',429,'rate_limit');}if($outsideTransaction)$GLOBALS['bb47_committed_rates'][$rateMarker]=true;if(random_int(1,100)===1)$db->prepare('DELETE FROM bb9_rate_limits WHERE expires_at<?')->execute([time()]);}

function bb_login_failures(string $scope,string $identity,int $limit,int $window,bool $record=false): void {$db=bb_db();$key=hash_hmac('sha256',$scope.':'.$identity,bb_config()['rate_secret']);$bucket=(int)floor(time()/$window);$q=$db->prepare('SELECT hits FROM bb9_rate_limits WHERE bucket_key=? AND bucket=?');$q->execute([$key,$bucket]);if((int)$q->fetchColumn()>=$limit){header('Retry-After: '.($window-time()%$window));bb_error('Several sign-ins failed. Try again in '.max(1,(int)ceil(($window-time()%$window)/60)).' minute(s), or use password recovery.',429,'rate_limit');}if($record)bb_rate($scope,$identity,$limit,$window);}
function bb_password(string $password): string {if(strlen($password)<10||strlen($password)>72)throw new DomainException('Use a password between 10 and 72 bytes.');return defined('PASSWORD_ARGON2ID')?password_hash($password,PASSWORD_ARGON2ID,['memory_cost'=>32768,'time_cost'=>3,'threads'=>1]):password_hash($password,PASSWORD_BCRYPT,['cost'=>12]);}

function bb_save_row(string $uid,bool $lock=false): array {$sql='SELECT * FROM bb9_saves WHERE user_id=?';if($lock&&bb_db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql')$sql.=' FOR UPDATE';$q=bb_db()->prepare($sql);$q->execute([$uid]);$s=$q->fetch();if(!$s)throw new RuntimeException('Account save missing.');if($lock){bb_sync_checkpoint($s);$state=json_decode($s['state_json'],true,64,JSON_THROW_ON_ERROR);if(($state['rulesVersion']??0)>=22){bb_daily_scans($state,bb_now());$json=bb_state_json($state);if($json!==$s['state_json']){$s['state_json']=$json;$s['revision']=(int)$s['revision']+1;$s['updated_at']=bb_now();bb_db()->prepare('UPDATE bb9_saves SET state_json=?,revision=?,updated_at=? WHERE user_id=?')->execute([$json,$s['revision'],$s['updated_at'],$uid]);}}}return $s;}

function bb_legacy_ownership(string $uid,array $state,int $revision): array {$db=bb_db();$out=[];foreach($state['roster'] as $pet){$q=$db->prepare('SELECT id FROM bb9_pets WHERE user_id=? AND species=?');$q->execute([$uid,$pet['species']]);$id=$q->fetchColumn();if(!$id){$id=bin2hex(random_bytes(16));$db->prepare('INSERT INTO bb9_pets (id,user_id,species,profile_json,revision,created_at) VALUES (?,?,?,?,?,?)')->execute([$id,$uid,$pet['species'],json_encode($pet,JSON_THROW_ON_ERROR),$revision,bb_now()]);}else $db->prepare('UPDATE bb9_pets SET profile_json=?,revision=? WHERE id=? AND user_id=?')->execute([json_encode($pet,JSON_THROW_ON_ERROR),$revision,$id,$uid]);$out[]=['id'=>$id,'species'=>$pet['species']];}return $out;}

function bb_pack(array $row,bool $refresh=true): array {$row=bb115_deliver($row['user_id'],$row);bb_sync_checkpoint($row);$state=json_decode($row['state_json'],true,64,JSON_THROW_ON_ERROR);$pets=[];if(bb_db()->inTransaction()&&$refresh)$pets=bb_ownership($row['user_id'],$state,(int)$row['revision']);else{$table=($state['collectionVersion']??0)===2?'bb11_pets':'bb9_pets';$q=bb_db()->prepare('SELECT id,species FROM '.$table.' WHERE user_id=?');$q->execute([$row['user_id']]);$pets=$q->fetchAll();}$stamp=bb_now();$cert=bb_sign(['kind'=>'verified-save','rules'=>(int)($state['rulesVersion']??9),'uid'=>$row['user_id'],'revision'=>(int)$row['revision'],'stateHash'=>hash('sha256',$row['state_json']),'issuedAt'=>$stamp,'pets'=>array_map(function($p)use($state){$stats=($state['progressionVersion']??0)===3?(($state['rulesVersion']??9)>=13?(($state['rulesVersion']??9)===24?bb24_combat($p):bb_combat($p,$state)):(($state['rulesVersion']??9)===12?bb12_combat($p):bb11_combat($p))):array_intersect_key($p,array_flip(['hp','attack','defense','discipline']));return ['species'=>$p['species'],'name'=>$p['name'],'stage'=>$p['evolutionSeen']]+$stats;},$state['roster'])]);$ticket=bb_sign(['kind'=>'sync-ticket','foodRoll'=>276,'rules'=>(int)($state['rulesVersion']??9),'uid'=>$row['user_id'],'revision'=>(int)$row['revision'],'stream'=>$row['stream_nonce'],'nextSeq'=>(int)$row['next_seq'],'issuedAt'=>(int)$row['stream_started'],'calendarDay'=>bb_calendar_day($stamp),'premium'=>bb102_premium($row['user_id'])]);return ['cupLocks'=>bb141_locks($row['user_id']),'access'=>bb102_access($row['user_id'])+['wallet'=>bb247_summary($row['user_id'])],'privacy'=>bb57_privacy($row['user_id']),'state'=>bb_state_public($state),'revision'=>(int)$row['revision'],'nextSeq'=>(int)$row['next_seq'],'stream'=>$row['stream_nonce'],'ticket'=>$ticket,'certificate'=>$cert,'ownership'=>$pets,'lastActionAt'=>(int)$row['last_action_at'],'updatedAt'=>(int)$row['updated_at'],'publicKey'=>bb_config()['sign_public']];}



function bb_migration_ids(string $uid,array $s): array {if(($s['collectionVersion']??0)===2)return [];$q=bb_db()->prepare('SELECT id,species FROM bb9_pets WHERE user_id=?');$q->execute([$uid]);$ids=[];foreach($q->fetchAll() as $p)$ids[$p['species']]=$p['id'];foreach($s['roster'] as $p)$ids[$p['species']]??=bin2hex(random_bytes(16));return $ids;}

function bb_ownership(string $uid,array $s,int $revision): array {if(($s['collectionVersion']??0)!==2)return bb_legacy_ownership($uid,$s,$revision);$db=bb_db();$out=[];$ids=array_column($s['roster'],'instanceId');if($ids){$q=$db->prepare('SELECT id FROM bb21_retired_pets WHERE id IN ('.implode(',',array_fill(0,count($ids),'?')).')');$q->execute($ids);if($q->fetchColumn())throw new DomainException('A consumed pet identity cannot be restored.');}foreach($s['roster'] as $p){$id=$p['instanceId'];if(!preg_match('/^[a-f0-9]{32}$/D',$id))throw new DomainException('Invalid pet identity.');$q=$db->prepare('SELECT user_id FROM bb11_pets WHERE id=?');$q->execute([$id]);$owner=$q->fetchColumn();if($owner&&$owner!==$uid)throw new DomainException('Pet identity belongs to another account.');if($owner)$db->prepare('UPDATE bb11_pets SET profile_json=?,revision=? WHERE id=? AND user_id=?')->execute([json_encode($p,JSON_THROW_ON_ERROR),$revision,$id,$uid]);else $db->prepare('INSERT INTO bb11_pets (id,user_id,species,profile_json,revision,created_at) VALUES (?,?,?,?,?,?)')->execute([$id,$uid,$p['species'],json_encode($p,JSON_THROW_ON_ERROR),$revision,bb_now()]);$out[]=['id'=>$id,'species'=>$p['species']];}return $out;}



require_once __DIR__.'/calendar.php';
require_once __DIR__.'/sync.php';

