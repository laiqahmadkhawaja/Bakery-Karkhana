<?php
// index.php - Mobile-First Bakery Karkhana & 4-Branch App
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lang.php';

$user = require_login(false);
$conn = get_db();
$lang = current_lang();
$rtl = is_rtl();
$isKarkhana = ($user['role'] === 'karkhana');

// Fetch branches for dropdowns
$branches = [];
$bRes = $conn->query("SELECT id, name_ur, name_en, code FROM branches WHERE is_karkhana = 0 ORDER BY id ASC");
if ($bRes) {
    while ($r = $bRes->fetch_assoc()) $branches[] = $r;
}

// Fetch categories
$categories = [];
$cRes = $conn->query("SELECT * FROM categories ORDER BY sort_order ASC, id ASC");
if ($cRes) {
    while ($r = $cRes->fetch_assoc()) $categories[] = $r;
}

$branchLabel = $lang === 'ur' ? $user['branch_name_ur'] : $user['branch_name_en'];
$monthStart = date('Y-m-01');
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= htmlspecialchars(t('app_title')) ?></title>
    <link rel="stylesheet" href="assets/vendor/fonts/fonts.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <?php if ($rtl): ?>
    <link rel="stylesheet" href="assets/css/rtl.css">
    <?php endif; ?>
</head>
<body dir="<?= $rtl ? 'rtl' : 'ltr' ?>">

<div id="toast" class="toast"></div>

<!-- Top Fixed Header -->
<header class="app-header">
    <div class="header-brand">
        <div class="header-title"><?= $isKarkhana ? '🏭' : '🏪' ?> <?= htmlspecialchars($branchLabel) ?></div>
        <div class="header-sub"><?= htmlspecialchars($lang === 'ur' ? $user['name_ur'] : $user['name_en']) ?></div>
    </div>
    <div class="header-actions">
        <a class="hdr-btn" href="?lang=<?= $lang === 'ur' ? 'en' : 'ur' ?>"><?= $lang === 'ur' ? 'EN' : 'اردو' ?></a>
        <a class="hdr-btn" href="logout.php"><?= htmlspecialchars(t('logout')) ?></a>
    </div>
</header>

