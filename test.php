<?php
if(PHP_SAPI!=='cli')exit(1);
putenv('BB_CONFIG='.__DIR__.'/.byte-buddy-private/config.php');
require __DIR__.'/public/api/bootstrap.php';
require_once __DIR__.'/public/api/admin155.php';
require_once __DIR__.'/public/api/premium102.php';
if(bb_db()->getAttribute(PDO::ATTR_DRIVER_NAME)!=='sqlite')throw new Exception('Use the local SQLite sandbox.');
if(bb155_admin([])||bb103_can_test(''))throw new Exception('Unexpected permissions.');
foreach(['cinder','moss','echo'] as $starter){
 $s=bb_fresh($starter);
 $saved=json_decode(bb_state_json($s),true,64,JSON_THROW_ON_ERROR);
 if($saved['species']!==$starter||empty($saved['food']))throw new Exception('Invalid starter');
 if(!str_starts_with(bb_sign(['state'=>$saved]),'BB1.'))throw new Exception('Save signing failed.');
}
echo "PASS starter saves, local signing and default access\n";
