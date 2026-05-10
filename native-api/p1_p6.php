<?php
// GOODMALL_V12_V18_MOUNT
if(isset($_REQUEST['path']) && preg_match('/^v(12|13|14|15|16|17|18)\//', (string)$_REQUEST['path'])){ require __DIR__ . '/goodmall_v12_v18_api.php'; exit; }
// GOODMALL_V11_MOUNT
if(isset($_REQUEST['path']) && strpos((string)$_REQUEST['path'], 'v11/') === 0){ require __DIR__ . '/goodmall_v11_api.php'; exit; }
// GOODMALL_V9_TMS_STATUS_SAFE_FIRST
require_once __DIR__ . '/goodmall_v9_tms_status_safe.php';
// GOODMALL_V9_TMS_JSON_SAFE_MOUNT
require_once __DIR__ . '/goodmall_v9_tms_fix.php';
// GOODMALL_V9_TMS
if(isset($_REQUEST['path'])){ $__paths=explode(',', 'v9/schema-install,v9/order/create-real,v9/order/pay-goods-real,v9/tms/status-real,v9/logistics/fee-set-real,v9/logistics/pay-international-real,v9/logistics/create-pickup-real,v9/package/detail-real,v9/wallet/summary-real,v9/merchant/apply-real,v9/merchant/audit-real,v9/merchant/goods-create-real,v9/merchant/dashboard-real,v9/admin/dashboard-real,v9/admin/order-list-real,v9/admin/package-list-real,v9/admin/merchant-list-real,v9/ai/log-real'); if(in_array($_REQUEST['path'], $__paths, true)){ require __DIR__.'/goodmall_v9_api.php'; exit; } }
