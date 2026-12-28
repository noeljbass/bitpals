<?php
// Local development only. Never install into an existing database.
if(PHP_SAPI!=='cli')exit(1);
$dir=__DIR__.'/.byte-buddy-private';
if(file_exists($dir))throw new RuntimeException('Private directory already exists. Keeping it untouched.');
umask(0077);
mkdir($dir,0700);
mkdir($dir.'/sessions',0700);
mkdir($dir.'/mail',0700);
$key=sodium_crypto_sign_keypair();
$config=[
 'dsn'=>'sqlite:'.$dir.'/local.sqlite',
 'sign_secret'=>base64_encode(sodium_crypto_sign_secretkey($key)),
 'sign_public'=>base64_encode(sodium_crypto_sign_publickey($key)),
 'rate_secret'=>bin2hex(random_bytes(32)),
 'session_path'=>$dir.'/sessions','secure_cookies'=>false,
 'origin'=>'http://localhost:8077',
 'mail_from'=>'test@example.invalid','mail_transport'=>'capture','mail_capture'=>$dir.'/mail',
 'admin_user_id'=>'','admin_username'=>'','premium_test_user_ids'=>[],'nostlet_gift_sha256'=>''
];
file_put_contents($dir.'/config.php','<?php return '.var_export($config,true).';');
putenv('BB_CONFIG='.$dir.'/config.php');
putenv('BB_SITE_PATH='.__DIR__.'/public');
require __DIR__.'/public/api/bootstrap.php';
$db=bb_db();
$db->exec(file_get_contents(__DIR__.'/tests/schema.sqlite.sql'));
bb175_install();bb176_install();
foreach(['admin155','cup141','news150','playbooks147'] as $schema){
 $sql=file_get_contents(__DIR__.'/public/api/'.$schema.'-schema.sql');
 $db->exec(preg_replace('/ ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci/','',$sql));
}
echo "Local database initialized. Run both CLI installers in README.md next.\n";
