<?php
// includes/auth.php - Session & Role Helpers

require_once __DIR__ . '/../config/db.php';

function current_user(): ?array {
    return $_SESSION['bakery_user'] ?? null;
}

function require_login(bool $api = false): array {
    $u = current_user();
    if (!$u) {
        if ($api) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Not logged in']);
            exit;
        }
        header('Location: login.php');
        exit;
    }
    return $u;
}

function login_user_by_row(array $user, array $branch): void {
    $_SESSION['bakery_user'] = [
        'id' => (int)$user['id'],
        'branch_id' => (int)$user['branch_id'],
        'username' => $user['username'],
        'name_ur' => $user['name_ur'],
        'name_en' => $user['name_en'],
        'role' => $user['role'], // 'karkhana' or 'branch'
        'branch_name_ur' => $branch['name_ur'] ?? '',
        'branch_name_en' => $branch['name_en'] ?? '',
        'branch_code' => $branch['code'] ?? '',
    ];
}

function json_response(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
