<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
require_once __DIR__ . '/../lib/fpdf/fpdf.php';

$pdo = getPDO();
$codAnnee = $_GET['annee'] ?? '';

$where = '';
$params = [];
if ($codAnnee !== '') {
    $where = 'WHERE c.CodAnnee = :annee';
    $params['annee'] = $codAnnee;
}

$stmt = $pdo->prepare(
    "SELECT h.NumPaiement, dr.DateValeur AS DatePaiement, h.NumRecu, h.MontantPaye,
            p.Nom, p.PostNom, p.Prenom, f.LibFrais, an.LibAnnee
     FROM historiquepaiement h
     JOIN dateref dr ON dr.IdDate = h.IdDate
     JOIN demande de ON de.NumDemande = h.NumDemande
     JOIN demandeur d ON d.MatriElev = de.MatriElev
     JOIN personne p ON p.NumAct = d.NumAct
     LEFT JOIN frais f ON f.CodFrais = h.CodFrais
     LEFT JOIN (SELECT NumDemande, MAX(IdConcerner) AS MaxId FROM concerner1 GROUP BY NumDemande) latest
       ON latest.NumDemande = de.NumDemande
     LEFT JOIN concerner1 c ON c.IdConcerner = latest.MaxId
     LEFT JOIN anneescolaire an ON an.CodAnnee = c.CodAnnee
     $where ORDER BY dr.DateValeur, h.NumPaiement"
);
$stmt->execute($params);
$lignes = $stmt->fetchAll();
$totalEncaisse = array_sum(array_column($lignes, 'MontantPaye'));

$annLib = '';
if ($codAnnee !== '') {
    $stmt = $pdo->prepare('SELECT LibAnnee FROM anneescolaire WHERE CodAnnee = :id');
    $stmt->execute(['id' => $codAnnee]);
    $annLib = (string) $stmt->fetchColumn();
}

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->SetMargins(10, 10, 10);
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(0, 8, pdfStr('Etat de sortie n°3 - Historique des paiements par annee scolaire'), 0, 1, 'C');
$pdf->SetFont('Arial', '', 9);
$pdf->Cell(0, 6, pdfStr($annLib !== '' ? 'Annee scolaire : ' . $annLib : 'Toutes les annees scolaires'), 0, 1, 'C');
$pdf->Ln(4);

$widths = [25, 25, 30, 50, 28, 45, 35];
$headers = ['N° paiement', 'Date paiement', 'N° recu', 'Nom demandeur', 'Montant paye', 'Frais concerne', 'Annee scolaire'];

$pdf->SetFont('Arial', 'B', 9);
foreach ($headers as $i => $h) { $pdf->Cell($widths[$i], 8, pdfStr($h), 1, 0, 'C'); }
$pdf->Ln();

$pdf->SetFont('Arial', '', 8);
foreach ($lignes as $l) {
    $valeurs = [
        $l['NumPaiement'], formatDate($l['DatePaiement']), $l['NumRecu'],
        trim($l['Nom'] . ' ' . $l['PostNom'] . ' ' . $l['Prenom']),
        formatMontant($l['MontantPaye']), $l['LibFrais'], $l['LibAnnee'] ?? '-',
    ];
    foreach ($valeurs as $i => $v) { $pdf->Cell($widths[$i], 7, pdfStr((string) $v), 1); }
    $pdf->Ln();
}

$pdf->SetFont('Arial', 'B', 10);
$pdf->Ln(3);
$pdf->Cell(0, 8, pdfStr('Total des montants encaisses : ' . formatMontant($totalEncaisse)), 0, 1);

$pdf->Output('I', 'historique_paiements.pdf');
