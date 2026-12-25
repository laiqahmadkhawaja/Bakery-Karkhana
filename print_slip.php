<?php
// print_slip.php - Dual Format Printer: Thermal (80mm / 58mm) & A4 Size
// Supports: Order/Dispatch Bill (mode=order), Payment Voucher (mode=voucher), Monthly Hisab & Expenses (mode=monthly)
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lang.php';

$user = require_login(false);
$conn = get_db();
$lang = current_lang();
$rtl = is_rtl();

$mode = $_GET['mode'] ?? 'order';
$orderId = (int)($_GET['order_id'] ?? 0);
$voucherId = (int)($_GET['voucher_id'] ?? 0);
$branchId = (int)($_GET['branch_id'] ?? 0);
if ($user['role'] === 'branch') {
    $branchId = (int)$user['branch_id'];
}
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-01');
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');

$defaultFmt = ($mode === 'monthly' || $mode === 'ledger' || $mode === 'item_log') ? 'a4' : 'thermal';
$format = $_GET['format'] ?? $defaultFmt;
if (!in_array($format, ['a4', 'thermal', 'thermal58'], true)) {
    $format = $defaultFmt;
}

$bakeryName = ($lang === 'ur') ? 'مدینہ بیکرز اینڈ کارخانہ' : 'Madina Bakers & Karkhana';
$setRes = $conn->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('bakery_name_ur','bakery_name_en')");
if ($setRes) {
    while ($sr = $setRes->fetch_assoc()) {
        if ($lang === 'ur' && $sr['setting_key'] === 'bakery_name_ur' && $sr['setting_value']) $bakeryName = $sr['setting_value'];
        if ($lang === 'en' && $sr['setting_key'] === 'bakery_name_en' && $sr['setting_value']) $bakeryName = $sr['setting_value'];
    }
}

$isThermal = ($format === 'thermal' || $format === 'thermal58');
$paperWidth = $format === 'thermal58' ? '58mm' : ($format === 'thermal' ? '80mm' : '210mm');

