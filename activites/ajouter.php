<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme']);

$db = getDbConnection();
$projects = $db->query('SELECT id, nom FROM projet ORDER BY nom ASC')->fetchAll();
$users = $db->query('SELECT id, nom, email FROM utilisateur ORDER BY nom ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim((string) ($_POST['titre'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $projetId = isset($_POST['projet_id']) ? (int) $_POST['projet_id'] : 0;
    $assignUser = isset($_POST['assigne_a']) ? (int) $_POST['assigne_a'] : 0;
    $dateEcheance = trim((string) ($_POST['date_echeance'] ?? ''));
    $statut = trim((string) ($_POST['statut'] ?? 'en_cours'));
    $priorite = trim((string) ($_POST['priorite'] ?? 'moyenne'));

    if ($titre === '') {
        setFlash('error', 'Le titre de l’activité est obligatoire.');
    } else {
        $stmt = $db->prepare('INSERT INTO activite (titre, description, projet_id, assigne_a, date_echeance, statut, priorite) VALUES (:titre, :description, :projet_id, :assigne_a, :date_echeance, :statut, :priorite)');
        $stmt->execute([
            ':titre' => $titre,
            ':description' => $description,
            ':projet_id' => $projetId ?: null,
            ':assigne_a' => $assignUser ?: null,
            ':date_echeance' => $dateEcheance ?: null,
            ':statut' => $statut,
            ':priorite' => $priorite,
        ]);

        logAction('Création d\'activité', 'activite', (int) $db->lastInsertId(), 'Titre : ' . $titre);

        setFlash('success', 'L’activité a bien été ajoutée.');
        header('Location: liste.php');
        exit;
    }
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-activities mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Exécution & résultats</span>
        <h2><span class="module-title-icon"><i class="fas fa-square-plus"></i></span> Ajouter une activité</h2>
        <p>Créez une tâche, rattachez-la à un projet et définissez son suivi.</p>
    </div>
    <a href="liste.php" class="btn btn-outline-primary"><i class="fas fa-arrow-left"></i> Retour aux activités</a>
</div>

<?php renderFlash(); ?>

<div class="card module-form-card">
    <div class="module-form-heading"><span class="module-form-heading-icon"><i class="fas fa-list-check"></i></span><div><h3>Détails de l’activité</h3><p>Définissez le projet, le responsable, la priorité et l’échéance.</p></div></div>
    <div class="card-body">
        <form method="post" class="module-form">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Titre <span class="text-danger">*</span></label>
                    <input type="text" name="titre" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Projet</label>
                    <select name="projet_id" class="form-select">
                        <option value="">-- Aucun projet --</option>
                        <?php foreach ($projects as $project): ?>
                            <option value="<?= (int) $project['id'] ?>"><?= htmlspecialchars($project['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Assigné à</label>
                    <select name="assigne_a" class="form-select">
                        <option value="">-- Non assigné --</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?= (int) $user['id'] ?>"><?= htmlspecialchars($user['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Date d’échéance</label>
                    <input type="date" name="date_echeance" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Statut</label>
                    <select name="statut" class="form-select">
                        <option value="non_demarre">Non démarré</option>
                        <option value="en_cours" selected>En cours</option>
                        <option value="termine">Terminé</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Priorité</label>
                    <select name="priorite" class="form-select">
                        <option value="basse">Basse</option>
                        <option value="moyenne" selected>Moyenne</option>
                        <option value="haute">Haute</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="4" placeholder="Détails de l’activité..."></textarea>
                </div>
                <div class="col-12 module-form-actions">
                    <a href="liste.php" class="btn btn-light">Annuler</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>