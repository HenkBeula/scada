<?php

require_once __DIR__ . '/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../signup.php');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Requisição inválida.');
}

$username      = trim($_POST['username'] ?? '');
$address       = trim($_POST['address'] ?? '');
$contact       = trim($_POST['contact'] ?? '');
$password      = $_POST['password'] ?? '';
$confirm       = $_POST['confirm_password'] ?? '';
$contador      = trim($_POST['contador'] ?? '');
$tipoContador  = $_POST['tipoContador'] ?? '';

$valid_tipos = ['Domestico', 'Industrial'];

if (
    empty($username) ||
    empty($address) ||
    empty($contact) ||
    empty($password) ||
    empty($contador) ||
    !in_array($tipoContador, $valid_tipos, true) ||
    !ctype_digit($contact) ||
    strlen($password) < 8 ||
    !preg_match('/[a-z]/', $password) ||
    !preg_match('/[A-Z]/', $password) ||
    !preg_match('/[0-9]/', $password) ||
    $password !== $confirm
) {
    header('Location: ../signup.php?error=1');
    exit;
}

$pdo = get_db();

$check = $pdo->prepare('SELECT user_id FROM cliente WHERE cliente_login = ? LIMIT 1');
$check->execute([$contact]);
if ($check->fetch()) {
    header('Location: ../signup.php?error=duplicate');
    exit;
}

$user_id = generate_id(8);
$casa_id = generate_id(8);
$hash    = password_hash($password, PASSWORD_BCRYPT);

$pdo->beginTransaction();
try {
    $pdo->prepare('INSERT INTO cliente (user_id, Nome, cliente_login, cliente_pass) VALUES (?, ?, ?, ?)')
        ->execute([$user_id, $username, $contact, $hash]);

    $pdo->prepare('INSERT INTO casa (id, Bairro, idCliente) VALUES (?, ?, ?)')
        ->execute([$casa_id, $address, $user_id]);

    $pdo->prepare('INSERT INTO contador (id, idCasa, tipo) VALUES (?, ?, ?)')
        ->execute([$contador, $casa_id, $tipoContador]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    header('Location: ../signup.php?error=1');
    exit;
}

header('Location: ../login.php?registered=1');
exit;
