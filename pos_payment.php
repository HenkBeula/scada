<?php
require_once __DIR__ . '/php/session.php';
require_once __DIR__ . '/php/session_timeout.php';

$user_data = check_login();
$user_id   = $user_data['user_id'];

$pdo        = get_db();
$payment_id = $_SESSION['last_payment_id'] ?? null;

if ($payment_id) {
    $stmt = $pdo->prepare(
        'SELECT r.id, r.pagamento, r.consumo, r.cash, r.contacto, c.cliente_email
         FROM report r
         JOIN cliente c ON c.user_id = ?
         WHERE r.id = ?
         LIMIT 1'
    );
    $stmt->execute([$user_id, $payment_id]);
} else {
    $stmt = $pdo->prepare(
        'SELECT r.id, r.pagamento, r.consumo, r.cash, r.contacto, c.cliente_email
         FROM report r
         JOIN consumo_mensal cm ON cm.user_id = ?
         JOIN cliente c ON c.user_id = ?
         ORDER BY r.latest DESC
         LIMIT 1'
    );
    $stmt->execute([$user_id, $user_id]);
}

$payment = $stmt->fetch();

function esc(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SCADA - Confirmação de Pagamento</title>
    <link rel="icon" href="images/scada.png">
    <link rel="stylesheet" href="css/payment.css">
    <style>
        .result-card { max-width: 480px; }
        .result-icon { font-size: 3.5rem; margin-bottom: 0.5rem; }
        .result-title { font-size: 1.3rem; font-weight: 800; margin-bottom: 0.25rem; }
        .result-title--success { color: #065f46; }
        .result-title--empty   { color: #555; }
        .result-subtitle { font-size: 0.875rem; color: #666; margin-bottom: 1.5rem; }
        .detail-table { width: 100%; border-collapse: collapse; margin-bottom: 1.5rem; }
        .detail-table tr:not(:last-child) td { border-bottom: 1px solid #eef2f7; }
        .detail-table td { padding: 0.65rem 0; font-size: 0.9rem; }
        .detail-table td:first-child { color: #666; font-weight: 500; width: 50%; }
        .detail-table td:last-child  { color: #111; font-weight: 700; text-align: right; }
        .detail-table .highlight td:last-child { color: #065f46; font-size: 1.05rem; }
        .action-group { display: flex; flex-direction: column; gap: 0.6rem; }
        .btn-secondary {
            display: block; width: 100%; padding: 0.7rem;
            background: transparent; color: #00488d; font-size: 0.95rem;
            font-weight: 700; border: 2px solid #00488d; border-radius: 7px;
            cursor: pointer; text-align: center; text-decoration: none;
            transition: background .2s;
        }
        .btn-secondary:hover { background: #edf5ff; }
        .badge-method {
            display: inline-block; padding: 0.2rem 0.6rem; border-radius: 20px;
            font-size: 0.8rem; font-weight: 700; text-transform: uppercase;
        }
        .badge-method--mpesa      { background:#fee2e2; color:#991b1b; }
        .badge-method--emola      { background:#fef3c7; color:#92400e; }
        .badge-method--visa-card  { background:#dbeeff; color:#00488d; }
    </style>
</head>
<body>

<header class="topbar">
    <a class="topbar-brand" href="dashboard.php">
        <img src="images/scada.png" alt="SCADA" class="topbar-logo">
        SCADA
    </a>
    <a href="dashboard.php" class="topbar-back">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
        Dashboard
    </a>
</header>

<div class="page-body">
    <div class="payment-card result-card">

        <?php if ($payment): ?>
            <div style="text-align:center">
                <div class="result-icon">✅</div>
                <h1 class="result-title result-title--success">Pagamento confirmado!</h1>
                <p class="result-subtitle">O seu pagamento foi registado com sucesso.</p>
            </div>

            <?php
                $badge_class = 'badge-method--' . strtolower(str_replace(' ', '-', $payment['pagamento']));
            ?>
            <table class="detail-table">
                <tr>
                    <td>Método</td>
                    <td><span class="badge-method <?= $badge_class ?>"><?= esc($payment['pagamento']) ?></span></td>
                </tr>
                <tr>
                    <td>Contacto</td>
                    <td><?= esc($payment['contacto']) ?></td>
                </tr>
                <tr>
                    <td>Email</td>
                    <td><?= esc($payment['cliente_email'] ?? 'N/A') ?></td>
                </tr>
                <tr>
                    <td>Consumo</td>
                    <td><?= number_format((float)$payment['consumo'], 2) ?> m³</td>
                </tr>
                <tr class="highlight">
                    <td>Valor pago</td>
                    <td><?= number_format((float)$payment['cash'], 2) ?> MZN</td>
                </tr>
                <tr>
                    <td>Referência</td>
                    <td style="font-size:0.78rem;word-break:break-all"><?= esc($payment['id']) ?></td>
                </tr>
            </table>

            <div class="action-group">
                <a href="php/pay_report.php" class="btn-primary" style="text-align:center;text-decoration:none">
                    ⬇ Descarregar recibo PDF
                </a>
                <a href="index_payment.php" class="btn-secondary">Novo pagamento</a>
                <a href="dashboard.php" class="btn-secondary">Voltar ao dashboard</a>
            </div>

        <?php else: ?>
            <div style="text-align:center">
                <div class="result-icon">💧</div>
                <h1 class="result-title result-title--empty">Nenhum pagamento encontrado</h1>
                <p class="result-subtitle">Ainda não existe nenhum pagamento registado.</p>
            </div>
            <div class="action-group">
                <a href="index_payment.php" class="btn-primary" style="text-align:center;text-decoration:none">Efectuar pagamento</a>
                <a href="dashboard.php" class="btn-secondary">Voltar ao dashboard</a>
            </div>
        <?php endif; ?>

    </div>
</div>

</body>
</html>
