<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require (getenv('BB_SITE_PATH')?:dirname(__DIR__)).'/api/bootstrap.php';
$db=bb_db();$mysql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';$suffix=$mysql?' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin':'';
$db->exec('CREATE TABLE IF NOT EXISTS bb115_codes (user_id VARCHAR(32) PRIMARY KEY,code VARCHAR(24) NOT NULL UNIQUE,created_at BIGINT NOT NULL)'.$suffix);
$db->exec('CREATE TABLE IF NOT EXISTS bb115_referrals (referred_id VARCHAR(32) PRIMARY KEY,referrer_id VARCHAR(32) NOT NULL,created_at BIGINT NOT NULL)'.$suffix);
$db->exec('CREATE TABLE IF NOT EXISTS bb115_grants (beneficiary_id VARCHAR(32) NOT NULL,referred_id VARCHAR(32) NOT NULL,amount INTEGER NOT NULL,created_at BIGINT NOT NULL,applied_at BIGINT,PRIMARY KEY(beneficiary_id,referred_id))'.$suffix);
foreach(['CREATE INDEX bb115_referrals_owner ON bb115_referrals (referrer_id)','CREATE INDEX bb115_grants_pending ON bb115_grants (beneficiary_id,applied_at)'] as $sql)try{$db->exec($sql);}catch(PDOException $e){$exists=$mysql&&(int)($e->errorInfo[1]??0)===1061||!$mysql&&str_contains($e->getMessage(),'already exists');if(!$exists)throw $e;}
echo "Referral code, signup and reward ledgers installed.\n";
