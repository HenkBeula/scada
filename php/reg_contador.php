<?php

require_once __DIR__ . '/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard.php');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Requisição inválida.');
}

$user_id  = get_session_user_id();
$contador = trim($_POST['counter'] ?? '');

if (!$user_id || empty($contador)) {
    header('Location: ../dashboard.php?error=1');
    exit;
}

$pdo = get_db();

$casa = $pdo->prepare('SELECT id FROM casa WHERE idCliente = ? LIMIT 1');
$casa->execute([$user_id]);
$casa_row = $casa->fetch();

if (!$casa_row) {
    header('Location: ../dashboard.php?error=1');
    exit;
}

$pdo->prepare('INSERT INTO contador (id, idCasa, tipo) VALUES (?, ?, ?)')
    ->execute([$contador, $casa_row['id'], 'Domestico']);

header('Location: ../dashboard.php?success=1');
exit;