<main class="app-main">

    <?php if (!$isKarkhana): ?>
    <!-- TAB 1 (BRANCH): 1-CLICK EVENING ORDER -->
    <section id="tab-new_order" class="tab-panel active">
        <div class="card" style="padding: 10px 12px;">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px;">
                <h2 class="section-title" style="margin:0;">🌙 <?= htmlspecialchars(t('evening_order')) ?></h2>
                <span class="badge badge-pending ltr-num"><?= $today ?></span>
            </div>
            <div class="action-strip" style="margin-bottom:0;">
                <button type="button" class="btn btn-soft" style="flex:1;" onclick="repeatLastOrder()">⚡ <?= htmlspecialchars(t('repeat_last')) ?></button>
                <button type="button" class="btn btn-outline btn-sm" onclick="clearCart()"><?= htmlspecialchars(t('clear_cart')) ?></button>
            </div>
        </div>

        <input type="search" id="itemSearch" class="input" placeholder="<?= htmlspecialchars(t('search_items')) ?>" oninput="renderOrderCatalog()">

        <div class="chip-wrap" id="catChips">
            <button class="chip active" onclick="selectCat(0, this)"><?= htmlspecialchars(t('all_categories')) ?></button>
            <button class="chip" onclick="selectCat(-1, this)">⭐ <?= htmlspecialchars(t('essentials')) ?></button>
            <?php foreach ($categories as $cat): ?>
            <button class="chip" onclick="selectCat(<?= (int)$cat['id'] ?>, this)"><?= htmlspecialchars($cat['icon'] . ' ' . lf($cat, 'name')) ?></button>
            <?php endforeach; ?>
        </div>

        <div id="orderCatalogList"></div>

        <div class="card" style="margin-top:10px;">
            <input type="text" id="orderNote" class="input" style="margin-bottom:0;" placeholder="<?= htmlspecialchars(t('order_note')) ?>">
        </div>
    </section>
    <?php endif; ?>

    <!-- TAB 2: ORDERS LIST -->
    <section id="tab-orders" class="tab-panel <?= $isKarkhana ? 'active' : '' ?>">
        <div class="card" style="padding:10px 12px;">
            <h2 class="section-title"><?= htmlspecialchars($isKarkhana ? t('today_orders') : t('all_orders')) ?></h2>
            <div class="chip-wrap" style="margin-bottom:6px;">
                <button class="chip active" onclick="filterOrders('', this)"><?= $lang === 'ur' ? 'تمام' : 'All' ?></button>
                <button class="chip" onclick="filterOrders('pending', this)"><?= htmlspecialchars(t('pending')) ?></button>
                <button class="chip" onclick="filterOrders('preparing', this)"><?= htmlspecialchars(t('preparing')) ?></button>
                <button class="chip" onclick="filterOrders('dispatched', this)"><?= htmlspecialchars(t('dispatched')) ?></button>
                <button class="chip" onclick="filterOrders('delivered', this)"><?= htmlspecialchars(t('delivered')) ?></button>
            </div>
            <?php if ($isKarkhana): ?>
            <select id="ordersBranchFilter" class="select" style="margin-bottom:0;" onchange="loadOrders()">
                <option value="0"><?= htmlspecialchars(t('all_branches')) ?></option>
                <?php foreach ($branches as $b): ?>
                <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars(lf($b, 'name')) ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
        </div>
        <div id="ordersList"></div>
    </section>

    <?php if ($isKarkhana): ?>
    <!-- TAB 3 (KARKHANA): TOTAL PRODUCTION SHEET -->
    <section id="tab-production" class="tab-panel">
        <div class="card" style="padding:10px 12px;">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                <div>
                    <h2 class="section-title" style="margin:0;">👨‍🍳 <?= htmlspecialchars(t('production_sheet')) ?></h2>
                    <div class="muted"><?= htmlspecialchars(t('production_sub')) ?></div>
                </div>
                <button class="btn btn-outline btn-sm" onclick="loadProduction()">🔄</button>
            </div>
        </div>
        <div id="productionList"></div>
    </section>
    <?php endif; ?>

    <!-- TAB 4: MONTHLY HISAB-KITAB, LEDGERS, EXPENSES & VOUCHERS -->
    <section id="tab-hisab" class="tab-panel">
        <div class="card" style="padding:10px 12px;">
            <h2 class="section-title">📊 <?= htmlspecialchars(t('hisab_title')) ?></h2>
            <?php if ($isKarkhana): ?>
            <select id="hisabBranch" class="select" onchange="loadHisab()">
                <option value="0"><?= htmlspecialchars(t('all_branches')) ?></option>
                <?php foreach ($branches as $b): ?>
                <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars(lf($b, 'name')) ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:8px;">
                <div>
                    <label class="muted"><?= htmlspecialchars(t('from_date')) ?></label>
                    <input type="date" id="hisabFrom" class="input ltr-input" style="margin-bottom:0;" value="<?= $monthStart ?>" onchange="loadHisab()">
                </div>
                <div>
                    <label class="muted"><?= htmlspecialchars(t('to_date')) ?></label>
                    <input type="date" id="hisabTo" class="input ltr-input" style="margin-bottom:0;" value="<?= $today ?>" onchange="loadHisab()">
                </div>
            </div>
            <div class="action-strip" style="margin-bottom:0;">
                <?php if ($isKarkhana): ?>
                <button class="btn btn-primary btn-sm" onclick="openPaymentModal()">💵 <?= htmlspecialchars(t('record_payment')) ?></button>
                <button class="btn btn-soft btn-sm" onclick="openExpenseModal()">💸 <?= htmlspecialchars(t('add_expense')) ?></button>
                <?php endif; ?>
                <button class="btn btn-outline btn-sm" onclick="printMonthlyReport()">🖨️ <?= htmlspecialchars(t('print_report')) ?></button>
                <button class="btn btn-outline btn-sm" onclick="exportCsv()">📥 <?= htmlspecialchars(t('export_csv')) ?></button>
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-box">
                <div class="kpi-label"><?= htmlspecialchars(t('total_dispatched')) ?></div>
                <div class="kpi-val" id="kpiDispatched">Rs. 0</div>
            </div>
            <div class="kpi-box">
                <div class="kpi-label"><?= htmlspecialchars(t('total_paid')) ?></div>
                <div class="kpi-val" id="kpiPaid" style="color:var(--accent);">Rs. 0</div>
            </div>
            <div class="kpi-box">
                <div class="kpi-label"><?= htmlspecialchars(t('total_returns')) ?></div>
                <div class="kpi-val" id="kpiReturns" style="color:var(--warn);">Rs. 0</div>
            </div>
            <div class="kpi-box">
                <div class="kpi-label"><?= htmlspecialchars(t('net_balance')) ?></div>
                <div class="kpi-val" id="kpiBalance" style="color:var(--primary);">Rs. 0</div>
            </div>
            <?php if ($isKarkhana): ?>
            <div class="kpi-box">
                <div class="kpi-label"><?= htmlspecialchars(t('total_expenses')) ?></div>
                <div class="kpi-val" id="kpiExpenses" style="color:var(--danger);">Rs. 0</div>
            </div>
            <div class="kpi-box">
                <div class="kpi-label"><?= htmlspecialchars(t('net_cash_profit')) ?></div>
                <div class="kpi-val" id="kpiNetCash" style="color:var(--accent);">Rs. 0</div>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($isKarkhana): ?>
        <div class="card">
            <h3 class="section-title"><?= $lang === 'ur' ? 'برانچ کے حساب سے خلاصہ' : 'Branch-Wise Summary' ?></h3>
            <div id="hisabBranchSummary"></div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px;">
                <h3 class="section-title" style="margin:0;">📒 <?= htmlspecialchars(t('branch_ledger')) ?></h3>
                <button class="btn btn-outline btn-sm" onclick="printLedger()">🖨️ <?= htmlspecialchars(t('print_ledger')) ?></button>
            </div>
            <div id="hisabLedger"></div>
        </div>

        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px;">
                <h3 class="section-title" style="margin:0;">🔍 <?= htmlspecialchars(t('item_dispatch_log')) ?></h3>
                <button class="btn btn-outline btn-sm" onclick="printItemLog()">🖨️ <?= htmlspecialchars(t('print_report')) ?></button>
            </div>
            <select id="logItemFilter" class="select" onchange="loadItemLog()">
                <option value="0"><?= htmlspecialchars(t('all_items_opt')) ?></option>
            </select>
            <div id="hisabItemLog"></div>
        </div>

        <div class="card">
            <h3 class="section-title">📦 <?= htmlspecialchars(t('item_breakdown')) ?></h3>
            <div id="hisabItemBreakdown"></div>
        </div>

        <div class="card">
            <h3 class="section-title">💵 <?= $lang === 'ur' ? 'وصولی واؤچر اور واپسی' : 'Payment Vouchers & Returns' ?></h3>
            <div id="hisabTransactions"></div>
        </div>

        <?php if ($isKarkhana): ?>
        <div class="card">
            <h3 class="section-title">💸 <?= htmlspecialchars(t('expense_list')) ?></h3>
            <div id="hisabExpenses"></div>
        </div>
        <?php endif; ?>
    </section>

    <?php if ($isKarkhana): ?>
    <!-- TAB 5 (KARKHANA): ITEMS & RATE LIST -->
    <section id="tab-items" class="tab-panel">
        <div class="card" style="padding:10px 12px; display:flex; justify-content:space-between; align-items:center;">
            <h2 class="section-title" style="margin:0;">🥐 <?= htmlspecialchars(t('manage_items')) ?></h2>
            <button class="btn btn-primary btn-sm" onclick="openItemModal()">+ <?= htmlspecialchars(t('add_item')) ?></button>
        </div>
        <div id="catalogManageList"></div>
    </section>
    <?php endif; ?>

</main>

<?php if (!$isKarkhana): ?>
<div id="floatingCart" class="floating-cart hidden">
    <div class="cart-summary">
        <strong id="cartCountText">0 <?= htmlspecialchars(t('items_selected')) ?></strong>
        <span id="cartTotalText" class="ltr-num">Rs. 0</span>
    </div>
    <button type="button" class="btn-send-order" onclick="submitOrder()">🚀 <?= htmlspecialchars(t('send_order_btn')) ?></button>
</div>
<?php endif; ?>

