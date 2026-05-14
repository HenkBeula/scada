<?php
require_once __DIR__ . '/php/session.php';
require_once __DIR__ . '/php/session_timeout.php';

$user_data = check_login();
$user_id   = $user_data['user_id'];
$user_name = htmlspecialchars($user_data['Nome'], ENT_QUOTES, 'UTF-8');

$pdo = get_db();

// Consumo mensal (últimos 12 registos)
$stmt = $pdo->prepare(
    'SELECT mes, quant_consumida, ano
     FROM consumo_mensal
     WHERE user_id = ?
     ORDER BY ano DESC, FIELD(mes,"Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec") ASC
     LIMIT 12'
);
$stmt->execute([$user_id]);
$consumo_rows = $stmt->fetchAll();

// Pagamentos mais recentes
$stmt2 = $pdo->prepare(
    'SELECT r.pagamento, r.consumo, r.cash, r.contador, r.latest
     FROM report r
     JOIN consumo_mensal cm ON cm.user_id = ?
     ORDER BY r.latest DESC
     LIMIT 12'
);
$stmt2->execute([$user_id]);
$payment_rows = $stmt2->fetchAll();

// Totais resumo
$total_consumo = array_sum(array_column($consumo_rows, 'quant_consumida'));
$total_pago    = array_sum(array_column($payment_rows, 'cash'));
$num_pagamentos = count($payment_rows);

// Dados para o gráfico
$chart_labels = array_column($consumo_rows, 'mes');
$chart_data   = array_map(fn($r) => (float)$r['quant_consumida'], $consumo_rows);

// Meses PT para tabela
$meses_map = [
    'Jan'=>'Janeiro','Feb'=>'Fevereiro','Mar'=>'Março','Apr'=>'Abril',
    'May'=>'Maio','Jun'=>'Junho','Jul'=>'Julho','Aug'=>'Agosto',
    'Sep'=>'Setembro','Oct'=>'Outubro','Nov'=>'Novembro','Dec'=>'Dezembro',
];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SCADA - Dashboard</title>
    <link rel="icon" href="images/scada.png">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>

<header class="topbar">
    <a class="topbar-brand" href="dashboard.php">
        <img src="images/scada.png" alt="SCADA" class="topbar-logo">
        SCADA
    </a>
    <button class="sidebar-toggle" id="sidebarToggle" aria-label="Menu">&#9776;</button>
    <div class="topbar-user">
        <span class="topbar-username"><?= $user_name ?></span>
        <a href="php/logout.php" class="topbar-logout">Sair</a>
    </div>
</header>

<div class="layout">
    <nav class="sidebar" id="sidebar">
        <ul class="sidebar-nav">
            <li class="sidebar-item active">
                <a href="dashboard.php">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                    Estatísticas
                </a>
            </li>
            <li class="sidebar-item">
                <a href="index_payment.php">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M2 12h20"/></svg>
                    Pagar Água
                </a>
            </li>
            <li class="sidebar-divider">Relatórios</li>
            <li class="sidebar-item">
                <a href="php/report.php" target="_blank">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    Consumo mensal (PDF)
                </a>
            </li>
        </ul>
    </nav>

    <main class="main-content">

        <div class="page-header">
            <h1>Estatísticas</h1>
        </div>

        <!-- Cartões de resumo -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon stat-icon--blue">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2C6 8 4 12 4 15a8 8 0 0016 0c0-3-2-7-8-13z"/></svg>
                </div>
                <div class="stat-body">
                    <p class="stat-label">Consumo total</p>
                    <p class="stat-value"><?= number_format($total_consumo, 1) ?> m³</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon stat-icon--green">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
                </div>
                <div class="stat-body">
                    <p class="stat-label">Total pago</p>
                    <p class="stat-value"><?= number_format($total_pago, 2) ?> MZN</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon stat-icon--orange">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                </div>
                <div class="stat-body">
                    <p class="stat-label">Pagamentos</p>
                    <p class="stat-value"><?= $num_pagamentos ?></p>
                </div>
            </div>
        </div>

        <!-- Gráfico -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Consumo mensal (m³)</h2>
                <a href="index_payment.php" class="btn-sm">+ Novo pagamento</a>
            </div>
            <div class="chart-container">
                <canvas id="consumoChart"></canvas>
            </div>
        </div>

        <!-- Tabela de detalhe -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Histórico de consumo</h2>
                <a href="php/report.php" target="_blank" class="btn-sm">Exportar PDF</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Mês</th>
                            <th>Ano</th>
                            <th>Consumo (m³)</th>
                            <th>Custo estimado (MZN)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($consumo_rows)): ?>
                        <tr><td colspan="4" class="empty-state">Nenhum registo encontrado.</td></tr>
                        <?php else: ?>
                        <?php foreach ($consumo_rows as $row): ?>
                        <tr>
                            <td><?= $meses_map[$row['mes']] ?? htmlspecialchars($row['mes']) ?></td>
                            <td><?= htmlspecialchars($row['ano']) ?></td>
                            <td><?= number_format((float)$row['quant_consumida'], 2) ?></td>
                            <td><?= number_format(calculate_water_cost((float)$row['quant_consumida']), 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabela de pagamentos -->
        <?php if (!empty($payment_rows)): ?>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Últimos pagamentos</h2>
                <a href="php/pay_report.php" target="_blank" class="btn-sm">Recibo PDF</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Método</th>
                            <th>Consumo (m³)</th>
                            <th>Valor (MZN)</th>
                            <th>Contador</th>
                            <th>Data</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payment_rows as $p): ?>
                        <tr>
                            <td><span class="badge badge--<?= strtolower(str_replace(' ', '-', $p['pagamento'])) ?>"><?= htmlspecialchars($p['pagamento']) ?></span></td>
                            <td><?= number_format((float)$p['consumo'], 2) ?></td>
                            <td><?= number_format((float)$p['cash'], 2) ?></td>
                            <td><?= htmlspecialchars($p['contador']) ?></td>
                            <td><?= $p['latest'] ? date('d/m/Y', strtotime($p['latest'])) : '—' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

    </main>
</div>

<script src="js/Chart.min.js"></script>
<script>
(function () {
    const labels = <?= json_encode($chart_labels) ?>;
    const data   = <?= json_encode($chart_data) ?>;

    if (!labels.length) return;

    const ctx = document.getElementById('consumoChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Consumo (m³)',
                data,
                backgroundColor: 'rgba(0, 72, 141, 0.75)',
                borderColor: '#00488d',
                borderWidth: 1,
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.06)' },
                    ticks: { font: { size: 12 } }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 12 } }
                }
            }
        }
    });

    // Sidebar toggle
    document.getElementById('sidebarToggle').addEventListener('click', () => {
        document.getElementById('sidebar').classList.toggle('open');
    });
}());
</script>
</body>
</html>
