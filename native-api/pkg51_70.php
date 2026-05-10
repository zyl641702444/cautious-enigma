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

if($path==='health') ok(array('system'=>'GoodMall Package 51-70 Native API','native_first'=>true,'version'=>'pkg51-70-native'));

if($path==='progress'){
  $items=$pdo->query("SELECT * FROM native_pkg51_70_progress ORDER BY package_no ASC")->fetchAll();
  $sum=0;$cnt=0; foreach($items as $r){$sum+=intval($r['progress_percent']);$cnt++;}
  ok(array('avg_progress'=>$cnt?round($sum/$cnt,2):0,'items'=>$items));
}

if($path==='bugs/create'){
  $bug_no=no('BUG');
  $pdo->prepare("INSERT INTO native_beta_bugs(bug_no,module_group,title,description,severity,status,reporter) VALUES(?,?,?,?,?,'open',?)")->execute(array($bug_no,input('module_group','app'),input('title',''),input('description',''),input('severity','medium'),input('reporter','beta')));
  ok(array('bug_no'=>$bug_no,'bug_id'=>intval($pdo->lastInsertId())));
}

if($path==='bugs/list'){
  ok(array('items'=>$pdo->query("SELECT * FROM native_beta_bugs ORDER BY id DESC LIMIT 100")->fetchAll()));
}

if($path==='click/checklist'){
  ok(array('items'=>$pdo->query("SELECT * FROM native_beta_click_checklist ORDER BY id ASC")->fetchAll()));
}

if($path==='menus'){
  $role=input('role_key','');
  if($role===''){
    $items=$pdo->query("SELECT * FROM native_menu_permissions WHERE status=1 ORDER BY role_key,id ASC")->fetchAll();
  }else{
    $s=$pdo->prepare("SELECT * FROM native_menu_permissions WHERE status=1 AND role_key=? ORDER BY id ASC");
    $s->execute(array($role));
    $items=$s->fetchAll();
  }
  ok(array('items'=>$items));
}

if($path==='test-runs'){
  ok(array('items'=>$pdo->query("SELECT * FROM native_beta_test_runs ORDER BY id DESC LIMIT 50")->fetchAll()));
}

if($path==='backup/plans'){
  ok(array('items'=>$pdo->query("SELECT * FROM native_backup_plans ORDER BY id ASC")->fetchAll()));
}

if($path==='release/items'){
  ok(array('items'=>$pdo->query("SELECT * FROM native_beta_release_items ORDER BY id DESC LIMIT 100")->fetchAll()));
}

if($path==='test/log'){
  admin_check();
  $pdo->prepare("INSERT INTO native_beta_test_runs(run_no,test_group,target_count,success_count,fail_count,status,message) VALUES(?,?,?,?,?,?,?)")->execute(array(input('run_no','manual'),input('test_group','manual'),intval(input('target_count',0)),intval(input('success_count',0)),intval(input('fail_count',0)),input('status','done'),input('message','')));
  ok(array('logged'=>true));
}

fail('ROUTE_NOT_FOUND',$path);