<!-- Bottom Navigation Bar -->
<nav class="bottom-nav">
    <?php if (!$isKarkhana): ?>
    <button class="nav-tab active" onclick="switchTab('new_order', this)">
        <span class="nav-ico">🛒</span>
        <span><?= htmlspecialchars(t('nav_order')) ?></span>
    </button>
    <?php endif; ?>

    <button class="nav-tab <?= $isKarkhana ? 'active' : '' ?>" onclick="switchTab('orders', this)">
        <span class="nav-ico">📦</span>
        <span><?= htmlspecialchars(t('nav_orders')) ?></span>
    </button>

    <?php if ($isKarkhana): ?>
    <button class="nav-tab" onclick="switchTab('production', this)">
        <span class="nav-ico">👨‍🍳</span>
        <span><?= htmlspecialchars(t('nav_production')) ?></span>
    </button>
    <?php endif; ?>

    <button class="nav-tab" onclick="switchTab('hisab', this)">
        <span class="nav-ico">📊</span>
        <span><?= htmlspecialchars(t('nav_hisab')) ?></span>
    </button>

    <?php if ($isKarkhana): ?>
    <button class="nav-tab" onclick="switchTab('items', this)">
        <span class="nav-ico">🥐</span>
        <span><?= htmlspecialchars(t('nav_items')) ?></span>
    </button>
    <?php endif; ?>
</nav>

<!-- Dispatch Modal (Karkhana) -->
<div id="dispatchModal" class="modal-backdrop">
    <div class="modal-sheet">
        <div class="modal-head">
            <h3 class="section-title" style="margin:0;">🚚 <?= htmlspecialchars(t('dispatch_now')) ?></h3>
            <button class="btn btn-outline btn-sm" onclick="closeModal('dispatchModal')"><?= htmlspecialchars(t('cancel')) ?></button>
        </div>
        <div id="dispatchModalBody"></div>
    </div>
</div>

<!-- Payment / Return Voucher Modal (Karkhana) -->
<div id="paymentModal" class="modal-backdrop">
    <div class="modal-sheet">
        <div class="modal-head">
            <h3 class="section-title" style="margin:0;">💵 <?= htmlspecialchars(t('record_payment')) ?></h3>
            <button class="btn btn-outline btn-sm" onclick="closeModal('paymentModal')"><?= htmlspecialchars(t('cancel')) ?></button>
        </div>
        <form onsubmit="savePayment(event)">
            <label class="muted"><?= htmlspecialchars(t('select_branch')) ?></label>
            <select id="payBranch" class="select" required>
                <?php foreach ($branches as $b): ?>
                <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars(lf($b, 'name')) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="muted"><?= $lang === 'ur' ? 'قسم' : 'Type' ?></label>
            <select id="payType" class="select">
                <option value="payment"><?= $lang === 'ur' ? 'کیش / بینک وصولی (Payment)' : 'Payment Received' ?></option>
                <option value="return"><?= $lang === 'ur' ? 'واپسی / خرابی (Return)' : 'Return / Wastage' ?></option>
            </select>
            <label class="muted"><?= $lang === 'ur' ? 'رقم (Rs.)' : 'Amount (Rs.)' ?></label>
            <input type="number" id="payAmount" class="input ltr-input" min="1" step="any" required>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <div>
                    <label class="muted"><?= htmlspecialchars(t('payment_method')) ?></label>
                    <select id="payMethod" class="select">
                        <option value="cash"><?= $lang === 'ur' ? 'نقد (Cash)' : 'Cash' ?></option>
                        <option value="bank"><?= $lang === 'ur' ? 'بینک ٹرانسفر' : 'Bank' ?></option>
                        <option value="easypaisa">Easypaisa</option>
                        <option value="jazzcash">JazzCash</option>
                    </select>
                </div>
                <div>
                    <label class="muted"><?= $lang === 'ur' ? 'تاریخ' : 'Date' ?></label>
                    <input type="date" id="payDate" class="input ltr-input" value="<?= $today ?>" required>
                </div>
            </div>
            <label class="muted"><?= $lang === 'ur' ? 'وصول کنندہ / تفصیل' : 'Received By / Note' ?></label>
            <input type="text" id="payNote" class="input" placeholder="<?= $lang === 'ur' ? 'مثلاً ہفتہ وار کیش' : 'e.g. Weekly cash' ?>">
            <button type="submit" class="btn btn-accent btn-block"><?= htmlspecialchars(t('save')) ?></button>
        </form>
    </div>
</div>

<!-- Expense Modal (Karkhana) -->
<div id="expenseModal" class="modal-backdrop">
    <div class="modal-sheet">
        <div class="modal-head">
            <h3 class="section-title" style="margin:0;">💸 <?= htmlspecialchars(t('add_expense')) ?></h3>
            <button class="btn btn-outline btn-sm" onclick="closeModal('expenseModal')"><?= htmlspecialchars(t('cancel')) ?></button>
        </div>
        <form onsubmit="saveExpense(event)">
            <label class="muted"><?= $lang === 'ur' ? 'خرچے کی قسم' : 'Expense Category' ?></label>
            <select id="expCat" class="select">
                <option value="raw_material"><?= $lang === 'ur' ? '🌾 آٹا / چینی / گھی / خام مال' : 'Raw Material (Flour/Sugar)' ?></option>
                <option value="salaries"><?= $lang === 'ur' ? '👷 مزدوری / اسٹاف تنخواہ' : 'Staff Salaries / Wages' ?></option>
                <option value="utilities"><?= $lang === 'ur' ? '⚡ بجلی / گیس بل' : 'Electricity & Gas' ?></option>
                <option value="fuel"><?= $lang === 'ur' ? '⛽ گاڑی ڈیزل / پٹرول' : 'Delivery Fuel' ?></option>
                <option value="packaging"><?= $lang === 'ur' ? '📦 پیکنگ / ڈبے' : 'Packaging & Boxes' ?></option>
                <option value="other"><?= $lang === 'ur' ? '📝 دیگر اخراجات' : 'Other Expense' ?></option>
            </select>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <div>
                    <label class="muted"><?= $lang === 'ur' ? 'رقم (Rs.)' : 'Amount (Rs.)' ?></label>
                    <input type="number" id="expAmount" class="input ltr-input" min="1" step="any" required>
                </div>
                <div>
                    <label class="muted"><?= $lang === 'ur' ? 'تاریخ' : 'Date' ?></label>
                    <input type="date" id="expDate" class="input ltr-input" value="<?= $today ?>" required>
                </div>
            </div>
            <label class="muted"><?= $lang === 'ur' ? 'ادائیگی کس کو کی' : 'Paid To' ?></label>
            <input type="text" id="expPaidTo" class="input" placeholder="<?= $lang === 'ur' ? 'مثلاً فلور ملز / اسٹاف' : 'e.g. Flour Mill / Staff' ?>">
            <label class="muted"><?= $lang === 'ur' ? 'تفصیل / نوٹ' : 'Note' ?></label>
            <input type="text" id="expNote" class="input" placeholder="<?= $lang === 'ur' ? 'تفصیل لکھیں...' : 'Details...' ?>">
            <button type="submit" class="btn btn-primary btn-block"><?= htmlspecialchars(t('save')) ?></button>
        </form>
    </div>
