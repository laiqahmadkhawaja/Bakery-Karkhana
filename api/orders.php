<?php
// api/orders.php - Orders, 1-Click Repeat, Production Sheet & Dispatch

require_once __DIR__ . '/../includes/auth.php';

$user = require_login(true);
$conn = get_db();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($method === 'POST' && empty($action)) {
    $raw = json_decode(file_get_contents('php://input'), true);
    if (is_array($raw)) {
        $_POST = array_merge($_POST, $raw);
        $action = $_POST['action'] ?? '';
    }
}

if ($action === 'list') {
    $branchId = (int)($_GET['branch_id'] ?? 0);
    if ($user['role'] === 'branch') {
        $branchId = (int)$user['branch_id'];
    }
    $status = trim($_GET['status'] ?? '');
    $date = trim($_GET['date'] ?? '');

    $where = ["1=1"];
    if ($branchId > 0) {
        $where[] = "o.branch_id = $branchId";
    }
    if ($status !== '' && in_array($status, ['pending', 'preparing', 'dispatched', 'delivered', 'cancelled'], true)) {
        $sEsc = $conn->real_escape_string($status);
        $where[] = "o.status = '$sEsc'";
    }
    if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $dEsc = $conn->real_escape_string($date);
        $where[] = "o.order_date = '$dEsc'";
    }

    $sql = "SELECT o.*, b.name_ur AS branch_name_ur, b.name_en AS branch_name_en, b.code AS branch_code
            FROM orders o
            JOIN branches b ON b.id = o.branch_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY o.order_date DESC, o.id DESC
            LIMIT 60";
    $res = $conn->query($sql);
    $orders = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $oid = (int)$row['id'];
            $itemsRes = $conn->query("SELECT oi.*, i.name_ur, i.name_en, i.unit_ur, i.unit_en
                                      FROM order_items oi
                                      JOIN items i ON i.id = oi.item_id
                                      WHERE oi.order_id = $oid
                                      ORDER BY i.sort_order ASC, i.id ASC");
            $lines = [];
            if ($itemsRes) {
                while ($ir = $itemsRes->fetch_assoc()) {
                    $lines[] = $ir;
                }
            }
            $row['items'] = $lines;
            $orders[] = $row;
        }
    }
    json_response(['ok' => true, 'orders' => $orders]);
}

if ($action === 'last_order') {
    $branchId = (int)$user['branch_id'];
    if ($user['role'] === 'karkhana' && !empty($_GET['branch_id'])) {
        $branchId = (int)$_GET['branch_id'];
    }
    $res = $conn->query("SELECT id FROM orders WHERE branch_id = $branchId AND status != 'cancelled' ORDER BY id DESC LIMIT 1");
    $row = $res ? $res->fetch_assoc() : null;
    if (!$row) {
        json_response(['ok' => true, 'items' => []]);
    }
    $oid = (int)$row['id'];
    $itemsRes = $conn->query("SELECT item_id, requested_qty FROM order_items WHERE order_id = $oid");
    $items = [];
    if ($itemsRes) {
        while ($ir = $itemsRes->fetch_assoc()) {
            $items[] = [
                'item_id' => (int)$ir['item_id'],
                'qty' => (float)$ir['requested_qty'],
            ];
        }
    }
    json_response(['ok' => true, 'items' => $items]);
}

if ($action === 'production') {
    if ($user['role'] !== 'karkhana') {
        json_response(['ok' => false, 'error' => 'Unauthorized'], 403);
    }
    $sql = "SELECT i.id AS item_id, i.name_ur, i.name_en, i.unit_ur, i.unit_en,
                   c.name_ur AS cat_ur, c.name_en AS cat_en, c.icon,
                   SUM(oi.requested_qty) AS total_qty
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            JOIN items i ON i.id = oi.item_id
            JOIN categories c ON c.id = i.category_id
            WHERE o.status IN ('pending', 'preparing')
            GROUP BY i.id, i.name_ur, i.name_en, i.unit_ur, i.unit_en, c.name_ur, c.name_en, c.icon
            ORDER BY c.sort_order ASC, i.sort_order ASC";
    $res = $conn->query($sql);
    $summary = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $iid = (int)$row['item_id'];
            $bSql = "SELECT b.name_ur, b.name_en, SUM(oi.requested_qty) AS qty
                     FROM order_items oi
                     JOIN orders o ON o.id = oi.order_id
                     JOIN branches b ON b.id = o.branch_id
                     WHERE o.status IN ('pending', 'preparing') AND oi.item_id = $iid
                     GROUP BY b.id, b.name_ur, b.name_en
                     ORDER BY b.id ASC";
            $bRes = $conn->query($bSql);
            $byBranch = [];
            if ($bRes) {
                while ($br = $bRes->fetch_assoc()) {
                    $byBranch[] = $br;
                }
            }
            $row['branches'] = $byBranch;
            $summary[] = $row;
        }
    }
    json_response(['ok' => true, 'production' => $summary]);
}