// Build base URL for format switcher
$qs = $_GET;
unset($qs['format']);
$baseSelf = 'print_slip.php?' . http_build_query($qs);
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($bakeryName) ?> — Print</title>
    <link rel="stylesheet" href="assets/vendor/fonts/fonts.css">
    <?php if ($rtl): ?>
    <link rel="stylesheet" href="assets/css/rtl.css">
    <?php endif; ?>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', system-ui, sans-serif;
            margin: 0;
            padding: 12px;
            background: #F3F4F6;
            color: #111827;
        }
        .toolbar {
            max-width: 780px;
            margin: 0 auto 12px auto;
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            padding: 10px 12px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            justify-content: space-between;
        }
        .btn {
            padding: 7px 12px;
            border-radius: 8px;
            border: 1px solid #D1D5DB;
            background: #FFFFFF;
            color: #111827;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .btn-active { background: #1F2937; color: #FFFFFF; border-color: #1F2937; }
        .btn-print { background: #9A3412; color: #FFFFFF; border-color: #9A3412; }

        .paper {
            background: #FFFFFF;
            margin: 0 auto;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            width: 100%;
        }

        /* A4 Layout */
        .paper.fmt-a4 {
            max-width: 210mm;
            padding: 14mm;
            border-radius: 6px;
            font-size: 13.5px;
        }
        .paper.fmt-a4 .doc-header {
            border-bottom: 2px solid #111827;
            padding-bottom: 10px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 12px;
        }
        .paper.fmt-a4 table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }
        .paper.fmt-a4 th, .paper.fmt-a4 td {
            border: 1px solid #D1D5DB;
            padding: 7px 8px;
            text-align: start;
        }
        .paper.fmt-a4 th { background: #F9FAFB; font-weight: 700; }

        /* Thermal 80mm / 58mm Layout */
        .paper.fmt-thermal, .paper.fmt-thermal58 {
            max-width: <?= $paperWidth ?>;
            padding: 4mm 3mm;
            font-size: <?= $format === 'thermal58' ? '11px' : '12px' ?>;
            line-height: 1.35;
        }
        .paper.fmt-thermal .doc-header, .paper.fmt-thermal58 .doc-header {
            text-align: center;
            border-bottom: 1px dashed #111827;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .paper.fmt-thermal h1, .paper.fmt-thermal58 h1 { font-size: 1.15em; margin: 0 0 2px 0; }
        .paper.fmt-thermal table, .paper.fmt-thermal58 table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0;
            font-size: 0.92em;
        }
        .paper.fmt-thermal th, .paper.fmt-thermal td,
        .paper.fmt-thermal58 th, .paper.fmt-thermal58 td {
            border-bottom: 1px dashed #9CA3AF;
            padding: 4px 2px;
            text-align: start;
        }
        .paper.fmt-thermal th, .paper.fmt-thermal58 th {
            border-top: 1px dashed #111827;
            border-bottom: 1px dashed #111827;
        }

        .num { direction: ltr; unicode-bidi: plaintext; text-align: right; font-weight: 600; }
        .meta-box { margin-bottom: 8px; font-size: 0.92em; }
        .meta-row { display: flex; justify-content: space-between; gap: 6px; padding: 2px 0; }
        .total-banner {
            border-top: 2px solid #111827;
            border-bottom: 2px solid #111827;
            padding: 6px 4px;
            margin: 8px 0;
            display: flex;
            justify-content: space-between;
            font-weight: 800;
            font-size: 1.05em;
        }
        .sign-row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            margin-top: 26px;
            padding-top: 8px;
        }
        .sign-box {
            flex: 1;
            border-top: 1px solid #374151;
            text-align: center;
            padding-top: 4px;
            font-size: 0.85em;
        }
        .footer-note {
            text-align: center;
            margin-top: 10px;
            font-size: 0.82em;
            color: #4B5563;
            border-top: 1px dashed #D1D5DB;
            padding-top: 6px;
        }

        @page {
            size: <?= $isThermal ? "$paperWidth auto" : 'A4' ?>;
            margin: <?= $isThermal ? '2mm' : '10mm' ?>;
        }
        @media print {
            body { background: #FFFFFF; padding: 0; margin: 0; }
            .no-print { display: none !important; }
            .paper { box-shadow: none; margin: 0; max-width: 100%; }
        }
    </style>
</head>
<body dir="<?= $rtl ? 'rtl' : 'ltr' ?>">

<div class="toolbar no-print">
    <div style="display:flex; gap:6px; flex-wrap:wrap;">
        <a class="btn <?= $format === 'thermal' ? 'btn-active' : '' ?>" href="<?= htmlspecialchars($baseSelf . '&format=thermal') ?>">🧾 Thermal 80mm</a>
        <a class="btn <?= $format === 'thermal58' ? 'btn-active' : '' ?>" href="<?= htmlspecialchars($baseSelf . '&format=thermal58') ?>">🧾 Thermal 58mm</a>
        <a class="btn <?= $format === 'a4' ? 'btn-active' : '' ?>" href="<?= htmlspecialchars($baseSelf . '&format=a4') ?>">📄 A4 Size</a>
    </div>
    <div style="display:flex; gap:6px;">
        <button class="btn btn-print" onclick="window.print()">🖨️ <?= $lang === 'ur' ? 'پرنٹ کریں' : 'Print Now' ?></button>
        <button class="btn" onclick="window.close()">✖ <?= $lang === 'ur' ? 'بند کریں' : 'Close' ?></button>
    </div>
</div>

<div class="paper fmt-<?= htmlspecialchars($format) ?>">

<?php if ($mode === 'order' && $orderId > 0):
    $oRes = $conn->query("SELECT o.*, b.name_ur AS b_ur, b.name_en AS b_en, b.phone AS b_phone FROM orders o JOIN branches b ON b.id = o.branch_id WHERE o.id = $orderId LIMIT 1");
    $ord = $oRes ? $oRes->fetch_assoc() : null;
    if ($ord):
        $itemsRes = $conn->query("SELECT oi.*, i.name_ur, i.name_en, i.unit_ur, i.unit_en FROM order_items oi JOIN items i ON i.id = oi.item_id WHERE oi.order_id = $orderId");
        // Branch running balance
        $bid = (int)$ord['branch_id'];
        $balD = $conn->query("SELECT COALESCE(SUM(dispatched_amount),0) AS s FROM orders WHERE branch_id=$bid AND status IN ('dispatched','delivered')")->fetch_assoc()['s'] ?? 0;
        $balP = $conn->query("SELECT COALESCE(SUM(amount),0) AS s FROM branch_payments WHERE branch_id=$bid")->fetch_assoc()['s'] ?? 0;
        $runningBal = (float)$balD - (float)$balP;
?>
    <div class="doc-header">
        <div>
            <h1 style="margin:0;">🥐 <?= htmlspecialchars($bakeryName) ?></h1>
            <div><?= $lang === 'ur' ? 'ڈسپیچ بل / کارخانہ چالان' : 'Dispatch Bill / Challan' ?></div>
        </div>
        <div class="num" style="font-size:0.9em;">
            <div><?= htmlspecialchars($ord['order_no']) ?></div>
            <div><?= htmlspecialchars($ord['order_date']) ?></div>
        </div>
    </div>

    <div class="meta-box">
        <div class="meta-row">
            <span><strong><?= $lang === 'ur' ? 'برانچ:' : 'Branch:' ?></strong></span>
            <span><?= htmlspecialchars($lang === 'ur' ? $ord['b_ur'] : $ord['b_en']) ?></span>
        </div>
        <?php if (!empty($ord['notes'])): ?>
        <div class="meta-row">
            <span><strong><?= $lang === 'ur' ? 'نوٹ:' : 'Note:' ?></strong></span>
            <span><?= htmlspecialchars($ord['notes']) ?></span>
        </div>
        <?php endif; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th><?= $lang === 'ur' ? 'آئٹم' : 'Item' ?></th>
                <th class="num"><?= $lang === 'ur' ? 'تعداد' : 'Qty' ?></th>
                <th class="num"><?= $lang === 'ur' ? 'ریٹ' : 'Rate' ?></th>
                <th class="num"><?= $lang === 'ur' ? 'رقم' : 'Total' ?></th>
            </tr>
        </thead>
        <tbody>
        <?php $sum = 0; while ($ir = $itemsRes->fetch_assoc()):
            $q = ($ord['status'] === 'dispatched' || $ord['status'] === 'delivered') ? $ir['dispatched_qty'] : $ir['requested_qty'];
            $lt = $q * $ir['unit_rate'];
            $sum += $lt;
        ?>
            <tr>
                <td><?= htmlspecialchars($lang === 'ur' ? $ir['name_ur'] : $ir['name_en']) ?></td>
                <td class="num"><?= (float)$q ?> <?= $isThermal ? '' : htmlspecialchars($lang === 'ur' ? $ir['unit_ur'] : $ir['unit_en']) ?></td>
                <td class="num"><?= number_format((float)$ir['unit_rate']) ?></td>
                <td class="num"><?= number_format((float)$lt) ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

    <div class="total-banner">
        <span><?= $lang === 'ur' ? 'اس بل کی کل رقم' : 'Bill Total' ?></span>
        <span class="num">Rs. <?= number_format($sum) ?></span>
    </div>
    <div class="meta-row">
        <span><?= $lang === 'ur' ? 'برانچ کا کل بقایا کھاتہ:' : 'Total Branch Balance:' ?></span>
        <span class="num">Rs. <?= number_format($runningBal) ?></span>
    </div>

    <div class="sign-row">
        <div class="sign-box"><?= $lang === 'ur' ? 'کارخانہ انچارج' : 'Karkhana Sign' ?></div>
        <div class="sign-box"><?= $lang === 'ur' ? 'برانچ وصول کنندہ' : 'Branch Receiver' ?></div>
    </div>

<?php endif; elseif ($mode === 'voucher' && $voucherId > 0):
    $vRes = $conn->query("SELECT bp.*, b.name_ur AS b_ur, b.name_en AS b_en FROM branch_payments bp JOIN branches b ON b.id = bp.branch_id WHERE bp.id = $voucherId LIMIT 1");
    $vch = $vRes ? $vRes->fetch_assoc() : null;
    if ($vch):
        $isRet = ($vch['txn_type'] === 'return');
?>
    <div class="doc-header">
        <div>
            <h1 style="margin:0;">🥐 <?= htmlspecialchars($bakeryName) ?></h1>
            <div><?= $isRet
                ? ($lang === 'ur' ? 'واپسی / ایڈجسٹمنٹ واؤچر' : 'Return / Adjustment Voucher')
                : ($lang === 'ur' ? 'کیش / پیمنٹ وصولی واؤچر' : 'Payment Receipt Voucher') ?></div>
        </div>
        <div class="num" style="font-size:0.9em;">
            <div><?= htmlspecialchars($vch['voucher_no'] ?: ('VCH-' . $vch['id'])) ?></div>
            <div><?= htmlspecialchars($vch['txn_date']) ?></div>
        </div>
    </div>

    <div class="meta-box">
        <div class="meta-row">
            <span><strong><?= $lang === 'ur' ? 'برانچ:' : 'Branch:' ?></strong></span>
            <span><?= htmlspecialchars($lang === 'ur' ? $vch['b_ur'] : $vch['b_en']) ?></span>
        </div>
        <div class="meta-row">
            <span><strong><?= $lang === 'ur' ? 'ادائیگی کا طریقہ:' : 'Method:' ?></strong></span>
            <span class="num"><?= htmlspecialchars(strtoupper($vch['payment_method'] ?: 'CASH')) ?></span>
        </div>
        <?php if (!empty($vch['received_by'])): ?>
        <div class="meta-row">
            <span><strong><?= $lang === 'ur' ? 'وصول کنندہ:' : 'Received By:' ?></strong></span>
            <span><?= htmlspecialchars($vch['received_by']) ?></span>
        </div>
        <?php endif; ?>
        <?php if (!empty($vch['note'])): ?>
        <div class="meta-row">
            <span><strong><?= $lang === 'ur' ? 'تفصیل:' : 'Note:' ?></strong></span>
            <span><?= htmlspecialchars($vch['note']) ?></span>
        </div>
        <?php endif; ?>
    </div>

    <div class="total-banner">
        <span><?= $isRet ? ($lang === 'ur' ? 'واپسی رقم' : 'Return Amount') : ($lang === 'ur' ? 'وصول شدہ رقم' : 'Amount Received') ?></span>
        <span class="num">Rs. <?= number_format((float)$vch['amount']) ?></span>
    </div>

    <div class="sign-row">
        <div class="sign-box"><?= $lang === 'ur' ? 'دستخط وصول کنندہ' : 'Received By' ?></div>
        <div class="sign-box"><?= $lang === 'ur' ? 'دستخط برانچ' : 'Branch Sign' ?></div>
    </div>

<?php endif; elseif ($mode === 'ledger'):
    $bFilterOrd = $branchId > 0 ? " AND o.branch_id = $branchId" : "";
    $bFilterPay = $branchId > 0 ? " AND bp.branch_id = $branchId" : "";
    $branchTitle = $lang === 'ur' ? 'تمام برانچز' : 'All Branches';
    if ($branchId > 0) {
        $brRow = $conn->query("SELECT name_ur, name_en FROM branches WHERE id = $branchId LIMIT 1")->fetch_assoc();
        if ($brRow) $branchTitle = $lang === 'ur' ? $brRow['name_ur'] : $brRow['name_en'];
    }
    $opOrd = (float)($conn->query("SELECT COALESCE(SUM(o.dispatched_amount),0) AS s FROM orders o WHERE o.status IN ('dispatched','delivered') AND o.order_date < '$from' $bFilterOrd")->fetch_assoc()['s'] ?? 0);
    $opPay = (float)($conn->query("SELECT COALESCE(SUM(bp.amount),0) AS s FROM branch_payments bp WHERE bp.txn_date < '$from' $bFilterPay")->fetch_assoc()['s'] ?? 0);
    $opening = round($opOrd - $opPay, 2);

    $entries = [];
    $oRes = $conn->query("SELECT o.id, o.order_date AS dt, o.order_no AS ref_no, o.dispatched_amount AS amt, b.name_ur AS b_ur, b.name_en AS b_en FROM orders o JOIN branches b ON b.id = o.branch_id WHERE o.status IN ('dispatched','delivered') AND o.order_date BETWEEN '$from' AND '$to' $bFilterOrd");
    if ($oRes) while ($r = $oRes->fetch_assoc()) {
        $entries[] = ['dt' => $r['dt'], 'ts' => $r['dt'].'-1-'.str_pad((string)$r['id'],6,'0',STR_PAD_LEFT), 'ref' => $r['ref_no'], 'desc' => ($lang==='ur'?'مال گیا: ':'Bill: ').($branchId>0?'':($lang==='ur'?$r['b_ur']:$r['b_en'])), 'debit' => (float)$r['amt'], 'credit' => 0.0];
    }
    $pRes = $conn->query("SELECT bp.id, bp.txn_date AS dt, bp.voucher_no, bp.txn_type, bp.payment_method, bp.amount AS amt, b.name_ur AS b_ur, b.name_en AS b_en FROM branch_payments bp JOIN branches b ON b.id = bp.branch_id WHERE bp.txn_date BETWEEN '$from' AND '$to' $bFilterPay");
    if ($pRes) while ($r = $pRes->fetch_assoc()) {
        $lbl = $r['txn_type']==='return' ? ($lang==='ur'?'واپسی ':'Return ') : ($lang==='ur'?'وصولی ':'Paid ');
        $entries[] = ['dt' => $r['dt'], 'ts' => $r['dt'].'-2-'.str_pad((string)$r['id'],6,'0',STR_PAD_LEFT), 'ref' => $r['voucher_no'] ?: ('VCH-'.$r['id']), 'desc' => $lbl . strtoupper($r['payment_method'] ?: 'cash') . ($branchId>0?'':' - '.($lang==='ur'?$r['b_ur']:$r['b_en'])), 'debit' => 0.0, 'credit' => (float)$r['amt']];
    }
    usort($entries, fn($a, $b) => strcmp($a['ts'], $b['ts']));
    $running = $opening;
?>
    <div class="doc-header">
        <div>
            <h1 style="margin:0;">🥐 <?= htmlspecialchars($bakeryName) ?></h1>
            <div><?= htmlspecialchars(t('branch_ledger')) ?> — <strong><?= htmlspecialchars($branchTitle) ?></strong></div>
        </div>
        <div class="num" style="font-size:0.9em;"><?= htmlspecialchars($from) ?> → <?= htmlspecialchars($to) ?></div>
    </div>

    <table>
        <thead>
            <tr>
                <th><?= $lang === 'ur' ? 'تاریخ' : 'Date' ?></th>
                <th><?= $lang === 'ur' ? 'حوالہ / تفصیل' : 'Ref / Detail' ?></th>
                <th class="num"><?= htmlspecialchars(t('debit_col')) ?></th>
                <th class="num"><?= htmlspecialchars(t('credit_col')) ?></th>
                <th class="num"><?= htmlspecialchars(t('net_balance')) ?></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="4"><strong><?= htmlspecialchars(t('opening_balance')) ?></strong></td>
                <td class="num"><strong>Rs. <?= number_format($opening) ?></strong></td>
            </tr>
            <?php $totD = 0; $totC = 0; foreach ($entries as $en):
                $running = round($running + $en['debit'] - $en['credit'], 2);
                $totD += $en['debit']; $totC += $en['credit'];
            ?>
            <tr>
                <td class="num" style="text-align:start;"><?= htmlspecialchars($en['dt']) ?></td>
                <td><?= htmlspecialchars($en['ref']) ?> <small><?= htmlspecialchars($en['desc']) ?></small></td>
                <td class="num"><?= $en['debit'] > 0 ? number_format($en['debit']) : '-' ?></td>
                <td class="num"><?= $en['credit'] > 0 ? number_format($en['credit']) : '-' ?></td>
                <td class="num">Rs. <?= number_format($running) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <th colspan="2"><?= htmlspecialchars(t('closing_balance')) ?></th>
                <th class="num"><?= number_format($totD) ?></th>
                <th class="num"><?= number_format($totC) ?></th>
                <th class="num">Rs. <?= number_format($running) ?></th>
            </tr>
        </tbody>
    </table>

<?php elseif ($mode === 'item_log'):
    $bFilter = $branchId > 0 ? " AND o.branch_id = $branchId" : "";
    $itemId = (int)($_GET['item_id'] ?? 0);
    $iFilter = $itemId > 0 ? " AND oi.item_id = $itemId" : "";
    $sql = "SELECT o.order_date, o.order_no, b.name_ur AS b_ur, b.name_en AS b_en,
                   i.name_ur AS i_ur, i.name_en AS i_en, i.unit_ur, i.unit_en,
                   oi.dispatched_qty, oi.unit_rate, oi.line_total
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            JOIN branches b ON b.id = o.branch_id
            JOIN items i ON i.id = oi.item_id
            WHERE o.status IN ('dispatched','delivered') AND o.order_date BETWEEN '$from' AND '$to' AND oi.dispatched_qty > 0 $bFilter $iFilter
            ORDER BY o.order_date DESC, o.id DESC";
    $lRes = $conn->query($sql);
?>
    <div class="doc-header">
        <div>
            <h1 style="margin:0;">🥐 <?= htmlspecialchars($bakeryName) ?></h1>
            <div><?= htmlspecialchars(t('item_dispatch_log')) ?></div>
        </div>
        <div class="num" style="font-size:0.9em;"><?= htmlspecialchars($from) ?> → <?= htmlspecialchars($to) ?></div>
    </div>
    <table>
        <thead>
            <tr>
                <th><?= $lang === 'ur' ? 'تاریخ' : 'Date' ?></th>
                <th><?= $lang === 'ur' ? 'بیکری برانچ' : 'Branch' ?></th>
                <th><?= $lang === 'ur' ? 'آئٹم' : 'Item' ?></th>
                <th class="num"><?= $lang === 'ur' ? 'تعداد' : 'Qty' ?></th>
                <th class="num"><?= $lang === 'ur' ? 'رقم' : 'Amount' ?></th>
            </tr>
        </thead>
        <tbody>
        <?php $tq = 0; $ta = 0; if ($lRes) while ($r = $lRes->fetch_assoc()): $tq += (float)$r['dispatched_qty']; $ta += (float)$r['line_total']; ?>
            <tr>
                <td class="num" style="text-align:start;"><?= htmlspecialchars($r['order_date']) ?></td>
                <td><?= htmlspecialchars($lang === 'ur' ? $r['b_ur'] : $r['b_en']) ?></td>
                <td><?= htmlspecialchars($lang === 'ur' ? $r['i_ur'] : $r['i_en']) ?></td>
                <td class="num"><?= (float)$r['dispatched_qty'] ?> <?= $isThermal ? '' : htmlspecialchars($lang === 'ur' ? $r['unit_ur'] : $r['unit_en']) ?></td>
                <td class="num"><?= number_format((float)$r['line_total']) ?></td>
            </tr>
        <?php endwhile; ?>
            <tr>
                <th colspan="3"><?= $lang === 'ur' ? 'کل میزان' : 'Total' ?></th>
                <th class="num"><?= number_format($tq) ?></th>
                <th class="num">Rs. <?= number_format($ta) ?></th>
            </tr>
        </tbody>
    </table>

<?php else:
    $bFilter = $branchId > 0 ? " AND o.branch_id = $branchId" : "";
    $bpFilter = $branchId > 0 ? " AND bp.branch_id = $branchId" : "";

    $totDisp = (float)($conn->query("SELECT COALESCE(SUM(dispatched_amount),0) AS s FROM orders o WHERE o.status IN ('dispatched','delivered') AND o.order_date BETWEEN '$from' AND '$to' $bFilter")->fetch_assoc()['s'] ?? 0);
    $totPaid = (float)($conn->query("SELECT COALESCE(SUM(amount),0) AS s FROM branch_payments bp WHERE bp.txn_type='payment' AND bp.txn_date BETWEEN '$from' AND '$to' $bpFilter")->fetch_assoc()['s'] ?? 0);
    $totRet  = (float)($conn->query("SELECT COALESCE(SUM(amount),0) AS s FROM branch_payments bp WHERE bp.txn_type='return' AND bp.txn_date BETWEEN '$from' AND '$to' $bpFilter")->fetch_assoc()['s'] ?? 0);
    $totExp  = ($user['role'] === 'karkhana')
        ? (float)($conn->query("SELECT COALESCE(SUM(amount),0) AS s FROM expenses WHERE expense_date BETWEEN '$from' AND '$to'")->fetch_assoc()['s'] ?? 0)
        : 0;

    $iSql = "SELECT i.name_ur, i.name_en, i.unit_ur, i.unit_en, SUM(oi.dispatched_qty) AS qty, SUM(oi.line_total) AS amt
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             JOIN items i ON i.id = oi.item_id
             WHERE o.status IN ('dispatched','delivered') AND o.order_date BETWEEN '$from' AND '$to' $bFilter AND oi.dispatched_qty > 0
             GROUP BY i.id, i.name_ur, i.name_en, i.unit_ur, i.unit_en ORDER BY amt DESC";
    $iRes = $conn->query($iSql);
?>
    <div class="doc-header">
        <div>
            <h1 style="margin:0;">🥐 <?= htmlspecialchars($bakeryName) ?></h1>
            <div><?= htmlspecialchars(t('hisab_title')) ?></div>
        </div>
        <div class="num" style="font-size:0.9em;"><?= htmlspecialchars($from) ?> → <?= htmlspecialchars($to) ?></div>
    </div>

    <table>
        <tbody>
            <tr>
                <td><?= htmlspecialchars(t('total_dispatched')) ?></td>
                <td class="num">Rs. <?= number_format($totDisp) ?></td>
            </tr>
            <tr>
                <td><?= htmlspecialchars(t('total_paid')) ?></td>
                <td class="num">Rs. <?= number_format($totPaid) ?></td>
            </tr>
            <tr>
                <td><?= htmlspecialchars(t('total_returns')) ?></td>
                <td class="num">Rs. <?= number_format($totRet) ?></td>
            </tr>
            <tr>
                <th><?= htmlspecialchars(t('net_balance')) ?></th>
                <th class="num">Rs. <?= number_format($totDisp - $totPaid - $totRet) ?></th>
            </tr>
            <?php if ($user['role'] === 'karkhana'): ?>
            <tr>
                <td><?= htmlspecialchars(t('total_expenses')) ?></td>
                <td class="num">Rs. <?= number_format($totExp) ?></td>
            </tr>
            <tr>
                <th><?= htmlspecialchars(t('net_cash_profit')) ?></th>
                <th class="num">Rs. <?= number_format($totPaid - $totExp) ?></th>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <h3 style="margin:10px 0 4px 0;"><?= htmlspecialchars(t('item_breakdown')) ?></h3>
    <table>
        <thead>
            <tr>
                <th><?= $lang === 'ur' ? 'آئٹم' : 'Item' ?></th>
                <th class="num"><?= $lang === 'ur' ? 'تعداد' : 'Qty' ?></th>
                <th class="num"><?= $lang === 'ur' ? 'رقم' : 'Amount' ?></th>
            </tr>
        </thead>
        <tbody>
        <?php $grand = 0; while ($row = $iRes->fetch_assoc()): $grand += (float)$row['amt']; ?>
            <tr>
                <td><?= htmlspecialchars($lang === 'ur' ? $row['name_ur'] : $row['name_en']) ?></td>
                <td class="num"><?= (float)$row['qty'] ?> <?= $isThermal ? '' : htmlspecialchars($lang === 'ur' ? $row['unit_ur'] : $row['unit_en']) ?></td>
                <td class="num">Rs. <?= number_format((float)$row['amt']) ?></td>
            </tr>
        <?php endwhile; ?>
            <tr>
                <th colspan="2"><?= $lang === 'ur' ? 'کل مال کی رقم' : 'Total Dispatched' ?></th>
                <th class="num">Rs. <?= number_format($grand) ?></th>
            </tr>
        </tbody>
    </table>
<?php endif; ?>

    <div class="footer-note">
        <?= $lang === 'ur' ? 'بیکری کارخانہ سافٹ ویئر — شکریہ!' : 'Bakery Karkhana System — Thank You!' ?>
    </div>
</div>
</body>
</html>
