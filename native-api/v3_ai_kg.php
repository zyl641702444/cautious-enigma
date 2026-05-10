<?php
header('Content-Type: application/json; charset=utf-8'); header('Access-Control-Allow-Origin:*');
function out($c=0,$m='ok',$d=[]){echo json_encode(['code'=>$c,'message'=>$m,'data'=>$d,'request_id'=>date('YmdHis').mt_rand(1000,9999)],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function p($k,$d=''){return isset($_REQUEST[$k])?trim((string)$_REQUEST[$k]):$d;}
switch(p('path')){
case 'ai/category-tag':out(0,'ok',['title'=>p('title'),'category'=>'小件包邮','tags'=>['包邮','热卖','推荐']]);
case 'ai/operation-advice':out(0,'ok',['merchant_id'=>p('merchant_id'),'advice'=>['提高主图质量','设置30%加价规则','参与同城拼单']]);
case 'ai/auto-selection':out(0,'ok',['items'=>[['keyword'=>'手机壳','reason'=>'小件包邮高转化'],['keyword'=>'女包','reason'=>'搜索热度高']]]);
case 'kg/goods-graph':out(0,'ok',['nodes'=>[['id'=>'goods','name'=>'商品'],['id'=>'category','name'=>'分类'],['id'=>'tag','name'=>'标签']],'edges'=>[['from'=>'goods','to'=>'category'],['from'=>'goods','to'=>'tag']]]);
case 'risk/order-check':out(0,'ok',['risk_level'=>'normal','actions'=>['allow_pay','allow_ship']]);
default:out(1,'ROUTE_NOT_FOUND',['path'=>p('path')]);
}
