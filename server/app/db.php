<?php
declare(strict_types=1);

/** اتصال قاعدة البيانات عبر PDO (استعلامات مجهزة دائمًا). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $cfg  = app_config('db');
    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if ($cfg['driver'] === 'mysql') {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $cfg['host'], $cfg['port'], $cfg['name'], $cfg['charset']);
        $pdo = new PDO($dsn, (string) $cfg['user'], (string) $cfg['pass'], $opts);
    } else {
        $path = $cfg['sqlite'];
        $dir  = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0770, true);
        }
        $pdo = new PDO('sqlite:' . $path, null, null, $opts);
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
    }
    return $pdo;
}

function db_driver(): string
{
    return app_config('db')['driver'] === 'mysql' ? 'mysql' : 'sqlite';
}

/** تنفيذ استعلام مع متغيرات مربوطة. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function scalar(string $sql, array $params = [])
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

function last_id(): int
{
    return (int) db()->lastInsertId();
}

/** إنشاء الجداول وبيانات البداية. */
function db_install(): void
{
    $mysql = db_driver() === 'mysql';
    $pk    = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $txt   = $mysql ? 'VARCHAR(191)' : 'TEXT';
    $long  = 'TEXT';
    $tail  = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    // MySQL لا يدعم CREATE INDEX IF NOT EXISTS، فالمفاتيح الفريدة تتعرف جوه الجدول
    $u = static fn(string $cols): string => $mysql ? ", UNIQUE KEY ($cols)" : '';
    $k = static fn(string $cols): string => $mysql ? ", KEY ($cols)" : '';

    $tables = [
        "CREATE TABLE IF NOT EXISTS categories(
            id $pk,
            name $txt NOT NULL,
            name_en $txt NULL,
            slug $txt NOT NULL,
            sort INTEGER NOT NULL DEFAULT 0
            {$u('slug')}
        )$tail",
        "CREATE TABLE IF NOT EXISTS products(
            id $pk,
            name $txt NOT NULL,
            name_en $txt NULL,
            slug $txt NOT NULL,
            category_id INTEGER NOT NULL,
            blurb $long NULL,
            blurb_en $long NULL,
            image $txt NULL,
            tone $txt NULL,
            unit $txt NOT NULL DEFAULT 'kg',
            featured INTEGER NOT NULL DEFAULT 0,
            active INTEGER NOT NULL DEFAULT 1,
            sort INTEGER NOT NULL DEFAULT 0
            {$u('slug')}
        )$tail",
        "CREATE TABLE IF NOT EXISTS stock(
            product_id INTEGER NOT NULL,
            branch INTEGER NOT NULL,
            price INTEGER NOT NULL DEFAULT 0,
            grams INTEGER NOT NULL DEFAULT 0,
            PRIMARY KEY(product_id, branch)
        )$tail",
        "CREATE TABLE IF NOT EXISTS orders(
            id $pk,
            ref $txt NOT NULL,
            token $txt NOT NULL,
            branch INTEGER NOT NULL,
            customer $txt NOT NULL,
            phone $txt NOT NULL,
            fulfilment $txt NOT NULL,
            address $long NULL,
            note $long NULL,
            subtotal INTEGER NOT NULL DEFAULT 0,
            delivery INTEGER NOT NULL DEFAULT 0,
            discount INTEGER NOT NULL DEFAULT 0,
            coupon $txt NULL,
            distance_km $txt NULL,
            total INTEGER NOT NULL DEFAULT 0,
            status $txt NOT NULL DEFAULT 'new',
            verified INTEGER NOT NULL DEFAULT 0,
            customer_id INTEGER NULL,
            lat $txt NULL,
            lng $txt NULL,
            eta_minutes INTEGER NULL,
            shipped_at INTEGER NULL,
            created_at INTEGER NOT NULL,
            updated_at INTEGER NOT NULL
            {$u('token')}{$u('ref')}{$k('status')}
        )$tail",
        "CREATE TABLE IF NOT EXISTS order_items(
            id $pk,
            order_id INTEGER NOT NULL,
            product_id INTEGER NULL,
            name $txt NOT NULL,
            grams INTEGER NOT NULL,
            unit $txt NOT NULL DEFAULT 'kg',
            unit_price INTEGER NOT NULL,
            amount INTEGER NOT NULL
            {$k('order_id')}
        )$tail",
        "CREATE TABLE IF NOT EXISTS order_events(
            id $pk,
            order_id INTEGER NOT NULL,
            status $txt NOT NULL,
            note $long NULL,
            created_at INTEGER NOT NULL
            {$k('order_id')}
        )$tail",
        "CREATE TABLE IF NOT EXISTS users(
            id $pk,
            username $txt NOT NULL,
            name $txt NOT NULL,
            password_hash $long NOT NULL,
            role $txt NOT NULL DEFAULT 'manager',
        branch INTEGER NOT NULL DEFAULT 0,
            active INTEGER NOT NULL DEFAULT 1,
            created_at INTEGER NOT NULL,
            last_login INTEGER NULL
            {$u('username')}
        )$tail",
        "CREATE TABLE IF NOT EXISTS settings(
            name $txt PRIMARY KEY,
            value $long NULL,
            secret INTEGER NOT NULL DEFAULT 0
        )$tail",
        "CREATE TABLE IF NOT EXISTS otp_codes(
            id $pk,
            phone $txt NOT NULL,
            code_hash $long NOT NULL,
            channel $txt NOT NULL,
            attempts INTEGER NOT NULL DEFAULT 0,
            used INTEGER NOT NULL DEFAULT 0,
            expires_at INTEGER NOT NULL,
            created_at INTEGER NOT NULL
            {$k('phone')}
        )$tail",
        "CREATE TABLE IF NOT EXISTS messages(
            id $pk,
            channel $txt NOT NULL,
            target $txt NOT NULL,
            body $long NOT NULL,
            status $txt NOT NULL,
            error $long NULL,
            created_at INTEGER NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS audit(
            id $pk,
            actor $txt NULL,
            action $txt NOT NULL,
            detail $long NULL,
            ip $txt NULL,
            created_at INTEGER NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS customers(
            id $pk,
            phone $txt NOT NULL,
            email $txt NULL,
            password_hash $long NULL,
            name $txt NULL,
            address $long NULL,
            terms_at INTEGER NULL,
            lat $txt NULL,
            lng $txt NULL,
            orders_count INTEGER NOT NULL DEFAULT 0,
            stamps INTEGER NOT NULL DEFAULT 0,
            rewards INTEGER NOT NULL DEFAULT 0,
            created_at INTEGER NOT NULL,
            last_login INTEGER NULL
            {$u('phone')}
        )$tail",
        "CREATE TABLE IF NOT EXISTS banners(
            id $pk,
            title $txt NOT NULL,
            subtitle $txt NULL,
            image $txt NULL,
            target_type $txt NOT NULL DEFAULT 'product',
            target_slug $txt NULL,
            active INTEGER NOT NULL DEFAULT 1,
            sort INTEGER NOT NULL DEFAULT 0
        )$tail",
        "CREATE TABLE IF NOT EXISTS stock_alerts(
            id $pk,
            product_id INTEGER NOT NULL,
            branch INTEGER NOT NULL,
            phone $txt NOT NULL,
            created_at INTEGER NOT NULL,
            notified_at INTEGER NULL
            {$k('product_id, branch')}
        )$tail",
        "CREATE TABLE IF NOT EXISTS coupons(
            id $pk,
            code $txt NOT NULL,
            kind $txt NOT NULL DEFAULT 'percent',
            value INTEGER NOT NULL DEFAULT 0,
            min_order INTEGER NOT NULL DEFAULT 0,
            max_uses INTEGER NOT NULL DEFAULT 0,
            used_count INTEGER NOT NULL DEFAULT 0,
            starts_at INTEGER NULL,
            ends_at INTEGER NULL,
            branch INTEGER NOT NULL DEFAULT 0,
            active INTEGER NOT NULL DEFAULT 1,
            created_at INTEGER NOT NULL
            {$u('code')}
        )$tail",
        "CREATE TABLE IF NOT EXISTS rate_hits(
            id $pk,
            bucket $txt NOT NULL,
            created_at INTEGER NOT NULL
            {$k('bucket, created_at')}
        )$tail",
    ];
    foreach ($tables as $sql) {
        db()->exec($sql);
    }

    $indexes = $mysql ? [] : [
        'CREATE UNIQUE INDEX IF NOT EXISTS idx_products_slug ON products(slug)',
        'CREATE UNIQUE INDEX IF NOT EXISTS idx_categories_slug ON categories(slug)',
        'CREATE UNIQUE INDEX IF NOT EXISTS idx_orders_token ON orders(token)',
        'CREATE UNIQUE INDEX IF NOT EXISTS idx_orders_ref ON orders(ref)',
        'CREATE UNIQUE INDEX IF NOT EXISTS idx_users_username ON users(username)',
        'CREATE INDEX IF NOT EXISTS idx_items_order ON order_items(order_id)',
        'CREATE INDEX IF NOT EXISTS idx_events_order ON order_events(order_id)',
        'CREATE INDEX IF NOT EXISTS idx_otp_phone ON otp_codes(phone)',
        'CREATE INDEX IF NOT EXISTS idx_rate_bucket ON rate_hits(bucket, created_at)',
        'CREATE INDEX IF NOT EXISTS idx_orders_status ON orders(status)',
    ];
    foreach ($indexes as $sql) {
        try {
            db()->exec($sql);
        } catch (PDOException $e) {
            // فهرس موجود بالفعل في MySQL القديم
        }
    }

    db_migrate();

    if ((int) scalar('SELECT COUNT(*) FROM categories') === 0) {
        db_seed();
        // تحديثات الترحيل اشتغلت على جداول فاضية — البن بيتطحن على الطلب
        q("UPDATE products SET grind = 1 WHERE category_id IN (SELECT id FROM categories WHERE slug = 'coffee' OR name LIKE '%بن%')");
    }
}

