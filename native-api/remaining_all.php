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

if($path==='health'){
  ok(array('system'=>'GoodMall Remaining All Native API','native_first'=>true,'version'=>'remaining-all-native'));
}

if($path==='remaining/modules'){
  $s=$pdo->query("SELECT * FROM native_remaining_modules ORDER BY module_no ASC");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='remaining/progress'){
  $s=$pdo->query("SELECT AVG(progress_percent) avg_progress, COUNT(*) module_count FROM native_remaining_modules");
  $r=$s->fetch();
  ok(array('remaining_avg'=>round(floatval($r['avg_progress']),2),'module_count'=>intval($r['module_count'])));
}

if($path==='search/hot'){
  $s=$pdo->query("SELECT * FROM native_search_keywords WHERE status=1 ORDER BY hits DESC LIMIT 20");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='search/track'){
  $kw=trim(input('keyword',''));
  if($kw==='') fail('MISSING_KEYWORD');
  $pdo->prepare("INSERT INTO native_search_keywords(keyword,keyword_type,hits,status) VALUES(?,?,1,1) ON DUPLICATE KEY UPDATE hits=hits+1")->execute(array($kw,'user'));
  ok(array('tracked'=>true,'keyword'=>$kw));
}

if($path==='image-search/create'){
  $pdo->prepare("INSERT INTO native_image_search_jobs(user_id,image_url,status) VALUES(?,?,?)")->execute(array(intval(input('user_id',0)),input('image_url',''),'pending'));
  ok(array('job_id'=>intval($pdo->lastInsertId())));
}

if($path==='translate/create'){
  $pdo->prepare("INSERT INTO native_language_jobs(ref_type,ref_id,source_lang,target_lang,source_text,status) VALUES(?,?,?,?,?,?)")->execute(array(input('ref_type','goods'),intval(input('ref_id',0)),input('source_lang','zh'),input('target_lang','en'),input('source_text',''),'pending'));
  ok(array('job_id'=>intval($pdo->lastInsertId())));
}

if($path==='wallet/qr-create'){
  $uid=intval(input('user_id',0));
  $qr='QR'.date('ymd').strtoupper(substr(md5(uniqid('',true)),0,10));
  $pdo->prepare("INSERT INTO native_wallet_qr_codes(user_id,qr_type,qr_code,amount,status) VALUES(?,?,?,?,?)")->execute(array($uid,input('qr_type','pay'),$qr,floatval(input('amount',0)),'active'));
  ok(array('qr_code'=>$qr,'id'=>intval($pdo->lastInsertId())));
}

if($path==='face-auth/create'){
  $pdo->prepare("INSERT INTO native_face_auth_records(user_id,scene,status,provider) VALUES(?,?,?,?)")->execute(array(intval(input('user_id',0)),input('scene','login'),'pending',input('provider','local_placeholder')));
  ok(array('auth_id'=>intval($pdo->lastInsertId())));
}

if($path==='print/templates'){
  $s=$pdo->query("SELECT * FROM native_print_templates WHERE status=1 ORDER BY id ASC");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='risk/rules'){
  admin_check();
  $s=$pdo->query("SELECT * FROM native_risk_rules WHERE status=1 ORDER BY id ASC");
  ok(array('items'=>$s->fetchAll()));
}

if($path==='ticket/create'){
  $ticket_no=no('CS');
  $pdo->prepare("INSERT INTO native_customer_service_tickets(ticket_no,user_id,order_id,ticket_type,title,content,status) VALUES(?,?,?,?,?,?,?)")->execute(array($ticket_no,intval(input('user_id',0)),intval(input('order_id',0)),input('ticket_type','order'),input('title',''),input('content',''),'open'));
  ok(array('ticket_no'=>$ticket_no,'ticket_id'=>intval($pdo->lastInsertId())));
}

if($path==='game/play'){
  $uid=intval(input('user_id',0));
  $game=input('game_key','shake_coupon');
  $reward='优惠券预留奖励';
  $pdo->prepare("INSERT INTO native_game_records(user_id,game_key,reward_desc) VALUES(?,?,?)")->execute(array($uid,$game,$reward));
  ok(array('played'=>true,'reward'=>$reward));
}

if($path==='local-event/create'){
  admin_check();
  $pdo->prepare("INSERT INTO native_local_events(event_name,city,address,event_time,status) VALUES(?,?,?,?,?)")->execute(array(input('event_name','同城活动'),input('city','Phnom Penh'),input('address',''),input('event_time',null),'pending'));
  ok(array('event_id'=>intval($pdo->lastInsertId())));
}

if($path==='preload/create'){
  $kw=input('keyword','书包');
  $pdo->prepare("INSERT INTO native_preload_tasks(keyword,task_type,status) VALUES(?,?,?)")->execute(array($kw,input('task_type','goods_preload'),'pending'));
  ok(array('task_id'=>intval($pdo->lastInsertId()),'keyword'=>$kw));
}

if($path==='backup/record'){
  admin_check();
  $pdo->prepare("INSERT INTO native_backup_records(backup_type,file_path,file_size,status) VALUES(?,?,?,?)")->execute(array(input('backup_type','manual'),input('file_path',''),intval(input('file_size',0)),'created'));
  ok(array('backup_id'=>intval($pdo->lastInsertId())));
}

if($path==='push-token/save'){
  $pdo->prepare("INSERT INTO native_push_tokens(user_id,device_id,push_token,platform,status) VALUES(?,?,?,?,1) ON DUPLICATE KEY UPDATE push_token=VALUES(push_token),platform=VALUES(platform),status=1")->execute(array(intval(input('user_id',0)),input('device_id',''),input('push_token',''),input('platform','android')));
  ok(array('saved'=>true));
}

fail('ROUTE_NOT_FOUND',$path);
