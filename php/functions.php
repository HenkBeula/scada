<?php

function check_login(): array {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit;
    }
    $pdo  = get_db();
    $stmt = $pdo->prepare('SELECT * FROM cliente WHERE user_id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        session_unset();
        session_destroy();
        header('Location: ../login.php');
        exit;
    }
    return $user;
}

function get_session_user_id(): ?string {
    return $_SESSION['user_id'] ?? null;
}

function generate_id(int $bytes = 8): string {
    return bin2hex(random_bytes($bytes));
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function calculate_water_cost(float $m3): float {
    return round($m3 * 12.4, 2);
}

function sanitize(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}
