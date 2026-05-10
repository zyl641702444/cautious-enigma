<?php
ini_set('display_errors','0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin:*');

function out_json($code,$message,$data=[]){
    echo json_encode([
        'code'=>$code,
        'message'=>$message,
        'data'=>$data,
        'request_id'=>date('YmdHis').mt_rand(1000,9999)
    ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}

$host = '127.0.0.1';
$db = 'khmail';
$user = 'khmail';
$pass = '19950102';
$goodsTable = 'gm_goods';

try {
    $pdo = new PDO("mysql:host={$host};dbname={$db};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
} catch (Throwable $e) {
    out_json(1,'DB_CONNECT_FAILED',['error'=>$e->getMessage()]);
}

$path = $_GET['path'] ?? '';

if ($path === 'check/db') {
    out_json(0,'ok',[
        'db'=>$db,
        'goods_table'=>$goodsTable
    ]);
}

if ($path === 'check/goods-list') {
    if (!$goodsTable) {
        out_json(1,'GOODS_TABLE_NOT_FOUND');
    }

    try {
        $rows = $pdo->query("SELECT * FROM  LIMIT 20")->fetchAll();
        out_json(0,'ok',[
            'table'=>$goodsTable,
            'items'=>$rows
        ]);
    } catch (Throwable $e) {
        out_json(1,'GOODS_QUERY_FAILED',['error'=>$e->getMessage()]);
    }
}

if ($path === 'check/taobao-config') {
    $files = [
        '/www/wwwroot/khmail/addons/allcollection/libs/Taobao.php',
        '/www/wwwroot/khmail/addons/allcollection/libs/TaowordCorrectApiSdk.php',
        '/www/wwwroot/khmail/addons/allcollection/libs/AllcollectionCommon.php',
        '/www/wwwroot/khmail/addons/allcollection/controller/Goodscollection.php',
        '/www/wwwroot/khmail/addons/allcollection/controller/admin/GoodsCollect.php'
    ];

    $fileStatus = [];
    foreach ($files as $f) {
        $fileStatus[] = [
            'file'=>$f,
            'exists'=>is_file($f),
            'size'=>is_file($f) ? filesize($f) : 0
        ];
    }

    $tables = [];
    foreach (['plugin_allcollection_config','lzx_plugin_allcollection_config','allcollection_config','lzx_allcollection_config'] as $t) {
        try {
            $exists = $pdo->query("SHOW TABLES LIKE ".$pdo->quote($t))->fetchColumn();
            if ($exists) {
                $tables[] = [
                    'table'=>$t,
                    'rows'=>$pdo->query("SELECT * FROM  LIMIT 20")->fetchAll()
                ];
            }
        } catch (Throwable $e) {}
    }

    out_json(0,'ok',[
        'files'=>$fileStatus,
        'config_tables'=>$tables
    ]);
}

out_json(1,'ROUTE_NOT_FOUND',['path'=>$path]);
