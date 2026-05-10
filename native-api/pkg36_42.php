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
function no($p){return $p.date('YmdHis').mt_rand(1000,9999);}
try{$pdo=new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8",$dbUser,$dbPass,array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC));}catch(Exception $e){fail('DB_CONNECT_FAILED',$e->getMessage());}
$path=trim(input('path','health'),'/');

if($path==='health') ok(array('system'=>'GoodMall Package 36-42 Native API','native_first'=>true,'version'=>'pkg36-42-native'));

if($path==='progress'){
  $items=$pdo->query("SELECT * FROM native_pkg36_42_progress ORDER BY package_no ASC")->fetchAll();
  $sum=0;$cnt=0; foreach($items as $r){$sum+=intval($r['progress_percent']);$cnt++;}
  ok(array('avg_progress'=>$cnt?round($sum/$cnt,2):0,'items'=>$items));
}

if($path==='device/items'){
  $items=$pdo->query("SELECT * FROM native_device_test_items ORDER BY id ASC")->fetchAll();
  ok(array('items'=>$items));
}

if($path==='android/checks'){
  $items=$pdo->query("SELECT * FROM native_android_build_checks ORDER BY id ASC")->fetchAll();
  ok(array('items'=>$items));
}

if($path==='operation/acceptance'){
  $items=$pdo->query("SELECT * FROM native_operation_acceptance ORDER BY role_group,id ASC")->fetchAll();
  ok(array('items'=>$items));
}

if($path==='payment/templates'){
  $items=$pdo->query("SELECT channel_key,field_key,field_name,required_flag,placeholder_value,remark,status FROM native_payment_config_templates ORDER BY channel_key,id ASC")->fetchAll();
  ok(array('items'=>$items));
}

if($path==='legal/docs'){
  $items=$pdo->query("SELECT doc_key,doc_name,doc_lang,status,updated_at FROM native_legal_documents ORDER BY id ASC")->fetchAll();
  ok(array('items'=>$items));
}

if($path==='beta/scan-log'){
  admin_check();
  $pdo->prepare("INSERT INTO native_beta_scan_results(scan_no,scan_group,item_name,status,message) VALUES(?,?,?,?,?)")->execute(array(input('scan_no','manual'),input('scan_group','api'),input('item_name',''),input('status','ok'),input('message','')));
  ok(array('logged'=>true));
}

if($path==='beta/release-bundle'){
  $bundle=input('bundle_no','');
  if($bundle===''){
    $items=$pdo->query("SELECT * FROM native_beta_release_bundle ORDER BY id DESC LIMIT 50")->fetchAll();
  }else{
    $s=$pdo->prepare("SELECT * FROM native_beta_release_bundle WHERE bundle_no=? ORDER BY id ASC");
    $s->execute(array($bundle));
    $items=$s->fetchAll();
  }
  ok(array('items'=>$items));
}

if($path==='beta/accounts'){
  $items=$pdo->query("SELECT account_type,login_key,display_name,role_desc,status FROM native_beta_test_accounts ORDER BY id ASC")->fetchAll();
  ok(array('items'=>$items));
}

if($path==='beta/overall'){
  $tables=array(
    'pkg29_35'=>'native_pkg29_35_progress',
    'pkg36_42'=>'native_pkg36_42_progress'
  );
  $data=array();
  foreach($tables as $k=>$t){
    try{$data[$k]=floatval($pdo->query("SELECT ROUND(AVG(progress_percent),2) FROM {$t}")->fetchColumn());}catch(Exception $e){$data[$k]=0;}
  }
  ok($data);
}

fail('ROUTE_NOT_FOUND',$path);
