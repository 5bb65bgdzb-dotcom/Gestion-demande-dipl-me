<?php
/**
 * Fonctions utilitaires partagees par tous les modules.
 */

/** Echappement HTML court pour l'affichage. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Formate un montant en devise (USD, 2 decimales). */
function formatMontant($montant): string
{
    return number_format((float) $montant, 2, ',', ' ') . ' $';
}

/** Formate une date SQL (Y-m-d ou Y-m-d H:i:s) en d/m/Y. */
function formatDate(?string $date): string
{
    if (empty($date)) {
        return '-';
    }
    $ts = strtotime($date);
    return $ts ? date('d/m/Y', $ts) : '-';
}

function formatDateHeure(?string $date): string
{
    if (empty($date)) {
        return '-';
    }
    $ts = strtotime($date);
    return $ts ? date('d/m/Y H:i', $ts) : '-';
}

/** Retourne l'IdDate correspondant a une date donnee (cree la ligne si absente). */
function getOrCreateDate(PDO $pdo, string $date): int
{
    $stmt = $pdo->prepare('SELECT IdDate FROM dateref WHERE DateValeur = :d');
    $stmt->execute(['d' => $date]);
    $id = $stmt->fetchColumn();

    if ($id !== false) {
        return (int) $id;
    }

    $insert = $pdo->prepare('INSERT INTO dateref (DateValeur) VALUES (:d)');
    $insert->execute(['d' => $date]);
    return (int) $pdo->lastInsertId();
}

/** Genere le numero metier "DEM-AAAA-000123" apres insertion d'une demande. */
function generateNumeroDemande(int $numDemande): string
{
    return 'DEM-' . date('Y') . '-' . str_pad((string) $numDemande, 6, '0', STR_PAD_LEFT);
}

/** Genere le numero de recu "REC-AAAA-000123" apres insertion d'un paiement. */
function generateNumeroRecu(int $numPaiement): string
{
    return 'REC-' . date('Y') . '-' . str_pad((string) $numPaiement, 6, '0', STR_PAD_LEFT);
}

/** Montant total deja paye pour une demande. */
function montantPayePourDemande(PDO $pdo, int $numDemande): float
{
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(MontantPaye), 0) FROM historiquepaiement WHERE NumDemande = :id');
    $stmt->execute(['id' => $numDemande]);
    return (float) $stmt->fetchColumn();
}

/** Montant attendu (frais rattache) pour une demande. */
function montantAttenduPourDemande(PDO $pdo, int $numDemande): float
{
    $stmt = $pdo->prepare(
        'SELECT f.Montant FROM demande d JOIN frais f ON f.CodFrais = d.CodFrais WHERE d.NumDemande = :id'
    );
    $stmt->execute(['id' => $numDemande]);
    $montant = $stmt->fetchColumn();
    return $montant !== false ? (float) $montant : 0.0;
}

/** Une demande est consideree payee si le total encaisse couvre le frais attendu. */
function isDemandePayee(PDO $pdo, int $numDemande): bool
{
    $attendu = montantAttenduPourDemande($pdo, $numDemande);
    if ($attendu <= 0) {
        return false; // pas de frais defini -> on ne peut pas conclure au paiement
    }
    return montantPayePourDemande($pdo, $numDemande) >= $attendu;
}

/** Diplome associe a une demande via concerner1 (derniere association), ou null. */
function getDiplomeAssocie(PDO $pdo, int $numDemande): ?array
{
    $stmt = $pdo->prepare(
        'SELECT c.IdConcerner, c.StatutVerification, c.DateVerification, c.Observation,
                di.*
         FROM concerner1 c
         JOIN diplome di ON di.NumDiplome = c.NumDiplome
         WHERE c.NumDemande = :id
         ORDER BY c.IdConcerner DESC LIMIT 1'
    );
    $stmt->execute(['id' => $numDemande]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/* ----------------------------- Messages flash ----------------------------- */

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirectTo(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

/** Genere les <option> d'une liste deroulante a partir d'un tableau de lignes PDO. */
function renderOptions(array $rows, string $valueCol, string $labelCol, $selected = null): string
{
    $html = '';
    foreach ($rows as $row) {
        $value = (string) $row[$valueCol];
        $isSelected = $selected !== null && (string) $selected === $value;
        $html .= '<option value="' . e($value) . '"' . ($isSelected ? ' selected' : '') . '>'
               . e($row[$labelCol]) . '</option>';
    }
    return $html;
}

/**
 * FPDF (police standard Helvetica/Arial) attend du texte encode en ISO-8859-1.
 * La base de donnees et les sources PHP sont en UTF-8 : on convertit avant tout
 * affichage dans un document genere par FPDF (Cell, MultiCell, Text...).
 */
function pdfStr($value): string
{
    return mb_convert_encoding((string) $value, 'ISO-8859-1', 'UTF-8');
}

/* ------------------------------- Pagination -------------------------------- */

/** Construit le HTML de pagination en conservant les filtres de la querystring courants. */
function paginationLinks(int $page, int $totalPages, array $extraParams = []): string
{
    if ($totalPages <= 1) {
        return '';
    }
    $html = '<div class="pagination">';
    for ($i = 1; $i <= $totalPages; $i++) {
        $params = array_merge($extraParams, ['page' => $i]);
        $class = $i === $page ? 'active' : '';
        $html .= '<a class="' . $class . '" href="?' . http_build_query($params) . '">' . $i . '</a>';
    }
    $html .= '</div>';
    return $html;
}
