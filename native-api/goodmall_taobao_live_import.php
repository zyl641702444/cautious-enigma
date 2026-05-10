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

$host='127.0.0.1'; $db='khmail'; $user='khmail'; $pass='19950102'; $goodsTable='gm_goods';

try{
    $pdo=new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4",$user,$pass,[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
}catch(Throwable $e){ outj(1,'DB_CONNECT_FAILED',['error'=>$e->getMessage()]); }

function table_exists($pdo,$table){
    try{$st=$pdo->prepare("SHOW TABLES LIKE ?");$st->execute([$table]);return (bool)$st->fetchColumn();}catch(Throwable $e){return false;}
}
function cols($pdo,$table){
    $out=[]; try{foreach($pdo->query("SHOW COLUMNS FROM `$table`") as $r)$out[]=$r['Field'];}catch(Throwable $e){} return $out;
}
function pick($cols,$arr,$default=''){
    foreach($arr as $c){ if(in_array($c,$cols,true)) return $c; }
    return $default;
}
function map_goods($pdo,$table){
    $c=cols($pdo,$table);
    return [
        'cols'=>$c,
        'id'=>pick($c,['id','goods_id'],'id'),
        'num_iid'=>pick($c,['num_iid','item_id','taobao_id','goods_no'],''),
        'title'=>pick($c,['title','goods_name','name'],''),
        'pic'=>pick($c,['pic_url','image','thumb','cover','goods_image'],''),
        'price'=>pick($c,['final_price','sell_price','price','market_price'],''),
        'cost'=>pick($c,['cost_price','original_price','purchase_price','taobao_price'],''),
        'sales'=>pick($c,['volume','sales','sold','sale_num'],''),
        'shop'=>pick($c,['shop_title','shop_name','seller_name'],''),
        'status'=>pick($c,['status','is_show','state'],''),
        'created_at'=>pick($c,['created_at'],''),
        'create_time'=>pick($c,['create_time'],''),
    ];
}
function first_value($arr,$keys,$default=''){
    foreach($keys as $k){
        if(isset($arr[$k]) && $arr[$k] !== '' && $arr[$k] !== null) return $arr[$k];
    }
    return $default;
}
function flatten_items($data){
    if(!is_array($data)) return [];
    $paths=[
        ['data','items'], ['data','list'], ['data','goods'], ['data','data'],
        ['items'], ['list'], ['goods'], ['result','items'], ['result','list']
    ];
    foreach($paths as $path){
        $cur=$data; $ok=true;
        foreach($path as $key){
            if(is_array($cur) && isset($cur[$key])) $cur=$cur[$key]; else {$ok=false; break;}
        }
        if($ok && is_array($cur) && count($cur)>0) {
            if(isset($cur[0]) && is_array($cur[0])) return $cur;
            $tmp=[];
            foreach($cur as $v){ if(is_array($v)) $tmp[]=$v; }
            if($tmp) return $tmp;
        }
    }
    // recursive scan for first list of product-like maps
    $stack=[$data];
    while($stack){
        $x=array_pop($stack);
        if(!is_array($x)) continue;
        $productLike=0; $list=[];
        foreach($x as $v){
            if(is_array($v)){
                $list[]=$v;
                if(isset($v['title'])||isset($v['goods_name'])||isset($v['pic_url'])||isset($v['num_iid'])||isset($v['item_id'])) $productLike++;
            }
        }
        if($productLike>0) return $list;
        foreach($x as $v){ if(is_array($v)) $stack[]=$v; }
    }
    return [];
}
function normalize_item($it){
    $num=first_value($it,['num_iid','item_id','goods_id','id','auctionId','itemId'],'');
    $title=first_value($it,['title','goods_name','name','short_title','raw_title'],'淘宝商品');
    $pic=first_value($it,['pic_url','image','thumb','cover','goods_image','pict_url','pic','main_pic'],'');
    if(is_array($pic)) $pic=reset($pic);
    $price=first_value($it,['price','final_price','sell_price','reserve_price','zk_final_price','promotion_price','sale_price'],'0');
    if(is_array($price)) $price=reset($price);
    $cost=floatval(preg_replace('/[^\d.]/','',(string)$price));
    $sell=round($cost*1.6,2);
    $volume=first_value($it,['volume','sales','sold','sale_num','month_sales'],'0');
    $shop=first_value($it,['shop_title','shop_name','seller_name','nick'],'');
    return [
        'num_iid'=>(string)$num,
        'title'=>(string)$title,
        'pic_url'=>(string)$pic,
        'cost_price'=>$cost,
        'sell_price'=>$sell,
        'final_price'=>$sell,
        'volume'=>(string)$volume,
        'shop_title'=>(string)$shop,
        'free_shipping'=>true,
        'badge'=>'FREE SHIPPING / 包邮',
        'raw'=>$it
    ];
}
function call_old_collect($keyword,$page=1,$pageSize=20){
    $host=$_SERVER['HTTP_HOST'] ?? 'api-test.khmail.cn';
    $urls=[
        "https://$host/index.php/addons/allcollection/goodscollection/collect?keyword=".urlencode($keyword)."&page=$page&pageSize=$pageSize",
        "https://$host/index.php/addons/allcollection/goodscollection/index?keyword=".urlencode($keyword)."&page=$page&pageSize=$pageSize",
        "https://$host/index.php?s=/addons/allcollection/goodscollection/collect&keyword=".urlencode($keyword)."&page=$page&pageSize=$pageSize",
    ];
    $tried=[];
    foreach($urls as $url){
        $ctx=stream_context_create(['http'=>['timeout'=>20,'ignore_errors'=>true],'ssl'=>['verify_peer'=>false,'verify_peer_name'=>false]]);
        $raw=@file_get_contents($url,false,$ctx);
        $json=json_decode((string)$raw,true);
        $tried[]=['url'=>$url,'is_json'=>is_array($json),'raw_preview'=>mb_substr((string)$raw,0,260)];
        if(is_array($json)){
            $items=flatten_items($json);
            return ['success'=>count($items)>0,'url'=>$url,'json'=>$json,'items'=>$items,'tried'=>$tried];
        }
    }
    return ['success'=>false,'items'=>[],'tried'=>$tried];
}
function existing_id($pdo,$table,$map,$num_iid,$title){
    try{
        if($map['num_iid'] && $num_iid!==''){
            $st=$pdo->prepare("SELECT `{$map['id']}` FROM `$table` WHERE `{$map['num_iid']}`=? LIMIT 1");
            $st->execute([$num_iid]);
            $id=$st->fetchColumn();
            if($id) return $id;
        }
        if($map['title'] && $title!==''){
            $st=$pdo->prepare("SELECT `{$map['id']}` FROM `$table` WHERE `{$map['title']}`=? LIMIT 1");
            $st->execute([$title]);
            $id=$st->fetchColumn();
            if($id) return $id;
        }
    }catch(Throwable $e){}
    return '';
}
function insert_goods($pdo,$table,$map,$n){
    $exists=existing_id($pdo,$table,$map,$n['num_iid'],$n['title']);
    if($exists) return ['status'=>'exists','id'=>$exists,'title'=>$n['title']];

    $data=[];
    if($map['num_iid']) $data[$map['num_iid']]=$n['num_iid'] ?: 'TB'.date('YmdHis').mt_rand(1000,9999);
    if($map['title']) $data[$map['title']]=$n['title'];
    if($map['pic']) $data[$map['pic']]=$n['pic_url'];
    if($map['cost']) $data[$map['cost']]=$n['cost_price'];
    if($map['price']) $data[$map['price']]=$n['sell_price'];
    if($map['sales']) $data[$map['sales']]=$n['volume'];
    if($map['shop']) $data[$map['shop']]=$n['shop_title'];
    if($map['status']) $data[$map['status']]=1;
    if($map['created_at']) $data[$map['created_at']]=date('Y-m-d H:i:s');
    if($map['create_time']) $data[$map['create_time']]=time();

    foreach(['is_show','free_shipping','is_free_shipping'] as $c){
        if(in_array($c,$map['cols'],true)) $data[$c]=1;
    }
    foreach(['source','data_source'] as $c){
        if(in_array($c,$map['cols'],true)) $data[$c]='taobao_live';
    }

    if(!$data) return ['status'=>'failed','message'=>'NO_INSERTABLE_COLUMNS'];
    try{
        $fields=array_keys($data);
        $sql="INSERT INTO `$table` (`".implode('`,`',$fields)."`) VALUES (".implode(',',array_fill(0,count($fields),'?')).")";
        $st=$pdo->prepare($sql);
        $st->execute(array_values($data));
        return ['status'=>'inserted','id'=>$pdo->lastInsertId(),'title'=>$n['title']];
    }catch(Throwable $e){
        return ['status'=>'failed','message'=>$e->getMessage(),'title'=>$n['title'],'data'=>$data];
    }
}

