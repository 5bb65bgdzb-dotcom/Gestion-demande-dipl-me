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
    "SELECT dr.DateValeur AS DateRetrait, di.NumDiplome, di.NomBenef, di.PostNomBenef, di.PrenomBenef,
            di.OptionEtude, di.SectionEtude, di.Mention
     FROM retrait r
     JOIN dateref dr ON dr.IdDate = r.IdDate
     JOIN demande de ON de.NumDemande = r.NumDemande
     JOIN (SELECT NumDemande, MAX(IdConcerner) AS MaxId FROM concerner1 GROUP BY NumDemande) latest
       ON latest.NumDemande = de.NumDemande
     JOIN concerner1 c ON c.IdConcerner = latest.MaxId
     JOIN diplome di ON di.NumDiplome = c.NumDiplome
     $where ORDER BY dr.DateValeur, di.NumDiplome"
);
$stmt->execute($params);
$lignes = $stmt->fetchAll();

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->SetMargins(10, 10, 10);
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(0, 8, pdfStr('Etat de sortie n°2 - Statistique des diplomes retires'), 0, 1, 'C');
$pdf->SetFont('Arial', '', 9);
$periode = ($dateDebut || $dateFin) ? 'Periode : ' . ($dateDebut ?: '...') . ' au ' . ($dateFin ?: '...') : 'Toutes periodes';
$pdf->Cell(0, 6, pdfStr($periode), 0, 1, 'C');
$pdf->Ln(4);

$widths = [28, 22, 55, 40, 40, 35];
$headers = ['Date retrait', 'N° diplome', 'Nom du beneficiaire', 'Option', 'Section', 'Mention'];

$pdf->SetFont('Arial', 'B', 9);
foreach ($headers as $i => $h) { $pdf->Cell($widths[$i], 8, pdfStr($h), 1, 0, 'C'); }
$pdf->Ln();

$pdf->SetFont('Arial', '', 8);
foreach ($lignes as $l) {
    $valeurs = [
        formatDate($l['DateRetrait']), $l['NumDiplome'],
        trim($l['NomBenef'] . ' ' . $l['PostNomBenef'] . ' ' . $l['PrenomBenef']),
        $l['OptionEtude'], $l['SectionEtude'], $l['Mention'],
    ];
    foreach ($valeurs as $i => $v) { $pdf->Cell($widths[$i], 7, pdfStr((string) $v), 1); }
    $pdf->Ln();
}

$pdf->SetFont('Arial', 'B', 10);
$pdf->Ln(3);
$pdf->Cell(0, 8, pdfStr('Total des diplomes retires : ' . count($lignes)), 0, 1);

$pdf->Output('I', 'statistique_retraits.pdf');
