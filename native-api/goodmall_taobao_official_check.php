<?php
ini_set('display_errors','0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin:*');
header('Access-Control-Allow-Headers:*');
header('Access-Control-Allow-Methods:GET,POST,OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

function outj($code=0,$message='ok',$data=[]){
    echo json_encode([
        'code'=>$code,
        'message'=>$message,
        'data'=>$data,
        'request_id'=>date('YmdHis').mt_rand(1000,9999)
    ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}

function p($k,$d=''){
    return isset($_REQUEST[$k]) ? trim((string)$_REQUEST[$k]) : $d;
}

$host='127.0.0.1';
$db='khmail';
$user='khmail';
$pass='19950102';
$goodsTable='gm_goods';

try{
    $pdo=new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4",$user,$pass,[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
}catch(Throwable $e){
    outj(1,'DB_CONNECT_FAILED',['error'=>$e->getMessage()]);
}

function table_exists($pdo,$table){
    try{
        $st=$pdo->prepare("SHOW TABLES LIKE ?");
        $st->execute([$table]);
        return (bool)$st->fetchColumn();
    }catch(Throwable $e){ return false; }
}

function table_cols($pdo,$table){
    $cols=[];
    try{
        foreach($pdo->query("SHOW COLUMNS FROM `$table`") as $r) $cols[]=$r['Field'];
    }catch(Throwable $e){}
    return $cols;
}

function pick_col($cols,$arr,$default=''){
    foreach($arr as $c){
        if(in_array($c,$cols,true)) return $c;
    }
    return $default;
}

function safe_rows($pdo,$table,$limit=50){
    try{
        return $pdo->query("SELECT * FROM `$table` LIMIT ".intval($limit))->fetchAll();
    }catch(Throwable $e){
        return ['_error'=>$e->getMessage()];
    }
}

function find_config_tables($pdo){
    $candidates=[
        'plugin_allcollection_config',
        'lzx_plugin_allcollection_config',
        'allcollection_config',
        'lzx_allcollection_config',
        'gm_plugin_allcollection_config',
        'cmf_plugin_allcollection_config',
        'fa_plugin_allcollection_config'
    ];
    $found=[];
    foreach($candidates as $t){
        if(table_exists($pdo,$t)){
            $found[]=[
                'table'=>$t,
                'rows'=>safe_rows($pdo,$t,80)
            ];
        }
    }
    return $found;
}

function mask_secret($v){
    $v=(string)$v;
    if($v==='') return '';
    if(strlen($v)<=8) return str_repeat('*',strlen($v));
    return substr($v,0,4).str_repeat('*',max(4,strlen($v)-8)).substr($v,-4);
}

function extract_config($rowsByTable){
    $flat=[];
    foreach($rowsByTable as $tb){
        if(empty($tb['rows']) || !is_array($tb['rows'])) continue;
        foreach($tb['rows'] as $row){
            if(!is_array($row)) continue;
            $key='';
            $val='';
            foreach(['name','key','config_key','option_name','code','title'] as $k){
                if(isset($row[$k]) && $row[$k] !== '') { $key=(string)$row[$k]; break; }
            }
            foreach(['value','config_value','option_value','val','content'] as $k){
                if(isset($row[$k]) && $row[$k] !== '') { $val=(string)$row[$k]; break; }
            }
            if($key !== ''){
                $flat[$key]=$val;
            }
            foreach($row as $rk=>$rv){
                $rk2=strtolower((string)$rk);
                if(strpos($rk2,'taobao')!==false || strpos($rk2,'app_key')!==false || strpos($rk2,'app_secret')!==false || strpos($rk2,'secret')!==false){
                    $flat[$rk]=$rv;
                }
            }
        }
    }

    $appKey='';
    $appSecret='';
    foreach($flat as $k=>$v){
        $lk=strtolower((string)$k);
        if($appKey==='' && (strpos($lk,'taobao_app_key')!==false || $lk==='app_key' || strpos($lk,'appkey')!==false)) $appKey=(string)$v;
        if($appSecret==='' && (strpos($lk,'taobao_app_secret')!==false || $lk==='app_secret' || strpos($lk,'appsecret')!==false || strpos($lk,'secret')!==false)) $appSecret=(string)$v;
    }

    return [
        'app_key'=>$appKey,
        'app_secret_masked'=>mask_secret($appSecret),
        'has_app_key'=>$appKey!=='',
        'has_app_secret'=>$appSecret!=='',
        'flat_keys'=>array_keys($flat)
    ];
}

function check_files(){
    $files=[
        '/www/wwwroot/khmail/addons/allcollection/libs/Taobao.php',
        '/www/wwwroot/khmail/addons/allcollection/libs/TaowordCorrectApiSdk.php',
        '/www/wwwroot/khmail/addons/allcollection/libs/AllcollectionCommon.php',
        '/www/wwwroot/khmail/addons/allcollection/controller/Goodscollection.php',
        '/www/wwwroot/khmail/addons/allcollection/controller/admin/GoodsCollect.php',
        '/www/wwwroot/khmail/addons/allcollection/libs/Taobao',
        '/www/wwwroot/khmail/addons/allcollection'
    ];
    $out=[];
    foreach($files as $f){
        $out[]=[
            'file'=>$f,
            'exists'=>file_exists($f),
            'is_file'=>is_file($f),
            'is_dir'=>is_dir($f),
            'size'=>is_file($f)?filesize($f):0
        ];
    }
    return $out;
}

function local_goods_search($pdo,$table,$keyword,$limit=10){
    if(!table_exists($pdo,$table)) return [];
    $cols=table_cols($pdo,$table);
    $id=pick_col($cols,['id','goods_id'],'id');
    $title=pick_col($cols,['title','goods_name','name'],'');
    $pic=pick_col($cols,['pic_url','image','thumb','cover','goods_image'],'');
    $price=pick_col($cols,['final_price','sell_price','price','market_price'],'');
    $cost=pick_col($cols,['cost_price','original_price','purchase_price','taobao_price'],'');
    $select="CAST(`$id` AS CHAR) id";
    $select.=$title?",CAST(`$title` AS CHAR) title":",'' title";
    $select.=$pic?",CAST(`$pic` AS CHAR) pic_url":",'' pic_url";
    $select.=$price?",CAST(`$price` AS CHAR) price":",'' price";
    $select.=$cost?",CAST(`$cost` AS CHAR) cost_price":",'' cost_price";
    try{
        if($keyword!=='' && $title){
            $st=$pdo->prepare("SELECT $select FROM `$table` WHERE `$title` LIKE ? ORDER BY `$id` DESC LIMIT ".intval($limit));
            $st->execute(['%'.$keyword.'%']);
        }else{
            $st=$pdo->query("SELECT $select FROM `$table` ORDER BY `$id` DESC LIMIT ".intval($limit));
        }
        return $st->fetchAll();
    }catch(Throwable $e){
        return [];
    }
}

function try_old_routes($keyword){
    $host=$_SERVER['HTTP_HOST'] ?? 'api-test.khmail.cn';
    $scheme='https';
    $urls=[
        $scheme.'://'.$host.'/index.php/addons/allcollection/goodscollection/collect?keyword='.urlencode($keyword).'&page=1&pageSize=5',
        $scheme.'://'.$host.'/index.php/addons/allcollection/goodscollection/index?keyword='.urlencode($keyword).'&page=1&pageSize=5',
        $scheme.'://'.$host.'/addons/allcollection/goodscollection/collect?keyword='.urlencode($keyword).'&page=1&pageSize=5',
        $scheme.'://'.$host.'/index.php?s=/addons/allcollection/goodscollection/collect&keyword='.urlencode($keyword).'&page=1&pageSize=5',
    ];
    $tried=[];
    foreach($urls as $url){
        $raw='';
        try{
            $ctx=stream_context_create([
                'http'=>['timeout'=>10,'ignore_errors'=>true],
                'ssl'=>['verify_peer'=>false,'verify_peer_name'=>false]
            ]);
            $raw=@file_get_contents($url,false,$ctx);
        }catch(Throwable $e){ $raw=''; }
        $json=json_decode((string)$raw,true);
        $tried[]=[
            'url'=>$url,
            'is_json'=>is_array($json),
            'raw_preview'=>mb_substr((string)$raw,0,300)
        ];
        if(is_array($json)){
            return ['success'=>true,'url'=>$url,'response'=>$json,'tried'=>$tried];
        }
    }
    return ['success'=>false,'tried'=>$tried];
}

function looks_like_items($data){
    if(!is_array($data)) return false;
    $candidates=[
        $data['items'] ?? null,
        $data['data']['items'] ?? null,
        $data['data']['list'] ?? null,
        $data['list'] ?? null,
        $data['data'] ?? null,
    ];
    foreach($candidates as $c){
        if(is_array($c) && count($c)>0) return true;
    }
    return false;
}

$path=p('path');

if($path==='taobao/official-check'){
    $configs=find_config_tables($pdo);
    $cfg=extract_config($configs);
    $files=check_files();
    outj(0,'ok',[
        'goods_table'=>$goodsTable,
        'goods_table_exists'=>table_exists($pdo,$goodsTable),
        'config_tables'=>$configs,
        'config_summary'=>$cfg,
        'taobao_files'=>$files,
        'verdict'=>[
            'has_config'=>$cfg['has_app_key'] && $cfg['has_app_secret'],
            'has_files'=>count(array_filter($files,function($f){return $f['exists'];}))>0,
            'note'=>'这里只确认配置和文件是否存在；实时官方调用以 taobao/official-live-search 的 source 判断。'
        ]
    ]);
}

if($path==='taobao/official-live-search'){
    $keyword=p('keyword','bag');
    $old=try_old_routes($keyword);
    if(!empty($old['success']) && looks_like_items($old['response'])){
        outj(0,'ok',[
            'source'=>'taobao_official_or_old_allcollection_live',
            'keyword'=>$keyword,
            'official_live_success'=>true,
            'old_bridge'=>$old,
            'message'=>'老 allcollection 路由返回 JSON 且疑似有商品列表，说明可以通过老系统实时获取淘宝数据。'
        ]);
    }

    $local=local_goods_search($pdo,$goodsTable,$keyword,10);
    outj(0,'ok',[
        'source'=>'local_db_fallback',
        'keyword'=>$keyword,
        'official_live_success'=>false,
        'old_bridge'=>$old,
        'local_items'=>$local,
        'message'=>'未确认淘宝官方实时返回；当前回退读取本地 gm_goods。需要根据老系统实际采集路由或官方 SDK 方法继续适配。'
    ]);
}

if($path==='taobao/official-diagnose'){
    $configs=find_config_tables($pdo);
    $cfg=extract_config($configs);
    $old=try_old_routes(p('keyword','bag'));
    $files=check_files();

    $reasons=[];
    if(!$cfg['has_app_key']) $reasons[]='缺少 taobao_app_key 或未识别配置字段';
    if(!$cfg['has_app_secret']) $reasons[]='缺少 taobao_app_secret 或未识别配置字段';
    if(empty(array_filter($files,function($f){return $f['exists'];}))) $reasons[]='淘宝采集相关文件未找到';
    if(empty($old['success'])) $reasons[]='老 allcollection 路由未返回 JSON，可能是路由不匹配、rewrite 问题、控制器方法名不同或需要登录/参数';

    outj(0,'ok',[
        'config_summary'=>$cfg,
        'files'=>$files,
        'old_bridge'=>$old,
        'possible_reasons'=>$reasons,
        'next_action'=>empty($reasons)
            ? '配置和文件看起来存在，下一步需要按老系统 Taobao.php / Goodscollection.php 具体方法做精准桥接。'
            : '先处理 possible_reasons 中的问题，再做官方实时采集。'
    ]);
}

outj(1,'ROUTE_NOT_FOUND_V23_OFFICIAL',['path'=>$path]);
