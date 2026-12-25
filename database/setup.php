<?php
// database/setup.php - Schema creation & realistic 30-day Bakery Karkhana + 4 Branches seed data

function bakery_run_setup($conn, string $driver = 'mysql'): void {
    $tables = [
        "CREATE TABLE IF NOT EXISTS branches (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name_ur VARCHAR(120) NOT NULL,
            name_en VARCHAR(120) NOT NULL,
            code VARCHAR(30) NOT NULL UNIQUE,
            phone VARCHAR(30) DEFAULT '',
            address VARCHAR(255) DEFAULT '',
            is_karkhana TINYINT(1) DEFAULT 0,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            branch_id INT NOT NULL,
            name_ur VARCHAR(100) NOT NULL,
            name_en VARCHAR(100) NOT NULL,
            username VARCHAR(60) NOT NULL UNIQUE,
            pin VARCHAR(20) NOT NULL DEFAULT '1234',
            role VARCHAR(20) NOT NULL DEFAULT 'branch',
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

        "CREATE TABLE IF NOT EXISTS categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name_ur VARCHAR(80) NOT NULL,
            name_en VARCHAR(80) NOT NULL,
            icon VARCHAR(20) DEFAULT '🥐',
            sort_order INT DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

        "CREATE TABLE IF NOT EXISTS items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category_id INT NOT NULL,
            name_ur VARCHAR(120) NOT NULL,
            name_en VARCHAR(120) NOT NULL,
            unit_ur VARCHAR(30) NOT NULL DEFAULT 'عدد',
            unit_en VARCHAR(30) NOT NULL DEFAULT 'Pcs',
            rate DECIMAL(10,2) NOT NULL DEFAULT 0,
            is_daily_essential TINYINT(1) DEFAULT 0,
            is_active TINYINT(1) DEFAULT 1,
            sort_order INT DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

        "CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_no VARCHAR(40) NOT NULL UNIQUE,
            branch_id INT NOT NULL,
            user_id INT NOT NULL,
            order_date DATE NOT NULL,
            shift VARCHAR(20) DEFAULT 'evening',
            status VARCHAR(20) DEFAULT 'pending',
            total_items INT DEFAULT 0,
            total_qty DECIMAL(10,2) DEFAULT 0,
            total_amount DECIMAL(12,2) DEFAULT 0,
            dispatched_amount DECIMAL(12,2) DEFAULT 0,
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            dispatched_at DATETIME NULL,
            delivered_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

        "CREATE TABLE IF NOT EXISTS order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            item_id INT NOT NULL,
            requested_qty DECIMAL(10,2) NOT NULL DEFAULT 0,
            dispatched_qty DECIMAL(10,2) NOT NULL DEFAULT 0,
            unit_rate DECIMAL(10,2) NOT NULL DEFAULT 0,
            line_total DECIMAL(12,2) NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

        "CREATE TABLE IF NOT EXISTS branch_payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            voucher_no VARCHAR(40) DEFAULT '',
            branch_id INT NOT NULL,
            txn_date DATE NOT NULL,
            txn_type VARCHAR(20) NOT NULL DEFAULT 'payment',
            payment_method VARCHAR(30) DEFAULT 'cash',
            amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            received_by VARCHAR(80) DEFAULT '',
            note VARCHAR(255) DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

        "CREATE TABLE IF NOT EXISTS expenses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            voucher_no VARCHAR(40) DEFAULT '',
            expense_date DATE NOT NULL,
            category VARCHAR(50) NOT NULL DEFAULT 'raw_material',
            amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            paid_to VARCHAR(100) DEFAULT '',
            payment_method VARCHAR(30) DEFAULT 'cash',
            note VARCHAR(255) DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

        "CREATE TABLE IF NOT EXISTS settings (
            setting_key VARCHAR(60) PRIMARY KEY,
            setting_value TEXT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
    ];

    foreach ($tables as $sql) {
        if (!$conn->query($sql)) {
            throw new RuntimeException('Schema error: ' . $conn->error);
        }
    }

    // Auto-migrate existing branch_payments table if upgraded from older version
    $bpCols = [];
    if ($driver === 'sqlite') {
        $colRes = $conn->query("PRAGMA table_info(branch_payments)");
        if ($colRes) {
            while ($cr = $colRes->fetch_assoc()) $bpCols[] = $cr['name'];
        }
    } else {
        $colRes = $conn->query("SHOW COLUMNS FROM branch_payments");
        if ($colRes) {
            while ($cr = $colRes->fetch_assoc()) $bpCols[] = $cr['Field'];
        }
    }
    if (!in_array('voucher_no', $bpCols, true)) {
        $conn->query("ALTER TABLE branch_payments ADD COLUMN voucher_no VARCHAR(40) DEFAULT ''");
    }
    if (!in_array('payment_method', $bpCols, true)) {
        $conn->query("ALTER TABLE branch_payments ADD COLUMN payment_method VARCHAR(30) DEFAULT 'cash'");
    }
    if (!in_array('received_by', $bpCols, true)) {
        $conn->query("ALTER TABLE branch_payments ADD COLUMN received_by VARCHAR(80) DEFAULT ''");
    }

    // Backfill voucher_no on any existing payments missing one
    $emptyVch = $conn->query("SELECT id, txn_date FROM branch_payments WHERE voucher_no IS NULL OR voucher_no = ''");
    if ($emptyVch) {
        while ($ev = $emptyVch->fetch_assoc()) {
            $vNo = 'VCH-' . date('ym', strtotime($ev['txn_date'])) . '-' . str_pad((string)$ev['id'], 3, '0', STR_PAD_LEFT);
            $conn->query("UPDATE branch_payments SET voucher_no = '$vNo', payment_method = COALESCE(NULLIF(payment_method,''), 'cash') WHERE id = " . (int)$ev['id']);
        }
    }

    // Seed expenses if empty
    $expCntRes = $conn->query("SELECT COUNT(*) AS c FROM expenses");
    $expCntRow = $expCntRes ? $expCntRes->fetch_assoc() : ['c' => 0];
    if ((int)$expCntRow['c'] === 0) {
        $sampleExp = [
            ['EXP-' . date('ym') . '-001', date('Y-m-d', strtotime('-18 days')), 'raw_material', 48500, 'الحمد فلور ملز', 'cash', 'آٹا، میدہ اور سوجی 20 بوریاں'],
            ['EXP-' . date('ym') . '-002', date('Y-m-d', strtotime('-14 days')), 'raw_material', 34000, 'مدینہ شوگر اینڈ گھی ٹریڈرز', 'bank', 'چینی، گھی اور بیکنگ آئل'],
            ['EXP-' . date('ym') . '-003', date('Y-m-d', strtotime('-10 days')), 'utilities', 22500, 'واپڈا / سوئی گیس', 'bank', 'کارخانہ بجلی و گیس بل'],
            ['EXP-' . date('ym') . '-004', date('Y-m-d', strtotime('-6 days')), 'fuel', 8400, 'پی ایس او پمپ', 'cash', 'ڈلیوری وین ڈیزل / پٹرول'],
            ['EXP-' . date('ym') . '-005', date('Y-m-d', strtotime('-2 days')), 'salaries', 55000, 'کارخانہ اسٹاف (ہفتہ وار)', 'cash', 'بیکرز اور ہیلپرز کی مزدوری'],
            ['EXP-' . date('ym') . '-006', date('Y-m-d', strtotime('-1 days')), 'packaging', 9200, 'پیکنگ ہاؤس', 'cash', 'کیک باکس اور مٹھائی ڈبے'],
        ];
        foreach ($sampleExp as $se) {
            $vno = $conn->real_escape_string($se[0]);
            $edt = $conn->real_escape_string($se[1]);
            $cat = $conn->real_escape_string($se[2]);
            $amt = (float)$se[3];
            $pto = $conn->real_escape_string($se[4]);
            $pm  = $conn->real_escape_string($se[5]);
            $nt  = $conn->real_escape_string($se[6]);
            $conn->query("INSERT INTO expenses (voucher_no, expense_date, category, amount, paid_to, payment_method, note)
                          VALUES ('$vno', '$edt', '$cat', $amt, '$pto', '$pm', '$nt')");
        }
    }

    // Seed only if branches table is empty
    $cntRes = $conn->query("SELECT COUNT(*) AS c FROM branches");
    $cntRow = $cntRes ? $cntRes->fetch_assoc() : ['c' => 0];
    if ((int)$cntRow['c'] > 0) {
        return;
    }

    $conn->begin_transaction();
    try {
        // 1. Branches (1 Karkhana + 4 Bakery Branches)
        $branches = [
            ['کارخانہ (مرکزی فیکٹری)', 'Central Karkhana', 'KARKHANA', '0300-1110000', 'انڈسٹریل ایریا', 1],
            ['مین صدر برانچ', 'Main Saddar Branch', 'BR-01', '0300-2221111', 'صدر بازار مین روڈ', 0],
            ['ماڈل ٹاؤن برانچ', 'Model Town Branch', 'BR-02', '0300-3332222', 'لنک روڈ ماڈل ٹاؤن', 0],
            ['گلبرگ برانچ', 'Gulberg Branch', 'BR-03', '0300-4443333', 'مین بلیوارڈ گلبرگ', 0],
            ['جوہر ٹاؤن برانچ', 'Johar Town Branch', 'BR-04', '0300-5554444', 'اللہ ہو چوک جوہر ٹاؤن', 0],
        ];
        foreach ($branches as $b) {
            $u = $conn->real_escape_string($b[0]);
            $e = $conn->real_escape_string($b[1]);
            $c = $conn->real_escape_string($b[2]);
            $p = $conn->real_escape_string($b[3]);
            $a = $conn->real_escape_string($b[4]);
            $k = (int)$b[5];
            $conn->query("INSERT INTO branches (name_ur, name_en, code, phone, address, is_karkhana) VALUES ('$u', '$e', '$c', '$p', '$a', $k)");
        }

        // 2. Users (1 Karkhana Admin + 4 Branch Workers)
        $users = [
            [1, 'حاجی صاحب (کارخانہ)', 'Karkhana Manager', 'karkhana', '1234', 'karkhana'],
            [2, 'عمران (صدر برانچ)', 'Imran (Saddar)', 'saddar', '1234', 'branch'],
            [3, 'بلال (ماڈل ٹاؤن)', 'Bilal (Model Town)', 'modeltown', '1234', 'branch'],
            [4, 'کامران (گلبرگ)', 'Kamran (Gulberg)', 'gulberg', '1234', 'branch'],
            [5, 'سلمان (جوہر ٹاؤن)', 'Salman (Johar Town)', 'johartown', '1234', 'branch'],
        ];
        foreach ($users as $usr) {
            $bid = (int)$usr[0];
            $nu = $conn->real_escape_string($usr[1]);
            $ne = $conn->real_escape_string($usr[2]);
            $un = $conn->real_escape_string($usr[3]);
            $pin = $conn->real_escape_string($usr[4]);
            $role = $conn->real_escape_string($usr[5]);
            $conn->query("INSERT INTO users (branch_id, name_ur, name_en, username, pin, role) VALUES ($bid, '$nu', '$ne', '$un', '$pin', '$role')");
        }

        // 3. Categories
        $cats = [
            ['کیک اور پیسٹری', 'Cakes & Pastry', '🎂', 1],
            ['بسکٹ اور رس', 'Biscuits & Rusk', '🍪', 2],
            ['بریڈ اور بن', 'Bread & Buns', '🍞', 3],
            ['مٹھائی', 'Sweets / Mithai', '🍮', 4],
            ['نمکو اور سموسے', 'Savories & Patties', '🥐', 5],
        ];
        foreach ($cats as $ct) {
            $cu = $conn->real_escape_string($ct[0]);
            $ce = $conn->real_escape_string($ct[1]);
            $ic = $conn->real_escape_string($ct[2]);
            $so = (int)$ct[3];
            $conn->query("INSERT INTO categories (name_ur, name_en, icon, sort_order) VALUES ('$cu', '$ce', '$ic', $so)");
        }

        // 4. Items (16 realistic bakery items)
        $items = [
            [1, 'چاکلیٹ فج کیک (2 پاؤنڈ)', 'Chocolate Fudge Cake (2lb)', 'عدد', 'Pcs', 1450, 1, 1],
            [1, 'پائن ایپل کیک (2 پاؤنڈ)', 'Pineapple Cake (2lb)', 'عدد', 'Pcs', 1350, 1, 2],
            [1, 'کریم رول / پیسٹری', 'Cream Roll / Pastry', 'درجن', 'Dozen', 720, 1, 3],
            [1, 'براؤنی پیس', 'Chocolate Brownie', 'درجن', 'Dozen', 960, 0, 4],

            [2, 'گولڈن رس (پاپے)', 'Golden Cake Rusk', 'کلو', 'Kg', 640, 1, 5],
            [2, 'بادام بسکٹ', 'Almond Biscuits', 'کلو', 'Kg', 880, 1, 6],
            [2, 'زیرہ بسکٹ', 'Zeera Biscuits', 'کلو', 'Kg', 780, 0, 7],
            [2, 'نان خطائی', 'Nan Khatai', 'کلو', 'Kg', 820, 0, 8],

            [3, 'ملکی بریڈ (بڑی)', 'Milky Bread (Large)', 'عدد', 'Pcs', 160, 1, 9],
            [3, 'برگر بن (پیک)', 'Burger Buns (Pack of 6)', 'پیک', 'Pack', 180, 1, 10],
            [3, 'کریم بن', 'Cream Bun', 'درجن', 'Dozen', 540, 0, 11],

            [4, 'گلاب جامن', 'Gulab Jamun', 'کلو', 'Kg', 950, 1, 12],
            [4, 'برفی کھویا', 'Khoya Barfi', 'کلو', 'Kg', 1250, 0, 13],
            [4, 'مکس مٹھائی ڈبہ (1 کلو)', 'Mix Mithai Box (1kg)', 'ڈبہ', 'Box', 1100, 1, 14],

            [5, 'چکن پیٹیز', 'Chicken Patties', 'درجن', 'Dozen', 840, 1, 15],
            [5, 'آلو سموسہ', 'Aloo Samosa', 'درجن', 'Dozen', 480, 0, 16],
        ];
        foreach ($items as $idx => $it) {
            $cid = (int)$it[0];
            $nu = $conn->real_escape_string($it[1]);
            $ne = $conn->real_escape_string($it[2]);
            $uu = $conn->real_escape_string($it[3]);
            $ue = $conn->real_escape_string($it[4]);
            $rt = (float)$it[5];
            $es = (int)$it[6];
            $so = (int)$it[7];
            $conn->query("INSERT INTO items (category_id, name_ur, name_en, unit_ur, unit_en, rate, is_daily_essential, sort_order) VALUES ($cid, '$nu', '$ne', '$uu', '$ue', $rt, $es, $so)");
        }

        // 5. Settings
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES ('bakery_name_ur', 'مدینہ بیکرز اینڈ کارخانہ')");
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES ('bakery_name_en', 'Madina Bakers & Karkhana')");
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES ('currency', 'Rs.')");

        // 6. Seed 30 days of historical dispatches + today's live evening orders
        $today = date('Y-m-d');
        $rates = [1=>1450, 2=>1350, 3=>720, 4=>960, 5=>640, 6=>880, 7=>780, 8=>820, 9=>160, 10=>180, 11=>540, 12=>950, 13=>1250, 14=>1100, 15=>840, 16=>480];

        // Past 25 days (spread across branches 2..5)
        $orderCounter = 1;
        for ($daysAgo = 28; $daysAgo >= 1; $daysAgo -= 2) {
            $d = date('Y-m-d', strtotime("-{$daysAgo} days"));
            foreach ([2, 3, 4, 5] as $bId) {
                // Not every branch every single day in sample, alternate cleanly
                if (($daysAgo + $bId) % 3 === 0) {
                    continue;
                }
                $uId = $bId; // user id matches branch id in seed
                $oNo = 'ORD-' . date('ymd', strtotime($d)) . '-' . str_pad((string)$orderCounter++, 3, '0', STR_PAD_LEFT);

                // Pick 4-6 items per order
                $sampleItems = [
                    [1, ($bId % 2) + 2],
                    [5, ($bId + 2)],
                    [9, ($bId * 5) + 10],
                    [12, 3 + ($bId % 3)],
                    [15, 2 + ($bId % 2)],
                ];
                if ($daysAgo <= 3) {
                    $sampleItems[] = [2, 2];
                    $sampleItems[] = [6, 4];
                }

                $totalItems = count($sampleItems);
                $totalQty = 0;
                $totalAmt = 0;
                foreach ($sampleItems as $si) {
                    $totalQty += $si[1];
                    $totalAmt += $si[1] * $rates[$si[0]];
                }

                $status = ($daysAgo > 2) ? 'delivered' : 'dispatched';
                $dispAt = $d . ' 21:30:00';
                $delivAt = ($status === 'delivered') ? ("'" . date('Y-m-d', strtotime($d . ' +1 day')) . " 07:15:00'") : 'NULL';

                $conn->query("INSERT INTO orders (order_no, branch_id, user_id, order_date, shift, status, total_items, total_qty, total_amount, dispatched_amount, notes, created_at, dispatched_at, delivered_at)
                    VALUES ('$oNo', $bId, $uId, '$d', 'evening', '$status', $totalItems, $totalQty, $totalAmt, $totalAmt, 'شام کا روٹین آرڈر', '$d 19:15:00', '$dispAt', $delivAt)");
                $oid = $conn->insert_id;

                foreach ($sampleItems as $si) {
                    $iid = $si[0];
                    $q = $si[1];
                    $r = $rates[$iid];
                    $lt = $q * $r;
                    $conn->query("INSERT INTO order_items (order_id, item_id, requested_qty, dispatched_qty, unit_rate, line_total)
                        VALUES ($oid, $iid, $q, $q, $r, $lt)");
                }
            }
        }

        // Today's live evening orders (2 pending, 1 preparing) so Karkhana sees live demand immediately!
        $todayOrders = [
            [2, 2, 'pending', 'آج کیک اور پیٹیز جلدی بھجوا دیں', [[1, 4], [2, 3], [5, 8], [9, 25], [15, 5]]],
            [3, 3, 'pending', 'شام کا آرڈر - گلاب جامن تازہ ہوں', [[1, 3], [3, 6], [6, 5], [9, 20], [12, 6]]],
            [4, 4, 'preparing', 'مین بلیوارڈ برانچ', [[2, 2], [5, 10], [10, 12], [14, 4], [15, 4]]],
        ];
        foreach ($todayOrders as $to) {
            $bId = $to[0];
            $uId = $to[1];
            $st = $to[2];
            $note = $conn->real_escape_string($to[3]);
            $lines = $to[4];
            $oNo = 'ORD-' . date('ymd') . '-' . str_pad((string)$orderCounter++, 3, '0', STR_PAD_LEFT);
            $tItems = count($lines);
            $tQty = 0;
            $tAmt = 0;
            foreach ($lines as $ln) {
                $tQty += $ln[1];
                $tAmt += $ln[1] * $rates[$ln[0]];
            }
            $conn->query("INSERT INTO orders (order_no, branch_id, user_id, order_date, shift, status, total_items, total_qty, total_amount, dispatched_amount, notes)
                VALUES ('$oNo', $bId, $uId, '$today', 'evening', '$st', $tItems, $tQty, $tAmt, 0, '$note')");
            $oid = $conn->insert_id;
            foreach ($lines as $ln) {
                $iid = $ln[0];
                $q = $ln[1];
                $r = $rates[$iid];
                $lt = $q * $r;
                $conn->query("INSERT INTO order_items (order_id, item_id, requested_qty, dispatched_qty, unit_rate, line_total)
                    VALUES ($oid, $iid, $q, 0, $r, $lt)");
            }
        }

        // Seed some branch payments so monthly hisab-kitab shows realistic balances
        $payDates = [date('Y-m-d', strtotime('-20 days')), date('Y-m-d', strtotime('-10 days')), date('Y-m-d', strtotime('-3 days'))];
        $vSeq = 1;
        foreach ([2, 3, 4, 5] as $bId) {
            $v1 = 'VCH-' . date('ym', strtotime($payDates[0])) . '-' . str_pad((string)$vSeq++, 3, '0', STR_PAD_LEFT);
            $v2 = 'VCH-' . date('ym', strtotime($payDates[1])) . '-' . str_pad((string)$vSeq++, 3, '0', STR_PAD_LEFT);
            $v3 = 'RET-' . date('ym', strtotime($payDates[2])) . '-' . str_pad((string)$vSeq++, 3, '0', STR_PAD_LEFT);
            $conn->query("INSERT INTO branch_payments (voucher_no, branch_id, txn_date, txn_type, payment_method, amount, received_by, note) VALUES ('$v1', $bId, '{$payDates[0]}', 'payment', 'cash', " . (25000 + $bId * 3000) . ", 'حاجی صاحب (کارخانہ)', 'ہفتہ وار کیش وصولی')");
            $conn->query("INSERT INTO branch_payments (voucher_no, branch_id, txn_date, txn_type, payment_method, amount, received_by, note) VALUES ('$v2', $bId, '{$payDates[1]}', 'payment', 'bank', " . (30000 + $bId * 2500) . ", 'حاجی صاحب (کارخانہ)', 'کیش جمع کروایا')");
            $conn->query("INSERT INTO branch_payments (voucher_no, branch_id, txn_date, txn_type, payment_method, amount, received_by, note) VALUES ('$v3', $bId, '{$payDates[2]}', 'return', 'cash', " . (1200 + $bId * 200) . ", 'حاجی صاحب (کارخانہ)', 'ایکسپائر / واپسی')");
        }

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}
