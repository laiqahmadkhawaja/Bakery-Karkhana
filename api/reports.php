<?php
// api/reports.php - Monthly & Date-Range Hisab-Kitab, Item-wise Breakdown & Payments

require_once __DIR__ . '/../includes/auth.php';

$user = require_login(true);
$conn = get_db();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'hisab';

if ($method === 'POST' && empty($_POST['action'])) {
    $raw = json_decode(file_get_contents('php://input'), true);
    if (is_array($raw)) {
        $_POST = array_merge($_POST, $raw);
        $action = $_POST['action'] ?? $action;
    }
}

$from = trim($_GET['from'] ?? date('Y-m-01'));
$to = trim($_GET['to'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = date('Y-m-d');

$branchId = (int)($_GET['branch_id'] ?? 0);
if ($user['role'] === 'branch') {
    $branchId = (int)$user['branch_id'];
}

if ($action === 'hisab') {
    $branchFilter = $branchId > 0 ? " AND o.branch_id = $branchId" : "";
    $payBranchFilter = $branchId > 0 ? " AND bp.branch_id = $branchId" : "";

    // 1. Dispatched Total
    $dSql = "SELECT COALESCE(SUM(o.dispatched_amount), 0) AS total_dispatched, COUNT(*) AS order_count
             FROM orders o
             WHERE o.status IN ('dispatched', 'delivered')
               AND o.order_date BETWEEN '$from' AND '$to' $branchFilter";
    $dRow = $conn->query($dSql)->fetch_assoc();

    // 2. Payments & Returns
    $pSql = "SELECT
                COALESCE(SUM(CASE WHEN bp.txn_type = 'payment' THEN bp.amount ELSE 0 END), 0) AS total_paid,
                COALESCE(SUM(CASE WHEN bp.txn_type = 'return' THEN bp.amount ELSE 0 END), 0) AS total_returns
             FROM branch_payments bp
             WHERE bp.txn_date BETWEEN '$from' AND '$to' $payBranchFilter";
    $pRow = $conn->query($pSql)->fetch_assoc();

    // 2.5 Karkhana Expenses
    $expSql = "SELECT COALESCE(SUM(amount), 0) AS total_expenses FROM expenses WHERE expense_date BETWEEN '$from' AND '$to'";
    $expRow = $conn->query($expSql)->fetch_assoc();
    $totalExpenses = ($user['role'] === 'karkhana') ? (float)($expRow['total_expenses'] ?? 0) : 0;

    $totalDispatched = (float)($dRow['total_dispatched'] ?? 0);
    $totalPaid = (float)($pRow['total_paid'] ?? 0);
    $totalReturns = (float)($pRow['total_returns'] ?? 0);
    $netBalance = round($totalDispatched - $totalPaid - $totalReturns, 2);
    $netCash = round($totalPaid - $totalExpenses, 2);

    // 3. Branch-wise Summary
    $bFilter = $branchId > 0 ? " AND b.id = $branchId" : "";
    $branchesSql = "SELECT b.id, b.name_ur, b.name_en, b.code,
                           COALESCE((SELECT SUM(o.dispatched_amount) FROM orders o WHERE o.branch_id = b.id AND o.status IN ('dispatched','delivered') AND o.order_date BETWEEN '$from' AND '$to'), 0) AS dispatched,
                           COALESCE((SELECT SUM(bp.amount) FROM branch_payments bp WHERE bp.branch_id = b.id AND bp.txn_type='payment' AND bp.txn_date BETWEEN '$from' AND '$to'), 0) AS paid,
                           COALESCE((SELECT SUM(bp.amount) FROM branch_payments bp WHERE bp.branch_id = b.id AND bp.txn_type='return' AND bp.txn_date BETWEEN '$from' AND '$to'), 0) AS returns
                    FROM branches b
                    WHERE b.is_karkhana = 0 $bFilter
                    ORDER BY b.id ASC";
    $bRes = $conn->query($branchesSql);
    $branchSummary = [];
    if ($bRes) {
        while ($br = $bRes->fetch_assoc()) {
            $br['balance'] = round((float)$br['dispatched'] - (float)$br['paid'] - (float)$br['returns'], 2);
            $branchSummary[] = $br;
        }
    }

    // 4. Item-wise Breakdown ("فلاں بیکری پہ اس منتھ میں یہ چیز اتنی گئی")
    $itemSql = "SELECT i.id, i.name_ur, i.name_en, i.unit_ur, i.unit_en,
                       SUM(oi.dispatched_qty) AS total_qty,
                       SUM(oi.line_total) AS total_amount
                FROM order_items oi
                JOIN orders o ON o.id = oi.order_id
                JOIN items i ON i.id = oi.item_id
                WHERE o.status IN ('dispatched', 'delivered')
                  AND o.order_date BETWEEN '$from' AND '$to' $branchFilter
                  AND oi.dispatched_qty > 0
                GROUP BY i.id, i.name_ur, i.name_en, i.unit_ur, i.unit_en
                ORDER BY total_amount DESC";
    $iRes = $conn->query($itemSql);
    $itemBreakdown = [];
    if ($iRes) {
        while ($ir = $iRes->fetch_assoc()) {
            $itemBreakdown[] = $ir;
        }
    }

    // 5. Recent Payments / Returns
    $txSql = "SELECT bp.*, b.name_ur AS branch_name_ur, b.name_en AS branch_name_en
              FROM branch_payments bp
              JOIN branches b ON b.id = bp.branch_id
              WHERE bp.txn_date BETWEEN '$from' AND '$to' $payBranchFilter
              ORDER BY bp.txn_date DESC, bp.id DESC
              LIMIT 30";
    $txRes = $conn->query($txSql);
    $transactions = [];
    if ($txRes) {
        while ($tr = $txRes->fetch_assoc()) {
            $transactions[] = $tr;
        }
    }

    // 6. Expenses List (Karkhana only)
    $expenses = [];
    if ($user['role'] === 'karkhana') {
        $eRes = $conn->query("SELECT * FROM expenses WHERE expense_date BETWEEN '$from' AND '$to' ORDER BY expense_date DESC, id DESC LIMIT 50");
        if ($eRes) {
            while ($er = $eRes->fetch_assoc()) $expenses[] = $er;
        }
    }

    json_response([
        'ok' => true,
        'summary' => [
            'total_dispatched' => $totalDispatched,
            'total_paid' => $totalPaid,
            'total_returns' => $totalReturns,
            'net_balance' => $netBalance,
            'total_expenses' => $totalExpenses,
            'net_cash' => $netCash,
            'order_count' => (int)($dRow['order_count'] ?? 0),
        ],
        'branch_summary' => $branchSummary,
        'item_breakdown' => $itemBreakdown,
        'transactions' => $transactions,
        'expenses' => $expenses,
    ]);
}

if ($action === 'ledger') {
    $bFilterOrd = $branchId > 0 ? " AND o.branch_id = $branchId" : "";
    $bFilterPay = $branchId > 0 ? " AND bp.branch_id = $branchId" : "";

    // Opening balance strictly before $from
    $opOrd = (float)($conn->query("SELECT COALESCE(SUM(o.dispatched_amount),0) AS s FROM orders o WHERE o.status IN ('dispatched','delivered') AND o.order_date < '$from' $bFilterOrd")->fetch_assoc()['s'] ?? 0);
    $opPay = (float)($conn->query("SELECT COALESCE(SUM(bp.amount),0) AS s FROM branch_payments bp WHERE bp.txn_date < '$from' $bFilterPay")->fetch_assoc()['s'] ?? 0);
    $opening = round($opOrd - $opPay, 2);

    $entries = [];
    // Dispatches (Debit)
    $oSql = "SELECT o.id, o.order_date AS dt, o.order_no AS ref_no, o.dispatched_amount AS amt,
                    b.name_ur AS b_ur, b.name_en AS b_en, o.notes
             FROM orders o JOIN branches b ON b.id = o.branch_id
             WHERE o.status IN ('dispatched','delivered') AND o.order_date BETWEEN '$from' AND '$to' $bFilterOrd
             ORDER BY o.order_date ASC, o.id ASC";
    $oRes = $conn->query($oSql);
    if ($oRes) {
        while ($r = $oRes->fetch_assoc()) {
            $entries[] = [
                'date' => $r['dt'],
                'sort_ts' => $r['dt'] . '-1-' . str_pad((string)$r['id'], 6, '0', STR_PAD_LEFT),
                'type' => 'bill',
                'ref_no' => $r['ref_no'],
                'ref_id' => (int)$r['id'],
                'branch_ur' => $r['b_ur'],
                'branch_en' => $r['b_en'],
                'note' => $r['notes'] ?: '',
                'debit' => (float)$r['amt'],
                'credit' => 0.0,
            ];
        }
    }

    // Payments & Returns (Credit)
    $pSql = "SELECT bp.id, bp.txn_date AS dt, bp.voucher_no, bp.txn_type, bp.payment_method, bp.amount AS amt,
                    b.name_ur AS b_ur, b.name_en AS b_en, bp.note
             FROM branch_payments bp JOIN branches b ON b.id = bp.branch_id
             WHERE bp.txn_date BETWEEN '$from' AND '$to' $bFilterPay
             ORDER BY bp.txn_date ASC, bp.id ASC";
    $pRes = $conn->query($pSql);
    if ($pRes) {
        while ($r = $pRes->fetch_assoc()) {
            $entries[] = [
                'date' => $r['dt'],
                'sort_ts' => $r['dt'] . '-2-' . str_pad((string)$r['id'], 6, '0', STR_PAD_LEFT),
                'type' => $r['txn_type'], // 'payment' or 'return'
                'ref_no' => $r['voucher_no'] ?: ('VCH-' . $r['id']),
                'ref_id' => (int)$r['id'],
                'branch_ur' => $r['b_ur'],
                'branch_en' => $r['b_en'],
                'note' => trim(($r['payment_method'] ? strtoupper($r['payment_method']) . ' ' : '') . ($r['note'] ?: '')),
                'debit' => 0.0,
                'credit' => (float)$r['amt'],
            ];
        }
    }

    usort($entries, fn($a, $b) => strcmp($a['sort_ts'], $b['sort_ts']));

    $running = $opening;
    $totDebit = 0.0;
    $totCredit = 0.0;
    foreach ($entries as &$en) {
        $running = round($running + $en['debit'] - $en['credit'], 2);
        $en['balance'] = $running;
        $totDebit += $en['debit'];
        $totCredit += $en['credit'];
        unset($en['sort_ts']);
    }
    unset($en);

    json_response([
        'ok' => true,
        'opening_balance' => $opening,
        'closing_balance' => $running,
        'total_debit' => round($totDebit, 2),
        'total_credit' => round($totCredit, 2),
        'entries' => $entries,
    ]);
}

if ($action === 'item_log') {
    $bFilter = $branchId > 0 ? " AND o.branch_id = $branchId" : "";
    $itemId = (int)($_GET['item_id'] ?? 0);
    $iFilter = $itemId > 0 ? " AND oi.item_id = $itemId" : "";

    $sql = "SELECT o.id AS order_id, o.order_date, o.order_no,
                   b.name_ur AS branch_ur, b.name_en AS branch_en,
                   i.name_ur AS item_ur, i.name_en AS item_en,
                   i.unit_ur, i.unit_en,
                   oi.dispatched_qty, oi.unit_rate, oi.line_total
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            JOIN branches b ON b.id = o.branch_id
            JOIN items i ON i.id = oi.item_id
            WHERE o.status IN ('dispatched', 'delivered')
              AND o.order_date BETWEEN '$from' AND '$to'
              AND oi.dispatched_qty > 0
              $bFilter $iFilter
            ORDER BY o.order_date DESC, o.id DESC, i.sort_order ASC
            LIMIT 200";
    $res = $conn->query($sql);
    $rows = [];
    $totQty = 0.0;
    $totAmt = 0.0;
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $totQty += (float)$r['dispatched_qty'];
            $totAmt += (float)$r['line_total'];
            $rows[] = $r;
        }
    }
    json_response([
        'ok' => true,
        'total_qty' => round($totQty, 2),
        'total_amount' => round($totAmt, 2),
        'rows' => $rows,
    ]);
}

