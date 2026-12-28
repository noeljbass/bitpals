<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require (getenv('BB_SITE_PATH')?:dirname(__DIR__)).'/api/bootstrap.php';
$db=bb_db();$mysql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';$suffix=$mysql?' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin':'';
$db->exec("CREATE TABLE IF NOT EXISTS bb106_orders (id VARCHAR(32) PRIMARY KEY,user_id VARCHAR(32) NOT NULL,mode VARCHAR(8) NOT NULL,price_id VARCHAR(255) NOT NULL,amount INTEGER NOT NULL,currency VARCHAR(3) NOT NULL,status VARCHAR(16) NOT NULL,session_id VARCHAR(255) UNIQUE,payment_intent VARCHAR(255) UNIQUE,refunded_amount INTEGER NOT NULL DEFAULT 0,dispute_status VARCHAR(40) NOT NULL DEFAULT '',paid_at BIGINT,checked_at BIGINT NOT NULL DEFAULT 0,created_at BIGINT NOT NULL,updated_at BIGINT NOT NULL)".$suffix);
$db->exec("CREATE TABLE IF NOT EXISTS bb106_events (event_id VARCHAR(255) NOT NULL,mode VARCHAR(8) NOT NULL,event_type VARCHAR(100) NOT NULL,processed_at BIGINT NOT NULL,PRIMARY KEY(event_id,mode))".$suffix);
try{$db->exec('CREATE INDEX bb106_orders_owner ON bb106_orders (user_id,mode,status)');}catch(PDOException $e){$exists=$mysql&&(int)($e->errorInfo[1]??0)===1061||!$mysql&&str_contains($e->getMessage(),'already exists');if(!$exists)throw $e;}
echo "Installed billing orders and webhook receipts.
";
