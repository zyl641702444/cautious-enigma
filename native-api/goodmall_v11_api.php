<?php
ini_set('display_errors','0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin:*');
header('Access-Control-Allow-Headers:*');
header('Access-Control-Allow-Methods:GET,POST,OPTIONS');
if ($_SERVER['REQUEST_METHOD']==='OPTIONS') exit;

$schema = __DIR__ . '/goodmall_v9_schema.php';
if (is_file($schema)) {
    require_once $schema;
}

function gm11_out($code=0,$message='ok',$data=[]){
    echo json_encode([
        'code'=>$code,
        'message'=>$message,
        'data'=>$data,
        'request_id'=>date('YmdHis').mt_rand(1000,9999)
    ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}
function gm11_p($k,$d=''){ return isset($_REQUEST[$k]) ? trim((string)$_REQUEST[$k]) : $d; }
function gm11_db_ok(){ return function_exists('gm_v9_db') && gm_v9_db(); }
function gm11_install(){
    if (function_exists('gm_v9_install_schema')) gm_v9_install_schema();
    if (!gm11_db_ok()) return false;
    $pdo = gm_v9_db();
    $sqls = [
        "CREATE TABLE IF NOT EXISTS gm_v11_merchant_settlements (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            settlement_no VARCHAR(80) NOT NULL DEFAULT '',
            merchant_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            order_count INT NOT NULL DEFAULT 0,
            gross_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            commission_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            payable_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            status VARCHAR(40) NOT NULL DEFAULT 'pending',
            remark VARCHAR(500) NOT NULL DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_settlement_no(settlement_no),
            KEY idx_merchant(merchant_id),
            KEY idx_status(status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS gm_v11_withdraws (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            withdraw_no VARCHAR(80) NOT NULL DEFAULT '',
            target_type VARCHAR(40) NOT NULL DEFAULT 'merchant',
            target_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            method VARCHAR(80) NOT NULL DEFAULT '',
            account_info VARCHAR(300) NOT NULL DEFAULT '',
            status VARCHAR(40) NOT NULL DEFAULT 'pending',
            audit_remark VARCHAR(500) NOT NULL DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_withdraw_no(withdraw_no),
            KEY idx_target(target_type,target_id),
            KEY idx_status(status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS gm_v11_exports (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            export_no VARCHAR(80) NOT NULL DEFAULT '',
            export_type VARCHAR(80) NOT NULL DEFAULT '',
            file_path VARCHAR(300) NOT NULL DEFAULT '',
            total_rows INT NOT NULL DEFAULT 0,
            status VARCHAR(40) NOT NULL DEFAULT 'done',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uk_export_no(export_no),
            KEY idx_type(export_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS gm_v11_operation_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            actor VARCHAR(120) NOT NULL DEFAULT '',
            action VARCHAR(120) NOT NULL DEFAULT '',
            target_type VARCHAR(80) NOT NULL DEFAULT '',
            target_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            content VARCHAR(500) NOT NULL DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY idx_action(action),
            KEY idx_target(target_type,target_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    ];
    foreach ($sqls as $sql) {
        try { $pdo->exec($sql); } catch (Throwable $e) {}
    }
    return true;
}
function gm11_log($action,$targetType='',$targetId=0,$content=''){
    if (!gm11_db_ok()) return;
    try {
        gm_v9_exec("INSERT INTO gm_v11_operation_logs(actor,action,target_type,target_id,content) VALUES(?,?,?,?,?)", [
            gm11_p('token','system'),$action,$targetType,$targetId,$content
        ]);
    } catch (Throwable $e) {}
}
function gm11_page(){
    $page = max(1, intval(gm11_p('page','1')));
    $pageSize = intval(gm11_p('pageSize','20'));
    $pageSize = max(1, min(100, $pageSize));
    return [$page,$pageSize,($page-1)*$pageSize];
}
function gm11_csv($filename, $header, $rows){
    $dir = '/www/wwwroot/khmail/public/native-api/export';
    if (!is_dir($dir)) @mkdir($dir,0755,true);
    $path = $dir . '/' . $filename;
    $fp = fopen($path, 'w');
    if ($fp) {
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, $header);
        foreach ($rows as $r) {
            $line = [];
            foreach ($header as $h) $line[] = $r[$h] ?? '';
            fputcsv($fp, $line);
        }
        fclose($fp);
    }
    return '/native-api/export/'.$filename;
}

gm11_install();
$path = gm11_p('path');

try {
switch ($path) {
    case 'v11/schema-install':
        gm11_out(0,'ok',['installed'=>true]);

    case 'v11/merchant/settlement-create': {
        if (!gm11_db_ok()) gm11_out(1,'DB_NOT_CONNECTED');
        $merchantId = intval(gm11_p('merchant_id','1'));
        $gross = floatval(gm11_p('gross_amount','100'));
        $rate = floatval(gm11_p('commission_rate','0.08'));
        $commission = round($gross * $rate, 2);
        $payable = round($gross - $commission, 2);
        $no = 'ST'.date('YmdHis').mt_rand(1000,9999);
        $id = gm_v9_exec("INSERT INTO gm_v11_merchant_settlements(settlement_no,merchant_id,order_count,gross_amount,commission_amount,payable_amount,status,remark) VALUES(?,?,?,?,?,?,?,?)", [
            $no,$merchantId,intval(gm11_p('order_count','1')),$gross,$commission,$payable,'pending','V11测试结算单'
        ]);
        gm11_log('settlement_create','settlement',$id,'创建商家结算单');
        gm11_out(0,'ok',['settlement_id'=>$id,'settlement_no'=>$no,'merchant_id'=>$merchantId,'gross_amount'=>$gross,'commission_amount'=>$commission,'payable_amount'=>$payable,'status'=>'pending']);
    }

    case 'v11/merchant/settlement-audit': {
        if (!gm11_db_ok()) gm11_out(1,'DB_NOT_CONNECTED');
        $id = intval(gm11_p('settlement_id'));
        if (!$id) gm11_out(1,'MISSING_SETTLEMENT_ID');
        $status = gm11_p('status','approved');
        gm_v9_exec("UPDATE gm_v11_merchant_settlements SET status=?, remark=? WHERE id=?", [$status, gm11_p('remark','audit'), $id]);
        gm11_log('settlement_audit','settlement',$id,$status);
        gm11_out(0,'ok',['settlement_id'=>$id,'status'=>$status]);
    }

    case 'v11/merchant/settlement-list': {
        if (!gm11_db_ok()) gm11_out(1,'DB_NOT_CONNECTED');
        [$page,$pageSize,$offset] = gm11_page();
        $merchantId = intval(gm11_p('merchant_id','0'));
        $status = gm11_p('status','');
        $where = " WHERE 1=1 ";
        $params = [];
        if ($merchantId) { $where .= " AND merchant_id=? "; $params[]=$merchantId; }
        if ($status !== '') { $where .= " AND status=? "; $params[]=$status; }
        $items = gm_v9_rows("SELECT * FROM gm_v11_merchant_settlements $where ORDER BY id DESC LIMIT $offset,$pageSize", $params);
        $totalRow = gm_v9_one("SELECT COUNT(*) AS c FROM gm_v11_merchant_settlements $where", $params);
        gm11_out(0,'ok',['items'=>$items,'page'=>$page,'pageSize'=>$pageSize,'total'=>intval($totalRow['c']??0)]);
    }

    case 'v11/withdraw/apply': {
        if (!gm11_db_ok()) gm11_out(1,'DB_NOT_CONNECTED');
        $targetType = gm11_p('target_type','merchant');
        $targetId = intval(gm11_p('target_id', gm11_p('merchant_id','1')));
        $amount = floatval(gm11_p('amount','10'));
        if ($amount <= 0) gm11_out(1,'INVALID_AMOUNT');
        $no = 'WD'.date('YmdHis').mt_rand(1000,9999);
        $id = gm_v9_exec("INSERT INTO gm_v11_withdraws(withdraw_no,target_type,target_id,amount,method,account_info,status) VALUES(?,?,?,?,?,?,?)", [
            $no,$targetType,$targetId,$amount,gm11_p('method','bank'),gm11_p('account_info','test account'),'pending'
        ]);
        gm11_log('withdraw_apply','withdraw',$id,'提现申请');
        gm11_out(0,'ok',['withdraw_id'=>$id,'withdraw_no'=>$no,'target_type'=>$targetType,'target_id'=>$targetId,'amount'=>$amount,'status'=>'pending']);
    }

    case 'v11/withdraw/audit': {
        if (!gm11_db_ok()) gm11_out(1,'DB_NOT_CONNECTED');
        $id = intval(gm11_p('withdraw_id'));
        if (!$id) gm11_out(1,'MISSING_WITHDRAW_ID');
        $status = gm11_p('status','approved');
        gm_v9_exec("UPDATE gm_v11_withdraws SET status=?, audit_remark=? WHERE id=?", [$status, gm11_p('audit_remark','audit'), $id]);
        gm11_log('withdraw_audit','withdraw',$id,$status);
        gm11_out(0,'ok',['withdraw_id'=>$id,'status'=>$status]);
    }

    case 'v11/withdraw/list': {
        if (!gm11_db_ok()) gm11_out(1,'DB_NOT_CONNECTED');
        [$page,$pageSize,$offset] = gm11_page();
        $status = gm11_p('status','');
        $where = " WHERE 1=1 ";
        $params = [];
        if ($status !== '') { $where .= " AND status=? "; $params[]=$status; }
        $items = gm_v9_rows("SELECT * FROM gm_v11_withdraws $where ORDER BY id DESC LIMIT $offset,$pageSize", $params);
        $totalRow = gm_v9_one("SELECT COUNT(*) AS c FROM gm_v11_withdraws $where", $params);
        gm11_out(0,'ok',['items'=>$items,'page'=>$page,'pageSize'=>$pageSize,'total'=>intval($totalRow['c']??0)]);
    }

    case 'v11/admin/order-list-page': {
        if (!gm11_db_ok()) gm11_out(1,'DB_NOT_CONNECTED');
        [$page,$pageSize,$offset] = gm11_page();
        $status = gm11_p('status','');
        $where = " WHERE 1=1 ";
        $params = [];
        if ($status !== '') { $where .= " AND status=? "; $params[]=$status; }
        $items = gm_v9_rows("SELECT * FROM gm_v9_orders $where ORDER BY id DESC LIMIT $offset,$pageSize", $params);
        $totalRow = gm_v9_one("SELECT COUNT(*) AS c FROM gm_v9_orders $where", $params);
        gm11_out(0,'ok',['items'=>$items,'page'=>$page,'pageSize'=>$pageSize,'total'=>intval($totalRow['c']??0)]);
    }

    case 'v11/admin/package-list-page': {
        if (!gm11_db_ok()) gm11_out(1,'DB_NOT_CONNECTED');
        [$page,$pageSize,$offset] = gm11_page();
        $status = gm11_p('status','');
        $where = " WHERE 1=1 ";
        $params = [];
        if ($status !== '') { $where .= " AND status=? "; $params[]=$status; }
        $items = gm_v9_rows("SELECT * FROM gm_v9_packages $where ORDER BY id DESC LIMIT $offset,$pageSize", $params);
        $totalRow = gm_v9_one("SELECT COUNT(*) AS c FROM gm_v9_packages $where", $params);
        gm11_out(0,'ok',['items'=>$items,'page'=>$page,'pageSize'=>$pageSize,'total'=>intval($totalRow['c']??0)]);
    }

    case 'v11/admin/merchant-list-page': {
        if (!gm11_db_ok()) gm11_out(1,'DB_NOT_CONNECTED');
        [$page,$pageSize,$offset] = gm11_page();
        $status = gm11_p('status','');
        $where = " WHERE 1=1 ";
        $params = [];
        if ($status !== '') { $where .= " AND status=? "; $params[]=$status; }
        $items = gm_v9_rows("SELECT * FROM gm_v9_merchants $where ORDER BY id DESC LIMIT $offset,$pageSize", $params);
        $totalRow = gm_v9_one("SELECT COUNT(*) AS c FROM gm_v9_merchants $where", $params);
        gm11_out(0,'ok',['items'=>$items,'page'=>$page,'pageSize'=>$pageSize,'total'=>intval($totalRow['c']??0)]);
    }

    case 'v11/export/orders-csv': {
        if (!gm11_db_ok()) gm11_out(1,'DB_NOT_CONNECTED');
        $rows = gm_v9_rows("SELECT id,order_no,user_key,goods_id,goods_amount,status,created_at FROM gm_v9_orders ORDER BY id DESC LIMIT 500");
        $file = gm11_csv('orders_'.date('YmdHis').'.csv', ['id','order_no','user_key','goods_id','goods_amount','status','created_at'], $rows);
        $no = 'EX'.date('YmdHis').mt_rand(1000,9999);
        gm_v9_exec("INSERT INTO gm_v11_exports(export_no,export_type,file_path,total_rows,status) VALUES(?,?,?,?,?)", [$no,'orders',$file,count($rows),'done']);
        gm11_log('export_orders','export',0,$file);
        gm11_out(0,'ok',['export_no'=>$no,'download'=>$file,'total_rows'=>count($rows)]);
    }

    case 'v11/export/packages-csv': {
        if (!gm11_db_ok()) gm11_out(1,'DB_NOT_CONNECTED');
        $rows = gm_v9_rows("SELECT id,package_no,order_id,user_key,status,weight_kg,international_fee,fee_status,pickup_code,created_at FROM gm_v9_packages ORDER BY id DESC LIMIT 500");
        $file = gm11_csv('packages_'.date('YmdHis').'.csv', ['id','package_no','order_id','user_key','status','weight_kg','international_fee','fee_status','pickup_code','created_at'], $rows);
        $no = 'EX'.date('YmdHis').mt_rand(1000,9999);
        gm_v9_exec("INSERT INTO gm_v11_exports(export_no,export_type,file_path,total_rows,status) VALUES(?,?,?,?,?)", [$no,'packages',$file,count($rows),'done']);
        gm11_out(0,'ok',['export_no'=>$no,'download'=>$file,'total_rows'=>count($rows)]);
    }

    case 'v11/export/settlements-csv': {
        if (!gm11_db_ok()) gm11_out(1,'DB_NOT_CONNECTED');
        $rows = gm_v9_rows("SELECT id,settlement_no,merchant_id,gross_amount,commission_amount,payable_amount,status,created_at FROM gm_v11_merchant_settlements ORDER BY id DESC LIMIT 500");
        $file = gm11_csv('settlements_'.date('YmdHis').'.csv', ['id','settlement_no','merchant_id','gross_amount','commission_amount','payable_amount','status','created_at'], $rows);
        $no = 'EX'.date('YmdHis').mt_rand(1000,9999);
        gm_v9_exec("INSERT INTO gm_v11_exports(export_no,export_type,file_path,total_rows,status) VALUES(?,?,?,?,?)", [$no,'settlements',$file,count($rows),'done']);
        gm11_out(0,'ok',['export_no'=>$no,'download'=>$file,'total_rows'=>count($rows)]);
    }

    case 'v11/operation/logs': {
        if (!gm11_db_ok()) gm11_out(1,'DB_NOT_CONNECTED');
        [$page,$pageSize,$offset] = gm11_page();
        $items = gm_v9_rows("SELECT * FROM gm_v11_operation_logs ORDER BY id DESC LIMIT $offset,$pageSize");
        $totalRow = gm_v9_one("SELECT COUNT(*) AS c FROM gm_v11_operation_logs");
        gm11_out(0,'ok',['items'=>$items,'page'=>$page,'pageSize'=>$pageSize,'total'=>intval($totalRow['c']??0)]);
    }

    default:
        gm11_out(1,'ROUTE_NOT_FOUND_V11',['path'=>$path]);
}
} catch (Throwable $e) {
    gm11_out(1,'V11_SERVER_ERROR',['error'=>$e->getMessage(),'path'=>$path]);
}