if ($action === 'export_csv') {
    $branchFilter = $branchId > 0 ? " AND o.branch_id = $branchId" : "";
    $sql = "SELECT o.order_date, o.order_no, b.name_en AS branch_name, i.name_en AS item_name,
                   oi.dispatched_qty, i.unit_en, oi.unit_rate, oi.line_total
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            JOIN branches b ON b.id = o.branch_id
            JOIN items i ON i.id = oi.item_id
            WHERE o.status IN ('dispatched', 'delivered')
              AND o.order_date BETWEEN '$from' AND '$to' $branchFilter
              AND oi.dispatched_qty > 0
            ORDER BY o.order_date DESC, o.id DESC";
    $res = $conn->query($sql);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="bakery_hisab_' . $from . '_to_' . $to . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Date', 'Order No', 'Branch', 'Item', 'Dispatched Qty', 'Unit', 'Rate', 'Line Total']);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            fputcsv($out, array_values($row));
        }
    }
    fclose($out);
    exit;
}

if ($action === 'add_payment' && $method === 'POST') {
    if ($user['role'] !== 'karkhana') {
        json_response(['ok' => false, 'error' => 'Unauthorized'], 403);
    }
    $bId = (int)($_POST['branch_id'] ?? 0);
    $txnType = in_array($_POST['txn_type'] ?? '', ['payment', 'return'], true) ? $_POST['txn_type'] : 'payment';
    $pmMethod = in_array($_POST['payment_method'] ?? '', ['cash', 'bank', 'easypaisa', 'jazzcash'], true) ? $_POST['payment_method'] : 'cash';
    $amount = (float)($_POST['amount'] ?? 0);
    $txnDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['txn_date'] ?? '') ? $_POST['txn_date'] : date('Y-m-d');
    $receivedBy = $conn->real_escape_string(trim((string)($_POST['received_by'] ?? $user['name_ur'])));
    $note = $conn->real_escape_string(trim((string)($_POST['note'] ?? '')));

    if ($bId <= 1 || $amount <= 0) {
        json_response(['ok' => false, 'error' => 'Valid branch and amount required'], 400);
    }
    $vNo = ($txnType === 'return' ? 'RET-' : 'VCH-') . date('ymd') . '-' . strtoupper(substr(uniqid('', true), -4));
    $conn->query("INSERT INTO branch_payments (voucher_no, branch_id, txn_date, txn_type, payment_method, amount, received_by, note)
                  VALUES ('$vNo', $bId, '$txnDate', '$txnType', '$pmMethod', $amount, '$receivedBy', '$note')");
    json_response(['ok' => true, 'id' => (int)$conn->insert_id, 'voucher_no' => $vNo]);
}

