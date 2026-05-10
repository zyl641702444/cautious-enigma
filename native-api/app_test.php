<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET,POST,OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$dbHost='localhost'; $dbName='khmail'; $dbUser='khmail'; $dbPass='19950102';
function ok($data=array()){echo json_encode(array('code'=>0,'message'=>'ok','data'=>$data,'request_id'=>date('YmdHis').mt_rand(1000,9999)),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function fail($m,$e=''){echo json_encode(array('code'=>1,'message'=>$m,'error'=>$e,'data'=>null,'request_id'=>date('YmdHis').mt_rand(1000,9999)),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function input($k,$d=''){return $_GET[$k] ?? $_POST[$k] ?? $d;}
try{$pdo=new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8",$dbUser,$dbPass,array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC));}catch(Exception $e){fail('DB_CONNECT_FAILED',$e->getMessage());}
$path=trim(input('path','health'),'/');

if($path==='health') ok(array('system'=>'GoodMall Flutter App Test API','native_first'=>true,'version'=>'app-test'));
if($path==='checklist') ok(array('items'=>$pdo->query("SELECT * FROM native_app_test_checklist ORDER BY id ASC")->fetchAll()));
if($path==='runs') ok(array('items'=>$pdo->query("SELECT * FROM native_app_test_runs ORDER BY id DESC LIMIT 100")->fetchAll()));
if($path==='log'){
  $pdo->prepare("INSERT INTO native_app_test_runs(run_no,test_group,test_name,status,message) VALUES(?,?,?,?,?)")->execute(array(input('run_no','manual'),input('test_group',''),input('test_name',''),input('status','ok'),input('message','')));
  ok(array('logged'=>true));
}
fail('ROUTE_NOT_FOUND',$path);
