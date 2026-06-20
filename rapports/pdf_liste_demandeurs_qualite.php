<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
require_once __DIR__ . '/../lib/fpdf/fpdf.php';

$pdo = getPDO();
$codQual = $_GET['qualite'] ?? '';

$where = '';
$params = [];
if ($codQual !== '') {
    $where = 'WHERE q.CodQual = :qual';
    $params['qual'] = $codQual;
}

$stmt = $pdo->prepare(
    "SELECT q.CodQual, q.LibQual, d.MatriElev, p.Nom, p.PostNom, p.Prenom, s.LibSex, p.Telephone, a.LibAdresse
     FROM demandeur d
     JOIN personne p ON p.NumAct = d.NumAct
     JOIN qualite q ON q.CodQual = d.CodQual
     LEFT JOIN sexe s ON s.CodSex = p.CodSex
     LEFT JOIN adresse a ON a.IdAdresse = p.IdAdresse
     $where
     ORDER BY q.LibQual, p.Nom, p.PostNom"
);
$stmt->execute($params);
$lignes = $stmt->fetchAll();

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->SetMargins(10, 10, 10);
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(0, 8, pdfStr('Etat de sortie n°4 - Liste des demandeurs par qualite'), 0, 1, 'C');
$pdf->Ln(4);

$widths = [25, 35, 50, 35, 35, 20, 35, 50];
$headers = ['Code qual.', 'Libelle qualite', 'N° demandeur', 'Nom', 'Postnom', 'Sexe', 'Telephone', 'Adresse'];

$pdf->SetFont('Arial', 'B', 9);
foreach ($headers as $i => $h) { $pdf->Cell($widths[$i], 8, pdfStr($h), 1, 0, 'C'); }
$pdf->Ln();

$pdf->SetFont('Arial', '', 8);
$codCourant = null;
$compteur = 0;
$libCourant = '';
foreach ($lignes as $l) {
    if ($codCourant !== null && $l['CodQual'] !== $codCourant) {
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell(array_sum(array_slice($widths, 0, 7)), 7, pdfStr('Nombre total demandeur/' . $libCourant), 1);
        $pdf->Cell($widths[7], 7, (string) $compteur, 1, 1, 'C');
        $pdf->SetFont('Arial', '', 8);
        $compteur = 0;
    }
    $codCourant = $l['CodQual'];
    $libCourant = $l['LibQual'];
    $compteur++;

    $valeurs = [
        $l['CodQual'], $l['LibQual'], 'D' . str_pad((string) $l['MatriElev'], 5, '0', STR_PAD_LEFT),
        $l['Nom'], $l['PostNom'], $l['LibSex'], $l['Telephone'] ?: '-', $l['LibAdresse'] ?: '-',
    ];
    foreach ($valeurs as $i => $v) { $pdf->Cell($widths[$i], 7, pdfStr((string) $v), 1); }
    $pdf->Ln();
}
if ($codCourant !== null) {
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->Cell(array_sum(array_slice($widths, 0, 7)), 7, pdfStr('Nombre total demandeur/' . $libCourant), 1);
    $pdf->Cell($widths[7], 7, (string) $compteur, 1, 1, 'C');
}

$pdf->SetFont('Arial', 'B', 10);
$pdf->Ln(3);
$pdf->Cell(0, 8, pdfStr('Total general : ' . count($lignes) . ' demandeur(s)'), 0, 1);

$pdf->Output('I', 'liste_demandeurs_qualite.pdf');
