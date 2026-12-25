<?php
// login.php - Mobile-First Login + 1-Tap Demo Role Switcher
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lang.php';

$conn = get_db();
$lang = current_lang();
$rtl = is_rtl();
$error = '';

// Handle 1-tap demo login or standard username + PIN login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $pin = trim((string)($_POST['pin'] ?? ''));
    $demoUser = trim((string)($_POST['demo_user'] ?? ''));

    if ($demoUser !== '') {
        $uEsc = $conn->real_escape_string($demoUser);
        $res = $conn->query("SELECT * FROM users WHERE username = '$uEsc' AND is_active = 1 LIMIT 1");
        $usr = $res ? $res->fetch_assoc() : null;
        if ($usr) {
            $bRes = $conn->query("SELECT * FROM branches WHERE id = " . (int)$usr['branch_id'] . " LIMIT 1");
            $br = $bRes ? $bRes->fetch_assoc() : [];
            login_user_by_row($usr, $br ?: []);
            header('Location: index.php');
            exit;
        }
    } elseif ($username !== '' && $pin !== '') {
        $uEsc = $conn->real_escape_string($username);
        $pEsc = $conn->real_escape_string($pin);
        $res = $conn->query("SELECT * FROM users WHERE username = '$uEsc' AND pin = '$pEsc' AND is_active = 1 LIMIT 1");
        $usr = $res ? $res->fetch_assoc() : null;
        if ($usr) {
            $bRes = $conn->query("SELECT * FROM branches WHERE id = " . (int)$usr['branch_id'] . " LIMIT 1");
            $br = $bRes ? $bRes->fetch_assoc() : [];
            login_user_by_row($usr, $br ?: []);
            header('Location: index.php');
            exit;
        } else {
            $error = $lang === 'ur' ? 'غلط یوزر نام یا پن کوڈ' : 'Invalid username or PIN';
        }
    }
}

// Fetch demo accounts for 1-tap login cards
$demoAccounts = [];
$dRes = $conn->query("SELECT u.username, u.name_ur, u.name_en, u.role, b.name_ur AS b_ur, b.name_en AS b_en
                      FROM users u JOIN branches b ON b.id = u.branch_id
                      WHERE u.is_active = 1 ORDER BY u.id ASC");
if ($dRes) {
    while ($row = $dRes->fetch_assoc()) {
        $demoAccounts[] = $row;
    }
}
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
    <div class="app-header">
        <div class="header-brand">
            <div class="header-title">🥐 <?= htmlspecialchars(t('app_title')) ?></div>
            <div class="header-sub"><?= htmlspecialchars(t('tagline')) ?></div>
        </div>
        <div class="header-actions">
            <a class="hdr-btn" href="?lang=<?= $lang === 'ur' ? 'en' : 'ur' ?>"><?= $lang === 'ur' ? 'English' : 'اردو' ?></a>
        </div>
    </div>

    <div class="app-main" style="padding-bottom: 32px;">
        <div class="card">
            <h2 class="section-title"><?= htmlspecialchars(t('quick_demo')) ?></h2>
            <p class="muted" style="margin: 0 0 10px 0;">
                <?= $lang === 'ur'
                    ? 'چیک کرنے کے لیے کسی بھی برانچ یا کارخانہ پر 1 کلک کریں:'
                    : 'Tap any role below to test Branch or Karkhana view:' ?>
            </p>
            <div style="display: grid; grid-template-columns: 1fr; gap: 8px;">
                <?php foreach ($demoAccounts as $acc): ?>
                <form method="post" style="margin:0;">
                    <input type="hidden" name="demo_user" value="<?= htmlspecialchars($acc['username']) ?>">
                    <button type="submit" class="btn <?= $acc['role'] === 'karkhana' ? 'btn-primary' : 'btn-soft' ?> btn-block" style="justify-content: space-between; padding: 11px 14px;">
                        <span><?= $acc['role'] === 'karkhana' ? '🏭' : '🏪' ?> <?= htmlspecialchars($lang === 'ur' ? $acc['b_ur'] : $acc['b_en']) ?></span>
                        <span style="font-size: 0.78rem; opacity: 0.9;"><?= htmlspecialchars($lang === 'ur' ? $acc['name_ur'] : $acc['name_en']) ?></span>
                    </button>
                </form>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <h2 class="section-title"><?= htmlspecialchars(t('login_title')) ?></h2>
            <?php if ($error): ?>
                <div style="background: var(--danger-soft); color: var(--danger); padding: 8px 12px; border-radius: 8px; margin-bottom: 10px; font-weight: 600;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            <form method="post">
                <label class="muted"><?= htmlspecialchars(t('username')) ?></label>
                <input type="text" name="username" class="input ltr-input" placeholder="karkhana / saddar" required>
                <label class="muted"><?= htmlspecialchars(t('pin')) ?></label>
                <input type="password" name="pin" inputmode="numeric" class="input ltr-input" placeholder="1234" required>
                <button type="submit" class="btn btn-accent btn-block"><?= htmlspecialchars(t('login_btn')) ?></button>
            </form>
        </div>
    </div>
</body>
</html>
