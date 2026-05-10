<?php
header('Content-Type: application/json; charset=utf-8'); header('Access-Control-Allow-Origin:*');
function out($c=0,$m='ok',$d=[]){echo json_encode(['code'=>$c,'message'=>$m,'data'=>$d,'request_id'=>date('YmdHis').mt_rand(1000,9999)],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function p($k,$d=''){return isset($_REQUEST[$k])?trim((string)$_REQUEST[$k]):$d;}
switch(p('path')){
case 'tms/dashboard':out(0,'ok',['cn_inbound'=>12,'wait_weight'=>3,'pp_inbound'=>8,'wait_pay_fee'=>5,'delivery'=>2]);
case 'tms/batch-export':out(0,'ok',['export_no'=>'TMS'.date('YmdHis'),'download'=>'/native-api/export/tms_batch.csv','fields'=>['品名','金额','订单','地址','重量']]);
case 'pickup/verify':out(0,'ok',['pickup_code'=>p('pickup_code'),'status'=>'verified','package_id'=>p('package_id')]);
case 'delivery/sign':out(0,'ok',['delivery_id'=>p('delivery_id'),'status'=>'signed']);
case 'route/foreign-track':out(0,'ok',['package_id'=>p('package_id'),'tracks'=>[['day'=>3,'title'=>'到广西'],['day'=>7,'title'=>'越南中转'],['day'=>9,'title'=>'到柬埔寨']]]);
default:out(1,'ROUTE_NOT_FOUND',['path'=>p('path')]);
}