</div>

<!-- Add/Edit Item Modal (Karkhana) -->
<div id="itemModal" class="modal-backdrop">
    <div class="modal-sheet">
        <div class="modal-head">
            <h3 class="section-title" style="margin:0;">🥐 <?= htmlspecialchars(t('add_item')) ?></h3>
            <button class="btn btn-outline btn-sm" onclick="closeModal('itemModal')"><?= htmlspecialchars(t('cancel')) ?></button>
        </div>
        <form onsubmit="saveCatalogItem(event)">
            <input type="hidden" id="editItemId" value="0">
            <label class="muted"><?= $lang === 'ur' ? 'کیٹیگری' : 'Category' ?></label>
            <select id="editItemCat" class="select">
                <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>"><?= htmlspecialchars($cat['icon'] . ' ' . lf($cat, 'name')) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="muted"><?= $lang === 'ur' ? 'نام (اردو)' : 'Name (Urdu)' ?></label>
            <input type="text" id="editItemUr" class="input" required>
            <label class="muted"><?= $lang === 'ur' ? 'نام (انگریزی)' : 'Name (English)' ?></label>
            <input type="text" id="editItemEn" class="input">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <div>
                    <label class="muted"><?= $lang === 'ur' ? 'یونٹ (مثلاً عدد / کلو)' : 'Unit (Ur)' ?></label>
                    <input type="text" id="editUnitUr" class="input" value="عدد">
                </div>
                <div>
                    <label class="muted"><?= $lang === 'ur' ? 'ریٹ (Rs.)' : 'Rate (Rs.)' ?></label>
                    <input type="number" id="editRate" class="input ltr-input" min="1" step="any" required>
                </div>
            </div>
            <label style="display:flex; align-items:center; gap:8px; margin-bottom:12px;">
                <input type="checkbox" id="editEssential" checked>
                <span><?= htmlspecialchars(t('essentials')) ?></span>
            </label>
            <button type="submit" class="btn btn-primary btn-block"><?= htmlspecialchars(t('save')) ?></button>
        </form>
    </div>
</div>

<script>
const LANG = <?= json_encode($lang) ?>;
const IS_KARKHANA = <?= $isKarkhana ? 'true' : 'false' ?>;
const L = {
    pending: <?= json_encode(t('pending')) ?>,
    preparing: <?= json_encode(t('preparing')) ?>,
    dispatched: <?= json_encode(t('dispatched')) ?>,
    delivered: <?= json_encode(t('delivered')) ?>,
    cancelled: <?= json_encode(t('cancelled')) ?>,
    itemsSelected: <?= json_encode(t('items_selected')) ?>,
    orderSentOk: <?= json_encode(t('order_sent_ok')) ?>,
    startPreparing: <?= json_encode(t('start_preparing')) ?>,
    dispatchNow: <?= json_encode(t('dispatch_now')) ?>,
    markDelivered: <?= json_encode(t('mark_delivered')) ?>,
    printSlip: <?= json_encode(t('print_slip')) ?>
};

let catalogItems = [];
let cart = {};
let activeCat = 0;
let activeOrderStatus = '';
let cachedOrders = [];

function showToast(msg) {
    const el = document.getElementById('toast');
    el.textContent = msg;
    el.classList.add('show');
    setTimeout(() => el.classList.remove('show'), 2600);
}

function fmtRs(val) {
    return 'Rs. ' + Number(val || 0).toLocaleString('en-US', {maximumFractionDigits: 0});
}

function esc(s) {
    const d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
}

function lf(obj, base) {
    return obj[base + '_' + LANG] || obj[base + '_ur'] || obj[base + '_en'] || '';
}

function switchTab(tab, btn) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.nav-tab').forEach(b => b.classList.remove('active'));
    const panel = document.getElementById('tab-' + tab);
    if (panel) panel.classList.add('active');
    if (btn) btn.classList.add('active');

    const fc = document.getElementById('floatingCart');
    if (fc) {
        if (tab === 'new_order') updateFloatingCart();
        else fc.classList.add('hidden');
    }

    if (tab === 'orders') loadOrders();
    if (tab === 'production') loadProduction();
    if (tab === 'hisab') loadHisab();
    if (tab === 'items') renderCatalogManage();
}

async function initApp() {
    const res = await fetch('api/catalog.php?action=list');
    const data = await res.json();
    if (data.ok) {
        catalogItems = data.items || [];
        const logSel = document.getElementById('logItemFilter');
        if (logSel) {
            logSel.innerHTML = `<option value="0"><?= htmlspecialchars(t('all_items_opt')) ?></option>` +
                catalogItems.map(it => `<option value="${it.id}">${esc(it.cat_icon)} ${esc(lf(it, 'name'))}</option>`).join('');
        }
        if (!IS_KARKHANA) renderOrderCatalog();
        else renderCatalogManage();
    }
    loadOrders();
}

function selectCat(catId, btn) {
    activeCat = catId;
    document.querySelectorAll('#catChips .chip').forEach(c => c.classList.remove('active'));
    btn.classList.add('active');
    renderOrderCatalog();
}

