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

if($path==='health') ok(array('system'=>'GoodMall Package 29-35 Native API','native_first'=>true,'version'=>'pkg29-35-native'));

if($path==='progress'){
  $items=$pdo->query("SELECT * FROM native_pkg29_35_progress ORDER BY package_no ASC")->fetchAll();
  $sum=0;$cnt=0; foreach($items as $r){$sum+=intval($r['progress_percent']);$cnt++;}
  ok(array('avg_progress'=>$cnt?round($sum/$cnt,2):0,'items'=>$items));
}

if($path==='app/routes'){
  $items=$pdo->query("SELECT * FROM native_app_routes WHERE status='active' ORDER BY id ASC")->fetchAll();
  ok(array('items'=>$items));
}

if($path==='app/states'){
  $items=$pdo->query("SELECT * FROM native_ui_state_cases ORDER BY id ASC")->fetchAll();
  ok(array('items'=>$items));
}

if($path==='admin/final-test'){
  admin_check();
  $data=array();
  foreach(array('orders'=>'native_orders','packages'=>'native_packages','users'=>'native_users','merchants'=>'native_merchants','tickets'=>'native_customer_service_tickets','payments'=>'native_payments') as $k=>$t){
    try{$data[$k]=intval($pdo->query("SELECT COUNT(*) FROM {$t}")->fetchColumn());}catch(Exception $e){$data[$k]=0;}
  }
  ok($data);
}

if($path==='payment/configs'){
  admin_check();
  $items=$pdo->query("SELECT channel_key,config_key,is_secret,status,updated_at FROM native_real_payment_configs ORDER BY channel_key,id ASC")->fetchAll();
  ok(array('items'=>$items));
}

if($path==='payment/khqr-callback'){
  $pdo->prepare("INSERT INTO native_payment_callbacks(channel_key,payment_no,callback_payload,verify_status,handled) VALUES('khqr',?,?, 'pending',0)")->execute(array(input('payment_no',''),json_encode($_REQUEST,JSON_UNESCAPED_UNICODE)));
  ok(array('received'=>true,'channel'=>'khqr'));
}

if($path==='payment/trx-callback'){
  $pdo->prepare("INSERT INTO native_payment_callbacks(channel_key,payment_no,callback_payload,verify_status,handled) VALUES('usdt_trx',?,?, 'pending',0)")->execute(array(input('payment_no',''),json_encode($_REQUEST,JSON_UNESCAPED_UNICODE)));
  ok(array('received'=>true,'channel'=>'usdt_trx'));
}

if($path==='ops/auto-fix-rules'){
  admin_check();
  $items=$pdo->query("SELECT rule_key,rule_name,status FROM native_auto_fix_rules ORDER BY id ASC")->fetchAll();
  ok(array('items'=>$items));
}

if($path==='ops/load-test-log'){
  admin_check();
  $pdo->prepare("INSERT INTO native_load_test_runs(run_no,test_group,request_count,success_count,fail_count,avg_ms,status) VALUES(?,?,?,?,?,?,?)")->execute(array(input('run_no','manual'),input('test_group','api'),intval(input('request_count',0)),intval(input('success_count',0)),intval(input('fail_count',0)),intval(input('avg_ms',0)),input('status','done')));
  ok(array('logged'=>true));
}

if($path==='build/checks'){
  $platform=input('platform','android');
  $s=$pdo->prepare("SELECT * FROM native_build_environment_checks WHERE platform=? ORDER BY id ASC");
  $s->execute(array($platform));
  ok(array('items'=>$s->fetchAll()));
}

if($path==='acceptance/items'){
  $items=$pdo->query("SELECT * FROM native_acceptance_items ORDER BY id ASC")->fetchAll();
  ok(array('items'=>$items));
}

if($path==='acceptance/pass'){
  admin_check();
  $key=input('item_key','');
  $pdo->prepare("UPDATE native_acceptance_items SET status='passed',result_note=? WHERE item_key=?")->execute(array(input('note','auto passed'),$key));
  ok(array('item_key'=>$key,'status'=>'passed'));
}

if($path==='risk/report'){
  $items=$pdo->query("SELECT * FROM native_risk_report_items ORDER BY FIELD(risk_level,'high','medium','low'), id ASC")->fetchAll();
  ok(array('items'=>$items));
}

fail('ROUTE_NOT_FOUND',$path);
