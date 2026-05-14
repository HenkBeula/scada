<?php

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/session_timeout.php';

$user_id = get_session_user_id();
if (!$user_id) {
    header('Location: ../login.php');
    exit;
}

$pdo  = get_db();
$stmt = $pdo->prepare(
    'SELECT mes, quant_consumida, ano FROM consumo_mensal WHERE user_id = ? ORDER BY ano DESC, FIELD(mes,"Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec") ASC'
);
$stmt->execute([$user_id]);
$rows = $stmt->fetchAll();

date_default_timezone_set('Africa/Maputo');
require '../fpdf184/fpdf.php';

$pdf = new FPDF();
$pdf->AddPage();
$pdf->Image('../images/scada.png', 10, 2, 50);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 20, '', 0, 1);
$pdf->Cell(0, 8, 'Impresso aos: ' . date('d.m.Y H:i:s'), 0, 1);
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(0, 8, 'Av. Scada, nr 1111 R/C Maputo - Mocambique  P.O. Box 007', 0, 1);
$pdf->Ln(4);

$pdf->SetFont('Arial', 'B', 12);
$pdf->SetFillColor(0, 72, 141);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(60, 10, 'Mes', 1, 0, 'C', true);
$pdf->Cell(60, 10, 'Consumo (m3)', 1, 0, 'C', true);
$pdf->Cell(60, 10, 'Ano', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', '', 11);
$fill = false;
foreach ($rows as $row) {
    $pdf->SetFillColor(224, 235, 247);
    $pdf->Cell(60, 9, $row['mes'], 1, 0, 'C', $fill);
    $pdf->Cell(60, 9, number_format((float)$row['quant_consumida'], 2), 1, 0, 'C', $fill);
    $pdf->Cell(60, 9, $row['ano'], 1, 1, 'C', $fill);
    $fill = !$fill;
}

$pdf->Ln(8);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, 'Tel: (+258) 21 111 222   Fax: (+258) 21 333 444', 0, 1);

$pdf->Output();