/** أعمدة اتضافت بعد الإصدار الأول — بتتزاد لوحدها على قواعد قديمة. */
function db_remember_table(): void
{
    $mysql = db_driver() === 'mysql';
    $pk    = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $txt   = $mysql ? 'VARCHAR(191)' : 'TEXT';
    q("CREATE TABLE IF NOT EXISTS remember_tokens (
        id $pk,
        customer_id INT NOT NULL,
        selector $txt NOT NULL UNIQUE,
        validator_hash $txt NOT NULL,
        expires_at INT NOT NULL,
        created_at INT NOT NULL,
        used_at INT NOT NULL
    )");
    try {
        q('CREATE INDEX idx_remember_customer ON remember_tokens(customer_id)');
    } catch (PDOException $e) {
        // الفهرس موجود
    }
}

/** جداول تطبيق الموبايل: توكنات الدخول، والخطوات المعلقة (تأكيد الطلب، استرجاع الحساب…). */
function db_api_tables(): void
{
    $mysql = db_driver() === 'mysql';
    $pk    = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $txt   = $mysql ? 'VARCHAR(191)' : 'TEXT';
    $long  = $mysql ? 'TEXT' : 'TEXT';
    q("CREATE TABLE IF NOT EXISTS api_tokens (
        id $pk,
        customer_id INT NOT NULL,
        selector $txt NOT NULL UNIQUE,
        validator_hash $txt NOT NULL,
        device $txt NULL,
        expires_at INT NOT NULL,
        created_at INT NOT NULL,
        used_at INT NOT NULL
    )");
    q("CREATE TABLE IF NOT EXISTS api_flows (
        id $pk,
        public_id $txt NOT NULL UNIQUE,
        kind $txt NOT NULL,
        stage $txt NOT NULL,
        customer_id INT NULL,
        data $long NOT NULL,
        expires_at INT NOT NULL,
        created_at INT NOT NULL
    )");
    foreach (['CREATE INDEX idx_api_tokens_customer ON api_tokens(customer_id)', 'CREATE INDEX idx_api_flows_exp ON api_flows(expires_at)'] as $sql) {
        try {
            q($sql);
        } catch (PDOException $e) {
            // الفهرس موجود
        }
    }
}

