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

if($path==='health') ok(array('system'=>'GoodMall Package 43-50 Native API','native_first'=>true,'version'=>'pkg43-50-native'));

if($path==='progress'){
  $items=$pdo->query("SELECT * FROM native_pkg43_50_progress ORDER BY package_no ASC")->fetchAll();
  $sum=0;$cnt=0; foreach($items as $r){$sum+=intval($r['progress_percent']);$cnt++;}
  ok(array('avg_progress'=>$cnt?round($sum/$cnt,2):0,'items'=>$items));
}

if($path==='app/page-checklist'){
  ok(array('items'=>$pdo->query("SELECT * FROM native_app_page_detail_checklist ORDER BY id ASC")->fetchAll()));
}

if($path==='manuals'){
  ok(array('items'=>$pdo->query("SELECT * FROM native_operation_manuals ORDER BY id ASC")->fetchAll()));
}

if($path==='pressure/cases'){
  ok(array('items'=>$pdo->query("SELECT * FROM native_pressure_test_cases ORDER BY id ASC")->fetchAll()));
}

if($path==='repair/report'){
  ok(array('items'=>$pdo->query("SELECT * FROM native_auto_repair_reports ORDER BY id DESC LIMIT 50")->fetchAll()));
}

if($path==='android/internal-builds'){
  ok(array('items'=>$pdo->query("SELECT * FROM native_android_internal_builds ORDER BY id DESC LIMIT 20")->fetchAll()));
}

if($path==='acceptance/final'){
  ok(array('items'=>$pdo->query("SELECT * FROM native_beta_final_acceptance ORDER BY id ASC")->fetchAll()));
}

if($path==='acceptance/pass'){
  admin_check();
  $key=input('item_key','');
  $pdo->prepare("UPDATE native_beta_final_acceptance SET status='passed',result_note=? WHERE item_key=?")->execute(array(input('note','passed'),$key));
  ok(array('item_key'=>$key,'status'=>'passed'));
}

if($path==='scan/log'){
  admin_check();
  $pdo->prepare("INSERT INTO native_beta_scan_results(scan_no,scan_group,item_name,status,message) VALUES(?,?,?,?,?)")->execute(array(input('scan_no','manual'),input('scan_group','pkg43_50'),input('item_name',''),input('status','ok'),input('message','')));
  ok(array('logged'=>true));
}

fail('ROUTE_NOT_FOUND',$path);
