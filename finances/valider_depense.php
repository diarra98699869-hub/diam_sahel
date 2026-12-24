<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['responsable_financier']);

$db = getDbConnection();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$action = (string) ($_GET['action'] ?? '');

if ($id > 0 && in_array($action, ['valider', 'rejeter'], true)) {
    $stmtInfo = $db->prepare('SELECT d.*, p.nom AS projet_nom FROM depense d LEFT JOIN projet p ON p.id = d.projet_id WHERE d.id = :id');
    $stmtInfo->execute([':id' => $id]);
    $depense = $stmtInfo->fetch();

    if ($depense && $depense['statut'] === 'en_attente') {
        $nouveauStatut = ($action === 'valider') ? 'valide' : 'rejete';

        $stmt = $db->prepare('UPDATE depense SET statut = :statut, valide_par = :valide_par, date_validation = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute([
            ':statut'     => $nouveauStatut,
            ':valide_par' => getCurrentUserId(),
            ':id'         => $id,
        ]);

        $actionTexte = ($action === 'valider') ? 'Validation de dépense' : 'Rejet de dépense';
        $detailsTexte = 'Projet : ' . ($depense['projet_nom'] ?? 'Inconnu') . ' - Libellé : ' . ($depense['libelle'] ?? '') . ' - Montant : ' . formatPrice($depense['montant']);
        logAction($actionTexte, 'depense', $id, $detailsTexte);

        setFlash('success', 'La dépense a été ' . ($action === 'valider' ? 'validée' : 'rejetée') . ' avec succès.');
    }
}

header('Location: depenses.php');
exit;
