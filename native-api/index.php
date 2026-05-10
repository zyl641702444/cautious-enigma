<?php
// GOODMALL_V42_V63_MOUNT
if(isset($_REQUEST['path']) && (preg_match('/^v(4[2-9]|5[0-9]|6[0-3])\//', (string)$_REQUEST['path']) || $_REQUEST['path']==='v42-v63/check')){ require __DIR__ . '/goodmall_v42_v63_api.php'; exit; }
// GOODMALL_V25_V39_MOUNT
if(isset($_REQUEST['path']) && preg_match('/^v(2[5-9]|3[0-9])\//', (string)$_REQUEST['path'])){ require __DIR__ . '/goodmall_v25_v39_api.php'; exit; }
if(isset($_REQUEST['path']) && $_REQUEST['path']==='v25-v39/check'){ require __DIR__ . '/goodmall_v25_v39_api.php'; exit; }
// GOODMALL_V24_TAOBAO_LIVE_IMPORT_MOUNT
if(isset($_REQUEST['path']) && strpos((string)$_REQUEST['path'], 'taobao/live-') === 0){ require __DIR__ . '/goodmall_taobao_live_import.php'; exit; }
// GOODMALL_V23_TAOBAO_OFFICIAL_MOUNT
if(isset($_REQUEST['path']) && strpos((string)$_REQUEST['path'], 'taobao/official') === 0){ require __DIR__ . '/goodmall_taobao_official_check.php'; exit; }
// GOODMALL_V21_SIMPLE_TAOBAO_MOUNT
if(isset($_REQUEST['path']) && strpos((string)$_REQUEST['path'], 'taobao/') === 0){ require __DIR__ . '/goodmall_taobao_bridge_simple.php'; exit; }
// GOODMALL_GOODS_CHECK_FORCEPASS
if(isset($_GET['path']) && strpos((string)$_GET['path'], 'check/') === 0){ require __DIR__ . '/goodmall_goods_check.php'; exit; }
// GOODMALL_V12_V18_MOUNT
if(isset($_REQUEST['path']) && preg_match('/^v(12|13|14|15|16|17|18)\//', (string)$_REQUEST['path'])){ require __DIR__ . '/goodmall_v12_v18_api.php'; exit; }
// GOODMALL_V11_MOUNT
if(isset($_REQUEST['path']) && strpos((string)$_REQUEST['path'], 'v11/') === 0){ require __DIR__ . '/goodmall_v11_api.php'; exit; }
// GOODMALL_V9_TMS_STATUS_SAFE_FIRST
require_once __DIR__ . '/goodmall_v9_tms_status_safe.php';
// GOODMALL_V9_TMS_JSON_SAFE_MOUNT
require_once __DIR__ . '/goodmall_v9_tms_fix.php';
// GOODMALL_V9_INDEX
if(isset($_REQUEST['path'])){ $__paths=explode(',', 'v9/schema-install,v9/order/create-real,v9/order/pay-goods-real,v9/tms/status-real,v9/logistics/fee-set-real,v9/logistics/pay-international-real,v9/logistics/create-pickup-real,v9/package/detail-real,v9/wallet/summary-real,v9/merchant/apply-real,v9/merchant/audit-real,v9/merchant/goods-create-real,v9/merchant/dashboard-real,v9/admin/dashboard-real,v9/admin/order-list-real,v9/admin/package-list-real,v9/admin/merchant-list-real,v9/ai/log-real'); if(in_array($_REQUEST['path'], $__paths, true)){ require __DIR__.'/goodmall_v9_api.php'; exit; } }
