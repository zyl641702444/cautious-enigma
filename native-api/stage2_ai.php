<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');

function out3($code=0,$message='ok',$data=[]){
  echo json_encode(['code'=>$code,'message'=>$message,'data'=>$data,'request_id'=>date('YmdHis').mt_rand(1000,9999)], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}
function p3($k,$d=''){ return isset($_REQUEST[$k]) ? trim((string)$_REQUEST[$k]) : $d; }

$path=p3('path');
switch($path){
  case 'ai/product-copywriting':
    out3(0,'ok',['title'=>p3('title','GoodMall商品'),'copy'=>'精选跨境好物，适合金边本地生活场景。下单先付商品款，金边仓入库后再付国际运费。']);
  case 'ai/poster-copy':
    out3(0,'ok',['poster_title'=>'GoodMall 今日好物','poster_subtitle'=>'跨境直采 · 金边入仓 · 自提配送都支持','tags'=>['高性价比','跨境好物','分享赚钱']]);
  case 'ai/logistics-predict':
    out3(0,'ok',['package_id'=>p3('package_id'),'predict'=>'预计中国仓出仓后 7-10 天到金边仓，实际以 TMS 轨迹为准。','confidence'=>0.72]);
  case 'ai/credit-risk':
    out3(0,'ok',['user_key'=>p3('user_key'),'risk_level'=>'normal','suggest_limit'=>100,'rule'=>'测试版：按历史净利润、复购、退款率综合评估']);
  default:
    out3(1,'ROUTE_NOT_FOUND',['path'=>$path]);
}
