<?php

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/session_timeout.php';

$user_id = get_session_user_id();
if (!$user_id) {
    header('Location: ../login.php');
    exit;
}

$pdo = get_db();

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

$result = $stmt->fetch();
if (!$result) {
    header('Location: ../dashboard.php');
    exit;
}

date_default_timezone_set('Africa/Maputo');
require '../fpdf184/fpdf.php';

$pdf = new FPDF();
$pdf->AddPage('', 'A4');
$pdf->Image('../images/scada.png', 10, 2, 50);
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 20, '', 0, 1);
$pdf->Cell(0, 10, 'Recibo de Pagamento', 0, 1, 'C');
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, 'Impresso aos: ' . date('d-m-Y H:i:s'), 0, 1, 'C');
$pdf->Ln(6);

$pdf->SetFont('Arial', 'B', 11);
$pdf->SetFillColor(0, 72, 141);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(190, 9, 'Detalhes do Pagamento', 1, 1, 'C', true);
$pdf->SetTextColor(0, 0, 0);

$fields = [
    'Contacto'            => $result['contacto'],
    'Metodo de Pagamento' => $result['pagamento'],
    'Email'               => $result['cliente_email'] ?? 'N/A',
    'Consumo (m3)'        => number_format((float)$result['consumo'], 2),
    'Valor Pago (MZN)'    => number_format((float)$result['cash'], 2),
    'Referencia'          => $result['id'],
];

$fill = false;
$pdf->SetFont('Arial', '', 11);
foreach ($fields as $label => $value) {
    $pdf->SetFillColor(224, 235, 247);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(80, 10, $label . ':', 1, 0, 'L', $fill);
    $pdf->SetFont('Arial', '', 11);
    $pdf->Cell(110, 10, (string)$value, 1, 1, 'L', $fill);
    $fill = !$fill;
}

$pdf->Ln(10);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, 'Av. Scada, nr 1111 R/C Maputo - Mocambique  P.O. Box 007', 0, 1);
$pdf->Cell(0, 6, 'Tel: (+258) 21 111 222   Fax: (+258) 21 333 444', 0, 1);

$pdf->Output();
