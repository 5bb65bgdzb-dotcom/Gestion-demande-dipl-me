<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole([ROLE_CAISSE]);
require_once __DIR__ . '/../lib/fpdf/fpdf.php';

$pdo = getPDO();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT h.*, de.NumeroDemande, f.LibFrais, dr.DateValeur,
            p.Nom, p.PostNom, p.Prenom,
            ag.MatriAg, pa.Nom AS AgentNom, pa.Prenom AS AgentPrenom
     FROM historiquepaiement h
     JOIN demande de ON de.NumDemande = h.NumDemande
     JOIN demandeur d ON d.MatriElev = de.MatriElev
     JOIN personne p ON p.NumAct = d.NumAct
     LEFT JOIN frais f ON f.CodFrais = h.CodFrais
     LEFT JOIN dateref dr ON dr.IdDate = h.IdDate
     LEFT JOIN agent ag ON ag.MatriAg = h.MatriAg
     LEFT JOIN personne pa ON pa.NumAct = ag.NumAct
     WHERE h.NumPaiement = :id'
);
$stmt->execute(['id' => $id]);
$paiement = $stmt->fetch();

if (!$paiement) {
    http_response_code(404);
    die('Paiement introuvable.');
}

$pdf = new FPDF('P', 'mm', 'A5');
$pdf->SetMargins(15, 15, 15);
$pdf->AddPage();

$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(0, 8, pdfStr("Recu de paiement - Diplomes d'Etat"), 0, 1, 'C');
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, pdfStr('Republique - Service de delivrance des diplomes'), 0, 1, 'C');
$pdf->Ln(6);

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, pdfStr('N° recu : ' . $paiement['NumRecu']), 0, 1);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 7, pdfStr('Date : ' . formatDate($paiement['DateValeur'])), 0, 1);
$pdf->Ln(4);

$pdf->SetFont('Arial', '', 10);
$rows = [
    ['Demande', $paiement['NumeroDemande']],
    ['Demandeur', trim($paiement['Nom'] . ' ' . $paiement['PostNom'] . ' ' . $paiement['Prenom'])],
    ['Frais concerne', $paiement['LibFrais']],
    ['Mode de paiement', $paiement['ModePaiement']],
    ['Montant paye', formatMontant($paiement['MontantPaye'])],
    ['Agent caissier', trim(($paiement['AgentNom'] ?? '') . ' ' . ($paiement['AgentPrenom'] ?? ''))],
];
foreach ($rows as [$label, $value]) {
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(45, 8, pdfStr($label), 1);
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(0, 8, pdfStr((string) $value), 1, 1);
}

$pdf->Ln(14);
$pdf->Cell(85, 6, '', 0, 0);
$pdf->Cell(0, 6, pdfStr("Signature de l'agent"), 0, 1, 'C');

$pdf->Output('I', 'Recu_' . $paiement['NumRecu'] . '.pdf');
