<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET,POST,OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$dbHost='localhost'; $dbName='khmail'; $dbUser='khmail'; $dbPass='19950102'; $ADMIN_TOKEN='khmail_admin';
function ok($data=array()){echo json_encode(array('code'=>0,'message'=>'ok','data'=>$data,'request_id'=>date('YmdHis').mt_rand(1000,9999)),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function fail($m,$e=''){echo json_encode(array('code'=>1,'message'=>$m,'error'=>$e,'data'=>null,'request_id'=>date('YmdHis').mt_rand(1000,9999)),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function input($k,$d=''){if(isset($_GET[$k]))return $_GET[$k]; if(isset($_POST[$k]))return $_POST[$k]; $r=file_get_contents('php://input'); if($r){$j=json_decode($r,true); if(is_array($j)&&isset($j[$k]))return $j[$k];} return $d;}
function admin_check(){global $ADMIN_TOKEN; if(input('token','')!==$ADMIN_TOKEN) fail('BAD_TOKEN');}
try{$pdo=new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8",$dbUser,$dbPass,array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC));}catch(Exception $e){fail('DB_CONNECT_FAILED',$e->getMessage());}
$path=trim(input('path','health'),'/');

if($path==='health') ok(array('system'=>'GoodMall Package 71-80 Native API','native_first'=>true,'version'=>'pkg71-80-native'));

if($path==='progress'){
  $items=$pdo->query("SELECT * FROM native_pkg71_80_progress ORDER BY package_no ASC")->fetchAll();
  $sum=0;$cnt=0; foreach($items as $r){$sum+=intval($r['progress_percent']);$cnt++;}
  ok(array('avg_progress'=>$cnt?round($sum/$cnt,2):0,'items'=>$items));
}

if($path==='domain/checks') ok(array('items'=>$pdo->query("SELECT * FROM native_domain_checks ORDER BY id ASC")->fetchAll()));
if($path==='security/headers') ok(array('items'=>$pdo->query("SELECT * FROM native_security_headers ORDER BY id ASC")->fetchAll()));
if($path==='backup/drills') ok(array('items'=>$pdo->query("SELECT * FROM native_backup_drills ORDER BY id DESC LIMIT 50")->fetchAll()));
if($path==='log/rules') ok(array('items'=>$pdo->query("SELECT * FROM native_log_monitor_rules ORDER BY id ASC")->fetchAll()));
if($path==='callback/security') ok(array('items'=>$pdo->query("SELECT * FROM native_callback_security_rules ORDER BY channel_key,id ASC")->fetchAll()));
if($path==='app/permissions') ok(array('items'=>$pdo->query("SELECT * FROM native_app_permission_checks ORDER BY platform,id ASC")->fetchAll()));
if($path==='policy/pages') ok(array('items'=>$pdo->query("SELECT page_key,page_name,route_path,status,updated_at FROM native_policy_pages ORDER BY id ASC")->fetchAll()));
if($path==='dashboard/widgets') ok(array('items'=>$pdo->query("SELECT * FROM native_dashboard_widgets ORDER BY id ASC")->fetchAll()));
if($path==='prelaunch/acceptance') ok(array('items'=>$pdo->query("SELECT * FROM native_prelaunch_acceptance ORDER BY id ASC")->fetchAll()));

if($path==='dashboard/summary'){
  admin_check();
  $map=array('orders'=>'native_orders','packages'=>'native_packages','users'=>'native_users','wallets'=>'native_wallets','merchants'=>'native_merchants','bugs'=>'native_beta_bugs');
  $data=array();
  foreach($map as $k=>$t){ try{$data[$k]=intval($pdo->query("SELECT COUNT(*) FROM {$t}")->fetchColumn());}catch(Exception $e){$data[$k]=0;} }
  ok($data);
}

fail('ROUTE_NOT_FOUND',$path);
