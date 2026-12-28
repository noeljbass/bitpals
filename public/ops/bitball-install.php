<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$site=getenv('BB_SITE_PATH')?:dirname(__DIR__);require $site.'/api/bootstrap.php';
$sql=<<<'SQL'
CREATE TABLE IF NOT EXISTS bb67_bitball_rooms (id CHAR(32) PRIMARY KEY,creator_id CHAR(32) NOT NULL,partner_id CHAR(32) NULL,request_id CHAR(36) NOT NULL,status VARCHAR(16) NOT NULL,data_json LONGTEXT NOT NULL,created_at BIGINT NOT NULL,updated_at BIGINT NOT NULL,expires_at BIGINT NOT NULL,UNIQUE (creator_id,request_id),INDEX bitball_partner (partner_id,created_at),INDEX bitball_expiry (expires_at),FOREIGN KEY (creator_id) REFERENCES bb9_users(id) ON DELETE CASCADE,FOREIGN KEY (partner_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;
$db=bb_db();$db->exec($sql);$mysql=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';$columns=$mysql?array_column($db->query('SHOW COLUMNS FROM bb67_bitball_rooms')->fetchAll(),'Field'):array_column($db->query('PRAGMA table_info(bb67_bitball_rooms)')->fetchAll(),'name');
if($columns!==['id','creator_id','partner_id','request_id','status','data_json','created_at','updated_at','expires_at'])throw new RuntimeException('Unexpected Bit Ball table schema');
echo json_encode(['ok'=>true,'table'=>'bb67_bitball_rooms','rows'=>(int)$db->query('SELECT COUNT(*) FROM bb67_bitball_rooms')->fetchColumn()])."\n";
