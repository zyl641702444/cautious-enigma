
<?php

ini_set('display_errors','0');

error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

header('Access-Control-Allow-Origin:*');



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



try {

    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [

        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,

        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC

    ]);

} catch(Throwable $e) {

    outj(1,'DB_CONNECT_FAILED',['error'=>$e->getMessage()]);

}



function table_exists($pdo,$table){

    $st=$pdo->prepare("SHOW TABLES LIKE ?");

    $st->execute([$table]);

    return (bool)$st->fetchColumn();

}



function columns($pdo,$table){

    $cols=[];

    foreach($pdo->query("SHOW COLUMNS FROM `$table`") as $r){

        $cols[]=$r['Field'];

    }

    return $cols;

}



function pick($cols,$arr,$default=''){

    foreach($arr as $c){

        if(in_array($c,$cols,true)) return $c;

    }

    return $default;

}



function map_goods($pdo,$table){

    $cols=columns($pdo,$table);

    return [

        'id'=>pick($cols,['id','goods_id'],'id'),

        'title'=>pick($cols,['title','goods_name','name'],''),

        'pic'=>pick($cols,['pic_url','image','thumb','cover','goods_image'],''),

        'price'=>pick($cols,['final_price','sell_price','price','market_price'],''),

        'cost'=>pick($cols,['cost_price','original_price','purchase_price','taobao_price'],''),

        'num_iid'=>pick($cols,['num_iid','item_id','taobao_id','goods_no'],''),

        'cols'=>$cols

    ];

}



$path=p('path');



if($path==='taobao/check'){

    $files=[

        '/www/wwwroot/khmail/addons/allcollection/libs/Taobao.php',

        '/www/wwwroot/khmail/addons/allcollection/libs/TaowordCorrectApiSdk.php',

        '/www/wwwroot/khmail/addons/allcollection/libs/AllcollectionCommon.php',

        '/www/wwwroot/khmail/addons/allcollection/controller/Goodscollection.php',

        '/www/wwwroot/khmail/addons/allcollection/controller/admin/GoodsCollect.php'

    ];

    $fs=[];

    foreach($files as $f){

        $fs[]=[

            'file'=>$f,

            'exists'=>is_file($f),

            'size'=>is_file($f)?filesize($f):0

        ];

    }



    outj(0,'ok',[

        'goods_table'=>$goodsTable,

        'goods_table_exists'=>table_exists($pdo,$goodsTable),

        'mapping'=>table_exists($pdo,$goodsTable)?map_goods($pdo,$goodsTable):[],

        'taobao_files'=>$fs

    ]);

}



if($path==='taobao/search'){

    if(!table_exists($pdo,$goodsTable)){

        outj(1,'GOODS_TABLE_NOT_FOUND');

    }



    $kw=p('keyword','');

    $limit=max(1,min(50,intval(p('pageSize','20'))));

    $m=map_goods($pdo,$goodsTable);



    $id=$m['id'];

    $title=$m['title'];

    $pic=$m['pic'];

    $price=$m['price'];

    $cost=$m['cost'];

    $num=$m['num_iid'];



    $select="CAST(`$id` AS CHAR) id";

    $select.=$num?",CAST(`$num` AS CHAR) num_iid":",'' num_iid";

    $select.=$title?",CAST(`$title` AS CHAR) title":",'' title";

    $select.=$pic?",CAST(`$pic` AS CHAR) pic_url":",'' pic_url";

    $select.=$price?",CAST(`$price` AS CHAR) price":",'' price";

    $select.=$cost?",CAST(`$cost` AS CHAR) cost_price":",'' cost_price";



    try{

        if($kw!=='' && $title){

            $st=$pdo->prepare("SELECT $select FROM `$goodsTable` WHERE `$title` LIKE ? ORDER BY `$id` DESC LIMIT $limit");

            $st->execute(['%'.$kw.'%']);

        }else{

            $st=$pdo->query("SELECT $select FROM `$goodsTable` ORDER BY `$id` DESC LIMIT $limit");

        }



        $items=$st->fetchAll();

        foreach($items as &$it){

            $costNum=floatval($it['cost_price'] ?: $it['price']);

            $priceNum=floatval($it['price']);

            if($priceNum<=0 && $costNum>0){

                $priceNum=round($costNum*1.6,2);

            }

            $it['price_usd']=$priceNum;

            $it['free_shipping']=true;

            $it['badge']='FREE SHIPPING / 包邮';

            $it['source']='gm_goods';

        }



        outj(0,'ok',[

            'source'=>'gm_goods',

            'keyword'=>$kw,

            'items'=>$items,

            'mapping'=>$m

        ]);

    }catch(Throwable $e){

        outj(1,'SEARCH_FAILED',['error'=>$e->getMessage()]);

    }

}



if($path==='taobao/detail'){

    $id=p('id',p('goods_id',''));

    if(!$id) outj(1,'MISSING_GOODS_ID');



    $m=map_goods($pdo,$goodsTable);

    $idCol=$m['id'];



    try{

        $st=$pdo->prepare("SELECT * FROM `$goodsTable` WHERE `$idCol`=? LIMIT 1");

        $st->execute([$id]);

        $row=$st->fetch();

        if(!$row) outj(1,'GOODS_NOT_FOUND',['id'=>$id]);

        outj(0,'ok',['source'=>'gm_goods','goods'=>$row]);

    }catch(Throwable $e){

        outj(1,'DETAIL_FAILED',['error'=>$e->getMessage()]);

    }

}



if($path==='taobao/sku'){

    $goodsId=p('goods_id',p('id',''));

    $tables=['gm_goods_skus','gm_goods_sku','oldlmp_sp_goods_skus','oldlmp_sp_goods_option'];

    $result=[];



    foreach($tables as $t){

        if(!table_exists($pdo,$t)) continue;

        try{

            $rows=$pdo->query("SELECT * FROM `$t` LIMIT 20")->fetchAll();

            $result[]=['table'=>$t,'items'=>$rows];

        }catch(Throwable $e){

            $result[]=['table'=>$t,'error'=>$e->getMessage()];

        }

    }



    outj(0,'ok',['goods_id'=>$goodsId,'sku_sources'=>$result]);

}



if($path==='taobao/image-search'){

    $_REQUEST['path']='taobao/search';

    $_REQUEST['keyword']=p('keyword','');

    // 简单复用搜索逻辑：跳回本文件不方便，直接返回说明

    outj(0,'ok',[

        'source'=>'local_fallback',

        'message'=>'图片搜索后续接淘宝官方 image-search，现在先用 taobao/search 本地商品做兜底。',

        'api'=>'taobao/search'

    ]);

}



outj(1,'ROUTE_NOT_FOUND_TAOBAO_BRIDGE',['path'=>$path]);

