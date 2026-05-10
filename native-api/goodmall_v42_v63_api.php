<?php
ini_set('display_errors','0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin:*');
header('Access-Control-Allow-Headers:*');
header('Access-Control-Allow-Methods:GET,POST,OPTIONS');
if ($_SERVER['REQUEST_METHOD']==='OPTIONS') exit;

function outj($code=0,$message='ok',$data=[]){
    echo json_encode([
        'code'=>$code,
        'message'=>$message,
        'data'=>$data,
        'request_id'=>date('YmdHis').mt_rand(1000,9999)
    ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}
function p($k,$d=''){ return isset($_REQUEST[$k]) ? trim((string)$_REQUEST[$k]) : $d; }

$host='127.0.0.1'; $db='khmail'; $user='khmail'; $pass='19950102';
try{
    $pdo=new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4",$user,$pass,[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
}catch(Throwable $e){ outj(1,'DB_CONNECT_FAILED',['error'=>$e->getMessage()]); }

function sql_exec($pdo,$sql){ try{$pdo->exec($sql); return true;}catch(Throwable $e){ return false; } }
function count_table($pdo,$t){ try{return intval($pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn());}catch(Throwable $e){return -1;} }

function ensure_tables($pdo){
    $sqls=[
"CREATE TABLE IF NOT EXISTS gm_v_cart (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 user_key VARCHAR(80) DEFAULT '',
 goods_id BIGINT DEFAULT 0,
 title VARCHAR(255) DEFAULT '',
 price DECIMAL(12,2) DEFAULT 0,
 qty INT DEFAULT 1,
 sku_text VARCHAR(255) DEFAULT '',
 checked TINYINT DEFAULT 1,
 created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS gm_v_order_logs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT DEFAULT 0,
 status VARCHAR(80) DEFAULT '',
 content VARCHAR(255) DEFAULT '',
 created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS gm_v_delivery (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 delivery_no VARCHAR(80) DEFAULT '',
 package_id BIGINT DEFAULT 0,
 user_key VARCHAR(80) DEFAULT '',
 address VARCHAR(255) DEFAULT '',
 fee DECIMAL(12,2) DEFAULT 0,
 status VARCHAR(80) DEFAULT 'created',
 created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS gm_v_finance_logs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 ref_type VARCHAR(80) DEFAULT '',
 ref_id BIGINT DEFAULT 0,
 income DECIMAL(12,2) DEFAULT 0,
 cost DECIMAL(12,2) DEFAULT 0,
 profit DECIMAL(12,2) DEFAULT 0,
 note VARCHAR(255) DEFAULT '',
 created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS gm_v_merchant_goods (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 merchant_id BIGINT DEFAULT 0,
 goods_id BIGINT DEFAULT 0,
 title VARCHAR(255) DEFAULT '',
 price DECIMAL(12,2) DEFAULT 0,
 status VARCHAR(40) DEFAULT 'on_sale',
 created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
"CREATE TABLE IF NOT EXISTS gm_v_admin_logs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 module VARCHAR(80) DEFAULT '',
 action VARCHAR(80) DEFAULT '',
 content TEXT,
 created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    ];
    $ok=0; $fail=0;
    foreach($sqls as $s){ if(sql_exec($pdo,$s)) $ok++; else $fail++; }
    return ['ok'=>$ok,'fail'=>$fail];
}

$path=p('path');
ensure_tables($pdo);

if($path==='v42/categories'){ outj(0,'ok',['items'=>[
['name'=>'包邮专区','icon'=>'local_shipping','keyword'=>'small goods'],
['name'=>'女装','icon'=>'checkroom','keyword'=>'women clothes'],
['name'=>'手机配件','icon'=>'phone_iphone','keyword'=>'phone case'],
['name'=>'美妆','icon'=>'face','keyword'=>'makeup'],
['name'=>'鞋包','icon'=>'shopping_bag','keyword'=>'bag'],
['name'=>'家居','icon'=>'chair','keyword'=>'home'],
['name'=>'母婴','icon'=>'child_care','keyword'=>'baby'],
['name'=>'数码','icon'=>'devices','keyword'=>'digital']
]]); }
if($path==='v43/goods-rich-detail'){ outj(0,'ok',['goods_id'=>p('goods_id','1'),'images'=>[],'sku'=>[['name'=>'颜色','values'=>['黑色','白色','蓝色']],['name'=>'规格','values'=>['S','M','L']]],'attrs'=>['包邮'=>'是','跨境运费'=>'到金边仓称重后支付','售后'=>'支持平台协助']]); }
if($path==='v44/cart/list'){ outj(0,'ok',['items'=>[], 'total'=>0, 'note'=>'购物车表已创建，前端可接入。']); }
if($path==='v44/cart/add'){ try{$st=$pdo->prepare("INSERT INTO gm_v_cart(user_key,goods_id,title,price,qty,sku_text) VALUES(?,?,?,?,?,?)");$st->execute([p('user_key','app_user'),intval(p('goods_id','1')),p('title','GoodMall 商品'),floatval(p('price','0')),intval(p('qty','1')),p('sku_text','默认')]);outj(0,'ok',['cart_id'=>$pdo->lastInsertId()]);}catch(Throwable $e){ outj(1,'CART_ADD_FAILED',['error'=>$e->getMessage()]);} }
if($path==='v45/checkout/preview'){ outj(0,'ok',['goods_amount'=>floatval(p('goods_amount','10')),'shipping_pay_timing'=>'国际运费到金边/柬埔寨仓称重后再支付','can_use_wallet'=>true,'can_use_credit'=>true]); }
if($path==='v46/orders/list'){ try{$rows=$pdo->query("SELECT * FROM gm_v_orders ORDER BY id DESC LIMIT 30")->fetchAll();}catch(Throwable $e){$rows=[];} outj(0,'ok',['items'=>$rows]); }
if($path==='v47/logistics/timeline'){ $pid=intval(p('package_id','1')); try{$st=$pdo->prepare("SELECT * FROM gm_v_package_logs WHERE package_id=? ORDER BY id ASC");$st->execute([$pid]);$rows=$st->fetchAll();}catch(Throwable $e){$rows=[];} if(!$rows){$rows=[['status'=>'china_inbound','content'=>'中国仓入库'],['status'=>'china_outbound','content'=>'中国仓出仓'],['status'=>'transit','content'=>'国际运输中'],['status'=>'phnom_penh','content'=>'到达金边仓，待称重付国际运费']];} outj(0,'ok',['package_id'=>$pid,'timeline'=>$rows]);}
if($path==='v48/shipping/preview'){ outj(0,'ok',['package_id'=>p('package_id','1'),'weight'=>floatval(p('weight','1')),'volume'=>floatval(p('volume','0')),'international_fee'=>floatval(p('fee','4.5')),'rule'=>'实重/体积重取较大，到金边仓后计费']); }
if($path==='v49/pickup/info'){ outj(0,'ok',['package_id'=>p('package_id','1'),'pickup_code'=>'PU'.date('ymdHis'),'qr_text'=>'GoodMallPickup-'.p('package_id','1'),'barcode_text'=>'GoodMallPickup-'.p('package_id','1'),'status'=>'wait_pickup']); }
if($path==='v50/delivery/detail'){ outj(0,'ok',['delivery_no'=>'DL'.date('YmdHis'),'status'=>'配送待安排','fee'=>floatval(p('fee','1.5')),'address'=>p('address','Phnom Penh')]); }
if($path==='v51/merchant/center'){ outj(0,'ok',['merchant_id'=>p('merchant_id','1'),'status'=>'pending','menus'=>['商家入驻','商品管理','订单处理','钱包结算','数据看板']]); }
if($path==='v52/merchant/paid-collect'){ outj(0,'ok',['quota'=>100,'used'=>0,'plans'=>[['name'=>'Starter','quota'=>100,'price'=>9.9],['name'=>'Pro','quota'=>1000,'price'=>49.9]],'markup_rules'=>['percent'=>60,'fixed'=>0]]); }
if($path==='v53/merchant/goods'){ try{$rows=$pdo->query("SELECT * FROM gm_v_merchant_goods ORDER BY id DESC LIMIT 30")->fetchAll();}catch(Throwable $e){$rows=[];} outj(0,'ok',['items'=>$rows]); }
if($path==='v54/merchant/orders'){ try{$rows=$pdo->query("SELECT * FROM gm_v_orders ORDER BY id DESC LIMIT 30")->fetchAll();}catch(Throwable $e){$rows=[];} outj(0,'ok',['items'=>$rows]); }
if($path==='v55/wallet/full'){ try{$rows=$pdo->query("SELECT * FROM gm_v_wallet_logs ORDER BY id DESC LIMIT 30")->fetchAll();}catch(Throwable $e){$rows=[];} outj(0,'ok',['balance'=>100,'frozen'=>0,'logs'=>$rows]); }
if($path==='v56/credit/full'){ outj(0,'ok',['credit_limit'=>100,'used_amount'=>0,'available_amount'=>100,'risk_level'=>'normal','suggest_rule'=>'客户累计净利润约 10% 作为建议额度']); }
if($path==='v57/affiliate/center'){ outj(0,'ok',['invite_code'=>'GM'.mt_rand(100000,999999),'clicks'=>count_table($pdo,'gm_v_affiliate_logs'),'commission_pending'=>0,'menus'=>['推广链接','推广海报','点击统计','成交佣金','提现']]); }
if($path==='v58/ai/customer-service'){ outj(0,'ok',['answer'=>'商品款下单时支付；国际运费在包裹到金边/柬埔寨仓入库称重后再支付。']); }
if($path==='v59/ai/marketing'){ $title=p('title','GoodMall 包邮商品'); outj(0,'ok',['facebook'=>"发现一个适合跨境购物的好物：$title。商品款先付，国际运费到仓称重后再付。",'tiktok'=>"这个跨境购物方式更透明：先买商品，到金边仓后再看真实运费。",'poster_title'=>'FREE SHIPPING / 包邮精选']); }
if($path==='v60/kg/summary'){ outj(0,'ok',['nodes'=>['商品','分类','用户','物流','信用','商家','推广','AI客服'],'edges'=>count_table($pdo,'gm_v_kg_edges')]); }
if($path==='v61/admin/dashboard'){ $tables=['gm_goods','gm_v_orders','gm_v_packages','gm_v_wallet_logs','gm_v_merchants','gm_v_affiliate_logs','gm_v_ai_logs']; $summary=[]; foreach($tables as $t){$summary[$t]=count_table($pdo,$t);} outj(0,'ok',['summary'=>$summary]); }
if($path==='v62/admin/orders'){ try{$rows=$pdo->query("SELECT * FROM gm_v_orders ORDER BY id DESC LIMIT 50")->fetchAll();}catch(Throwable $e){$rows=[];} outj(0,'ok',['items'=>$rows]); }
if($path==='v63/admin/logistics'){ try{$rows=$pdo->query("SELECT * FROM gm_v_packages ORDER BY id DESC LIMIT 50")->fetchAll();}catch(Throwable $e){$rows=[];} outj(0,'ok',['items'=>$rows,'actions'=>['入库','称重','设置国际运费','生成自提码','扫码核销','导出清关数据']]); }
if($path==='v42-v63/check'){ outj(0,'ok',['tables'=>ensure_tables($pdo),'versions'=>'V42-V63','routes'=>['v42/categories','v43/goods-rich-detail','v44/cart/list','v45/checkout/preview','v46/orders/list','v47/logistics/timeline','v48/shipping/preview','v49/pickup/info','v50/delivery/detail','v51/merchant/center','v52/merchant/paid-collect','v53/merchant/goods','v54/merchant/orders','v55/wallet/full','v56/credit/full','v57/affiliate/center','v58/ai/customer-service','v59/ai/marketing','v60/kg/summary','v61/admin/dashboard','v62/admin/orders','v63/admin/logistics']]); }
outj(1,'ROUTE_NOT_FOUND_V42_V63',['path'=>$path]);
