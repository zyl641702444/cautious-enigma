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

if($path==='health') ok(array('system'=>'GoodMall Package 15-19 Native API','native_first'=>true,'version'=>'pkg15-19-native'));

if($path==='progress'){
  $s=$pdo->query("SELECT * FROM native_pkg15_19_progress ORDER BY package_no ASC");
  $items=$s->fetchAll();
  $sum=0; $cnt=0;
  foreach($items as $r){$sum+=intval($r['progress_percent']);$cnt++;}
  ok(array('avg_progress'=>$cnt?round($sum/$cnt,2):0,'items'=>$items));
}

if($path==='app/real-pages'){
  $s=$pdo->query("SELECT * FROM native_app_real_pages ORDER BY id ASC");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='admin/real-dashboard'){
  admin_check();
  $data=array();
  foreach(array('orders'=>'native_orders','packages'=>'native_packages','users'=>'native_users','merchants'=>'native_merchants','payments'=>'native_payments') as $k=>$t){
    try{$data[$k]=intval($pdo->query("SELECT COUNT(*) FROM {$t}")->fetchColumn());}catch(Exception $e){$data[$k]=0;}
  }
  ok($data);
}

if($path==='admin/real-pages'){
  admin_check();
  $s=$pdo->query("SELECT * FROM native_admin_real_pages ORDER BY id ASC");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='payment/channels'){
  $s=$pdo->query("SELECT * FROM native_payment_channels ORDER BY id ASC");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='credit/bill-create'){
  $bill_no=no('CB');
  $pdo->prepare("INSERT INTO native_credit_bills(bill_no,user_id,order_id,amount,due_date,status) VALUES(?,?,?,?,DATE_ADD(CURDATE(), INTERVAL 30 DAY),'unpaid')")->execute(array($bill_no,intval(input('user_id',0)),intval(input('order_id',0)),floatval(input('amount',0))));
  ok(array('bill_no'=>$bill_no,'bill_id'=>intval($pdo->lastInsertId())));
}

if($path==='merchant/real-pages'){
  $s=$pdo->query("SELECT * FROM native_merchant_real_pages ORDER BY id ASC");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='ai/model-configs'){
  $s=$pdo->query("SELECT * FROM native_ai_model_configs ORDER BY id ASC");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='release/test-cases'){
  $s=$pdo->query("SELECT * FROM native_full_test_cases ORDER BY id ASC");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='release/build-record'){
  admin_check();
  $pdo->prepare("INSERT INTO native_app_builds(platform,version_name,version_code,build_status,checklist_status) VALUES(?,?,?,?,?)")->execute(array(input('platform','android'),input('version_name','1.0.0'),intval(input('version_code',10)),'pending','pending'));
  ok(array('build_id'=>intval($pdo->lastInsertId())));
}

fail('ROUTE_NOT_FOUND',$path);
