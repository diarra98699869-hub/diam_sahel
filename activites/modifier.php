<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme', 'chef_projet']);

$db = getDbConnection();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id === 0) {
    header('Location: liste.php');
    exit;
}

$stmt = $db->prepare('SELECT * FROM activite WHERE id = :id');
$stmt->execute([':id' => $id]);
$activite = $stmt->fetch();

if (!$activite) {
    header('Location: liste.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $projet_id = (int) ($_POST['projet_id'] ?? 0);
    $assigne_a = !empty($_POST['assigne_a']) ? (int) $_POST['assigne_a'] : null;
    $date_echeance = !empty($_POST['date_echeance']) ? $_POST['date_echeance'] : null;
    $statut = $_POST['statut'] ?? 'non_demarre';
    $priorite = $_POST['priorite'] ?? 'moyenne';

    if ($titre !== '') {
        $stmtUpdate = $db->prepare('UPDATE activite SET titre = :titre, description = :description, projet_id = :projet_id, assigne_a = :assigne_a, date_echeance = :date_echeance, statut = :statut, priorite = :priorite WHERE id = :id');
        $stmtUpdate->execute([
            ':titre' => $titre,
            ':description' => $description,
            ':projet_id' => $projet_id,
            ':assigne_a' => $assigne_a,
            ':date_echeance' => $date_echeance,
            ':statut' => $statut,
            ':priorite' => $priorite,
            ':id' => $id
        ]);
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash_success'] = 'Activité mise à jour avec succès.';
        
        header('Location: liste.php');
        exit;
    }
}

require_once __DIR__ . '/../inc/header.php';

$projects = $db->query('SELECT id, nom FROM projet ORDER BY nom ASC')->fetchAll();
$utilisateurs = $db->query('SELECT id, nom FROM utilisateur ORDER BY nom ASC')->fetchAll();
?>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">Modifier l'activité</h4>
                    <a href="liste.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
                </div>
                <div class="card-body">
                    <?php renderFlash(); ?>
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Titre de l'activité <span class="text-danger">*</span></label>
                            <input type="text" name="titre" class="form-control" value="<?= htmlspecialchars($activite['titre']) ?>" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Projet</label>
                                <select name="projet_id" class="form-select" required>
                                    <option value="">Sélectionner un projet</option>
                                    <?php foreach ($projects as $p): ?>
                                        <option value="<?= $p['id'] ?>" <?= ($activite['projet_id'] == $p['id']) ? 'selected' : '' ?>><?= htmlspecialchars($p['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Assigné à</label>
                                <select name="assigne_a" class="form-select">
                                    <option value="">Non assigné</option>
                                    <?php foreach ($utilisateurs as $u): ?>
                                        <option value="<?= $u['id'] ?>" <?= ($activite['assigne_a'] == $u['id']) ? 'selected' : '' ?>><?= htmlspecialchars($u['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Date d'échéance</label>
                                <input type="date" name="date_echeance" class="form-control" value="<?= htmlspecialchars($activite['date_echeance'] ?? '') ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Statut</label>
                                <select name="statut" class="form-select">
                                    <option value="non_demarre" <?= $activite['statut'] === 'non_demarre' ? 'selected' : '' ?>>Non démarré</option>
                                    <option value="en_cours" <?= $activite['statut'] === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                                    <option value="termine" <?= $activite['statut'] === 'termine' ? 'selected' : '' ?>>Terminé</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Priorité</label>
                                <select name="priorite" class="form-select">
                                    <option value="basse" <?= $activite['priorite'] === 'basse' ? 'selected' : '' ?>>Basse</option>
                                    <option value="moyenne" <?= $activite['priorite'] === 'moyenne' ? 'selected' : '' ?>>Moyenne</option>
                                    <option value="haute" <?= $activite['priorite'] === 'haute' ? 'selected' : '' ?>>Haute</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($activite['description'] ?? '') ?></textarea>
                        </div>

                        <div class="text-end mt-4">
                            <a href="liste.php" class="btn btn-light">Annuler</a>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer les modifications</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../inc/footer.php'; ?>