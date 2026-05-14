<?php

require_once __DIR__ . '/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Requisição inválida.');
}

$contact  = trim($_POST['contact'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($contact) || empty($password) || !ctype_digit($contact)) {
    header('Location: ../login.php?error=1');
    exit;
}

$pdo  = get_db();
$stmt = $pdo->prepare('SELECT user_id, cliente_pass FROM cliente WHERE cliente_login = ? LIMIT 1');
$stmt->execute([$contact]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['cliente_pass'])) {
    session_regenerate_id(true);
    $_SESSION['user_id']       = $user['user_id'];
    $_SESSION['last_activity'] = time();
    header('Location: ../dashboard.php');
    exit;
}

header('Location: ../login.php?error=1');
exit;
