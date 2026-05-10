<?php
ini_set('display_errors','0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin:*');
header('Access-Control-Allow-Headers:*');
header('Access-Control-Allow-Methods:GET,POST,OPTIONS');
if ($_SERVER['REQUEST_METHOD']==='OPTIONS') exit;

function gm_out($code=0,$message='ok',$data=[]){
    echo json_encode([
        'code'=>$code,
        'message'=>$message,
        'data'=>$data,
        'request_id'=>date('YmdHis').mt_rand(1000,9999)
    ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}
function gm_p($k,$d=''){ return isset($_REQUEST[$k]) ? trim((string)$_REQUEST[$k]) : $d; }

$host='127.0.0.1'; $db='khmail'; $user='khmail'; $pass='19950102';
try{
    $pdo=new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4",$user,$pass,[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
}catch(Throwable $e){ gm_out(1,'DB_CONNECT_FAILED',['error'=>$e->getMessage()]); }

function gm_table_exists($pdo,$table){
    try{$st=$pdo->prepare("SHOW TABLES LIKE ?");$st->execute([$table]);return (bool)$st->fetchColumn();}catch(Throwable $e){return false;}
}
function gm_cols($pdo,$table){
    $out=[]; try{foreach($pdo->query("SHOW COLUMNS FROM `$table`") as $r)$out[]=$r['Field'];}catch(Throwable $e){} return $out;
}
function gm_sql($pdo,$sql){
    try{$pdo->exec($sql); return true;}catch(Throwable $e){ return false; }
}
function gm_now(){ return date('Y-m-d H:i:s'); }
function gm_pick($arr,$keys,$default=''){
    foreach($keys as $k){ if(isset($arr[$k]) && $arr[$k]!=='' && $arr[$k]!==null) return $arr[$k]; }
    return $default;
}
function gm_json($v){ return json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); }

function gm_ensure_tables($pdo){
    $sqls=[];
    $sqls[]="CREATE TABLE IF NOT EXISTS gm_v_orders (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      order_no VARCHAR(64) NOT NULL,
      user_key VARCHAR(80) DEFAULT '',
      goods_id BIGINT DEFAULT 0,
      goods_title VARCHAR(255) DEFAULT '',
      goods_amount DECIMAL(12,2) DEFAULT 0,
      pay_status VARCHAR(40) DEFAULT 'pending_goods_pay',
      logistics_status VARCHAR(40) DEFAULT 'created',
      package_id BIGINT DEFAULT 0,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uk_order_no(order_no)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sqls[]="CREATE TABLE IF NOT EXISTS gm_v_packages (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      package_no VARCHAR(64) NOT NULL,
      order_id BIGINT DEFAULT 0,
      user_key VARCHAR(80) DEFAULT '',
      status VARCHAR(40) DEFAULT 'created',
      weight DECIMAL(10,2) DEFAULT 0,
      volume DECIMAL(10,2) DEFAULT 0,
      international_fee DECIMAL(12,2) DEFAULT 0,
      local_delivery_fee DECIMAL(12,2) DEFAULT 0,
      pickup_code VARCHAR(80) DEFAULT '',
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uk_package_no(package_no)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sqls[]="CREATE TABLE IF NOT EXISTS gm_v_package_logs (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      package_id BIGINT DEFAULT 0,
      status VARCHAR(60) DEFAULT '',
      content VARCHAR(255) DEFAULT '',
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sqls[]="CREATE TABLE IF NOT EXISTS gm_v_wallet_logs (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      user_key VARCHAR(80) DEFAULT '',
      type VARCHAR(60) DEFAULT '',
      amount DECIMAL(12,2) DEFAULT 0,
      balance_after DECIMAL(12,2) DEFAULT 0,
      ref_type VARCHAR(60) DEFAULT '',
      ref_id BIGINT DEFAULT 0,
      note VARCHAR(255) DEFAULT '',
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sqls[]="CREATE TABLE IF NOT EXISTS gm_v_credit (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      user_key VARCHAR(80) NOT NULL,
      credit_limit DECIMAL(12,2) DEFAULT 0,
      used_amount DECIMAL(12,2) DEFAULT 0,
      risk_level VARCHAR(40) DEFAULT 'normal',
      score INT DEFAULT 60,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uk_user(user_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sqls[]="CREATE TABLE IF NOT EXISTS gm_v_merchants (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      merchant_name VARCHAR(160) DEFAULT '',
      user_key VARCHAR(80) DEFAULT '',
      status VARCHAR(40) DEFAULT 'pending',
      collect_quota INT DEFAULT 0,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sqls[]="CREATE TABLE IF NOT EXISTS gm_v_affiliate_logs (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      affiliate_id BIGINT DEFAULT 0,
      user_key VARCHAR(80) DEFAULT '',
      goods_id BIGINT DEFAULT 0,
      order_id BIGINT DEFAULT 0,
      event_type VARCHAR(40) DEFAULT 'click',
      commission DECIMAL(12,2) DEFAULT 0,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sqls[]="CREATE TABLE IF NOT EXISTS gm_v_ai_logs (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      user_key VARCHAR(80) DEFAULT '',
      module VARCHAR(80) DEFAULT '',
      prompt TEXT,
      answer TEXT,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sqls[]="CREATE TABLE IF NOT EXISTS gm_v_kg_edges (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      subject VARCHAR(160) DEFAULT '',
      predicate VARCHAR(80) DEFAULT '',
      object VARCHAR(160) DEFAULT '',
      weight DECIMAL(10,2) DEFAULT 1,
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $ok=0; $fail=0;
    foreach($sqls as $s){ if(gm_sql($pdo,$s)) $ok++; else $fail++; }
    return ['ok'=>$ok,'fail'=>$fail];
}

function gm_live_import($keyword,$pageSize=20){
    $host=$_SERVER['HTTP_HOST'] ?? 'api-test.khmail.cn';
    $url="https://$host/native-api/index.php?path=taobao/live-import&keyword=".urlencode($keyword)."&pageSize=".intval($pageSize);
    $ctx=stream_context_create(['http'=>['timeout'=>40,'ignore_errors'=>true],'ssl'=>['verify_peer'=>false,'verify_peer_name'=>false]]);
    $raw=@file_get_contents($url,false,$ctx);
    $json=json_decode((string)$raw,true);
    return ['url'=>$url,'json'=>$json,'raw_preview'=>mb_substr((string)$raw,0,300)];
}

function gm_local_search($pdo,$keyword,$pageSize=20){
    if(!gm_table_exists($pdo,'gm_goods')) return [];
    $cols=gm_cols($pdo,'gm_goods');
    $id=in_array('id',$cols,true)?'id':(in_array('goods_id',$cols,true)?'goods_id':'id');
    $title=in_array('title',$cols,true)?'title':(in_array('goods_name',$cols,true)?'goods_name':(in_array('name',$cols,true)?'name':''));
    $pic=in_array('pic_url',$cols,true)?'pic_url':(in_array('image',$cols,true)?'image':(in_array('thumb',$cols,true)?'thumb':''));
    $price=in_array('final_price',$cols,true)?'final_price':(in_array('sell_price',$cols,true)?'sell_price':(in_array('price',$cols,true)?'price':''));
    $cost=in_array('cost_price',$cols,true)?'cost_price':'';
    $select="CAST(`$id` AS CHAR) id";
    $select.=$title?",CAST(`$title` AS CHAR) title":",'' title";
    $select.=$pic?",CAST(`$pic` AS CHAR) pic_url":",'' pic_url";
    $select.=$price?",CAST(`$price` AS CHAR) price":",'' price";
    $select.=$cost?",CAST(`$cost` AS CHAR) cost_price":",'' cost_price";
    try{
        if($keyword!=='' && $title){
            $st=$pdo->prepare("SELECT $select FROM gm_goods WHERE `$title` LIKE ? ORDER BY `$id` DESC LIMIT ".intval($pageSize));
            $st->execute(['%'.$keyword.'%']);
        }else{
            $st=$pdo->query("SELECT $select FROM gm_goods ORDER BY `$id` DESC LIMIT ".intval($pageSize));
        }
        $items=$st->fetchAll();
        foreach($items as &$it){
            $priceNum=floatval($it['price'] ?: $it['cost_price']);
            $it['price_usd']=$priceNum;
            $it['free_shipping']=true;
            $it['badge']='FREE SHIPPING / 包邮';
            $it['source']='gm_goods';
        }
        return $items;
    }catch(Throwable $e){ return []; }
}

$path=gm_p('path');

if($path==='v25/search-auto'){
    $keyword=gm_p('keyword','bag');
    $pageSize=max(1,min(30,intval(gm_p('pageSize','20'))));
    $items=gm_local_search($pdo,$keyword,$pageSize);
    $auto=false; $import=null;
    if(count($items)==0 && $keyword!==''){
        $auto=true;
        $import=gm_live_import($keyword,$pageSize);
        $items=gm_local_search($pdo,$keyword,$pageSize);
    }
    gm_out(0,'ok',['keyword'=>$keyword,'auto_import'=>$auto,'import'=>$import,'items'=>$items]);
}

if($path==='v26/goods-detail-full'){
    $id=gm_p('id',gm_p('goods_id','1'));
    $detail=null;
    try{
        $st=$pdo->prepare("SELECT * FROM gm_goods WHERE id=? LIMIT 1");
        $st->execute([$id]);
        $detail=$st->fetch();
    }catch(Throwable $e){}
    gm_out($detail?0:1,$detail?'ok':'GOODS_NOT_FOUND',[
        'goods'=>$detail,
        'detail_images'=>[],
        'sku'=>[],
        'note'=>'V26 已预留详情图、SKU、翻译字段。'
    ]);
}

if($path==='v27/cart/add'){
    gm_out(0,'ok',['cart_id'=>time(),'goods_id'=>gm_p('goods_id',''),'qty'=>intval(gm_p('qty','1')),'note'=>'V27 购物车接口已预留，后续可接正式 cart 表。']);
}

if($path==='v28/order/create'){
    gm_ensure_tables($pdo);
    $goodsId=intval(gm_p('goods_id','0'));
    $userKey=gm_p('user_key','v28_user');
    $amount=floatval(gm_p('amount','0'));
    $title='GoodMall 商品';
    if($goodsId>0){
        try{$st=$pdo->prepare("SELECT * FROM gm_goods WHERE id=? LIMIT 1");$st->execute([$goodsId]);$g=$st->fetch(); if($g){$title=$g['title']??($g['goods_name']??$title); $amount=$amount>0?$amount:floatval($g['final_price']??($g['sell_price']??($g['price']??0)));}}catch(Throwable $e){}
    }
    $orderNo='GM'.date('YmdHis').mt_rand(1000,9999);
    try{
        $st=$pdo->prepare("INSERT INTO gm_v_orders(order_no,user_key,goods_id,goods_title,goods_amount,pay_status,logistics_status) VALUES(?,?,?,?,?,'pending_goods_pay','created')");
        $st->execute([$orderNo,$userKey,$goodsId,$title,$amount]);
        $orderId=$pdo->lastInsertId();
        gm_out(0,'ok',['order_id'=>$orderId,'order_no'=>$orderNo,'goods_amount'=>$amount,'note'=>'只创建商品款订单，国际运费不在此支付。']);
    }catch(Throwable $e){ gm_out(1,'ORDER_CREATE_FAILED',['error'=>$e->getMessage()]); }
}

if($path==='v28/order/pay-goods'){
    gm_ensure_tables($pdo);
    $orderId=intval(gm_p('order_id','0'));
    try{
        $pdo->prepare("UPDATE gm_v_orders SET pay_status='goods_paid', logistics_status='purchasing' WHERE id=?")->execute([$orderId]);
        gm_out(0,'ok',['order_id'=>$orderId,'pay_status'=>'goods_paid','note'=>'商品款已支付，国际运费等待到金边仓称重后支付。']);
    }catch(Throwable $e){ gm_out(1,'PAY_GOODS_FAILED',['error'=>$e->getMessage()]); }
}

if($path==='v29/package/create'){
    gm_ensure_tables($pdo);
    $orderId=intval(gm_p('order_id','0'));
    $userKey=gm_p('user_key','v29_user');
    $no='PKG'.date('YmdHis').mt_rand(1000,9999);
    try{
        $st=$pdo->prepare("INSERT INTO gm_v_packages(package_no,order_id,user_key,status) VALUES(?,?,?,'china_inbound')");
        $st->execute([$no,$orderId,$userKey]);
        $pid=$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO gm_v_package_logs(package_id,status,content) VALUES(?,?,?)")->execute([$pid,'china_inbound','中国仓入库']);
        $pdo->prepare("UPDATE gm_v_orders SET package_id=?, logistics_status='china_inbound' WHERE id=?")->execute([$pid,$orderId]);
        gm_out(0,'ok',['package_id'=>$pid,'package_no'=>$no,'status'=>'china_inbound']);
    }catch(Throwable $e){ gm_out(1,'PACKAGE_CREATE_FAILED',['error'=>$e->getMessage()]); }
}

if($path==='v29/package/detail'){
    gm_ensure_tables($pdo);
    $pid=intval(gm_p('package_id','0'));
    $pkg=null; $logs=[];
    try{$st=$pdo->prepare("SELECT * FROM gm_v_packages WHERE id=? LIMIT 1");$st->execute([$pid]);$pkg=$st->fetch();$st=$pdo->prepare("SELECT * FROM gm_v_package_logs WHERE package_id=? ORDER BY id ASC");$st->execute([$pid]);$logs=$st->fetchAll();}catch(Throwable $e){}
    gm_out($pkg?0:1,$pkg?'ok':'PACKAGE_NOT_FOUND',['package'=>$pkg,'logs'=>$logs]);
}

if($path==='v30/shipping/set-fee'){
    gm_ensure_tables($pdo);
    $pid=intval(gm_p('package_id','0'));
    $fee=floatval(gm_p('international_fee','4.5'));
    $weight=floatval(gm_p('weight','1'));
    try{
        $pdo->prepare("UPDATE gm_v_packages SET international_fee=?, weight=?, status='arrived_phnom_penh_wait_shipping_pay' WHERE id=?")->execute([$fee,$weight,$pid]);
        $pdo->prepare("INSERT INTO gm_v_package_logs(package_id,status,content) VALUES(?,?,?)")->execute([$pid,'arrived_phnom_penh_wait_shipping_pay','到达金边仓，待支付国际运费']);
        gm_out(0,'ok',['package_id'=>$pid,'international_fee'=>$fee,'note'=>'国际运费到仓称重后再支付。']);
    }catch(Throwable $e){ gm_out(1,'SET_FEE_FAILED',['error'=>$e->getMessage()]); }
}

if($path==='v30/shipping/pay'){
    gm_ensure_tables($pdo);
    $pid=intval(gm_p('package_id','0'));
    try{
        $pdo->prepare("UPDATE gm_v_packages SET status='shipping_paid_wait_pickup_or_delivery' WHERE id=?")->execute([$pid]);
        $pdo->prepare("INSERT INTO gm_v_package_logs(package_id,status,content) VALUES(?,?,?)")->execute([$pid,'shipping_paid','国际运费已支付，可自提或配送']);
        gm_out(0,'ok',['package_id'=>$pid,'status'=>'shipping_paid_wait_pickup_or_delivery']);
    }catch(Throwable $e){ gm_out(1,'PAY_SHIPPING_FAILED',['error'=>$e->getMessage()]); }
}

if($path==='v31/pickup/create-code'){
    gm_ensure_tables($pdo);
    $pid=intval(gm_p('package_id','0'));
    $code='PU'.date('ymdHis').mt_rand(100,999);
    try{
        $pdo->prepare("UPDATE gm_v_packages SET pickup_code=?, status='wait_pickup' WHERE id=?")->execute([$code,$pid]);
        $pdo->prepare("INSERT INTO gm_v_package_logs(package_id,status,content) VALUES(?,?,?)")->execute([$pid,'wait_pickup','已生成自提码']);
        gm_out(0,'ok',['package_id'=>$pid,'pickup_code'=>$code,'qr_text'=>$code,'barcode_text'=>$code]);
    }catch(Throwable $e){ gm_out(1,'PICKUP_CODE_FAILED',['error'=>$e->getMessage()]); }
}

if($path==='v32/delivery/create'){
    gm_ensure_tables($pdo);
    gm_out(0,'ok',['delivery_no'=>'DL'.date('YmdHis'),'status'=>'delivery_created','local_delivery_fee'=>floatval(gm_p('fee','1.5'))]);
}

if($path==='v33/wallet/logs'){
    gm_ensure_tables($pdo);
    $userKey=gm_p('user_key','v33_user');
    try{$st=$pdo->prepare("SELECT * FROM gm_v_wallet_logs WHERE user_key=? ORDER BY id DESC LIMIT 50");$st->execute([$userKey]);$rows=$st->fetchAll();}catch(Throwable $e){$rows=[];}
    gm_out(0,'ok',['user_key'=>$userKey,'logs'=>$rows]);
}

if($path==='v34/credit/info'){
    gm_ensure_tables($pdo);
    $userKey=gm_p('user_key','v34_user');
    try{
        $pdo->prepare("INSERT IGNORE INTO gm_v_credit(user_key,credit_limit,used_amount,risk_level,score) VALUES(?,100,0,'normal',70)")->execute([$userKey]);
        $st=$pdo->prepare("SELECT * FROM gm_v_credit WHERE user_key=? LIMIT 1");$st->execute([$userKey]);$row=$st->fetch();
        gm_out(0,'ok',['credit'=>$row]);
    }catch(Throwable $e){ gm_out(1,'CREDIT_FAILED',['error'=>$e->getMessage()]); }
}

if($path==='v35/merchant/apply'){
    gm_ensure_tables($pdo);
    $name=gm_p('merchant_name','GoodMall Merchant');
    $userKey=gm_p('user_key','merchant_user');
    try{$pdo->prepare("INSERT INTO gm_v_merchants(merchant_name,user_key,status,collect_quota) VALUES(?,?,'pending',100)")->execute([$name,$userKey]);gm_out(0,'ok',['merchant_id'=>$pdo->lastInsertId(),'status'=>'pending']);}catch(Throwable $e){gm_out(1,'MERCHANT_APPLY_FAILED',['error'=>$e->getMessage()]);}
}

if($path==='v36/merchant/collect-quota'){
    gm_ensure_tables($pdo);
    gm_out(0,'ok',['quota'=>100,'used'=>0,'rules'=>['percent_markup'=>60,'fixed_markup'=>0],'note'=>'商家付费采集额度接口已预留。']);
}

if($path==='v37/affiliate/click'){
    gm_ensure_tables($pdo);
    try{$pdo->prepare("INSERT INTO gm_v_affiliate_logs(affiliate_id,user_key,goods_id,event_type) VALUES(?,?,?,'click')")->execute([intval(gm_p('affiliate_id','0')),gm_p('user_key',''),intval(gm_p('goods_id','0'))]);gm_out(0,'ok',['click_id'=>$pdo->lastInsertId()]);}catch(Throwable $e){gm_out(1,'AFFILIATE_CLICK_FAILED',['error'=>$e->getMessage()]);}
}

if($path==='v38/ai/chat'){
    gm_ensure_tables($pdo);
    $prompt=gm_p('prompt','国际运费什么时候支付？');
    $answer='商品款下单时支付；国际运费在包裹到金边/柬埔寨仓入库称重后再支付，可选择自提或配送。';
    try{$pdo->prepare("INSERT INTO gm_v_ai_logs(user_key,module,prompt,answer) VALUES(?,?,?,?)")->execute([gm_p('user_key','ai_user'),'customer_service',$prompt,$answer]);}catch(Throwable $e){}
    gm_out(0,'ok',['answer'=>$answer]);
}

if($path==='v39/admin/summary'){
    gm_ensure_tables($pdo);
    $tables=['gm_v_orders','gm_v_packages','gm_v_wallet_logs','gm_v_credit','gm_v_merchants','gm_v_affiliate_logs','gm_v_ai_logs','gm_v_kg_edges'];
    $summary=[];
    foreach($tables as $t){try{$summary[$t]=intval($pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn());}catch(Throwable $e){$summary[$t]=-1;}}
    gm_out(0,'ok',['summary'=>$summary,'note'=>'V39 后台统计接口已预留。']);
}

if($path==='v25-v39/check'){
    $r=gm_ensure_tables($pdo);
    gm_out(0,'ok',['tables'=>$r,'versions'=>'V25-V39']);
}

gm_out(1,'ROUTE_NOT_FOUND_V25_V39',['path'=>$path]);
