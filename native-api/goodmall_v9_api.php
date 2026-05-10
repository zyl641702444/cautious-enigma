<?php
require_once __DIR__ . '/goodmall_v9_schema.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin:*');
header('Access-Control-Allow-Headers:*');
header('Access-Control-Allow-Methods:GET,POST,OPTIONS');
if ($_SERVER['REQUEST_METHOD']==='OPTIONS') exit;

function out($c=0,$m='ok',$d=[]){
    echo json_encode(['code'=>$c,'message'=>$m,'data'=>$d,'request_id'=>date('YmdHis').mt_rand(1000,9999)], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}
function p($k,$d=''){return isset($_REQUEST[$k])?trim((string)$_REQUEST[$k]):$d;}
function need($k){$v=p($k); if($v==='') out(1,'MISSING_'.strtoupper($k)); return $v;}

gm_v9_install_schema();

$path = p('path');

try {
switch ($path) {
    case 'v9/schema-install':
        out(0,'ok',['installed'=>true]);

    case 'v9/order/create-real': {
        $userKey = p('user_key','v9_user');
        $goodsId = intval(p('goods_id','167524'));
        $qty = max(1, intval(p('qty','1')));
        $amount = round(floatval(p('goods_amount','9.99')) * $qty, 2);
        $orderNo = 'GM'.date('YmdHis').mt_rand(1000,9999);

        $orderId = gm_v9_exec(
            "INSERT INTO gm_v9_orders(order_no,user_key,goods_id,goods_title,qty,goods_amount,status,receiver_name,receiver_phone,receiver_address) VALUES(?,?,?,?,?,?,?,?,?,?)",
            [$orderNo,$userKey,$goodsId,p('goods_title','GoodMall测试商品'),$qty,$amount,'created',p('receiver_name','Test'),p('receiver_phone','855000000'),p('receiver_address','Phnom Penh')]
        );

        $packageNo = 'PKG'.date('YmdHis').mt_rand(1000,9999);
        $packageId = gm_v9_exec(
            "INSERT INTO gm_v9_packages(package_no,order_id,user_key,goods_id,status) VALUES(?,?,?,?,?)",
            [$packageNo,$orderId,$userKey,$goodsId,'reported']
        );

        gm_v9_exec("INSERT INTO gm_v9_package_logs(package_id,status,title,content,location) VALUES(?,?,?,?,?)", [$packageId,'reported','已报备','订单创建后自动生成包裹','System']);

        out(0,'ok',['order_id'=>$orderId,'order_no'=>$orderNo,'package_id'=>$packageId,'package_no'=>$packageNo,'status'=>'created']);
    }

    case 'v9/order/pay-goods-real': {
        $userKey = p('user_key','v9_user');
        $orderId = intval(need('order_id'));
        $order = gm_v9_one("SELECT * FROM gm_v9_orders WHERE id=?", [$orderId]);
        if (!$order) out(1,'ORDER_NOT_FOUND');

        $wallet = gm_v9_wallet($userKey);
        $before = floatval($wallet['balance']);
        $amount = floatval($order['goods_amount']);
        if ($before < $amount) out(1,'BALANCE_NOT_ENOUGH', ['balance'=>$before,'need'=>$amount]);

        $after = round($before - $amount, 2);
        gm_v9_exec("UPDATE gm_v9_wallets SET balance=? WHERE user_key=?", [$after,$userKey]);
        gm_v9_exec("UPDATE gm_v9_orders SET status='goods_paid' WHERE id=?", [$orderId]);
        gm_v9_wallet_log($userKey,'goods_pay',-$amount,$before,$after,'order',$orderId,'商品款支付');

        out(0,'ok',['order_id'=>$orderId,'before'=>$before,'amount'=>$amount,'after'=>$after,'status'=>'goods_paid']);
    }

    case 'v9/tms/status-real': {
        $packageId = intval(need('package_id'));
        $status = need('status');
        $map = [
            'cn_inbound'=>'中国仓已入库',
            'weighted'=>'已称重',
            'cn_outbound'=>'中国仓已出仓',
            'pp_inbound'=>'金边仓已入库',
            'international_paid'=>'国际运费已付',
            'pickup_waiting'=>'待自提',
            'delivery'=>'配送中',
            'signed'=>'已签收',
        ];
        $title = $map[$status] ?? $status;
        $extra = [];
        if ($status === 'weighted') {
            $extra[] = floatval(p('weight_kg','0'));
            $extra[] = floatval(p('volume_cbm','0'));
            gm_v9_exec("UPDATE gm_v9_packages SET status=?, weight_kg=?, volume_cbm=? WHERE id=?", [$status,$extra[0],$extra[1],$packageId]);
        } else if ($status === 'cn_outbound') {
            gm_v9_exec("UPDATE gm_v9_packages SET status=?, cabinet_no=? WHERE id=?", [$status,p('cabinet_no',''),$packageId]);
        } else {
            gm_v9_exec("UPDATE gm_v9_packages SET status=? WHERE id=?", [$status,$packageId]);
        }

        gm_v9_exec("INSERT INTO gm_v9_package_logs(package_id,status,title,content,location) VALUES(?,?,?,?,?)", [$packageId,$status,$title,p('content',$title),p('location','')]);
        out(0,'ok',['package_id'=>$packageId,'status'=>$status,'title'=>$title]);
    }

    case 'v9/logistics/fee-set-real': {
        $packageId = intval(need('package_id'));
        $intl = floatval(p('international_fee','4.5'));
        $delivery = floatval(p('delivery_fee','1.5'));
        gm_v9_exec("UPDATE gm_v9_packages SET international_fee=?, delivery_fee=?, fee_status='wait_pay' WHERE id=?", [$intl,$delivery,$packageId]);
        gm_v9_exec("INSERT INTO gm_v9_package_logs(package_id,status,title,content,location) VALUES(?,?,?,?,?)", [$packageId,'fee_set','已设置国际运费','等待客户支付国际运费','Phnom Penh']);
        out(0,'ok',['package_id'=>$packageId,'international_fee'=>$intl,'delivery_fee'=>$delivery,'fee_status'=>'wait_pay']);
    }

    case 'v9/logistics/pay-international-real': {
        $userKey = p('user_key','v9_user');
        $packageId = intval(need('package_id'));
        $pkg = gm_v9_one("SELECT * FROM gm_v9_packages WHERE id=?", [$packageId]);
        if (!$pkg) out(1,'PACKAGE_NOT_FOUND');
        $amount = floatval($pkg['international_fee']);
        if ($amount <= 0) $amount = floatval(p('international_fee','4.5'));

        $wallet = gm_v9_wallet($userKey);
        $before = floatval($wallet['balance']);
        if ($before < $amount) out(1,'BALANCE_NOT_ENOUGH', ['balance'=>$before,'need'=>$amount]);

        $after = round($before - $amount, 2);
        gm_v9_exec("UPDATE gm_v9_wallets SET balance=? WHERE user_key=?", [$after,$userKey]);
        gm_v9_exec("UPDATE gm_v9_packages SET status='international_paid', fee_status='paid', international_fee=? WHERE id=?", [$amount,$packageId]);
        gm_v9_wallet_log($userKey,'international_fee_pay',-$amount,$before,$after,'package',$packageId,'支付国际运费');
        gm_v9_exec("INSERT INTO gm_v9_package_logs(package_id,status,title,content,location) VALUES(?,?,?,?,?)", [$packageId,'international_paid','国际运费已付','客户已支付国际运费','Phnom Penh']);

        out(0,'ok',['package_id'=>$packageId,'before'=>$before,'amount'=>$amount,'after'=>$after,'status'=>'international_paid']);
    }

    case 'v9/logistics/create-pickup-real': {
        $packageId = intval(need('package_id'));
        $code = 'PU'.mt_rand(100000,999999);
        gm_v9_exec("UPDATE gm_v9_packages SET pickup_code=?, status='pickup_waiting' WHERE id=?", [$code,$packageId]);
        gm_v9_exec("INSERT INTO gm_v9_package_logs(package_id,status,title,content,location) VALUES(?,?,?,?,?)", [$packageId,'pickup_waiting','已生成自提码','客户可到仓库/自提点扫码取货','Phnom Penh']);
        out(0,'ok',['package_id'=>$packageId,'pickup_code'=>$code,'status'=>'pickup_waiting']);
    }

    case 'v9/package/detail-real': {
        $packageId = intval(need('package_id'));
        $pkg = gm_v9_one("SELECT * FROM gm_v9_packages WHERE id=?", [$packageId]);
        $logs = gm_v9_rows("SELECT * FROM gm_v9_package_logs WHERE package_id=? ORDER BY id ASC", [$packageId]);
        out(0,'ok',['package'=>$pkg,'logs'=>$logs]);
    }

    case 'v9/wallet/summary-real': {
        $userKey = p('user_key','v9_user');
        $wallet = gm_v9_wallet($userKey);
        $logs = gm_v9_rows("SELECT * FROM gm_v9_wallet_logs WHERE user_key=? ORDER BY id DESC LIMIT 20", [$userKey]);
        out(0,'ok',['wallet'=>$wallet,'logs'=>$logs]);
    }

    case 'v9/merchant/apply-real': {
        $no = 'M'.date('YmdHis').mt_rand(1000,9999);
        $id = gm_v9_exec("INSERT INTO gm_v9_merchants(merchant_no,shop_name,contact_name,contact_phone,status,collect_quota,wallet_balance) VALUES(?,?,?,?,?,?,?)", [
            $no,p('shop_name','V9测试店铺'),p('contact_name','商家'),p('contact_phone','855000000'),'pending',1000,0
        ]);
        out(0,'ok',['merchant_id'=>$id,'merchant_no'=>$no,'status'=>'pending']);
    }

    case 'v9/merchant/audit-real': {
        $merchantId = intval(need('merchant_id'));
        $status = p('status','approved');
        gm_v9_exec("UPDATE gm_v9_merchants SET status=? WHERE id=?", [$status,$merchantId]);
        out(0,'ok',['merchant_id'=>$merchantId,'status'=>$status]);
    }

    case 'v9/merchant/goods-create-real': {
        $merchantId = intval(need('merchant_id'));
        $goodsId = intval(p('goods_id','167524'));
        $id = gm_v9_exec("INSERT INTO gm_v9_merchant_goods(merchant_id,goods_id,title,cost_price,sale_price,status) VALUES(?,?,?,?,?,?)", [
            $merchantId,$goodsId,p('title','V9商家商品'),floatval(p('cost_price','10')),floatval(p('sale_price','16')),'draft'
        ]);
        out(0,'ok',['merchant_goods_id'=>$id,'status'=>'draft']);
    }

    case 'v9/merchant/dashboard-real': {
        $merchantId = intval(p('merchant_id','0'));
        $merchant = $merchantId ? gm_v9_one("SELECT * FROM gm_v9_merchants WHERE id=?", [$merchantId]) : null;
        $goodsCount = $merchantId ? gm_v9_one("SELECT COUNT(*) AS c FROM gm_v9_merchant_goods WHERE merchant_id=?", [$merchantId]) : ['c'=>0];
        out(0,'ok',['merchant'=>$merchant,'goods_count'=>intval($goodsCount['c'] ?? 0),'orders'=>0,'settlement'=>0]);
    }

    case 'v9/admin/dashboard-real': {
        $orders = gm_v9_one("SELECT COUNT(*) AS c FROM gm_v9_orders");
        $packages = gm_v9_one("SELECT COUNT(*) AS c FROM gm_v9_packages");
        $merchants = gm_v9_one("SELECT COUNT(*) AS c FROM gm_v9_merchants");
        out(0,'ok',['orders'=>intval($orders['c']??0),'packages'=>intval($packages['c']??0),'merchants'=>intval($merchants['c']??0)]);
    }

    case 'v9/admin/order-list-real': {
        $rows = gm_v9_rows("SELECT * FROM gm_v9_orders ORDER BY id DESC LIMIT 50");
        out(0,'ok',['items'=>$rows]);
    }

    case 'v9/admin/package-list-real': {
        $rows = gm_v9_rows("SELECT * FROM gm_v9_packages ORDER BY id DESC LIMIT 50");
        out(0,'ok',['items'=>$rows]);
    }

    case 'v9/admin/merchant-list-real': {
        $rows = gm_v9_rows("SELECT * FROM gm_v9_merchants ORDER BY id DESC LIMIT 50");
        out(0,'ok',['items'=>$rows]);
    }

    case 'v9/ai/log-real': {
        $scene = p('scene','ask');
        $input = p('input_text', p('question',''));
        $output = '测试AI输出：正式版后续接真实模型';
        $id = gm_v9_exec("INSERT INTO gm_v9_ai_logs(scene,user_key,input_text,output_text) VALUES(?,?,?,?)", [$scene,p('user_key','v9_user'),$input,$output]);
        out(0,'ok',['ai_log_id'=>$id,'scene'=>$scene,'output'=>$output]);
    }

    default:
        out(1,'ROUTE_NOT_FOUND_V9',['path'=>$path]);
}
} catch (Throwable $e) {
    out(1,'V9_SERVER_ERROR',['error'=>$e->getMessage(),'path'=>$path]);
}
