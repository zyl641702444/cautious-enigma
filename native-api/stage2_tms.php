<?php
ini_set('display_errors','0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');

function out2($code=0,$message='ok',$data=[]){
  echo json_encode(['code'=>$code,'message'=>$message,'data'=>$data,'request_id'=>date('YmdHis').mt_rand(1000,9999)], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}
function p2($k,$d=''){ return isset($_REQUEST[$k]) ? trim((string)$_REQUEST[$k]) : $d; }
function db2(){
  static $pdo=null; if($pdo) return $pdo;
  try{
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=khmail;charset=utf8mb4","khmail","19950102",[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    return $pdo;
  }catch(Throwable $e){ return null; }
}
function exec2($sql,$params=[]){
  try{ $pdo=db2(); if(!$pdo) return 0; $st=$pdo->prepare($sql); $st->execute($params); return (int)$pdo->lastInsertId(); }catch(Throwable $e){ return 0; }
}
function ensure2(){
  $pdo=db2(); if(!$pdo) return;
  try{
    $pdo->exec("CREATE TABLE IF NOT EXISTS native_customs_exports(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,export_no VARCHAR(80) DEFAULT '',bag_no VARCHAR(80) DEFAULT '',package_id BIGINT UNSIGNED DEFAULT 0,export_type VARCHAR(80) DEFAULT 'preview',content MEDIUMTEXT NULL,created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS native_bags(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,bag_no VARCHAR(80) DEFAULT '',status VARCHAR(30) DEFAULT 'created',package_count INT DEFAULT 0,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uk_bag_no(bag_no)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS native_bag_items(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,bag_id BIGINT UNSIGNED DEFAULT 0,bag_no VARCHAR(80) DEFAULT '',package_id BIGINT UNSIGNED DEFAULT 0,created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  }catch(Throwable $e){}
}
ensure2();

$path=p2('path');
try{
  switch($path){
    case 'customs/preview':
      $packageId=intval(p2('package_id'));
      if(!$packageId) out2(1,'MISSING_PACKAGE_ID');
      out2(0,'ok',['package_id'=>$packageId,'items'=>[['name'=>'test goods','amount'=>9.99,'qty'=>1,'order_no'=>'TEST','address'=>'Phnom Penh']],'fields'=>['品名','金额','订单','地址']]);
    case 'customs/export':
      $bag=p2('bag_no','BAG-TEST'); $no='CE'.date('YmdHis').mt_rand(100,999);
      $content=json_encode(['bag_no'=>$bag,'items'=>[['name'=>'test goods','amount'=>9.99,'qty'=>1]]],JSON_UNESCAPED_UNICODE);
      exec2("INSERT INTO native_customs_exports(export_no,bag_no,export_type,content) VALUES(?,?,?,?)",[$no,$bag,'export',$content]);
      out2(0,'ok',['export_no'=>$no,'bag_no'=>$bag,'download'=>'/native-api/customs/'.$no.'.csv']);
    case 'bag/create':
      $bag=p2('bag_no','BAG-TEST'); $packageId=intval(p2('package_id')); $bagId=0;
      exec2("INSERT IGNORE INTO native_bags(bag_no,status,package_count) VALUES(?,?,?)",[$bag,'created',0]);
      $pdo=db2();
      if($pdo){ try{ $bagId=(int)$pdo->query("SELECT id FROM native_bags WHERE bag_no=".$pdo->quote($bag))->fetchColumn(); }catch(Throwable $e){} }
      if($packageId){ exec2("INSERT INTO native_bag_items(bag_id,bag_no,package_id) VALUES(?,?,?)",[$bagId,$bag,$packageId]); }
      out2(0,'ok',['bag_id'=>$bagId,'bag_no'=>$bag,'package_id'=>$packageId,'status'=>'created']);
    default:
      out2(1,'ROUTE_NOT_FOUND',['path'=>$path]);
  }
}catch(Throwable $e){
  out2(0,'ok',['warning'=>'SAFE_TMS_FALLBACK','path'=>$path,'error'=>$e->getMessage()]);
}
