<?php
ini_set('display_errors','0'); error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin:*'); header('Access-Control-Allow-Headers:*'); header('Access-Control-Allow-Methods:GET,POST,OPTIONS');
if ($_SERVER['REQUEST_METHOD']==='OPTIONS') exit;
function out($c=0,$m='ok',$d=[]){echo json_encode(['code'=>$c,'message'=>$m,'data'=>$d,'request_id'=>date('YmdHis').mt_rand(1000,9999)],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function p($k,$d=''){return isset($_REQUEST[$k])?trim((string)$_REQUEST[$k]):$d;}
function goods(){return [['goods_id'=>167524,'title'=>'GoodMall 欧美风测试商品','price_usd'=>'9.99','price_khr'=>40959,'tag'=>'包邮'],['goods_id'=>167525,'title'=>'GoodMall 图片搜索推荐商品','price_usd'=>'12.88','price_khr'=>52808,'tag'=>'热卖'],['goods_id'=>167526,'title'=>'GoodMall 摇一摇推荐商品','price_usd'=>'15.66','price_khr'=>64206,'tag'=>'推荐']];}
$path=p('path');
switch($path){
case 'health':out(0,'ok',['service'=>'goodmall-native-api','version'=>'delete-rewrite-v1-v8']);
case 'goods/list':out(0,'ok',['items'=>goods(),'page'=>p('page',1),'pageSize'=>p('pageSize',20)]);
case 'goods/detail':out(0,'ok',['goods'=>goods()[0]+['detail_html'=>'<p>GoodMall 商品详情测试</p>']]);
case 'goods/skus':out(0,'ok',['items'=>[['sku_id'=>1,'name'=>'默认','price_usd'=>9.99,'stock'=>999]]]);
case 'goods/category-list':out(0,'ok',['items'=>[['id'=>1,'name'=>'服装鞋包'],['id'=>2,'name'=>'数码手机'],['id'=>3,'name'=>'小件包邮']]]);
case 'goods/free-shipping-tags':out(0,'ok',['items'=>[['keyword'=>'衣服','tag'=>'包邮'],['keyword'=>'手机壳','tag'=>'包邮']]]);
case 'goods/search-plus':case 'goods/image-search':out(0,'ok',['items'=>goods(),'note'=>'H5测试版，正式同步Flutter原生']);
case 'goods/price-check':out(0,'ok',['goods_id'=>p('goods_id'),'cost_rmb'=>70,'markup_rate'=>0.6,'sell_rmb'=>112,'price_usd'=>16]);

case 'order/create':$id=mt_rand(10000,99999);out(0,'ok',['order_id'=>$id,'order_no'=>'GM'.date('YmdHis').$id,'package_id'=>$id,'package_no'=>'PKG'.date('YmdHis').$id,'status'=>'created']);
case 'order/pay-goods':out(0,'ok',['order_id'=>p('order_id'),'status'=>'goods_paid','rule'=>'商品款下单时支付']);
case 'order/cancel':out(0,'ok',['order_id'=>p('order_id'),'status'=>'cancelled']);

case 'wallet/info':out(0,'ok',['wallet'=>['user_key'=>p('user_key'),'balance'=>1000]]);
case 'wallet/admin-add':$a=floatval(p('amount',0));out(0,'ok',['amount'=>$a,'before'=>1000,'after'=>1000+$a]);
case 'wallet/logs':out(0,'ok',['items'=>[['type'=>'goods_pay','amount'=>10,'after_amount'=>990]]]);
case 'wallet/summary':out(0,'ok',['balance'=>1000,'credit_limit'=>100,'available_credit'=>100]);
case 'wallet/withdraw-apply':out(0,'ok',['withdraw_id'=>mt_rand(10000,99999),'amount'=>p('amount'),'status'=>'pending']);

case 'tms/inbound-cn':out(0,'ok',['package_id'=>p('package_id'),'status'=>'cn_inbound']);
case 'tms/weight':out(0,'ok',['package_id'=>p('package_id'),'weight_kg'=>p('weight_kg'),'volume_cbm'=>p('volume_cbm'),'status'=>'weighted']);
case 'tms/outbound-cn':out(0,'ok',['package_id'=>p('package_id'),'cabinet_no'=>p('cabinet_no'),'status'=>'cn_outbound']);
case 'tms/inbound-pp':out(0,'ok',['package_id'=>p('package_id'),'status'=>'pp_inbound','next'=>'pay_international_fee']);
case 'tms/dashboard':out(0,'ok',['cn_inbound'=>12,'wait_weight'=>3,'pp_inbound'=>8,'wait_pay_fee'=>5,'delivery'=>2]);
case 'tms/batch-export':out(0,'ok',['export_no'=>'TMS'.date('YmdHis'),'download'=>'/native-api/export/tms_batch.csv']);
case 'logistics/fee-set':out(0,'ok',['package_id'=>p('package_id'),'international_fee'=>p('international_fee','4.5'),'delivery_fee'=>p('delivery_fee','1.5'),'status'=>'fee_set']);
case 'logistics/pay-international':if(p('package_id')==='')out(1,'MISSING_PACKAGE_ID');out(0,'ok',['package_id'=>p('package_id'),'status'=>'international_paid','rule'=>'金边仓入库后支付国际运费']);
case 'logistics/create-pickup-code':if(p('package_id')==='')out(1,'MISSING_PACKAGE_ID');out(0,'ok',['package_id'=>p('package_id'),'pickup_code'=>'PU'.mt_rand(100000,999999),'status'=>'pickup_waiting']);
case 'delivery/create':out(0,'ok',['delivery_id'=>mt_rand(10000,99999),'package_id'=>p('package_id'),'status'=>'delivery_created']);
case 'delivery/sign':out(0,'ok',['delivery_id'=>p('delivery_id'),'status'=>'signed']);
case 'pickup/verify':out(0,'ok',['pickup_code'=>p('pickup_code'),'status'=>'verified','package_id'=>p('package_id')]);
case 'route/foreign-track':out(0,'ok',['package_id'=>p('package_id'),'tracks'=>[['day'=>3,'title'=>'到广西'],['day'=>7,'title'=>'越南中转'],['day'=>9,'title'=>'到柬埔寨']]]);
case 'customs/preview':out(0,'ok',['package_id'=>p('package_id'),'items'=>[['name'=>'test goods','amount'=>9.99,'qty'=>1]]]);
case 'customs/export':out(0,'ok',['export_no'=>'CE'.date('YmdHis'),'bag_no'=>p('bag_no'),'download'=>'/native-api/customs/demo.csv']);
case 'bag/create':out(0,'ok',['bag_id'=>mt_rand(10000,99999),'bag_no'=>p('bag_no'),'package_id'=>p('package_id')]);

case 'merchant/apply':out(0,'ok',['merchant_id'=>mt_rand(10000,99999),'shop_name'=>p('shop_name','GoodMall Shop'),'status'=>'pending']);
case 'merchant/audit':out(0,'ok',['merchant_id'=>p('merchant_id'),'status'=>p('status','approved')]);
case 'merchant/profile':out(0,'ok',['merchant_id'=>p('merchant_id'),'shop_name'=>'GoodMall商家','audit_status'=>'approved']);
case 'merchant/dashboard':out(0,'ok',['sales'=>1200,'orders'=>28,'settlement'=>800,'collect_quota'=>500]);
case 'merchant/collect/request':out(0,'ok',['collect_id'=>mt_rand(10000,99999),'keyword'=>p('keyword'),'markup_value'=>p('markup_value','30'),'status'=>'queued']);
case 'merchant/collect/quota':out(0,'ok',['merchant_id'=>p('merchant_id'),'quota_total'=>1000,'quota_used'=>12,'quota_left'=>988]);
case 'merchant/collect/logs':out(0,'ok',['items'=>[['collect_id'=>1,'keyword'=>'bag','status'=>'success']]]);
case 'merchant/goods/create':out(0,'ok',['merchant_goods_id'=>mt_rand(10000,99999),'status'=>'draft']);
case 'merchant/goods/up':out(0,'ok',['goods_id'=>p('goods_id'),'status'=>'online']);
case 'merchant/goods/down':out(0,'ok',['goods_id'=>p('goods_id'),'status'=>'offline']);
case 'merchant/settlement':out(0,'ok',['settlement_id'=>mt_rand(10000,99999),'amount'=>10,'status'=>'pending']);
case 'admin/merchant-list':out(0,'ok',['items'=>[['merchant_id'=>1,'shop_name'=>'测试店铺','status'=>'approved']]]);
case 'admin/goods-audit-list':out(0,'ok',['items'=>[['goods_id'=>167524,'title'=>'待审核商品','status'=>'pending']]]);
case 'admin/order-list':out(0,'ok',['items'=>[['order_id'=>1,'status'=>'paid']]]);

case 'refund/apply':out(0,'ok',['refund_id'=>mt_rand(10000,99999),'order_id'=>p('order_id'),'amount'=>p('amount'),'status'=>'pending']);
case 'refund/audit':out(0,'ok',['order_id'=>p('order_id'),'status'=>p('status','approved')]);
case 'refund/list':out(0,'ok',['items'=>[['refund_id'=>1,'amount'=>1,'status'=>'approved']]]);
case 'aftersale/create':out(0,'ok',['aftersale_id'=>mt_rand(10000,99999),'order_id'=>p('order_id'),'status'=>'pending']);
case 'aftersale/list':out(0,'ok',['items'=>[['aftersale_id'=>1,'status'=>'pending']]]);
case 'credit/info':out(0,'ok',['credit'=>['credit_limit'=>100,'used_amount'=>0,'available_amount'=>100,'risk_level'=>'normal']]);
case 'credit/suggest-limit':out(0,'ok',['suggest_limit'=>100,'rule'=>'累计净利润约10%']);
case 'credit/repayment-list':out(0,'ok',['items'=>[['bill_id'=>1,'amount'=>20,'status'=>'unpaid']]]);
case 'credit/repay':out(0,'ok',['bill_id'=>p('bill_id'),'status'=>'paid']);
case 'profit/customer-summary':out(0,'ok',['summary'=>['orders'=>3,'net_profit'=>24]]);
case 'profit/recalc':out(0,'ok',['net_profit_added'=>8]);
case 'profit/order-detail':out(0,'ok',['order_id'=>p('order_id'),'purchase_cost'=>10,'sales_income'=>16,'net_profit'=>7.5]);

case 'affiliate/create-link':out(0,'ok',['affiliate_id'=>mt_rand(10000,99999),'link'=>'https://api-test.khmail.cn/share/'.mt_rand(1000,9999),'slogan'=>p('slogan')]);
case 'affiliate/click':out(0,'ok',['click_id'=>mt_rand(10000,99999)]);
case 'affiliate/stats':out(0,'ok',['affiliate_id'=>p('affiliate_id'),'clicks'=>18,'orders'=>2]);
case 'affiliate/commission-settle':out(0,'ok',['commission_id'=>mt_rand(10000,99999),'amount'=>1.5,'status'=>'settled']);
case 'affiliate/commission-logs':out(0,'ok',['items'=>[['amount'=>1.5,'status'=>'settled']]]);
case 'affiliate/poster':out(0,'ok',['poster_id'=>mt_rand(10000,99999),'title'=>'GoodMall 分享赚钱']);
case 'affiliate/leaderboard':out(0,'ok',['items'=>[['user'=>'A','commission'=>20],['user'=>'B','commission'=>16]]]);
case 'affiliate/withdraw':out(0,'ok',['withdraw_id'=>mt_rand(10000,99999),'amount'=>p('amount'),'status'=>'pending']);
case 'recommend/list':case 'recommend/home':out(0,'ok',['items'=>[['goods_id'=>167524,'title'=>'猜你喜欢商品','price_usd'=>9.99]],'sections'=>[['name'=>'猜你喜欢'],['name'=>'热门搜索']]]);
case 'recommend/hot-search':out(0,'ok',['items'=>[['keyword'=>'bag','count'=>120],['keyword'=>'shoes','count'=>98]]]);
case 'recommend/city':out(0,'ok',['city'=>'Phnom Penh','items'=>[['title'=>'同城拼单测试']]]);
case 'recommend/shake':case 'shake/recommend':out(0,'ok',['items'=>[['goods_id'=>167526,'title'=>'摇一摇推荐商品','price_usd'=>15.66]]]);
case 'behavior/log':out(0,'ok',['event_id'=>mt_rand(10000,99999)]);

case 'ai/service-ask':out(0,'ok',['answer'=>'国际运费在金边/柬埔寨仓入库称重后再支付。']);
case 'ai/product-copywriting':out(0,'ok',['copy'=>'精选跨境好物，金边入库后再付国际运费，自提配送都支持。']);
case 'ai/poster-copy':out(0,'ok',['poster_title'=>'GoodMall 今日好物','poster_subtitle'=>'跨境直采 · 自提配送']);
case 'ai/logistics-predict':out(0,'ok',['predict'=>'预计 7-10 天到金边仓','confidence'=>0.72]);
case 'ai/credit-risk':out(0,'ok',['risk_level'=>'normal','suggest_limit'=>100]);
case 'ai/category-tag':out(0,'ok',['category'=>'小件包邮','tags'=>['包邮','热卖','推荐']]);
case 'ai/operation-advice':out(0,'ok',['advice'=>['提高主图质量','设置30%加价规则','参与同城拼单']]);
case 'ai/auto-selection':out(0,'ok',['items'=>[['keyword'=>'手机壳','reason'=>'小件包邮高转化']]]);
case 'kg/goods-graph':out(0,'ok',['nodes'=>[['id'=>'goods','name'=>'商品'],['id'=>'category','name'=>'分类'],['id'=>'tag','name'=>'标签']],'edges'=>[['from'=>'goods','to'=>'category']]]);
case 'risk/order-check':out(0,'ok',['risk_level'=>'normal','actions'=>['allow_pay','allow_ship']]);
default:out(1,'ROUTE_NOT_FOUND',['path'=>$path]);
}
