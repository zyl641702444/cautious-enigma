<?php
header('Content-Type: application/json; charset=utf-8'); header('Access-Control-Allow-Origin:*');
function out($c=0,$m='ok',$d=[]){echo json_encode(['code'=>$c,'message'=>$m,'data'=>$d,'request_id'=>date('YmdHis').mt_rand(1000,9999)],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function p($k,$d=''){return isset($_REQUEST[$k])?trim((string)$_REQUEST[$k]):$d;}
switch(p('path')){
case 'affiliate/poster':out(0,'ok',['poster_id'=>mt_rand(1000,9999),'title'=>'GoodMall 分享赚钱','image'=>'/native-api/posters/demo.png']);
case 'affiliate/leaderboard':out(0,'ok',['items'=>[['user'=>'A','commission'=>20],['user'=>'B','commission'=>16]]]);
case 'affiliate/withdraw':out(0,'ok',['withdraw_id'=>mt_rand(1000,9999),'amount'=>p('amount','0'),'status'=>'pending']);
case 'recommend/home':out(0,'ok',['sections'=>[['name'=>'猜你喜欢'],['name'=>'热门搜索'],['name'=>'附近商家'],['name'=>'同城拼单']]]);
case 'recommend/city':out(0,'ok',['city'=>'Phnom Penh','items'=>[['title'=>'同城拼单测试'],['title'=>'附近店铺测试']]]);
case 'shake/recommend':out(0,'ok',['items'=>[['goods_id'=>167526,'title'=>'摇一摇推荐商品','price_usd'=>15.66]]]);
default:out(1,'ROUTE_NOT_FOUND',['path'=>p('path')]);
}