if ($action === 'create' && $method === 'POST') {
    $branchId = ($user['role'] === 'karkhana' && !empty($_POST['branch_id']))
        ? (int)$_POST['branch_id']
        : (int)$user['branch_id'];

    if ($branchId <= 1 && $user['role'] === 'karkhana') {
        json_response(['ok' => false, 'error' => 'Select a branch to create order'], 400);
    }

    $lines = $_POST['items'] ?? [];
    if (!is_array($lines) || count($lines) === 0) {
        json_response(['ok' => false, 'error' => 'No items selected'], 400);
    }

    $notes = $conn->real_escape_string(trim((string)($_POST['notes'] ?? '')));
    $orderDate = date('Y-m-d');
    if (!empty($_POST['order_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['order_date'])) {
        $orderDate = $_POST['order_date'];
    }
    $shift = ((int)date('H') < 13) ? 'morning' : 'evening';

    // Load item rates safely from DB
    $itemRates = [];
    $rRes = $conn->query("SELECT id, rate FROM items WHERE is_active = 1");
    if ($rRes) {
        while ($rr = $rRes->fetch_assoc()) {
            $itemRates[(int)$rr['id']] = (float)$rr['rate'];
        }
    }

    $validLines = [];
    $totalQty = 0;
    $totalAmt = 0;
    foreach ($lines as $ln) {
        $iid = (int)($ln['item_id'] ?? 0);
        $qty = (float)($ln['qty'] ?? 0);
        if ($iid > 0 && $qty > 0 && isset($itemRates[$iid])) {
            $rate = $itemRates[$iid];
            $lt = round($qty * $rate, 2);
            $validLines[] = ['item_id' => $iid, 'qty' => $qty, 'rate' => $rate, 'line_total' => $lt];
            $totalQty += $qty;
            $totalAmt += $lt;
        }
    }

    if (count($validLines) === 0) {
        json_response(['ok' => false, 'error' => 'Quantity must be greater than 0'], 400);
    }

    $orderNo = 'ORD-' . date('ymd') . '-' . strtoupper(substr(uniqid('', true), -4));
    $totalItems = count($validLines);
    $uid = (int)$user['id'];

    $conn->begin_transaction();
    try {
        $sql = "INSERT INTO orders (order_no, branch_id, user_id, order_date, shift, status, total_items, total_qty, total_amount, dispatched_amount, notes)
                VALUES ('$orderNo', $branchId, $uid, '$orderDate', '$shift', 'pending', $totalItems, $totalQty, $totalAmt, 0, '$notes')";
        if (!$conn->query($sql)) {
            throw new RuntimeException($conn->error);
        }
        $oid = (int)$conn->insert_id;

        foreach ($validLines as $vl) {
            $conn->query("INSERT INTO order_items (order_id, item_id, requested_qty, dispatched_qty, unit_rate, line_total)
                          VALUES ($oid, {$vl['item_id']}, {$vl['qty']}, 0, {$vl['rate']}, {$vl['line_total']})");
        }
        $conn->commit();
        json_response(['ok' => true, 'order_id' => $oid, 'order_no' => $orderNo]);
    } catch (Throwable $e) {
        $conn->rollback();
        json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}

if ($action === 'update_status' && $method === 'POST') {
    $oid = (int)($_POST['order_id'] ?? 0);
    $newStatus = trim((string)($_POST['status'] ?? ''));

    if ($oid <= 0 || !in_array($newStatus, ['preparing', 'dispatched', 'delivered', 'cancelled'], true)) {
        json_response(['ok' => false, 'error' => 'Invalid status or order ID'], 400);
    }

    $chk = $conn->query("SELECT * FROM orders WHERE id = $oid LIMIT 1");
    $order = $chk ? $chk->fetch_assoc() : null;
    if (!$order) {
        json_response(['ok' => false, 'error' => 'Order not found'], 404);
    }

    if ($user['role'] === 'branch') {
        if ((int)$order['branch_id'] !== (int)$user['branch_id'] || $newStatus !== 'delivered') {
            json_response(['ok' => false, 'error' => 'Unauthorized'], 403);
        }
    }

    $now = date('Y-m-d H:i:s');
    $conn->begin_transaction();
    try {
        if ($newStatus === 'dispatched') {
            $dispMap = $_POST['dispatched_qty'] ?? [];
            $itemsRes = $conn->query("SELECT id, requested_qty, unit_rate FROM order_items WHERE order_id = $oid");
            $dispTotal = 0;
            if ($itemsRes) {
                while ($ir = $itemsRes->fetch_assoc()) {
                    $lineId = (int)$ir['id'];
                    $qty = isset($dispMap[$lineId]) ? max(0, (float)$dispMap[$lineId]) : (float)$ir['requested_qty'];
                    $lt = round($qty * (float)$ir['unit_rate'], 2);
                    $dispTotal += $lt;
                    $conn->query("UPDATE order_items SET dispatched_qty = $qty, line_total = $lt WHERE id = $lineId");
                }
            }
            $conn->query("UPDATE orders SET status = 'dispatched', dispatched_amount = $dispTotal, dispatched_at = '$now' WHERE id = $oid");
        } elseif ($newStatus === 'delivered') {
            $conn->query("UPDATE orders SET status = 'delivered', delivered_at = '$now' WHERE id = $oid");
        } else {
            $sEsc = $conn->real_escape_string($newStatus);
            $conn->query("UPDATE orders SET status = '$sEsc' WHERE id = $oid");
        }
        $conn->commit();
        json_response(['ok' => true]);
    } catch (Throwable $e) {
        $conn->rollback();
        json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}

json_response(['ok' => false, 'error' => 'Unknown action'], 400);
