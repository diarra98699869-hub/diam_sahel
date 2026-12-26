<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme', 'chef_projet', 'assistant_projet', 'agent']);

$db = getDbConnection();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id === 0) {
    header('Location: liste.php');
    exit;
}

$stmt = $db->prepare('SELECT * FROM sous_activite WHERE id = :id');
$stmt->execute([':id' => $id]);
$sous_activite = $stmt->fetch();

if (!$sous_activite) {
    header('Location: liste.php');
    exit;
}

$activite_id = $sous_activite['activite_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $assigne_a = !empty($_POST['assigne_a']) ? (int) $_POST['assigne_a'] : null;
    $date_echeance = !empty($_POST['date_echeance']) ? $_POST['date_echeance'] : null;
    $cout_estime = !empty($_POST['cout_estime']) ? (float) $_POST['cout_estime'] : 0.00;
    $statut = $_POST['statut'] ?? 'non_demarre';

    if ($titre !== '') {
        $stmtUpdate = $db->prepare('UPDATE sous_activite SET titre = :titre, assigne_a = :assigne_a, date_echeance = :date_echeance, cout_estime = :cout_estime, statut = :statut WHERE id = :id');
        $stmtUpdate->execute([
            ':titre' => $titre,
            ':assigne_a' => $assigne_a,
            ':date_echeance' => $date_echeance,
            ':cout_estime' => $cout_estime,
            ':statut' => $statut,
            ':id' => $id
        ]);
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash_success'] = 'Sous-activité mise à jour avec succès.';
        
        header('Location: detail.php?id=' . $activite_id);
        exit;
    }
}

require_once __DIR__ . '/../inc/header.php';

$utilisateurs = $db->query('SELECT id, nom FROM utilisateur ORDER BY nom ASC')->fetchAll();
?>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white">
                    <h4 class="mb-0">Modifier la sous-activité</h4>
                </div>
                <div class="card-body">
                    <?php renderFlash(); ?>
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Titre de la sous-activité <span class="text-danger">*</span></label>
                            <input type="text" name="titre" class="form-control" value="<?= htmlspecialchars($sous_activite['titre']) ?>" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Assigné à</label>
                                <select name="assigne_a" class="form-select">
                                    <option value="">Non assigné</option>
                                    <?php foreach ($utilisateurs as $u): ?>
                                        <option value="<?= $u['id'] ?>" <?= ($sous_activite['assigne_a'] == $u['id']) ? 'selected' : '' ?>><?= htmlspecialchars($u['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date d'échéance</label>
                                <input type="date" name="date_echeance" class="form-control" value="<?= htmlspecialchars($sous_activite['date_echeance'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Coût estimé (FCFA)</label>
                                <input type="number" step="0.01" name="cout_estime" class="form-control" value="<?= htmlspecialchars($sous_activite['cout_estime']) ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Statut</label>
                                <select name="statut" class="form-select">
                                    <option value="non_demarre" <?= $sous_activite['statut'] === 'non_demarre' ? 'selected' : '' ?>>Non démarré</option>
                                    <option value="en_cours" <?= $sous_activite['statut'] === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                                    <option value="termine" <?= $sous_activite['statut'] === 'termine' ? 'selected' : '' ?>>Terminé</option>
                                </select>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between mt-4">
                            <a href="detail.php?id=<?= $activite_id ?>" class="btn btn-light">Annuler</a>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer les modifications</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../inc/footer.php'; ?>