if ($action === 'add_expense' && $method === 'POST') {
    if ($user['role'] !== 'karkhana') {
        json_response(['ok' => false, 'error' => 'Unauthorized'], 403);
    }
    $expDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['expense_date'] ?? '') ? $_POST['expense_date'] : date('Y-m-d');
    $cat = $conn->real_escape_string(trim((string)($_POST['category'] ?? 'raw_material')));
    $amount = (float)($_POST['amount'] ?? 0);
    $paidTo = $conn->real_escape_string(trim((string)($_POST['paid_to'] ?? '')));
    $pmMethod = in_array($_POST['payment_method'] ?? '', ['cash', 'bank', 'easypaisa', 'jazzcash'], true) ? $_POST['payment_method'] : 'cash';
    $note = $conn->real_escape_string(trim((string)($_POST['note'] ?? '')));

    if ($amount <= 0) {
        json_response(['ok' => false, 'error' => 'Amount must be greater than 0'], 400);
    }
    $vNo = 'EXP-' . date('ymd') . '-' . strtoupper(substr(uniqid('', true), -4));
    $conn->query("INSERT INTO expenses (voucher_no, expense_date, category, amount, paid_to, payment_method, note)
                  VALUES ('$vNo', '$expDate', '$cat', $amount, '$paidTo', '$pmMethod', '$note')");
    json_response(['ok' => true, 'id' => (int)$conn->insert_id, 'voucher_no' => $vNo]);
}

if ($action === 'delete_expense' && $method === 'POST') {
    if ($user['role'] !== 'karkhana') {
        json_response(['ok' => false, 'error' => 'Unauthorized'], 403);
    }
    $eid = (int)($_POST['id'] ?? 0);
    if ($eid > 0) {
        $conn->query("DELETE FROM expenses WHERE id = $eid");
    }
    json_response(['ok' => true]);
}

json_response(['ok' => false, 'error' => 'Unknown action'], 400);