function renderOrderCatalog() {
    const container = document.getElementById('orderCatalogList');
    if (!container) return;
    const q = (document.getElementById('itemSearch')?.value || '').trim().toLowerCase();

    const filtered = catalogItems.filter(it => {
        if (Number(it.is_active) !== 1) return false;
        if (activeCat === -1 && Number(it.is_daily_essential) !== 1) return false;
        if (activeCat > 0 && Number(it.category_id) !== activeCat) return false;
        if (q) {
            const hay = (it.name_ur + ' ' + it.name_en).toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });

    if (filtered.length === 0) {
        container.innerHTML = `<div class="card muted" style="text-align:center;">${LANG === 'ur' ? 'کوئی آئٹم نہیں ملا' : 'No items found'}</div>`;
        return;
    }

    container.innerHTML = filtered.map(it => {
        const id = Number(it.id);
        const qty = cart[id] || 0;
        const unit = LANG === 'ur' ? it.unit_ur : it.unit_en;
        return `
        <div class="item-card ${qty > 0 ? 'selected' : ''}">
            <div class="item-info">
                <div class="item-name">${esc(it.cat_icon)} ${esc(lf(it, 'name'))}</div>
                <div class="item-meta"><span class="ltr-num">${fmtRs(it.rate)}</span> / ${esc(unit)}</div>
            </div>
            <div class="qty-stepper">
                <button type="button" class="qty-btn" onclick="changeQty(${id}, -1)">−</button>
                <input type="number" class="qty-input" min="0" step="1" value="${qty}" onchange="setQty(${id}, this.value)">
                <button type="button" class="qty-btn plus" onclick="changeQty(${id}, 1)">+</button>
            </div>
        </div>`;
    }).join('');

    updateFloatingCart();
}

function changeQty(id, delta) {
    const next = Math.max(0, (Number(cart[id]) || 0) + delta);
    if (next === 0) delete cart[id];
    else cart[id] = next;
    renderOrderCatalog();
}

function setQty(id, val) {
    const n = Math.max(0, Number(val) || 0);
    if (n === 0) delete cart[id];
    else cart[id] = n;
    renderOrderCatalog();
}

function clearCart() {
    cart = {};
    renderOrderCatalog();
}

function updateFloatingCart() {
    const fc = document.getElementById('floatingCart');
    if (!fc) return;
    const orderTabActive = document.getElementById('tab-new_order')?.classList.contains('active');
    const ids = Object.keys(cart);
    if (!orderTabActive || ids.length === 0) {
        fc.classList.add('hidden');
        return;
    }
    let totalAmt = 0;
    ids.forEach(id => {
        const it = catalogItems.find(x => Number(x.id) === Number(id));
        if (it) totalAmt += Number(cart[id]) * Number(it.rate);
    });
    document.getElementById('cartCountText').textContent = `${ids.length} ${L.itemsSelected}`;
    document.getElementById('cartTotalText').textContent = fmtRs(totalAmt);
    fc.classList.remove('hidden');
}

async function repeatLastOrder() {
    const res = await fetch('api/orders.php?action=last_order');
    const data = await res.json();
    if (!data.ok || !data.items || data.items.length === 0) {
        showToast(LANG === 'ur' ? 'پچھلا آرڈر موجود نہیں' : 'No previous order found');
        return;
    }
    cart = {};
    data.items.forEach(x => {
        if (x.qty > 0) cart[Number(x.item_id)] = Number(x.qty);
    });
    renderOrderCatalog();
    showToast(LANG === 'ur' ? 'کل والا آرڈر لوڈ ہو گیا!' : 'Last order loaded!');
}

async function submitOrder() {
    const items = Object.keys(cart).map(id => ({item_id: Number(id), qty: Number(cart[id])}));
    if (items.length === 0) return;

    const note = document.getElementById('orderNote')?.value || '';
    const res = await fetch('api/orders.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'create', items, notes: note})
    });
    const data = await res.json();
    if (data.ok) {
        cart = {};
        if (document.getElementById('orderNote')) document.getElementById('orderNote').value = '';
        renderOrderCatalog();
        showToast(L.orderSentOk + ' (' + data.order_no + ')');
        loadOrders();
    } else {
        showToast(data.error || 'Error');
    }
}

function filterOrders(status, btn) {
    activeOrderStatus = status;
    btn.parentElement.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
    btn.classList.add('active');
    loadOrders();
}

async function loadOrders() {
    const bFilter = document.getElementById('ordersBranchFilter')?.value || 0;
    const res = await fetch(`api/orders.php?action=list&status=${encodeURIComponent(activeOrderStatus)}&branch_id=${bFilter}`);
    const data = await res.json();
    const el = document.getElementById('ordersList');
    if (!el) return;
    if (!data.ok || !data.orders.length) {
        el.innerHTML = `<div class="card muted" style="text-align:center;">${LANG === 'ur' ? 'کوئی آرڈر نہیں ملا' : 'No orders found'}</div>`;
        return;
    }
    cachedOrders = data.orders;
    el.innerHTML = data.orders.map(o => {
        const bName = LANG === 'ur' ? o.branch_name_ur : o.branch_name_en;
        const stLabel = L[o.status] || o.status;
        const amt = Number(o.dispatched_amount) > 0 ? o.dispatched_amount : o.total_amount;
        const itemsHtml = (o.items || []).map(it => {
            const unit = LANG === 'ur' ? it.unit_ur : it.unit_en;
            const qShow = (o.status === 'dispatched' || o.status === 'delivered')
                ? `${Number(it.dispatched_qty)} ${esc(unit)}`
                : `${Number(it.requested_qty)} ${esc(unit)}`;
            return `<div class="kv-row"><span>${esc(lf(it, 'name'))}</span><span class="ltr-num">${qShow}</span></div>`;
        }).join('');

        let actionsHtml = `<a class="btn btn-outline btn-sm" href="print_slip.php?order_id=${o.id}" target="_blank">🖨️ ${esc(L.printSlip)}</a>`;
        if (IS_KARKHANA) {
            if (o.status === 'pending') {
                actionsHtml += ` <button class="btn btn-soft btn-sm" onclick="updateOrderStatus(${o.id}, 'preparing')">👨‍🍳 ${esc(L.startPreparing)}</button>`;
            }
            if (o.status === 'pending' || o.status === 'preparing') {
                actionsHtml += ` <button class="btn btn-accent btn-sm" onclick="openDispatchModal(${o.id})">🚚 ${esc(L.dispatchNow)}</button>`;
            }
        } else {
            if (o.status === 'dispatched') {
                actionsHtml += ` <button class="btn btn-accent btn-sm" onclick="updateOrderStatus(${o.id}, 'delivered')">✅ ${esc(L.markDelivered)}</button>`;
            }
        }

        return `
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; margin-bottom:6px;">
                <div>
                    <div style="font-weight:700; font-size:0.98rem;">🏪 ${esc(bName)}</div>
                    <div class="muted ltr-num">${esc(o.order_no)} • ${esc(o.order_date)}</div>
                </div>
                <div style="text-align:end;">
                    <span class="badge badge-${esc(o.status)}">${esc(stLabel)}</span>
                    <div class="ltr-num" style="margin-top:4px; font-size:0.92rem;">${fmtRs(amt)}</div>
                </div>
            </div>
            ${o.notes ? `<div class="muted" style="background:var(--bg); padding:5px 8px; border-radius:8px; margin-bottom:6px;">📝 ${esc(o.notes)}</div>` : ''}
            <div style="margin-bottom:8px;">${itemsHtml}</div>
            <div class="action-strip" style="margin-bottom:0;">${actionsHtml}</div>
        </div>`;
    }).join('');
}

