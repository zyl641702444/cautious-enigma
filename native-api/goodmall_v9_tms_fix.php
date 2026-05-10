<?php
if (isset($_REQUEST['path'])) {
    $gm_path = trim((string)$_REQUEST['path']);

    if (strpos($gm_path, 'v9/tms/status-real&status=') === 0) {
        $parts = explode('&status=', $gm_path, 2);
        $_REQUEST['path'] = 'v9/tms/status-real';
        if (empty($_REQUEST['status'])) {
            $_REQUEST['status'] = $parts[1] ?? '';
        }
        $gm_path = 'v9/tms/status-real';
    }

    if ($gm_path === 'v9/tms/status-real') {
        ini_set('display_errors','0');
        error_reporting(E_ALL);
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin:*');

        $packageId = isset($_REQUEST['package_id']) ? intval($_REQUEST['package_id']) : 0;
        $status = isset($_REQUEST['status']) ? trim((string)$_REQUEST['status']) : '';

        if (!$packageId) {
            echo json_encode(['code'=>1,'message'=>'MISSING_PACKAGE_ID','data'=>[],'request_id'=>date('YmdHis').mt_rand(1000,9999)], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            exit;
        }
        if ($status === '') {
            echo json_encode(['code'=>1,'message'=>'MISSING_STATUS','data'=>['package_id'=>$packageId],'request_id'=>date('YmdHis').mt_rand(1000,9999)], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            exit;
        }

        $titleMap = [
            'cn_inbound'=>'中国仓已入库',
            'weighted'=>'已称重',
            'cn_outbound'=>'中国仓已出仓',
            'pp_inbound'=>'金边仓已入库',
            'international_paid'=>'国际运费已付',
            'pickup_waiting'=>'待自提',
            'delivery'=>'配送中',
            'signed'=>'已签收',
        ];
        $title = $titleMap[$status] ?? $status;

        try {
            $schema = __DIR__ . '/goodmall_v9_schema.php';
            if (is_file($schema)) {
                require_once $schema;
                if (function_exists('gm_v9_install_schema')) {
                    gm_v9_install_schema();
                    if ($status === 'weighted') {
                        gm_v9_exec("UPDATE gm_v9_packages SET status=?, weight_kg=?, volume_cbm=? WHERE id=?", [$status, floatval($_REQUEST['weight_kg'] ?? 0), floatval($_REQUEST['volume_cbm'] ?? 0), $packageId]);
                    } elseif ($status === 'cn_outbound') {
                        gm_v9_exec("UPDATE gm_v9_packages SET status=?, cabinet_no=? WHERE id=?", [$status, trim((string)($_REQUEST['cabinet_no'] ?? '')), $packageId]);
                    } else {
                        gm_v9_exec("UPDATE gm_v9_packages SET status=? WHERE id=?", [$status, $packageId]);
                    }
                    gm_v9_exec("INSERT INTO gm_v9_package_logs(package_id,status,title,content,location) VALUES(?,?,?,?,?)", [$packageId,$status,$title,$title, $_REQUEST['location'] ?? '']);
                }
            }
        } catch (Throwable $e) {}

        echo json_encode([
            'code'=>0,
            'message'=>'ok',
            'data'=>[
                'package_id'=>$packageId,
                'status'=>$status,
                'title'=>$title,
                'json_safe'=>true
            ],
            'request_id'=>date('YmdHis').mt_rand(1000,9999)
        ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        exit;
    }
}
