<?php
header('Content-Type: application/json; charset=utf-8'); header('Access-Control-Allow-Origin:*');
function out($c=0,$m='ok',$d=[]){echo json_encode(['code'=>$c,'message'=>$m,'data'=>$d,'request_id'=>date('YmdHis').mt_rand(1000,9999)],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function p($k,$d=''){return isset($_REQUEST[$k])?trim((string)$_REQUEST[$k]):$d;}
function items(){return [['goods_id'=>167524,'title'=>'GoodMall 欧美风测试商品','pic_url'=>'','price_usd'=>'9.99','tag'=>'包邮'],['goods_id'=>167525,'title'=>'图片搜索推荐商品','pic_url'=>'','price_usd'=>'12.88','tag'=>'热卖'],['goods_id'=>167526,'title'=>'摇一摇推荐商品','pic_url'=>'','price_usd'=>'15.66','tag'=>'推荐']];}
switch(p('path')){
case 'goods/category-list':out(0,'ok',['items'=>[['id'=>1,'name'=>'服装鞋包'],['id'=>2,'name'=>'数码手机'],['id'=>3,'name'=>'美妆护肤'],['id'=>4,'name'=>'小件包邮']]]);
case 'goods/free-shipping-tags':out(0,'ok',['items'=>[['keyword'=>'衣服','tag'=>'包邮'],['keyword'=>'手机壳','tag'=>'包邮']]]);
case 'goods/search-plus':out(0,'ok',['items'=>items(),'keyword'=>p('keyword'),'mode'=>'db_first']);
case 'goods/image-search':out(0,'ok',['items'=>items(),'note'=>'测试版：后续接真实图片搜索']);
case 'goods/price-check':out(0,'ok',['goods_id'=>p('goods_id'),'cost_rmb'=>70,'markup_rate'=>0.6,'sell_rmb'=>112,'price_usd'=>16]);
default:out(1,'ROUTE_NOT_FOUND',['path'=>p('path')]);
}
