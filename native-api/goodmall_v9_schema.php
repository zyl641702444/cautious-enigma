<?php
function gm_v9_db() {
    static $pdo = null;
    if ($pdo) return $pdo;

    $host = '127.0.0.1';
    $db = 'khmail';
    $user = 'khmail';
    $pass = '19950102';

    $cfgFiles = [
        dirname(__DIR__, 2) . '/application/database.php',
        dirname(__DIR__) . '/application/database.php',
        '/www/wwwroot/khmail/application/database.php',
    ];
    foreach ($cfgFiles as $file) {
        if (is_file($file)) {
            $cfg = include $file;
            if (is_array($cfg)) {
                $host = $cfg['hostname'] ?? $cfg['host'] ?? $host;
                $db = $cfg['database'] ?? $cfg['dbname'] ?? $db;
                $user = $cfg['username'] ?? $cfg['user'] ?? $user;
                $pass = $cfg['password'] ?? $cfg['pass'] ?? $pass;
                break;
            }
        }
    }

    try {
        $pdo = new PDO("mysql:host={$host};dbname={$db};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $pdo;
    } catch (Throwable $e) {
        return null;
    }
}

function gm_v9_exec($sql, $params = []) {
    $pdo = gm_v9_db();
    if (!$pdo) return 0;
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return (int)$pdo->lastInsertId();
    } catch (Throwable $e) {
        return 0;
    }
}

function gm_v9_rows($sql, $params = []) {
    $pdo = gm_v9_db();
    if (!$pdo) return [];
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function gm_v9_one($sql, $params = []) {
    $rows = gm_v9_rows($sql, $params);
    return $rows ? $rows[0] : null;
}

function gm_v9_install_schema() {
    $pdo = gm_v9_db();
    if (!$pdo) return false;

    $sqls = [
        "CREATE TABLE IF NOT EXISTS gm_v9_wallets (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_key VARCHAR(120) NOT NULL DEFAULT '',
            balance DECIMAL(12,2) NOT NULL DEFAULT 0,
            credit_limit DECIMAL(12,2) NOT NULL DEFAULT 0,
            credit_used DECIMAL(12,2) NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_user_key(user_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS gm_v9_wallet_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_key VARCHAR(120) NOT NULL DEFAULT '',
            type VARCHAR(80) NOT NULL DEFAULT '',
            amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            before_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            after_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            related_type VARCHAR(80) NOT NULL DEFAULT '',
            related_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            remark VARCHAR(500) NOT NULL DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY idx_user_key(user_key),
            KEY idx_related(related_type, related_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS gm_v9_orders (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            order_no VARCHAR(80) NOT NULL DEFAULT '',
            user_key VARCHAR(120) NOT NULL DEFAULT '',
            goods_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            goods_title VARCHAR(300) NOT NULL DEFAULT '',
            qty INT NOT NULL DEFAULT 1,
            goods_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            status VARCHAR(80) NOT NULL DEFAULT 'created',
            receiver_name VARCHAR(120) NOT NULL DEFAULT '',
            receiver_phone VARCHAR(80) NOT NULL DEFAULT '',
            receiver_address VARCHAR(500) NOT NULL DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_order_no(order_no),
            KEY idx_user_key(user_key),
            KEY idx_status(status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS gm_v9_packages (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            package_no VARCHAR(80) NOT NULL DEFAULT '',
            order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            user_key VARCHAR(120) NOT NULL DEFAULT '',
            goods_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            status VARCHAR(80) NOT NULL DEFAULT 'reported',
            weight_kg DECIMAL(10,3) NOT NULL DEFAULT 0,
            volume_cbm DECIMAL(10,4) NOT NULL DEFAULT 0,
            cabinet_no VARCHAR(100) NOT NULL DEFAULT '',
            international_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
            delivery_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
            fee_status VARCHAR(80) NOT NULL DEFAULT 'unpaid',
            pickup_code VARCHAR(100) NOT NULL DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_package_no(package_no),
            KEY idx_order(order_id),
            KEY idx_user_key(user_key),
            KEY idx_status(status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS gm_v9_package_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            package_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            status VARCHAR(80) NOT NULL DEFAULT '',
            title VARCHAR(200) NOT NULL DEFAULT '',
            content VARCHAR(500) NOT NULL DEFAULT '',
            location VARCHAR(200) NOT NULL DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY idx_package(package_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS gm_v9_merchants (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            merchant_no VARCHAR(80) NOT NULL DEFAULT '',
            shop_name VARCHAR(200) NOT NULL DEFAULT '',
            contact_name VARCHAR(120) NOT NULL DEFAULT '',
            contact_phone VARCHAR(80) NOT NULL DEFAULT '',
            status VARCHAR(80) NOT NULL DEFAULT 'pending',
            collect_quota INT NOT NULL DEFAULT 0,
            collect_used INT NOT NULL DEFAULT 0,
            wallet_balance DECIMAL(12,2) NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_merchant_no(merchant_no),
            KEY idx_status(status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS gm_v9_merchant_goods (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            merchant_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            goods_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            title VARCHAR(300) NOT NULL DEFAULT '',
            cost_price DECIMAL(12,2) NOT NULL DEFAULT 0,
            sale_price DECIMAL(12,2) NOT NULL DEFAULT 0,
            status VARCHAR(80) NOT NULL DEFAULT 'draft',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_merchant(merchant_id),
            KEY idx_goods(goods_id),
            KEY idx_status(status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS gm_v9_affiliate_clicks (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            affiliate_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            user_key VARCHAR(120) NOT NULL DEFAULT '',
            goods_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            ip VARCHAR(80) NOT NULL DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY idx_affiliate(affiliate_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS gm_v9_ai_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            scene VARCHAR(80) NOT NULL DEFAULT '',
            user_key VARCHAR(120) NOT NULL DEFAULT '',
            input_text TEXT NULL,
            output_text TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY idx_scene(scene)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    ];

    foreach ($sqls as $sql) {
        try { $pdo->exec($sql); } catch (Throwable $e) {}
    }
    return true;
}

function gm_v9_wallet($userKey) {
    gm_v9_install_schema();
    $row = gm_v9_one("SELECT * FROM gm_v9_wallets WHERE user_key=?", [$userKey]);
    if (!$row) {
        gm_v9_exec("INSERT INTO gm_v9_wallets(user_key,balance,credit_limit,credit_used) VALUES(?,?,?,?)", [$userKey, 1000, 100, 0]);
        $row = gm_v9_one("SELECT * FROM gm_v9_wallets WHERE user_key=?", [$userKey]);
    }
    return $row ?: ['user_key'=>$userKey,'balance'=>1000,'credit_limit'=>100,'credit_used'=>0];
}

function gm_v9_wallet_log($userKey, $type, $amount, $before, $after, $relatedType='', $relatedId=0, $remark='') {
    gm_v9_exec(
        "INSERT INTO gm_v9_wallet_logs(user_key,type,amount,before_amount,after_amount,related_type,related_id,remark) VALUES(?,?,?,?,?,?,?,?)",
        [$userKey,$type,$amount,$before,$after,$relatedType,$relatedId,$remark]
    );
}
