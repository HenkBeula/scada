<?php

require_once __DIR__ . '/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index_payment.php');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Requisição inválida.');
}

$user_id = get_session_user_id();
if (!$user_id) {
    header('Location: ../login.php');
    exit;
}

$provedor     = (int)($_POST['provedor'] ?? 0);
$contador     = trim($_POST['counter'] ?? '');
$pay          = trim($_POST['payment'] ?? '');
$consumo      = (float)($_POST['consumed_water'] ?? 0);
$contacto     = trim($_POST['contacto'] ?? '');

$valid_provedores = [1, 2, 3];
$valid_payments   = ['MPESA', 'EMOLA', 'VISA CARD'];

if (
    !in_array($provedor, $valid_provedores, true) ||
    empty($contador) ||
    !in_array($pay, $valid_payments, true) ||
    $consumo <= 0 ||
    empty($contacto) ||
    !ctype_digit($contacto)
) {
    header('Location: ../index_payment.php?error=1');
    exit;
}

$cash      = calculate_water_cost($consumo);
$id        = generate_id(10);
$cur_month = date('M');
$cur_year  = date('Y');

$pdo = get_db();
$pdo->beginTransaction();
try {
    $pdo->prepare(
        'INSERT INTO report (id, provedor, contador, pagamento, consumo, cash, contacto) VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([$id, $provedor, $contador, $pay, $consumo, $cash, $contacto]);

    $pdo->prepare(
        'INSERT INTO consumo_mensal (mes, quant_consumida, user_id, ano) VALUES (?, ?, ?, ?)'
    )->execute([$cur_month, $consumo, $user_id, $cur_year]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    header('Location: ../index_payment.php?error=1');
    exit;
}

$_SESSION['last_payment_id'] = $id;
header('Location: ../pos_payment.php');
exit;
