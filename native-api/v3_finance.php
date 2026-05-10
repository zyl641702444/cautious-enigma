<?php
header('Content-Type: application/json; charset=utf-8'); header('Access-Control-Allow-Origin:*');
function out($c=0,$m='ok',$d=[]){echo json_encode(['code'=>$c,'message'=>$m,'data'=>$d,'request_id'=>date('YmdHis').mt_rand(1000,9999)],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function p($k,$d=''){return isset($_REQUEST[$k])?trim((string)$_REQUEST[$k]):$d;}
switch(p('path')){
case 'wallet/summary':out(0,'ok',['user_key'=>p('user_key'),'balance'=>1000,'credit_limit'=>100,'available_credit'=>100]);
case 'wallet/withdraw-apply':out(0,'ok',['withdraw_id'=>mt_rand(1000,9999),'amount'=>p('amount','0'),'status'=>'pending']);
case 'credit/repayment-list':out(0,'ok',['items'=>[['bill_id'=>1,'amount'=>20,'status'=>'unpaid','due_days'=>7]]]);
case 'credit/repay':out(0,'ok',['bill_id'=>p('bill_id'),'status'=>'paid']);
case 'profit/order-detail':out(0,'ok',['order_id'=>p('order_id'),'purchase_cost'=>10,'sales_income'=>16,'net_profit'=>7.5]);
case 'refund/list':out(0,'ok',['items'=>[['refund_id'=>1,'order_id'=>p('order_id'),'amount'=>1,'status'=>'approved']]]);
default:out(1,'ROUTE_NOT_FOUND',['path'=>p('path')]);
}
