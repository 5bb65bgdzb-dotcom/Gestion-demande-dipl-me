<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
require_once __DIR__ . '/../lib/fpdf/fpdf.php';

$pdo = getPDO();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT de.NumDemande, de.NumeroDemande, de.TypeDemande, de.StatutDemande,
            dm.MatriElev, p.Nom, p.PostNom, p.Prenom, p.DateNaissance,
            s.LibSex,
            ad.Avenue, ad.NumeroParcelle, ad.Quartier, ad.Commune,
            an.LibAnnee AS AnneeScolaireDiplome
     FROM demande de
     JOIN demandeur dm ON dm.MatriElev = de.MatriElev
     JOIN personne p ON p.NumAct = dm.NumAct
     LEFT JOIN sexe s ON s.CodSex = p.CodSex
     LEFT JOIN adresse ad ON ad.IdAdresse = p.IdAdresse
     LEFT JOIN (SELECT NumDemande, MAX(IdConcerner) AS MaxId FROM concerner1 GROUP BY NumDemande) latest
       ON latest.NumDemande = de.NumDemande
     LEFT JOIN concerner1 c ON c.IdConcerner = latest.MaxId
     LEFT JOIN anneescolaire an ON an.CodAnnee = c.CodAnnee
     WHERE de.NumDemande = :id"
);
$stmt->execute(['id' => $id]);
$demande = $stmt->fetch();

if (!$demande) {
    http_response_code(404);
    die('Demande introuvable.');
}

$stmt = $pdo->prepare('SELECT NumPiece FROM piecejustificative WHERE NumDemande = :id ORDER BY NumPiece');
$stmt->execute(['id' => $id]);
$pieces = array_column($stmt->fetchAll(), 'NumPiece');
$piecesStr = empty($pieces) ? '-' : implode(', ', array_map(fn($n) => 'N°' . $n, $pieces));

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->SetMargins(18, 18, 18);
$pdf->AddPage();

$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(0, 8, pdfStr("Formulaire de demande d'un diplome"), 0, 1, 'C');
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, pdfStr('Demande N° ' . $demande['NumeroDemande']), 0, 1, 'C');
$pdf->Ln(8);

function ligneChamp($pdf, $label, $valeur, $largeurLabel = 60)
{
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell($largeurLabel, 8, pdfStr($label), 0);
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(0, 8, pdfStr((string) $valeur), 0, 1);
}

ligneChamp($pdf, 'Numero demandeur :', 'D' . str_pad((string) $demande['MatriElev'], 5, '0', STR_PAD_LEFT));
ligneChamp($pdf, 'Annee scolaire :', $demande['AnneeScolaireDiplome'] ?? '-');
ligneChamp($pdf, 'Type demande :', $demande['TypeDemande']);
ligneChamp($pdf, 'Sexe :', $demande['LibSex']);
ligneChamp($pdf, 'Statut demande :', $demande['StatutDemande']);
$pdf->Ln(4);

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 8, pdfStr('Identite et adresse'), 0, 1);
$pdf->Ln(1);

ligneChamp($pdf, 'Annee scolaire diplome :', $demande['AnneeScolaireDiplome'] ?? '-');
ligneChamp($pdf, 'Nom demandeur :', $demande['Nom']);
ligneChamp($pdf, 'Post nom :', $demande['PostNom']);
ligneChamp($pdf, 'Prenom :', $demande['Prenom']);
ligneChamp($pdf, 'Date naissance :', formatDate($demande['DateNaissance']));
ligneChamp($pdf, 'Avenue :', $demande['Avenue'] ?: '-');
ligneChamp($pdf, 'Numero parcelle :', $demande['NumeroParcelle'] ?: '-');
ligneChamp($pdf, 'Quartier :', $demande['Quartier'] ?: '-');
ligneChamp($pdf, 'Commune :', $demande['Commune'] ?: '-');
ligneChamp($pdf, 'Numero piece(s) justificative(s) :', $piecesStr);

$pdf->Ln(20);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 8, pdfStr('Fait a Kinshasa, le ..... / ..... / ..........'), 0, 1, 'R');
$pdf->Ln(14);
$pdf->Cell(90, 6, pdfStr("Signature de l'agent"), 0, 0, 'C');
$pdf->Cell(0, 6, pdfStr('Signature du demandeur'), 0, 1, 'C');

$pdf->Output('I', 'formulaire_demande_' . $demande['NumeroDemande'] . '.pdf');