async function updateOrderStatus(orderId, status) {
    const res = await fetch('api/orders.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'update_status', order_id: orderId, status})
    });
    const data = await res.json();
    if (data.ok) {
        showToast(LANG === 'ur' ? 'اسٹیٹس اپڈیٹ ہو گیا!' : 'Status updated!');
        loadOrders();
    } else {
        showToast(data.error || 'Error');
    }
}

function openDispatchModal(orderId) {
    const o = cachedOrders.find(x => Number(x.id) === Number(orderId));
    if (!o) return;
    const bName = LANG === 'ur' ? o.branch_name_ur : o.branch_name_en;
    const rows = (o.items || []).map(it => `
        <div class="kv-row">
            <span style="flex:1;">${esc(lf(it, 'name'))} <small class="muted">(${Number(it.requested_qty)})</small></span>
            <input type="number" class="qty-input dispatch-qty-input" data-line-id="${it.id}" value="${Number(it.requested_qty)}" min="0" step="any">
        </div>
    `).join('');

    document.getElementById('dispatchModalBody').innerHTML = `
        <div class="muted" style="margin-bottom:8px;">🏪 ${esc(bName)} • <span class="ltr-num">${esc(o.order_no)}</span></div>
        <div style="margin-bottom:12px;">${rows}</div>
        <button class="btn btn-accent btn-block" onclick="confirmDispatch(${o.id})">✅ ${esc(L.dispatchNow)}</button>
    `;
    document.getElementById('dispatchModal').classList.add('open');
}

async function confirmDispatch(orderId) {
    const dispatched_qty = {};
    document.querySelectorAll('.dispatch-qty-input').forEach(inp => {
        dispatched_qty[inp.dataset.lineId] = Number(inp.value) || 0;
    });
    const res = await fetch('api/orders.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'update_status', order_id: orderId, status: 'dispatched', dispatched_qty})
    });
    const data = await res.json();
    if (data.ok) {
        closeModal('dispatchModal');
        showToast(LANG === 'ur' ? 'آرڈر روانہ (Dispatched) ہو گیا!' : 'Order dispatched!');
        loadOrders();
    }
}

async function loadProduction() {
    const res = await fetch('api/orders.php?action=production');
    const data = await res.json();
    const el = document.getElementById('productionList');
    if (!el) return;
    if (!data.ok || !data.production.length) {
        el.innerHTML = `<div class="card muted" style="text-align:center;">${LANG === 'ur' ? 'ابھی کوئی پینڈنگ آرڈر نہیں' : 'No pending production demand'}</div>`;
        return;
    }
    el.innerHTML = data.production.map(p => {
        const unit = LANG === 'ur' ? p.unit_ur : p.unit_en;
        const brTags = (p.branches || []).map(b =>
            `<span class="badge" style="background:var(--bg); color:var(--text); border:1px solid var(--border);">${esc(lf(b, 'name'))}: <b class="ltr-num">${Number(b.qty)}</b></span>`
        ).join(' ');
        return `
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:6px;">
                <div style="font-weight:700; font-size:0.98rem;">${esc(p.icon)} ${esc(lf(p, 'name'))}</div>
                <div class="badge badge-pending ltr-num" style="font-size:0.92rem;">${Number(p.total_qty)} ${esc(unit)}</div>
            </div>
            <div style="display:flex; flex-wrap:wrap; gap:5px;">${brTags}</div>
        </div>`;
    }).join('');
}

async function loadHisab() {
    const bId = document.getElementById('hisabBranch')?.value || 0;
    const from = document.getElementById('hisabFrom').value;
    const to = document.getElementById('hisabTo').value;
    const res = await fetch(`api/reports.php?action=hisab&branch_id=${bId}&from=${from}&to=${to}`);
    const data = await res.json();
    if (!data.ok) return;

    const s = data.summary;
    document.getElementById('kpiDispatched').textContent = fmtRs(s.total_dispatched);
    document.getElementById('kpiPaid').textContent = fmtRs(s.total_paid);
    document.getElementById('kpiReturns').textContent = fmtRs(s.total_returns);
    document.getElementById('kpiBalance').textContent = fmtRs(s.net_balance);
    if (document.getElementById('kpiExpenses')) {
        document.getElementById('kpiExpenses').textContent = fmtRs(s.total_expenses);
    }
    if (document.getElementById('kpiNetCash')) {
        const nc = Number(s.net_cash || 0);
        const elNc = document.getElementById('kpiNetCash');
        elNc.textContent = fmtRs(nc);
        elNc.style.color = nc >= 0 ? 'var(--accent)' : 'var(--danger)';
    }

    const bEl = document.getElementById('hisabBranchSummary');
    if (bEl) {
        bEl.innerHTML = (data.branch_summary || []).map(b => `
            <div class="kv-row">
                <div>
                    <div style="font-weight:700;">${esc(lf(b, 'name'))}</div>
                    <div class="muted ltr-num">${LANG === 'ur' ? 'مال:' : 'Sent:'} ${fmtRs(b.dispatched)} | ${LANG === 'ur' ? 'وصول:' : 'Paid:'} ${fmtRs(b.paid)}</div>
                </div>
                <div class="ltr-num" style="color:${Number(b.balance) > 0 ? 'var(--primary)' : 'var(--accent)'};">${fmtRs(b.balance)}</div>
            </div>
        `).join('') || `<div class="muted">-</div>`;
    }

    const iEl = document.getElementById('hisabItemBreakdown');
    if (iEl) {
        iEl.innerHTML = (data.item_breakdown || []).map(it => {
            const unit = LANG === 'ur' ? it.unit_ur : it.unit_en;
            return `
            <div class="kv-row">
                <div>
                    <div style="font-weight:600;">${esc(lf(it, 'name'))}</div>
                    <div class="muted ltr-num">${Number(it.total_qty)} ${esc(unit)}</div>
                </div>
                <div class="ltr-num">${fmtRs(it.total_amount)}</div>
            </div>`;
        }).join('') || `<div class="muted">${LANG === 'ur' ? 'اس تاریخ میں کوئی مال نہیں گیا' : 'No dispatches in this range'}</div>`;
    }

    const tEl = document.getElementById('hisabTransactions');
    if (tEl) {
        tEl.innerHTML = (data.transactions || []).map(tx => `
            <div class="kv-row">
                <div style="min-width:0; flex:1;">
                    <div style="font-weight:600;">${tx.txn_type === 'payment' ? '💵' : '↩️'} ${esc(lf(tx, 'branch_name'))}</div>
                    <div class="muted ltr-num">${esc(tx.voucher_no || '')} • ${esc(tx.txn_date)} (${esc(tx.payment_method || 'cash')})</div>
                    ${tx.note ? `<div class="muted">${esc(tx.note)}</div>` : ''}
                </div>
                <div style="text-align:end; flex-shrink:0;">
                    <div class="ltr-num" style="color:${tx.txn_type === 'payment' ? 'var(--accent)' : 'var(--warn)'};">${fmtRs(tx.amount)}</div>
                    <a class="btn btn-outline btn-sm" style="margin-top:4px; padding:3px 8px; font-size:0.74rem;" href="print_slip.php?mode=voucher&voucher_id=${tx.id}" target="_blank">🖨️ <?= htmlspecialchars(t('voucher_print')) ?></a>
                </div>
            </div>
        `).join('') || `<div class="muted">-</div>`;
    }

    const eEl = document.getElementById('hisabExpenses');
    if (eEl) {
        const expCatLabels = {
            raw_material: LANG === 'ur' ? '🌾 خام مال' : '🌾 Raw Material',
            salaries: LANG === 'ur' ? '👷 مزدوری' : '👷 Salaries',
            utilities: LANG === 'ur' ? '⚡ بجلی/گیس' : '⚡ Utilities',
            fuel: LANG === 'ur' ? '⛽ فیول' : '⛽ Fuel',
            packaging: LANG === 'ur' ? '📦 پیکنگ' : '📦 Packaging',
            other: LANG === 'ur' ? '📝 دیگر' : '📝 Other'
        };
        eEl.innerHTML = (data.expenses || []).map(ex => `
            <div class="kv-row">
                <div style="min-width:0; flex:1;">
                    <div style="font-weight:600;">${expCatLabels[ex.category] || esc(ex.category)} ${ex.paid_to ? '— ' + esc(ex.paid_to) : ''}</div>
                    <div class="muted ltr-num">${esc(ex.voucher_no || '')} • ${esc(ex.expense_date)}</div>
                    ${ex.note ? `<div class="muted">${esc(ex.note)}</div>` : ''}
                </div>
                <div style="text-align:end; flex-shrink:0;">
                    <div class="ltr-num" style="color:var(--danger);">${fmtRs(ex.amount)}</div>
                    <button class="btn btn-outline btn-sm" style="margin-top:4px; padding:2px 7px; font-size:0.72rem;" onclick="deleteExpense(${ex.id})">🗑️</button>
                </div>
            </div>
        `).join('') || `<div class="muted">-</div>`;
    }

    loadLedger(bId, from, to);
    loadItemLog();
}