/** جداول إشعارات الموبايل. */
function db_push_tables(): void
{
    $mysql = db_driver() === 'mysql';
    $pk    = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $txt   = $mysql ? 'VARCHAR(191)' : 'TEXT';
    q("CREATE TABLE IF NOT EXISTS push_devices (
        id $pk,
        token TEXT NOT NULL,
        token_hash $txt NOT NULL UNIQUE,
        customer_id INT NULL,
        branch INT NOT NULL DEFAULT 1,
        created_at INT NOT NULL,
        seen_at INT NOT NULL
    )");
    q("CREATE TABLE IF NOT EXISTS push_orders (
        order_id INT NOT NULL,
        device_id INT NOT NULL,
        created_at INT NOT NULL,
        PRIMARY KEY (order_id, device_id)
    )");
    q("CREATE TABLE IF NOT EXISTS push_stock (
        id $pk,
        product_id INT NOT NULL,
        branch INT NOT NULL,
        device_id INT NOT NULL,
        created_at INT NOT NULL,
        notified_at INT NULL
    )");
    q("CREATE TABLE IF NOT EXISTS push_log (
        id $pk,
        title $txt NOT NULL,
        body TEXT NOT NULL,
        audience $txt NOT NULL,
        open_to $txt NULL,
        ok INT NOT NULL DEFAULT 0,
        actor $txt NOT NULL,
        created_at INT NOT NULL
    )");
    foreach ([
        'CREATE INDEX idx_push_devices_customer ON push_devices(customer_id)',
        'CREATE INDEX idx_push_orders_device ON push_orders(device_id)',
        'CREATE INDEX idx_push_stock_product ON push_stock(product_id, branch)',
        'CREATE INDEX idx_push_stock_device ON push_stock(device_id)',
    ] as $sql) {
        try {
            q($sql);
        } catch (PDOException $e) {
            // الفهرس موجود
        }
    }
}

