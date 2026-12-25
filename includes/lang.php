<?php
// includes/lang.php - Bilingual Urdu (RTL) & English (LTR) Strings

function current_lang(): string {
    if (isset($_GET['lang']) && in_array($_GET['lang'], ['ur', 'en'], true)) {
        $_SESSION['bakery_lang'] = $_GET['lang'];
    }
    return $_SESSION['bakery_lang'] ?? 'ur';
}

function is_rtl(): bool {
    return current_lang() === 'ur';
}

function lf(array $row, string $base): string {
    $lang = current_lang();
    $key = $base . '_' . $lang;
    return (string)($row[$key] ?? $row[$base . '_ur'] ?? $row[$base . '_en'] ?? '');
}

function t(string $key): string {
    static $dict = [
        'app_title' => ['ur' => 'بیکری کارخانہ ایپ', 'en' => 'Bakery Karkhana'],
        'tagline' => ['ur' => '4 برانچز اور کارخانہ آرڈر و حساب کتاب', 'en' => '4 Branches & Central Factory System'],
        'login_title' => ['ur' => 'لاگ ان کریں', 'en' => 'Sign In'],
        'username' => ['ur' => 'یوزر نام', 'en' => 'Username'],
        'pin' => ['ur' => 'پن کوڈ (PIN)', 'en' => '4-Digit PIN'],
        'login_btn' => ['ur' => 'داخل ہوں', 'en' => 'Login'],
        'quick_demo' => ['ur' => 'فوری ڈیمو لاگ ان (1 کلک)', 'en' => '1-Tap Quick Demo Login'],
        'logout' => ['ur' => 'لاگ آؤٹ', 'en' => 'Logout'],

        // Navigation
        'nav_order' => ['ur' => 'نیا آرڈر', 'en' => 'Order'],
        'nav_orders' => ['ur' => 'آرڈرز', 'en' => 'Orders'],
        'nav_production' => ['ur' => 'پیداوار', 'en' => 'Production'],
        'nav_hisab' => ['ur' => 'حساب کتاب', 'en' => 'Accounts'],
        'nav_items' => ['ur' => 'اشیاء', 'en' => 'Items'],

        // Branch Order Screen
        'evening_order' => ['ur' => 'شام کا آرڈر بھیجیں', 'en' => 'Send Evening Order'],
        'repeat_last' => ['ur' => 'کل والا آرڈر دہرائیں (1 کلک)', 'en' => 'Repeat Last Order (1-Click)'],
        'clear_cart' => ['ur' => 'صاف کریں', 'en' => 'Clear'],
        'all_categories' => ['ur' => 'تمام اشیاء', 'en' => 'All Items'],
        'essentials' => ['ur' => 'روزمرہ خاص', 'en' => 'Daily Must'],
        'search_items' => ['ur' => 'آئٹم تلاش کریں...', 'en' => 'Search items...'],
        'order_note' => ['ur' => 'کوئی خاص ہدایت (اختیاری)...', 'en' => 'Special note (optional)...'],
        'send_order_btn' => ['ur' => 'کارخانہ کو آرڈر بھیجیں', 'en' => 'Send Order to Karkhana'],
        'items_selected' => ['ur' => 'اشیاء', 'en' => 'Items'],
        'total_amount' => ['ur' => 'کل رقم', 'en' => 'Total'],
        'order_sent_ok' => ['ur' => 'آرڈر کارخانہ کو موصول ہو گیا!', 'en' => 'Order sent to Karkhana!'],

        // Orders & Dispatch
        'today_orders' => ['ur' => 'آج کے آرڈرز', 'en' => "Today's Orders"],
        'all_orders' => ['ur' => 'تمام آرڈرز', 'en' => 'All Orders'],
        'pending' => ['ur' => 'نیا آرڈر', 'en' => 'Pending'],
        'preparing' => ['ur' => 'تیار ہو رہا ہے', 'en' => 'Preparing'],
        'dispatched' => ['ur' => 'روانہ ہو گیا', 'en' => 'Dispatched'],
        'delivered' => ['ur' => 'وصول ہو گیا', 'en' => 'Delivered'],
        'cancelled' => ['ur' => 'منسوخ', 'en' => 'Cancelled'],
        'start_preparing' => ['ur' => 'تیاری شروع کریں', 'en' => 'Start Preparing'],
        'dispatch_now' => ['ur' => 'ڈسپیچ / روانہ کریں', 'en' => 'Dispatch Order'],
        'mark_delivered' => ['ur' => 'وصول ہو گیا (OK)', 'en' => 'Mark Received'],
        'print_slip' => ['ur' => 'چالان پرنٹ', 'en' => 'Print Slip'],

        // Production Sheet
        'production_sheet' => ['ur' => 'آج کی کل پیداوار (4 برانچز)', 'en' => 'Total Production Sheet'],
        'production_sub' => ['ur' => 'تمام زیرِ التوا آرڈرز کا مجموعہ', 'en' => 'Combined demand of pending & preparing orders'],

        // Monthly Hisab-Kitab
        'hisab_title' => ['ur' => 'ماہانہ حساب کتاب و ریکارڈ', 'en' => 'Monthly Ledger & Reports'],
        'select_branch' => ['ur' => 'برانچ منتخب کریں', 'en' => 'Select Branch'],
        'all_branches' => ['ur' => 'تمام 4 برانچز', 'en' => 'All 4 Branches'],
        'from_date' => ['ur' => 'از تاریخ', 'en' => 'From Date'],
        'to_date' => ['ur' => 'تا تاریخ', 'en' => 'To Date'],
        'total_dispatched' => ['ur' => 'کل مال گیا', 'en' => 'Total Dispatched'],
        'total_paid' => ['ur' => 'وصول شدہ رقم', 'en' => 'Payments Received'],
        'total_returns' => ['ur' => 'واپسی / خرابی', 'en' => 'Returns / Wastage'],
        'net_balance' => ['ur' => 'بقایا بیلنس', 'en' => 'Net Balance'],
        'item_breakdown' => ['ur' => 'برانچ کے حساب سے اشیاء کی تفصیل', 'en' => 'Item-wise Dispatch Breakdown'],
        'record_payment' => ['ur' => 'کیش وصولی / واپسی درج کریں', 'en' => 'Add Payment / Return'],
        'print_report' => ['ur' => 'رپورٹ پرنٹ', 'en' => 'Print Report'],
        'export_csv' => ['ur' => 'ایکسپورٹ CSV', 'en' => 'Export CSV'],

        // Expenses & Vouchers
        'total_expenses' => ['ur' => 'کارخانہ اخراجات', 'en' => 'Karkhana Expenses'],
        'net_cash_profit' => ['ur' => 'خالص بچت (وصولی - اخراجات)', 'en' => 'Net Cash (Paid - Exp)'],
        'add_expense' => ['ur' => 'خرچہ درج کریں', 'en' => 'Add Expense'],
        'expense_list' => ['ur' => 'اخراجات کا ریکارڈ', 'en' => 'Expenses Log'],
        'voucher_print' => ['ur' => 'واؤچر', 'en' => 'Voucher'],
        'payment_method' => ['ur' => 'ادائیگی کا طریقہ', 'en' => 'Method'],
        'branch_ledger' => ['ur' => 'برانچ کھاتہ / لیجر (تاریخ وار)', 'en' => 'Branch Ledger (Statement)'],
        'opening_balance' => ['ur' => 'پچھلا بقایا (Opening)', 'en' => 'Opening Balance'],
        'closing_balance' => ['ur' => 'اختتامی بقایا (Closing)', 'en' => 'Closing Balance'],
        'print_ledger' => ['ur' => 'لیجر پرنٹ', 'en' => 'Print Ledger'],
        'debit_col' => ['ur' => 'بنام (مال)', 'en' => 'Debit (Bill)'],
        'credit_col' => ['ur' => 'جمع (وصولی)', 'en' => 'Credit (Paid)'],
        'item_dispatch_log' => ['ur' => 'تاریخ وار آئٹم روانگی ریکارڈ', 'en' => 'Date-Wise Item Dispatch Log'],
        'all_items_opt' => ['ur' => 'تمام آئٹمز (All Items)', 'en' => 'All Items'],

        // Catalog
        'manage_items' => ['ur' => 'اشیاء اور ریٹ لسٹ', 'en' => 'Items & Rate List'],
        'add_item' => ['ur' => 'نئی چیز شامل کریں', 'en' => 'Add New Item'],
        'save' => ['ur' => 'محفوظ کریں', 'en' => 'Save'],
        'cancel' => ['ur' => 'بند کریں', 'en' => 'Cancel'],
    ];

    $lang = current_lang();
    return $dict[$key][$lang] ?? $dict[$key]['en'] ?? $key;
}
