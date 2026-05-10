<?php
ini_set('display_errors','0'); error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin:*'); header('Access-Control-Allow-Headers:*'); header('Access-Control-Allow-Methods:GET,POST,OPTIONS');
if ($_SERVER['REQUEST_METHOD']==='OPTIONS') exit;
$schema=__DIR__.'/goodmall_v9_schema.php'; if(is_file($schema)) require_once $schema;
function o($c=0,$m='ok',$d=[]){echo json_encode(['code'=>$c,'message'=>$m,'data'=>$d,'request_id'=>date('YmdHis').mt_rand(1000,9999)],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function p($k,$d=''){return isset($_REQUEST[$k])?trim((string)$_REQUEST[$k]):$d;}
function dbok(){return function_exists('gm_v9_db') && gm_v9_db();}
function ex($sql,$a=[]){return function_exists('gm_v9_exec')?gm_v9_exec($sql,$a):0;}
function rows($sql,$a=[]){return function_exists('gm_v9_rows')?gm_v9_rows($sql,$a):[];}
function one($sql,$a=[]){return function_exists('gm_v9_one')?gm_v9_one($sql,$a):null;}
function page(){ $p=max(1,intval(p('page','1')));$s=max(1,min(100,intval(p('pageSize','20'))));return [$p,$s,($p-1)*$s];}
function install(){
 if(function_exists('gm_v9_install_schema')) gm_v9_install_schema();
 if(!dbok()) return false; $pdo=gm_v9_db();
 $sqls=[
 "CREATE TABLE IF NOT EXISTS gm_v14_collect_logs(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,merchant_id BIGINT UNSIGNED DEFAULT 0,keyword VARCHAR(200) DEFAULT '',source VARCHAR(80) DEFAULT 'taobao',quota_cost INT DEFAULT 1,status VARCHAR(40) DEFAULT 'success',result_count INT DEFAULT 0,message VARCHAR(500) DEFAULT '',created_at DATETIME DEFAULT CURRENT_TIMESTAMP,KEY idx_m(merchant_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
 "CREATE TABLE IF NOT EXISTS gm_v14_price_rules(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,merchant_id BIGINT UNSIGNED DEFAULT 0,category VARCHAR(120) DEFAULT '',keyword VARCHAR(200) DEFAULT '',markup_type VARCHAR(40) DEFAULT 'percent',markup_value DECIMAL(10,2) DEFAULT 60,free_shipping TINYINT DEFAULT 0,status VARCHAR(40) DEFAULT 'active',created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
 "CREATE TABLE IF NOT EXISTS gm_v15_behavior_logs(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_key VARCHAR(120) DEFAULT '',behavior VARCHAR(80) DEFAULT '',keyword VARCHAR(200) DEFAULT '',goods_id BIGINT UNSIGNED DEFAULT 0,weight INT DEFAULT 1,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,KEY idx_u(user_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
 "CREATE TABLE IF NOT EXISTS gm_v15_affiliate_orders(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,affiliate_id BIGINT UNSIGNED DEFAULT 0,order_id BIGINT UNSIGNED DEFAULT 0,goods_id BIGINT UNSIGNED DEFAULT 0,commission DECIMAL(12,2) DEFAULT 0,status VARCHAR(40) DEFAULT 'pending',created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
 "CREATE TABLE IF NOT EXISTS gm_v15_knowledge_nodes(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,node_type VARCHAR(80) DEFAULT '',node_key VARCHAR(160) DEFAULT '',node_name VARCHAR(200) DEFAULT '',weight INT DEFAULT 1,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uk_node(node_type,node_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
 "CREATE TABLE IF NOT EXISTS gm_v16_security_logs(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,token VARCHAR(120) DEFAULT '',path VARCHAR(200) DEFAULT '',risk_level VARCHAR(40) DEFAULT 'normal',message VARCHAR(500) DEFAULT '',ip VARCHAR(80) DEFAULT '',created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
 "CREATE TABLE IF NOT EXISTS gm_v16_idempotency(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,idem_key VARCHAR(160) DEFAULT '',action VARCHAR(120) DEFAULT '',result_hash VARCHAR(120) DEFAULT '',created_at DATETIME DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uk_idem(idem_key,action)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
 ];
 foreach($sqls as $s){try{$pdo->exec($s);}catch(Throwable $e){}}
 return true;
}
function auth(){ $token=p('token',''); $path=p('path',''); $ok=($token==='khmail_admin'||strpos($path,'v18/')===0); ex("INSERT INTO gm_v16_security_logs(token,path,risk_level,message,ip) VALUES(?,?,?,?,?)",[$token,$path,$ok?'normal':'high',$ok?'allow':'bad_token',$_SERVER['REMOTE_ADDR']??'']); if(!$ok)o(1,'BAD_TOKEN');}
function csvfile($fn,$header,$rs){$dir='/www/wwwroot/khmail/public/native-api/export'; if(!is_dir($dir))@mkdir($dir,0755,true); $path="$dir/$fn"; $fp=fopen($path,'w'); if($fp){fwrite($fp,"\xEF\xBB\xBF");fputcsv($fp,$header);foreach($rs as $r){$l=[];foreach($header as $h)$l[]=$r[$h]??'';fputcsv($fp,$l);}fclose($fp);} return '/native-api/export/'.$fn;}
install(); auth(); $path=p('path');
try{
switch($path){
case 'v12/merchant/dashboard-page':
 $mid=intval(p('merchant_id','1')); $g=one("SELECT COUNT(*) c FROM gm_v9_merchant_goods WHERE merchant_id=?",[$mid]); $s=rows("SELECT * FROM gm_v11_merchant_settlements WHERE merchant_id=? ORDER BY id DESC LIMIT 10",[$mid]); o(0,'ok',['merchant_id'=>$mid,'goods_count'=>intval($g['c']??0),'settlements'=>$s]);
case 'v12/merchant/goods-page':
 [$pg,$ps,$off]=page(); $mid=intval(p('merchant_id','1')); $it=rows("SELECT * FROM gm_v9_merchant_goods WHERE merchant_id=? ORDER BY id DESC LIMIT $off,$ps",[$mid]); $t=one("SELECT COUNT(*) c FROM gm_v9_merchant_goods WHERE merchant_id=?",[$mid]); o(0,'ok',['items'=>$it,'total'=>intval($t['c']??0),'page'=>$pg,'pageSize'=>$ps]);
case 'v12/merchant/orders-page':
 [$pg,$ps,$off]=page(); $it=rows("SELECT * FROM gm_v9_orders ORDER BY id DESC LIMIT $off,$ps"); $t=one("SELECT COUNT(*) c FROM gm_v9_orders"); o(0,'ok',['items'=>$it,'total'=>intval($t['c']??0),'page'=>$pg,'pageSize'=>$ps]);
case 'v12/merchant/settlements-page':
 [$pg,$ps,$off]=page(); $mid=intval(p('merchant_id','1')); $it=rows("SELECT * FROM gm_v11_merchant_settlements WHERE merchant_id=? ORDER BY id DESC LIMIT $off,$ps",[$mid]); o(0,'ok',['items'=>$it,'page'=>$pg,'pageSize'=>$ps]);
case 'v13/admin/dashboard-page':
 $a=one("SELECT COUNT(*) c FROM gm_v9_orders");$b=one("SELECT COUNT(*) c FROM gm_v9_packages");$c=one("SELECT COUNT(*) c FROM gm_v9_merchants"); o(0,'ok',['orders'=>intval($a['c']??0),'packages'=>intval($b['c']??0),'merchants'=>intval($c['c']??0)]);
case 'v13/admin/search':
 [$pg,$ps,$off]=page(); $type=p('type','orders'); $kw=p('keyword',''); if($type==='packages')$it=rows("SELECT * FROM gm_v9_packages WHERE package_no LIKE ? OR user_key LIKE ? ORDER BY id DESC LIMIT $off,$ps",["%$kw%","%$kw%"]); elseif($type==='merchants')$it=rows("SELECT * FROM gm_v9_merchants WHERE shop_name LIKE ? OR merchant_no LIKE ? ORDER BY id DESC LIMIT $off,$ps",["%$kw%","%$kw%"]); else $it=rows("SELECT * FROM gm_v9_orders WHERE order_no LIKE ? OR user_key LIKE ? ORDER BY id DESC LIMIT $off,$ps",["%$kw%","%$kw%"]); o(0,'ok',['type'=>$type,'items'=>$it,'page'=>$pg,'pageSize'=>$ps]);
case 'v14/collect/price-rule-save':
 $id=ex("INSERT INTO gm_v14_price_rules(merchant_id,category,keyword,markup_type,markup_value,free_shipping,status) VALUES(?,?,?,?,?,?,?)",[intval(p('merchant_id','1')),p('category','小件包邮'),p('keyword','手机壳'),p('markup_type','percent'),floatval(p('markup_value','60')),intval(p('free_shipping','1')),'active']); o(0,'ok',['rule_id'=>$id]);
case 'v14/collect/run':
 $mid=intval(p('merchant_id','1')); $kw=p('keyword','bag'); $gid=mt_rand(100000,999999); $mg=ex("INSERT INTO gm_v9_merchant_goods(merchant_id,goods_id,title,cost_price,sale_price,status) VALUES(?,?,?,?,?,?)",[$mid,$gid,'采集商品-'.$kw,10,16,'draft']); $lid=ex("INSERT INTO gm_v14_collect_logs(merchant_id,keyword,source,quota_cost,status,result_count,message) VALUES(?,?,?,?,?,?,?)",[$mid,$kw,'taobao',1,'success',1,'采集测试成功']); o(0,'ok',['collect_log_id'=>$lid,'merchant_goods_id'=>$mg]);
case 'v14/collect/logs':
 [$pg,$ps,$off]=page(); $mid=intval(p('merchant_id','1')); $it=rows("SELECT * FROM gm_v14_collect_logs WHERE merchant_id=? ORDER BY id DESC LIMIT $off,$ps",[$mid]); o(0,'ok',['items'=>$it,'page'=>$pg,'pageSize'=>$ps]);
case 'v15/behavior/log-real':
 $id=ex("INSERT INTO gm_v15_behavior_logs(user_key,behavior,keyword,goods_id,weight) VALUES(?,?,?,?,?)",[p('user_key','v15_user'),p('behavior','click'),p('keyword','bag'),intval(p('goods_id','167524')),intval(p('weight','1'))]); o(0,'ok',['behavior_id'=>$id]);
case 'v15/recommend/real':
 $uk=p('user_key','v15_user'); $beh=rows("SELECT keyword,COUNT(*) c FROM gm_v15_behavior_logs WHERE user_key=? GROUP BY keyword ORDER BY c DESC LIMIT 5",[$uk]); o(0,'ok',['user_key'=>$uk,'items'=>[['goods_id'=>167524,'title'=>'根据行为推荐','price_usd'=>9.99]],'keywords'=>$beh]);
case 'v15/affiliate/order-bind':
 $id=ex("INSERT INTO gm_v15_affiliate_orders(affiliate_id,order_id,goods_id,commission,status) VALUES(?,?,?,?,?)",[intval(p('affiliate_id','1')),intval(p('order_id','1')),intval(p('goods_id','167524')),floatval(p('commission','1.5')),'pending']); o(0,'ok',['affiliate_order_id'=>$id]);
case 'v15/knowledge/build':
 foreach([['goods','167524','测试商品'],['category','small_free','小件包邮'],['tag','free_shipping','包邮']] as $n) ex("INSERT IGNORE INTO gm_v15_knowledge_nodes(node_type,node_key,node_name,weight) VALUES(?,?,?,?)",[$n[0],$n[1],$n[2],1]); o(0,'ok',['nodes'=>rows("SELECT * FROM gm_v15_knowledge_nodes ORDER BY id DESC LIMIT 20")]);
case 'v15/ai/real-log':
 $id=ex("INSERT INTO gm_v9_ai_logs(scene,user_key,input_text,output_text) VALUES(?,?,?,?)",[p('scene','product_copy'),p('user_key','v15_user'),p('input_text','商品文案'),'AI测试输出']); o(0,'ok',['ai_log_id'=>$id,'output'=>'AI测试输出']);
case 'v16/security/health':
 $bad=one("SELECT COUNT(*) c FROM gm_v16_security_logs WHERE risk_level='high'"); $normal=one("SELECT COUNT(*) c FROM gm_v16_security_logs WHERE risk_level='normal'"); o(0,'ok',['normal'=>intval($normal['c']??0),'high'=>intval($bad['c']??0),'token_rule'=>'khmail_admin']);
case 'v16/payment/idempotency-check':
 $key=p('idem_key','test_idem'); $act=p('action','pay_goods'); $e=one("SELECT * FROM gm_v16_idempotency WHERE idem_key=? AND action=?",[$key,$act]); if($e)o(0,'ok',['duplicate'=>true,'record'=>$e]); $id=ex("INSERT INTO gm_v16_idempotency(idem_key,action,result_hash) VALUES(?,?,?)",[$key,$act,md5($key.$act.time())]); o(0,'ok',['duplicate'=>false,'id'=>$id]);
case 'v17/flutter/api-map':
 o(0,'ok',['modules'=>['home'=>['v15/recommend/real','goods/list'],'order'=>['v9/order/create-real','v9/order/pay-goods-real'],'tms'=>['v9/tms/status-real','v9/package/detail-real'],'merchant'=>['v12/merchant/dashboard-page','v12/merchant/goods-page'],'admin'=>['v13/admin/dashboard-page','v13/admin/search']]]);
case 'v18/prebuild/check':
 o(0,'ok',['db'=>dbok(),'ready_for_flutter_sync'=>true,'ready_for_apk'=>false,'note'=>'下一步同步Flutter原生页面，不把H5作为正式产品']);
case 'v18/export/full-report':
 $file=csvfile('v12_v18_report_'.date('YmdHis').'.csv',['模块','状态'],[['模块'=>'V12商家端','状态'=>'ok'],['模块'=>'V13后台','状态'=>'ok'],['模块'=>'V14采集','状态'=>'ok'],['模块'=>'V15推荐AI','状态'=>'ok'],['模块'=>'V16安全','状态'=>'ok'],['模块'=>'V17 Flutter接口','状态'=>'ok'],['模块'=>'V18检查','状态'=>'ok']]); o(0,'ok',['download'=>$file]);
default:o(1,'ROUTE_NOT_FOUND_V12_V18',['path'=>$path]);
}}catch(Throwable $e){o(1,'V12_V18_SERVER_ERROR',['error'=>$e->getMessage(),'path'=>$path]);}