function db_migrate(): void
{
    db_remember_table();
    admin_keep_table();
    db_sales_table();
    db_api_tables();
    db_push_tables();
    db_growth_tables();
    if (!db_has_column('products', 'grind')) {
        q('ALTER TABLE products ADD COLUMN grind INTEGER NOT NULL DEFAULT 0');
        // البن بيتطحن على الطلب، فبنفعلها لكل منتجات قسم البن
        q("UPDATE products SET grind = 1 WHERE category_id IN (SELECT id FROM categories WHERE slug = 'coffee' OR name LIKE '%بن%')");
    }
    if (!db_has_column('products', 'spiced_of')) {
        // المحوج بيشاور على السادة بتاعه، فيظهروا بطاقة واحدة باختيارين
        q('ALTER TABLE products ADD COLUMN spiced_of INTEGER');
    }
    if (setting('coffee_line', '') === '') {
        coffee_line_setup();
        setting_set('coffee_line', '1');
    }
    if (!db_has_column('orders', 'stamped')) {
        q('ALTER TABLE orders ADD COLUMN stamped INTEGER NOT NULL DEFAULT 0');
    }
    if (!db_has_column('order_items', 'grind')) {
        q('ALTER TABLE order_items ADD COLUMN grind TEXT');
    }
    // ترقية لقاعدة بيانات قديمة: الإعدادات الأولية مبتتكتبش غير على قاعدة فاضية،
    // فبنحط اختيارات الطحن ونفعلها على البن مرة واحدة بس. لو مسحتها من اللوحة بعد كده بتفضل مسوحة.
    if (setting('grind_ready', '') === '') {
        if (trim((string) setting('grind_options', '')) === '') {
            setting_set('grind_options', 'beans:حبوب زي ما هي|turkish:تركي — ناعم جدًا|espresso:إسبريسو|v60:فلتر / V60|french:فرنش برس — خشن');
        }
        if ((int) scalar('SELECT COUNT(*) FROM products WHERE grind = 1') === 0) {
            q("UPDATE products SET grind = 1 WHERE category_id IN (SELECT id FROM categories WHERE slug = 'coffee' OR name LIKE '%بن%')");
        }
        setting_set('grind_ready', '1');
    }
    if (!db_has_column('customers', 'rewards_given')) {
        q('ALTER TABLE customers ADD COLUMN rewards_given INTEGER NOT NULL DEFAULT 0');
    }
    if (!db_has_column('customers', 'reward_at')) {
        q('ALTER TABLE customers ADD COLUMN reward_at INTEGER');
    }
    if (function_exists('media_migrate')) {
        media_migrate();
    }
    $cols = [
        ['users', 'branch', 'INTEGER NOT NULL DEFAULT 0'],
        ['products', 'name_en', db_driver() === 'mysql' ? 'VARCHAR(191) NULL' : 'TEXT'],
        ['products', 'blurb_en', 'TEXT'],
        ['categories', 'name_en', db_driver() === 'mysql' ? 'VARCHAR(191) NULL' : 'TEXT'],
    ];
    foreach ($cols as [$table, $column, $type]) {
        if (!db_has_column($table, $column)) {
            try {
                q("ALTER TABLE $table ADD COLUMN $column $type");
            } catch (PDOException $e) {
                // موجود بالفعل أو مش مسموح — بنكمل
            }
        }
    }
}