$path=p('path');

if($path==='taobao/live-import-check'){
    outj(0,'ok',[
        'goods_table'=>$goodsTable,
        'goods_table_exists'=>table_exists($pdo,$goodsTable),
        'mapping'=>table_exists($pdo,$goodsTable)?map_goods($pdo,$goodsTable):[],
        'old_route_note'=>'taobao/live-import 会调用老 allcollection 实时采集后入库'
    ]);
}

if($path==='taobao/live-preview'){
    $keyword=p('keyword','bag'); $page=intval(p('page','1')); $pageSize=intval(p('pageSize','10'));
    $r=call_old_collect($keyword,$page,$pageSize);
    $norm=[];
    foreach(array_slice($r['items'],0,$pageSize) as $it) $norm[]=normalize_item($it);
    outj(0,'ok',[
        'keyword'=>$keyword,
        'source'=>$r['success']?'old_allcollection_live':'failed',
        'old_success'=>$r['success'],
        'url'=>$r['url'] ?? '',
        'count'=>count($norm),
        'items'=>$norm,
        'tried'=>$r['tried']
    ]);
}

if($path==='taobao/live-import'){
    if(!table_exists($pdo,$goodsTable)) outj(1,'GOODS_TABLE_NOT_FOUND');
    $keyword=p('keyword','bag'); $page=intval(p('page','1')); $pageSize=intval(p('pageSize','20'));
    $pageSize=max(1,min(50,$pageSize));
    $r=call_old_collect($keyword,$page,$pageSize);
    if(!$r['success']){
        outj(1,'OLD_ALLCOLLECTION_LIVE_FAILED',['keyword'=>$keyword,'tried'=>$r['tried']]);
    }
    $map=map_goods($pdo,$goodsTable);
    $results=[]; $inserted=0; $exists=0; $failed=0;
    foreach(array_slice($r['items'],0,$pageSize) as $it){
        $n=normalize_item($it);
        $ret=insert_goods($pdo,$goodsTable,$map,$n);
        $results[]=$ret;
        if($ret['status']==='inserted') $inserted++;
        elseif($ret['status']==='exists') $exists++;
        else $failed++;
    }
    outj(0,'ok',[
        'source'=>'old_allcollection_live_import',
        'keyword'=>$keyword,
        'url'=>$r['url'] ?? '',
        'total'=>count($results),
        'inserted'=>$inserted,
        'exists'=>$exists,
        'failed'=>$failed,
        'results'=>$results
    ]);
}

outj(1,'ROUTE_NOT_FOUND_V24_LIVE_IMPORT',['path'=>$path]);