async function loadItemLog() {
    const el = document.getElementById('hisabItemLog');
    if (!el) return;
    const bId = document.getElementById('hisabBranch')?.value || 0;
    const itemId = document.getElementById('logItemFilter')?.value || 0;
    const from = document.getElementById('hisabFrom').value;
    const to = document.getElementById('hisabTo').value;

    const res = await fetch(`api/reports.php?action=item_log&branch_id=${bId}&item_id=${itemId}&from=${from}&to=${to}`);
    const data = await res.json();
    if (!data.ok) return;

    const sumBar = `
        <div class="kv-row" style="background:var(--bg); padding:6px 8px; border-radius:8px; margin-bottom:4px;">
            <span style="font-weight:700;">${LANG === 'ur' ? 'کل تعداد / رقم:' : 'Total Qty / Amount:'}</span>
            <span class="ltr-num">${Number(data.total_qty)} — ${fmtRs(data.total_amount)}</span>
        </div>`;

    const rowsHtml = (data.rows || []).map(r => {
        const bName = LANG === 'ur' ? r.branch_ur : r.branch_en;
        const iName = LANG === 'ur' ? r.item_ur : r.item_en;
        const unit = LANG === 'ur' ? r.unit_ur : r.unit_en;
        return `
        <div class="kv-row">
            <div style="min-width:0; flex:1;">
                <div style="font-weight:600;">${esc(iName)}</div>
                <div class="muted ltr-num">${esc(r.order_date)} • 🏪 ${esc(bName)} • <a href="print_slip.php?mode=order&order_id=${r.order_id}" target="_blank" style="color:inherit;">${esc(r.order_no)}</a></div>
            </div>
            <div style="text-align:end; flex-shrink:0;">
                <div class="ltr-num">${Number(r.dispatched_qty)} ${esc(unit)}</div>
                <div class="muted ltr-num" style="font-size:0.78rem;">${fmtRs(r.line_total)}</div>
            </div>
        </div>`;
    }).join('') || `<div class="muted" style="padding:6px 0;">${LANG === 'ur' ? 'کوئی ریکارڈ نہیں ملا' : 'No dispatch records found'}</div>`;

    el.innerHTML = sumBar + rowsHtml;
}

function printItemLog() {
    const bId = document.getElementById('hisabBranch')?.value || 0;
    const itemId = document.getElementById('logItemFilter')?.value || 0;
    const from = document.getElementById('hisabFrom').value;
    const to = document.getElementById('hisabTo').value;
    window.open(`print_slip.php?mode=item_log&branch_id=${bId}&item_id=${itemId}&from=${from}&to=${to}`, '_blank');
}

async function loadLedger(bId, from, to) {
    const lEl = document.getElementById('hisabLedger');
    if (!lEl) return;
    const res = await fetch(`api/reports.php?action=ledger&branch_id=${bId}&from=${from}&to=${to}`);
    const data = await res.json();
    if (!data.ok) return;

    const openHtml = `
        <div class="kv-row" style="background:var(--bg); padding:6px 8px; border-radius:8px; margin-bottom:4px;">
            <span style="font-weight:700;"><?= htmlspecialchars(t('opening_balance')) ?></span>
            <span class="ltr-num">${fmtRs(data.opening_balance)}</span>
        </div>`;

    const rowsHtml = (data.entries || []).map(en => {
        const isBill = en.type === 'bill';
        const icon = isBill ? '📦' : (en.type === 'return' ? '↩️' : '💵');
        const bName = LANG === 'ur' ? en.branch_ur : en.branch_en;
        const amtStr = isBill
            ? `<span style="color:var(--primary);">+${fmtRs(en.debit)}</span>`
            : `<span style="color:var(--accent);">−${fmtRs(en.credit)}</span>`;
        const slipUrl = isBill
            ? `print_slip.php?mode=order&order_id=${en.ref_id}`
            : `print_slip.php?mode=voucher&voucher_id=${en.ref_id}`;
        return `
        <div class="kv-row">
            <div style="min-width:0; flex:1;">
                <div style="font-weight:600;">${icon} <a href="${slipUrl}" target="_blank" style="color:inherit; text-decoration:underline;">${esc(en.ref_no)}</a> ${Number(bId) === 0 ? '• ' + esc(bName) : ''}</div>
                <div class="muted ltr-num">${esc(en.date)}${en.note ? ' • ' + esc(en.note) : ''}</div>
            </div>
            <div style="text-align:end; flex-shrink:0;">
                <div class="ltr-num">${amtStr}</div>
                <div class="muted ltr-num" style="font-size:0.76rem;"><?= $lang === 'ur' ? 'بقایا:' : 'Bal:' ?> ${fmtRs(en.balance)}</div>
            </div>
        </div>`;
    }).join('') || `<div class="muted" style="padding:6px 0;">${LANG === 'ur' ? 'اس مدت میں کوئی اندراج نہیں' : 'No ledger entries in this period'}</div>`;

    const closeHtml = `
        <div class="kv-row" style="background:var(--primary-soft); padding:7px 8px; border-radius:8px; margin-top:4px;">
            <span style="font-weight:700; color:var(--primary);"><?= htmlspecialchars(t('closing_balance')) ?></span>
            <span class="ltr-num" style="color:var(--primary);">${fmtRs(data.closing_balance)}</span>
        </div>`;

    lEl.innerHTML = openHtml + rowsHtml + closeHtml;
}

