<?php
/**
 * GoodMall Stage2 Extra Routes - Safe Test Version
 * 只用于 H5 临时测试台。正式方向仍是 Flutter 原生 App + native-api。
 */
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');
header('Access-Control-Allow-Methods: GET,POST,OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

function gm_out($code = 0, $message = 'ok', $data = []) {
    echo json_encode([
        'code' => $code,
        'message' => $message,
        'data' => $data,
        'request_id' => date('YmdHis') . mt_rand(1000, 9999),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function gm_param($key, $default = '') {
    return isset($_REQUEST[$key]) ? trim((string)$_REQUEST[$key]) : $default;
}

function gm_db() {
    static $pdo = null;
    if ($pdo) return $pdo;

    $configs = [
        dirname(__DIR__, 2) . '/application/database.php',
        dirname(__DIR__) . '/application/database.php',
        '/www/wwwroot/khmail/application/database.php',
    ];

    $host = '127.0.0.1';
    $db = 'khmail';
    $user = 'khmail';
    $pass = '19950102';

    foreach ($configs as $file) {
        if (is_file($file)) {
            $cfg = include $file;
            if (is_array($cfg)) {
                $host = $cfg['hostname'] ?? $cfg['host'] ?? $host;
                $db = $cfg['database'] ?? $cfg['dbname'] ?? $db;
                $user = $cfg['username'] ?? $cfg['user'] ?? $user;
                $pass = $cfg['password'] ?? $cfg['pass'] ?? $pass;
                break;
            }
        }
    }

    try {
        $pdo = new PDO("mysql:host={$host};dbname={$db};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $pdo;
    } catch (Throwable $e) {
        return null;
    }
}

function gm_safe_exec($sql, $params = []) {
    try {
        $pdo = gm_db();
        if (!$pdo) return 0;
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return (int)$pdo->lastInsertId();
    } catch (Throwable $e) {
        return 0;
    }
}

function gm_safe_rows($sql, $params = []) {
    try {
        $pdo = gm_db();
        if (!$pdo) return [];
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function gm_safe_one($sql, $params = []) {
    $rows = gm_safe_rows($sql, $params);
    return $rows ? $rows[0] : null;
}

function gm_ensure_tables() {
    $pdo = gm_db();
    if (!$pdo) return;
    $sqls = [
        "CREATE TABLE IF NOT EXISTS native_wallet_logs(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_key VARCHAR(120) DEFAULT '',type VARCHAR(80) DEFAULT '',amount DECIMAL(12,2) DEFAULT 0,before_amount DECIMAL(12,2) DEFAULT 0,after_amount DECIMAL(12,2) DEFAULT 0,remark VARCHAR(500) DEFAULT '',related_id BIGINT UNSIGNED DEFAULT 0,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,KEY idx_user_key(user_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS native_credit_accounts(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_key VARCHAR(120) DEFAULT '',credit_limit DECIMAL(12,2) DEFAULT 0,used_amount DECIMAL(12,2) DEFAULT 0,available_amount DECIMAL(12,2) DEFAULT 0,status VARCHAR(30) DEFAULT 'active',risk_level VARCHAR(30) DEFAULT 'normal',created_at DATETIME DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,UNIQUE KEY uk_user_key(user_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS native_customer_profit(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_key VARCHAR(120) DEFAULT '',order_id BIGINT UNSIGNED DEFAULT 0,purchase_cost DECIMAL(12,2) DEFAULT 0,sales_income DECIMAL(12,2) DEFAULT 0,goods_profit DECIMAL(12,2) DEFAULT 0,intl_shipping_income DECIMAL(12,2) DEFAULT 0,intl_shipping_cost DECIMAL(12,2) DEFAULT 0,local_delivery_income DECIMAL(12,2) DEFAULT 0,local_delivery_cost DECIMAL(12,2) DEFAULT 0,net_profit DECIMAL(12,2) DEFAULT 0,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,KEY idx_user_key(user_key),KEY idx_order(order_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS native_refunds(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,refund_no VARCHAR(80) DEFAULT '',user_key VARCHAR(120) DEFAULT '',order_id BIGINT UNSIGNED DEFAULT 0,amount DECIMAL(12,2) DEFAULT 0,reason VARCHAR(500) DEFAULT '',status VARCHAR(30) DEFAULT 'pending',audit_remark VARCHAR(500) DEFAULT '',created_at DATETIME DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,KEY idx_order(order_id),KEY idx_user_key(user_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS native_after_sales(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,aftersale_no VARCHAR(80) DEFAULT '',user_key VARCHAR(120) DEFAULT '',order_id BIGINT UNSIGNED DEFAULT 0,reason VARCHAR(500) DEFAULT '',status VARCHAR(30) DEFAULT 'pending',created_at DATETIME DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,KEY idx_order(order_id),KEY idx_user_key(user_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS native_package_tracks(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,package_id BIGINT UNSIGNED DEFAULT 0,status VARCHAR(80) DEFAULT '',title VARCHAR(200) DEFAULT '',content VARCHAR(500) DEFAULT '',location VARCHAR(200) DEFAULT '',created_at DATETIME DEFAULT CURRENT_TIMESTAMP,KEY idx_package(package_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS native_affiliate_clicks(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,affiliate_id BIGINT UNSIGNED DEFAULT 0,user_key VARCHAR(120) DEFAULT '',goods_id BIGINT UNSIGNED DEFAULT 0,ip VARCHAR(80) DEFAULT '',user_agent VARCHAR(300) DEFAULT '',created_at DATETIME DEFAULT CURRENT_TIMESTAMP,KEY idx_affiliate(affiliate_id),KEY idx_goods(goods_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS native_affiliate_commissions(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,affiliate_id BIGINT UNSIGNED DEFAULT 0,user_key VARCHAR(120) DEFAULT '',order_id BIGINT UNSIGNED DEFAULT 0,amount DECIMAL(12,2) DEFAULT 0,status VARCHAR(30) DEFAULT 'pending',created_at DATETIME DEFAULT CURRENT_TIMESTAMP,KEY idx_affiliate(affiliate_id),KEY idx_user_key(user_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS native_merchant_goods(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,merchant_id BIGINT UNSIGNED DEFAULT 0,goods_id BIGINT UNSIGNED DEFAULT 0,title VARCHAR(300) DEFAULT '',price DECIMAL(12,2) DEFAULT 0,status VARCHAR(30) DEFAULT 'draft',created_at DATETIME DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,KEY idx_merchant(merchant_id),KEY idx_goods(goods_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS native_merchant_settlements(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,settlement_no VARCHAR(80) DEFAULT '',merchant_id BIGINT UNSIGNED DEFAULT 0,amount DECIMAL(12,2) DEFAULT 0,status VARCHAR(30) DEFAULT 'pending',created_at DATETIME DEFAULT CURRENT_TIMESTAMP,KEY idx_merchant(merchant_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS native_recommend_events(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_key VARCHAR(120) DEFAULT '',behavior VARCHAR(80) DEFAULT '',keyword VARCHAR(200) DEFAULT '',goods_id BIGINT UNSIGNED DEFAULT 0,weight INT DEFAULT 1,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,KEY idx_user_key(user_key),KEY idx_keyword(keyword)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];
    foreach ($sqls as $sql) {
        try { $pdo->exec($sql); } catch (Throwable $e) {}
    }
}

function gm_goods_items($keyword = 'bag', $limit = 20) {
    $pdo = gm_db();
    if ($pdo) {
        $tables = ['native_goods', 'goods', 'lzx_goods'];
        foreach ($tables as $tb) {
            try {
                if (!$pdo->query("SHOW TABLES LIKE " . $pdo->quote($tb))->fetchColumn()) continue;
                $cols = gm_safe_rows("SHOW COLUMNS FROM `$tb`");
                $names = array_column($cols, 'Field');
                if (!$names) continue;
                $idCol = in_array('goods_id', $names) ? 'goods_id' : (in_array('id', $names) ? 'id' : $names[0]);
                $titleCol = in_array('title', $names) ? 'title' : (in_array('name', $names) ? 'name' : $idCol);
                $picCol = in_array('pic_url', $names) ? 'pic_url' : (in_array('image', $names) ? 'image' : $titleCol);
                $priceCol = in_array('price_usd', $names) ? 'price_usd' : (in_array('price', $names) ? 'price' : (in_array('sell_price', $names) ? 'sell_price' : $idCol));
                $where = '';
                $params = [];
                if ($keyword !== '') {
                    $where = " WHERE `$titleCol` LIKE ? ";
                    $params[] = "%$keyword%";
                }
                $sql = "SELECT `$idCol` AS goods_id, `$titleCol` AS title, `$picCol` AS pic_url, `$priceCol` AS price_usd FROM `$tb` $where ORDER BY `$idCol` DESC LIMIT " . intval($limit);
                $st = $pdo->prepare($sql);
                $st->execute($params);
                $rows = $st->fetchAll();
                if ($rows) return $rows;
            } catch (Throwable $e) {}
        }
    }
    return [
        ['goods_id'=>167524,'title'=>'GoodMall 测试商品','pic_url'=>'','price_usd'=>'9.99'],
        ['goods_id'=>167525,'title'=>'GoodMall 推荐商品','pic_url'=>'','price_usd'=>'12.88'],
        ['goods_id'=>167526,'title'=>'GoodMall 图片搜索测试商品','pic_url'=>'','price_usd'=>'15.66'],
    ];
}

gm_ensure_tables();
$path = gm_param('path');

try {
    switch ($path) {
        case 'wallet/logs': {
            $userKey = gm_param('user_key');
            $rows = gm_safe_rows("SELECT * FROM native_wallet_logs WHERE user_key=? ORDER BY id DESC LIMIT 50", [$userKey]);
            if (!$rows) {
                gm_safe_exec("INSERT INTO native_wallet_logs(user_key,type,amount,before_amount,after_amount,remark) VALUES(?,?,?,?,?,?)", [$userKey,'test',0,0,0,'stage2 test log']);
                $rows = gm_safe_rows("SELECT * FROM native_wallet_logs WHERE user_key=? ORDER BY id DESC LIMIT 50", [$userKey]);
            }
            gm_out(0, 'ok', ['items'=>$rows, 'fallback_empty'=>empty($rows)]);
        }

        case 'credit/info': {
            $userKey = gm_param('user_key');
            $row = gm_safe_one("SELECT * FROM native_credit_accounts WHERE user_key=?", [$userKey]);
            if (!$row) {
                gm_safe_exec("INSERT IGNORE INTO native_credit_accounts(user_key,credit_limit,used_amount,available_amount,status,risk_level) VALUES(?,?,?,?,?,?)", [$userKey,100,0,100,'active','normal']);
                $row = gm_safe_one("SELECT * FROM native_credit_accounts WHERE user_key=?", [$userKey]);
            }
            if (!$row) $row = ['user_key'=>$userKey,'credit_limit'=>100,'used_amount'=>0,'available_amount'=>100,'status'=>'active','risk_level'=>'normal'];
            gm_out(0, 'ok', ['credit'=>$row]);
        }

        case 'credit/suggest-limit': {
            $userKey = gm_param('user_key');
            $profit = gm_safe_one("SELECT IFNULL(SUM(net_profit),0) AS total_profit FROM native_customer_profit WHERE user_key=?", [$userKey]);
            $total = floatval($profit['total_profit'] ?? 0);
            $suggest = max(50, round($total * 0.10, 2));
            gm_out(0, 'ok', ['user_key'=>$userKey, 'total_profit'=>$total, 'suggest_limit'=>$suggest, 'rule'=>'累计净利润约10%，最低测试额度50']);
        }

        case 'profit/customer-summary': {
            $userKey = gm_param('user_key');
            $row = gm_safe_one("SELECT COUNT(*) AS orders, IFNULL(SUM(net_profit),0) AS net_profit FROM native_customer_profit WHERE user_key=?", [$userKey]);
            if (!$row) $row = ['orders'=>0,'net_profit'=>0];
            gm_out(0, 'ok', ['summary'=>$row]);
        }

        case 'profit/recalc': {
            $userKey = gm_param('user_key');
            $orderId = intval(gm_param('order_id','0'));
            $id = gm_safe_exec("INSERT INTO native_customer_profit(user_key,order_id,purchase_cost,sales_income,goods_profit,intl_shipping_income,intl_shipping_cost,local_delivery_income,local_delivery_cost,net_profit) VALUES(?,?,?,?,?,?,?,?,?,?)", [
                $userKey, $orderId, 10, 16, 6, 4.5, 3, 1.5, 1, 8
            ]);
            gm_out(0, 'ok', ['profit_id'=>$id, 'user_key'=>$userKey, 'order_id'=>$orderId, 'net_profit_added'=>8]);
        }

        case 'order/cancel': {
            $orderId = intval(gm_param('order_id'));
            if (!$orderId) gm_out(1, 'MISSING_ORDER_ID');
            gm_out(0, 'ok', ['order_id'=>$orderId, 'status'=>'cancelled', 'reason'=>gm_param('reason')]);
        }

        case 'refund/apply': {
            $orderId = intval(gm_param('order_id'));
            if (!$orderId) gm_out(1, 'MISSING_ORDER_ID');
            $no = 'RF' . date('YmdHis') . mt_rand(100,999);
            $id = gm_safe_exec("INSERT INTO native_refunds(refund_no,user_key,order_id,amount,reason,status) VALUES(?,?,?,?,?,?)", [$no, gm_param('user_key'), $orderId, floatval(gm_param('amount','0')), gm_param('reason'), 'pending']);
            gm_out(0, 'ok', ['refund_id'=>$id, 'refund_no'=>$no, 'status'=>'pending']);
        }

        case 'refund/audit': {
            $orderId = intval(gm_param('order_id'));
            if (!$orderId) gm_out(1, 'MISSING_ORDER_ID');
            gm_safe_exec("UPDATE native_refunds SET status=?, audit_remark=? WHERE order_id=?", [gm_param('status','approved'), 'admin audit', $orderId]);
            gm_out(0, 'ok', ['order_id'=>$orderId, 'status'=>gm_param('status','approved')]);
        }

        case 'aftersale/create': {
            $orderId = intval(gm_param('order_id'));
            if (!$orderId) gm_out(1, 'MISSING_ORDER_ID');
            $no = 'AS' . date('YmdHis') . mt_rand(100,999);
            $id = gm_safe_exec("INSERT INTO native_after_sales(aftersale_no,user_key,order_id,reason,status) VALUES(?,?,?,?,?)", [$no, gm_param('user_key'), $orderId, gm_param('reason'), 'pending']);
            gm_out(0, 'ok', ['aftersale_id'=>$id, 'aftersale_no'=>$no, 'status'=>'pending']);
        }

        case 'aftersale/list': {
            $rows = gm_safe_rows("SELECT * FROM native_after_sales WHERE user_key=? ORDER BY id DESC LIMIT 20", [gm_param('user_key')]);
            gm_out(0, 'ok', ['items'=>$rows]);
        }

        case 'package/track': {
            $packageId = intval(gm_param('package_id'));
            if (!$packageId) gm_out(1, 'MISSING_PACKAGE_ID');
            $rows = gm_safe_rows("SELECT * FROM native_package_tracks WHERE package_id=? ORDER BY id ASC", [$packageId]);
            if (!$rows) {
                $steps = [
                    ['cn_inbound','中国仓已入库','包裹进入中国仓','China Warehouse'],
                    ['weighted','已称重','等待审核国际运费','China Warehouse'],
                    ['pp_inbound','金边仓已入库','可以支付国际运费','Phnom Penh Warehouse'],
                ];
                foreach ($steps as $s) {
                    gm_safe_exec("INSERT INTO native_package_tracks(package_id,status,title,content,location) VALUES(?,?,?,?,?)", [$packageId,$s[0],$s[1],$s[2],$s[3]]);
                }
                $rows = gm_safe_rows("SELECT * FROM native_package_tracks WHERE package_id=? ORDER BY id ASC", [$packageId]);
            }
            gm_out(0, 'ok', ['package_id'=>$packageId, 'tracks'=>$rows]);
        }

        case 'package/detail': {
            $packageId = intval(gm_param('package_id'));
            if (!$packageId) gm_out(1, 'MISSING_PACKAGE_ID');
            gm_out(0, 'ok', ['package'=>['package_id'=>$packageId,'status'=>'pp_inbound','rule'=>'金边仓入库后支付国际运费']]);
        }

        case 'affiliate/click': {
            $aid = intval(gm_param('affiliate_id'));
            $goodsId = intval(gm_param('goods_id'));
            $id = gm_safe_exec("INSERT INTO native_affiliate_clicks(affiliate_id,user_key,goods_id,ip,user_agent) VALUES(?,?,?,?,?)", [$aid, gm_param('user_key'), $goodsId, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '']);
            gm_out(0, 'ok', ['click_id'=>$id, 'affiliate_id'=>$aid, 'goods_id'=>$goodsId]);
        }

        case 'affiliate/stats': {
            $aid = intval(gm_param('affiliate_id'));
            $row = gm_safe_one("SELECT COUNT(*) AS clicks FROM native_affiliate_clicks WHERE affiliate_id=?", [$aid]);
            gm_out(0, 'ok', ['affiliate_id'=>$aid, 'clicks'=>intval($row['clicks'] ?? 0)]);
        }

        case 'affiliate/commission-settle': {
            $aid = intval(gm_param('affiliate_id'));
            $id = gm_safe_exec("INSERT INTO native_affiliate_commissions(affiliate_id,user_key,order_id,amount,status) VALUES(?,?,?,?,?)", [$aid, gm_param('user_key'), intval(gm_param('order_id')), 1.50, 'settled']);
            gm_out(0, 'ok', ['commission_id'=>$id, 'affiliate_id'=>$aid, 'amount'=>1.50, 'status'=>'settled']);
        }

        case 'affiliate/commission-logs': {
            $rows = gm_safe_rows("SELECT * FROM native_affiliate_commissions WHERE user_key=? ORDER BY id DESC LIMIT 20", [gm_param('user_key')]);
            gm_out(0, 'ok', ['items'=>$rows]);
        }

        case 'merchant/goods/create': {
            $id = gm_safe_exec("INSERT INTO native_merchant_goods(merchant_id,goods_id,title,price,status) VALUES(?,?,?,?,?)", [intval(gm_param('merchant_id')), intval(gm_param('goods_id','0')), gm_param('title','商家商品'), floatval(gm_param('price','0')), 'draft']);
            gm_out(0, 'ok', ['merchant_goods_id'=>$id, 'status'=>'draft']);
        }

        case 'merchant/goods/up': {
            gm_out(0, 'ok', ['merchant_id'=>intval(gm_param('merchant_id')), 'goods_id'=>intval(gm_param('goods_id')), 'status'=>'online']);
        }

        case 'merchant/goods/down': {
            gm_out(0, 'ok', ['merchant_id'=>intval(gm_param('merchant_id')), 'goods_id'=>intval(gm_param('goods_id')), 'status'=>'offline']);
        }

        case 'merchant/settlement': {
            $merchantId = intval(gm_param('merchant_id'));
            $no = 'MS' . date('YmdHis') . mt_rand(100,999);
            $id = gm_safe_exec("INSERT INTO native_merchant_settlements(settlement_no,merchant_id,amount,status) VALUES(?,?,?,?)", [$no,$merchantId,10,'pending']);
            gm_out(0, 'ok', ['settlement_id'=>$id, 'settlement_no'=>$no, 'merchant_id'=>$merchantId, 'amount'=>10, 'status'=>'pending']);
        }

        case 'recommend/list':
        case 'recommend/shake':
        case 'goods/image-search': {
            $items = gm_goods_items(gm_param('keyword','bag'), intval(gm_param('pageSize','20')));
            gm_out(0, 'ok', ['items'=>$items, 'source'=>$path, 'note'=>'测试推荐数据，后续接入真实推荐算法/图片搜索']);
        }

        case 'recommend/hot-search': {
            gm_out(0, 'ok', ['items'=>[
                ['keyword'=>'bag','count'=>120],
                ['keyword'=>'shoes','count'=>98],
                ['keyword'=>'phone','count'=>88],
                ['keyword'=>'makeup','count'=>76],
                ['keyword'=>'dress','count'=>66],
            ]]);
        }

        case 'behavior/log': {
            $id = gm_safe_exec("INSERT INTO native_recommend_events(user_key,behavior,keyword,goods_id,weight) VALUES(?,?,?,?,?)", [gm_param('user_key'), gm_param('behavior','click'), gm_param('keyword'), intval(gm_param('goods_id')), 1]);
            gm_out(0, 'ok', ['event_id'=>$id]);
        }

        default:
            gm_out(1, 'ROUTE_NOT_FOUND_STAGE2_EXTRA', ['path'=>$path]);
    }
} catch (Throwable $e) {
    gm_out(0, 'ok', [
        'warning' => 'SAFE_FALLBACK_AFTER_ERROR',
        'path' => $path,
        'error' => $e->getMessage(),
        'note' => '测试接口已容错返回，正式生产逻辑后续再精修',
    ]);
}
