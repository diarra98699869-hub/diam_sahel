<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['coordinateur_programme']);

$db = getDbConnection();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$action = (string) ($_GET['action'] ?? '');

if ($id <= 0 || !in_array($action, ['valider', 'rejeter'], true)) {
    setFlash('error', 'Requête invalide.');
    header('Location: liste.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM proposition WHERE id = ? AND statut = 'en_attente'");
$stmt->execute([$id]);
$proposition = $stmt->fetch();

if (!$proposition) {
    setFlash('error', 'Proposition introuvable ou déjà traitée.');
    header('Location: liste.php');
    exit;
}

if ($action === 'valider') {
    $db->beginTransaction();
    try {
        $db->prepare("UPDATE proposition SET statut = 'validee' WHERE id = ?")->execute([$id]);

        if ($proposition['type'] === 'projet') {
            $stmtProj = $db->prepare(
                "INSERT INTO projet (nom, description, zone, budget, bailleur, chef_projet_id, statut, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, 'en_cours', CURRENT_TIMESTAMP)"
            );
            $stmtProj->execute([
                $proposition['titre'],
                $proposition['description'],
                $proposition['zone'] ?? null,
                $proposition['budget'] ?? 0,
                $proposition['bailleur'] ?? null,
                (int) $proposition['propose_par'],
            ]);
            $newProjId = (int) $db->lastInsertId();

            // Affecter le chef de projet auteur au nouveau projet (compatible MySQL & SQLite)
            $checkMembre = $db->prepare('SELECT id FROM membre_projet WHERE projet_id = ? AND user_id = ?');
            $checkMembre->execute([$newProjId, (int) $proposition['propose_par']]);
            if (!$checkMembre->fetch()) {
                $db->prepare("INSERT INTO membre_projet (projet_id, user_id, role_projet) VALUES (?, ?, 'chef_projet')")
                   ->execute([$newProjId, (int) $proposition['propose_par']]);
            }
        } elseif ($proposition['type'] === 'activite') {
            $stmtAct = $db->prepare(
                "INSERT INTO activite (titre, description, assigne_a, budget, statut, created_at)
                 VALUES (?, ?, ?, ?, 'non_demarre', CURRENT_TIMESTAMP)"
            );
            $stmtAct->execute([
                $proposition['titre'],
                $proposition['description'],
                (int) $proposition['propose_par'],
                $proposition['budget'] ?? 0,
            ]);
        }

        $db->commit();

        logAction(
            'Validation d\'une proposition',
            'proposition',
            $id,
            'Proposition "' . ($proposition['titre'] ?? '') . '" validée (' . ($proposition['type'] ?? '') . ')'
        );
        setFlash('success', 'La proposition a été acceptée et créée avec succès.');
    } catch (Throwable $e) {
        $db->rollBack();
        error_log('Erreur validation proposition : ' . $e->getMessage());
        setFlash('error', 'Erreur lors de la validation de la proposition.');
    }
} else {
    $db->prepare("UPDATE proposition SET statut = 'rejetee' WHERE id = ?")->execute([$id]);

    logAction(
        'Rejet d\'une proposition',
        'proposition',
        $id,
        'Proposition "' . ($proposition['titre'] ?? '') . '" rejetée (' . ($proposition['type'] ?? '') . ')'
    );
    setFlash('info', 'La proposition a été rejetée.');
}

header('Location: liste.php');
exit;