function printLedger() {
    const bId = document.getElementById('hisabBranch')?.value || 0;
    const from = document.getElementById('hisabFrom').value;
    const to = document.getElementById('hisabTo').value;
    window.open(`print_slip.php?mode=ledger&branch_id=${bId}&from=${from}&to=${to}`, '_blank');
}

function openPaymentModal() {
    document.getElementById('paymentModal').classList.add('open');
}

async function savePayment(e) {
    e.preventDefault();
    const payload = {
        action: 'add_payment',
        branch_id: document.getElementById('payBranch').value,
        txn_type: document.getElementById('payType').value,
        payment_method: document.getElementById('payMethod').value,
        amount: document.getElementById('payAmount').value,
        txn_date: document.getElementById('payDate').value,
        note: document.getElementById('payNote').value
    };
    const res = await fetch('api/reports.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.ok) {
        closeModal('paymentModal');
        document.getElementById('payAmount').value = '';
        document.getElementById('payNote').value = '';
        showToast((LANG === 'ur' ? 'واؤچر محفوظ ہو گیا: ' : 'Voucher saved: ') + (data.voucher_no || ''));
        loadHisab();
    }
}

function openExpenseModal() {
    document.getElementById('expenseModal').classList.add('open');
}

async function saveExpense(e) {
    e.preventDefault();
    const payload = {
        action: 'add_expense',
        category: document.getElementById('expCat').value,
        amount: document.getElementById('expAmount').value,
        expense_date: document.getElementById('expDate').value,
        paid_to: document.getElementById('expPaidTo').value,
        note: document.getElementById('expNote').value
    };
    const res = await fetch('api/reports.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.ok) {
        closeModal('expenseModal');
        document.getElementById('expAmount').value = '';
        document.getElementById('expPaidTo').value = '';
        document.getElementById('expNote').value = '';
        showToast(LANG === 'ur' ? 'خرچہ محفوظ ہو گیا!' : 'Expense saved!');
        loadHisab();
    }
}

async function deleteExpense(id) {
    const res = await fetch('api/reports.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'delete_expense', id})
    });
    const data = await res.json();
    if (data.ok) {
        showToast(LANG === 'ur' ? 'خرچہ حذف ہو گیا' : 'Deleted');
        loadHisab();
    }
}

function printMonthlyReport() {
    const bId = document.getElementById('hisabBranch')?.value || 0;
    const from = document.getElementById('hisabFrom').value;
    const to = document.getElementById('hisabTo').value;
    window.open(`print_slip.php?mode=monthly&branch_id=${bId}&from=${from}&to=${to}`, '_blank');
}

function exportCsv() {
    const bId = document.getElementById('hisabBranch')?.value || 0;
    const from = document.getElementById('hisabFrom').value;
    const to = document.getElementById('hisabTo').value;
    window.location.href = `api/reports.php?action=export_csv&branch_id=${bId}&from=${from}&to=${to}`;
}

function renderCatalogManage() {
    const el = document.getElementById('catalogManageList');
    if (!el) return;
    el.innerHTML = catalogItems.map(it => {
        const unit = LANG === 'ur' ? it.unit_ur : it.unit_en;
        return `
        <div class="item-card">
            <div class="item-info">
                <div class="item-name">${esc(it.cat_icon)} ${esc(lf(it, 'name'))}</div>
                <div class="item-meta"><span class="ltr-num">${fmtRs(it.rate)}</span> / ${esc(unit)}</div>
            </div>
            <button class="btn btn-outline btn-sm" onclick="openItemModal(${it.id})">✏️</button>
        </div>`;
    }).join('');
}

function openItemModal(itemId = 0) {
    const it = itemId ? catalogItems.find(x => Number(x.id) === Number(itemId)) : null;
    document.getElementById('editItemId').value = it ? it.id : 0;
    document.getElementById('editItemCat').value = it ? it.category_id : 1;
    document.getElementById('editItemUr').value = it ? it.name_ur : '';
    document.getElementById('editItemEn').value = it ? it.name_en : '';
    document.getElementById('editUnitUr').value = it ? it.unit_ur : 'عدد';
    document.getElementById('editRate').value = it ? it.rate : '';
    document.getElementById('editEssential').checked = it ? (Number(it.is_daily_essential) === 1) : true;
    document.getElementById('itemModal').classList.add('open');
}

async function saveCatalogItem(e) {
    e.preventDefault();
    const payload = {
        action: 'save_item',
        id: Number(document.getElementById('editItemId').value),
        category_id: Number(document.getElementById('editItemCat').value),
        name_ur: document.getElementById('editItemUr').value,
        name_en: document.getElementById('editItemEn').value,
        unit_ur: document.getElementById('editUnitUr').value,
        unit_en: document.getElementById('editUnitUr').value,
        rate: Number(document.getElementById('editRate').value),
        is_daily_essential: document.getElementById('editEssential').checked ? 1 : 0
    };
    const res = await fetch('api/catalog.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.ok) {
        closeModal('itemModal');
        showToast(LANG === 'ur' ? 'آئٹم محفوظ ہو گیا!' : 'Item saved!');
        initApp();
    }
}

function closeModal(id) {
    document.getElementById(id).classList.remove('open');
}

initApp();
</script>
</body>
</html>
