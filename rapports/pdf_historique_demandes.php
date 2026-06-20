<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
require_once __DIR__ . '/../lib/fpdf/fpdf.php';

$pdo = getPDO();
$dateDebut = $_GET['debut'] ?? '';
$dateFin   = $_GET['fin'] ?? '';

$conditions = [];
$params = [];
if ($dateDebut !== '') { $conditions[] = 'dr.DateValeur >= :debut'; $params['debut'] = $dateDebut; }
if ($dateFin !== '')   { $conditions[] = 'dr.DateValeur <= :fin';   $params['fin'] = $dateFin; }
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$stmt = $pdo->prepare(
    "SELECT de.NumeroDemande, de.TypeDemande, de.StatutDemande, dr.DateValeur, p.Nom, p.PostNom, p.Prenom
     FROM demande de
     JOIN dateref dr ON dr.IdDate = de.IdDate
     JOIN demandeur d ON d.MatriElev = de.MatriElev
     JOIN personne p ON p.NumAct = d.NumAct
     $where ORDER BY dr.DateValeur, de.NumDemande"
);
$stmt->execute($params);
$lignes = $stmt->fetchAll();

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->SetMargins(10, 10, 10);
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(0, 8, pdfStr("Etat de sortie n°1 - Historique des demandes par date"), 0, 1, 'C');
$pdf->SetFont('Arial', '', 9);
$periode = ($dateDebut || $dateFin) ? 'Periode : ' . ($dateDebut ?: '...') . ' au ' . ($dateFin ?: '...') : 'Toutes periodes';
$pdf->Cell(0, 6, pdfStr($periode), 0, 1, 'C');
$pdf->Ln(4);

$widths = [30, 28, 30, 28, 40, 40, 40];
$headers = ['N° demande', 'Date demande', 'Type', 'Statut', 'Nom', 'Postnom', 'Prenom'];

$pdf->SetFont('Arial', 'B', 9);
foreach ($headers as $i => $h) { $pdf->Cell($widths[$i], 8, pdfStr($h), 1, 0, 'C'); }
$pdf->Ln();

$pdf->SetFont('Arial', '', 8);
$dateCourante = null;
$compteurJour = 0;
foreach ($lignes as $l) {
    if ($dateCourante !== null && $l['DateValeur'] !== $dateCourante) {
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell(array_sum(array_slice($widths, 0, 6)), 7, pdfStr('Total des demandes au ' . formatDate($dateCourante)), 1);
        $pdf->Cell($widths[6], 7, (string) $compteurJour, 1, 1, 'C');
        $pdf->SetFont('Arial', '', 8);
        $compteurJour = 0;
    }
    $dateCourante = $l['DateValeur'];
    $compteurJour++;

    $valeurs = [$l['NumeroDemande'], formatDate($l['DateValeur']), $l['TypeDemande'], $l['StatutDemande'], $l['Nom'], $l['PostNom'], $l['Prenom']];
    foreach ($valeurs as $i => $v) { $pdf->Cell($widths[$i], 7, pdfStr((string) $v), 1); }
    $pdf->Ln();
}
if ($dateCourante !== null) {
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->Cell(array_sum(array_slice($widths, 0, 6)), 7, pdfStr('Total des demandes au ' . formatDate($dateCourante)), 1);
    $pdf->Cell($widths[6], 7, (string) $compteurJour, 1, 1, 'C');
}

$pdf->SetFont('Arial', 'B', 10);
$pdf->Ln(3);
$pdf->Cell(0, 8, pdfStr('Total general des demandes : ' . count($lignes)), 0, 1);

$pdf->Output('I', 'historique_demandes.pdf');
