<?php
// api/catalog.php - Categories, Bakery Items, Branches & Rate Management

require_once __DIR__ . '/../includes/auth.php';

$user = require_login(true);
$conn = get_db();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

if ($method === 'POST' && empty($_POST['action'])) {
    $raw = json_decode(file_get_contents('php://input'), true);
    if (is_array($raw)) {
        $_POST = array_merge($_POST, $raw);
        $action = $_POST['action'] ?? $action;
    }
}

if ($action === 'list') {
    $cats = [];
    $cRes = $conn->query("SELECT * FROM categories ORDER BY sort_order ASC, id ASC");
    if ($cRes) {
        while ($row = $cRes->fetch_assoc()) $cats[] = $row;
    }

    $items = [];
    $iRes = $conn->query("SELECT i.*, c.name_ur AS cat_ur, c.name_en AS cat_en, c.icon AS cat_icon
                          FROM items i
                          JOIN categories c ON c.id = i.category_id
                          ORDER BY i.sort_order ASC, i.id ASC");
    if ($iRes) {
        while ($row = $iRes->fetch_assoc()) $items[] = $row;
    }

    $branches = [];
    $bRes = $conn->query("SELECT * FROM branches WHERE is_karkhana = 0 ORDER BY id ASC");
    if ($bRes) {
        while ($row = $bRes->fetch_assoc()) $branches[] = $row;
    }

    json_response(['ok' => true, 'categories' => $cats, 'items' => $items, 'branches' => $branches]);
}

if ($action === 'save_item' && $method === 'POST') {
    if ($user['role'] !== 'karkhana') {
        json_response(['ok' => false, 'error' => 'Unauthorized'], 403);
    }
    $id = (int)($_POST['id'] ?? 0);
    $catId = (int)($_POST['category_id'] ?? 1);
    $nameUr = $conn->real_escape_string(trim((string)($_POST['name_ur'] ?? '')));
    $nameEn = $conn->real_escape_string(trim((string)($_POST['name_en'] ?? '')));
    if ($nameEn === '') $nameEn = $nameUr;
    if ($nameUr === '') $nameUr = $nameEn;
    $unitUr = $conn->real_escape_string(trim((string)($_POST['unit_ur'] ?? 'عدد')));
    $unitEn = $conn->real_escape_string(trim((string)($_POST['unit_en'] ?? 'Pcs')));
    $rate = max(0, (float)($_POST['rate'] ?? 0));
    $isEssential = !empty($_POST['is_daily_essential']) ? 1 : 0;
    $isActive = isset($_POST['is_active']) ? (!empty($_POST['is_active']) ? 1 : 0) : 1;

    if ($nameUr === '' || $rate <= 0) {
        json_response(['ok' => false, 'error' => 'Item name and rate required'], 400);
    }

    if ($id > 0) {
        $sql = "UPDATE items SET category_id=$catId, name_ur='$nameUr', name_en='$nameEn', unit_ur='$unitUr', unit_en='$unitEn', rate=$rate, is_daily_essential=$isEssential, is_active=$isActive WHERE id=$id";
        $conn->query($sql);
    } else {
        $sql = "INSERT INTO items (category_id, name_ur, name_en, unit_ur, unit_en, rate, is_daily_essential, is_active, sort_order)
                VALUES ($catId, '$nameUr', '$nameEn', '$unitUr', '$unitEn', $rate, $isEssential, $isActive, 99)";
        $conn->query($sql);
        $id = (int)$conn->insert_id;
    }
    json_response(['ok' => true, 'id' => $id]);
}

json_response(['ok' => false, 'error' => 'Unknown action'], 400);
