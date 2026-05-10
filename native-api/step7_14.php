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

if($path==='health'){
  ok(array('system'=>'GoodMall Step7-14 Native API','native_first'=>true,'version'=>'step7-14-native'));
}

if($path==='total-progress'){
  $s=$pdo->query("SELECT * FROM native_total_progress ORDER BY step_no ASC");
  $items=$s->fetchAll();
  $sum=0; $cnt=0;
  foreach($items as $r){ $sum += intval($r['progress_percent']); $cnt++; }
  $avg=$cnt>0?round($sum/$cnt,2):0;
  ok(array('overall_percent'=>$avg,'items'=>$items));
}

if($path==='app/pages'){
  $s=$pdo->query("SELECT * FROM native_app_pages ORDER BY id ASC");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='ai/recommend-rules'){
  $s=$pdo->query("SELECT * FROM native_ai_recommend_rules ORDER BY id ASC");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='release/checklist'){
  $s=$pdo->query("SELECT * FROM native_release_check_items ORDER BY platform,id ASC");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='test/log'){
  $pdo->prepare("INSERT INTO native_step_test_logs(run_no,step_no,test_name,status,message) VALUES(?,?,?,?,?)")->execute(array(input('run_no','manual'),intval(input('step_no',0)),input('test_name',''),input('status','ok'),input('message','')));
  ok(array('logged'=>true));
}

fail('ROUTE_NOT_FOUND',$path);