function db_has_column(string $table, string $column): bool
{
    try {
        if (db_driver() === 'mysql') {
            return (int) scalar(
                'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
                [$table, $column]
            ) > 0;
        }
        foreach (all("PRAGMA table_info($table)") as $row) {
            if (($row['name'] ?? '') === $column) {
                return true;
            }
        }
    } catch (PDOException $e) {
        return true;    // مش عارفين نتأكد، ما نحاولش نعدل
    }
    return false;
}

/** بيانات البداية: الأقسام والمنتجات بأسعار الفرعين. */
function db_seed(): void
{
    $catalogue = require dirname(__FILE__) . '/seed.php';
    $now = time();
    foreach ($catalogue as $sort => $cat) {
        q('INSERT INTO categories(name, name_en, slug, sort) VALUES(?,?,?,?)', [$cat['name'], $cat['name_en'] ?? null, $cat['slug'], $sort]);
        $cid = last_id();
        foreach ($cat['products'] as $i => $p) {
            q(
                'INSERT INTO products(name, name_en, slug, category_id, blurb, image, tone, unit, featured, active, sort) VALUES(?,?,?,?,?,?,?,?,?,1,?)',
                [$p['name'], $p['name_en'] ?? null, $p['slug'], $cid, $p['blurb'] ?? null, $p['image'] ?? null, $p['tone'] ?? null, $p['unit'] ?? 'kg', !empty($p['featured']) ? 1 : 0, $i]
            );
            $pid = last_id();
            $qty = ($p['unit'] ?? 'kg') === 'piece' ? 25 : 20000;
            foreach ([1, 2] as $branch) {
                q('INSERT INTO stock(product_id, branch, price, grams) VALUES(?,?,?,?)', [$pid, $branch, $p['price'], $qty]);
            }
        }
    }

    setting_set('delivery_fee_1', '3000');
    setting_set('delivery_fee_2', '3000');
    setting_set('free_delivery_over', '50000');
    setting_set('otp_channel', 'log');
    setting_set('min_order', '10000');
    setting_set('whatsapp_order_number', '');
    setting_set('prep_minutes', '20');
    setting_set('delivery_bands', '3:2500|6:3500|10:4500|99:6000');
    setting_set('delivery_default', '3500');
    setting_set('site_url', 'https://badralden.com');
    setting_set('grind_options', 'beans:حبوب زي ما هي|turkish:تركي — ناعم جدًا|espresso:إسبريسو|v60:فلتر / V60|french:فرنش برس — خشن');
    setting_set('open_from', '09:00');
    setting_set('open_to', '04:00');
    setting_set('closed_blocks_orders', '1');
    setting_set('stamps_per_reward', '5');
    setting_set('loyalty_on', '1');
    setting_set('avg_speed_kmh', '22');
    // أول ما ترفع الموقع، الزوار بيشوفوا صفحة العداد لحد ما تقفلها من اللوحة
    setting_set('soon', '1');
    setting_set('soon_at', date('Y-m-d\\TH:i', time() + 7 * 86400));
    setting_set('soon_from', (string) time());
    setting_set('soon_auto', '0');
    foreach (branches() as $id => $b) {
        setting_set('branch_address_' . $id, (string) $b['area']);
        setting_set('branch_map_' . $id, (string) $b['map']);
        setting_set('branch_lat_' . $id, (string) $b['lat']);
        setting_set('branch_lng_' . $id, (string) $b['lng']);
    }

    audit('system', 'install', 'تم إنشاء قاعدة البيانات وبيانات البداية');
    unset($now);
}
