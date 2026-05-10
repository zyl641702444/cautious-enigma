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

if($path==='health') ok(array('system'=>'GoodMall Remaining Deep Native API','native_first'=>true,'version'=>'remaining-deep-native'));

if($path==='progress'){
  $r=$pdo->query("SELECT IFNULL(ROUND(AVG(progress_percent),2),0) avg_progress, COUNT(*) cnt FROM native_remaining_modules")->fetch();
  $items=$pdo->query("SELECT * FROM native_remaining_modules ORDER BY module_no ASC")->fetchAll();
  ok(array('remaining_avg'=>floatval($r['avg_progress']),'count'=>intval($r['cnt']),'items'=>$items));
}

if($path==='permissions'){
  admin_check();
  $s=$pdo->query("SELECT * FROM native_permissions ORDER BY role_key,id ASC");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='admin/log'){
  admin_check();
  $pdo->prepare("INSERT INTO native_admin_operation_logs(admin_id,action,ref_type,ref_id,ip,message) VALUES(?,?,?,?,?,?)")->execute(array(intval(input('admin_id',0)),input('action','test'),input('ref_type','system'),intval(input('ref_id',0)),($_SERVER['REMOTE_ADDR']??''),input('message','')));
  ok(array('logged'=>true));
}

if($path==='merchant/deposit-set'){
  admin_check();
  $mid=intval(input('merchant_id',0));
  $amount=floatval(input('amount',0));
  $pdo->prepare("INSERT INTO native_seller_deposits(merchant_id,amount,frozen_amount,status) VALUES(?,?,0,'active')")->execute(array($mid,$amount));
  ok(array('deposit_id'=>intval($pdo->lastInsertId()),'merchant_id'=>$mid,'amount'=>$amount));
}

if($path==='withdraw/create'){
  $request_no=no('WD');
  $pdo->prepare("INSERT INTO native_withdraw_requests(request_no,user_id,merchant_id,account_type,amount,status) VALUES(?,?,?,?,?,?)")->execute(array($request_no,intval(input('user_id',0)),intval(input('merchant_id',0)),input('account_type','affiliate'),floatval(input('amount',0)),'pending'));
  ok(array('request_no'=>$request_no,'request_id'=>intval($pdo->lastInsertId())));
}

if($path==='poster/create'){
  $pdo->prepare("INSERT INTO native_poster_tasks(user_id,goods_id,poster_type,title,status) VALUES(?,?,?,?,?)")->execute(array(intval(input('user_id',0)),intval(input('goods_id',0)),input('poster_type','affiliate'),input('title','GoodMall海报'),'pending'));
  ok(array('poster_task_id'=>intval($pdo->lastInsertId())));
}

if($path==='ai/knowledge'){
  $s=$pdo->query("SELECT * FROM native_ai_knowledge_docs WHERE status='active' ORDER BY id ASC");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='ai/arrival-predict'){
  $pid=intval(input('package_id',0));
  $days=intval(input('days',7));
  $date=date('Y-m-d', strtotime("+{$days} day"));
  $pdo->prepare("INSERT INTO native_arrival_predictions(package_id,route_key,predicted_days,predicted_arrival,confidence,status) VALUES(?,?,?,?,?,'active')")->execute(array($pid,input('route_key','CN-KH'),$days,$date,0.7000));
  ok(array('package_id'=>$pid,'predicted_days'=>$days,'predicted_arrival'=>$date,'confidence'=>0.7));
}

if($path==='release/build-create'){
  admin_check();
  $pdo->prepare("INSERT INTO native_app_builds(platform,version_name,version_code,build_status,checklist_status) VALUES(?,?,?,?,?)")->execute(array(input('platform','android'),input('version_name','0.5.0'),intval(input('version_code',5)),'pending','pending'));
  ok(array('build_id'=>intval($pdo->lastInsertId())));
}

if($path==='api/contracts'){
  $s=$pdo->query("SELECT * FROM native_api_contracts WHERE status='active' ORDER BY api_group,id ASC");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='check/log'){
  $pdo->prepare("INSERT INTO native_deep_upgrade_checks(run_no,module_key,check_name,status,message) VALUES(?,?,?,?,?)")->execute(array(input('run_no','manual'),input('module_key',''),input('check_name',''),input('status','ok'),input('message','')));
  ok(array('logged'=>true));
}

fail('ROUTE_NOT_FOUND',$path);
