<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme', 'chef_projet', 'assistant_projet', 'agent']);

$db = getDbConnection();
$activite_id = isset($_GET['activite_id']) ? (int) $_GET['activite_id'] : 0;

if ($activite_id === 0) {
    header('Location: liste.php');
    exit;
}

$stmtAct = $db->prepare('SELECT titre FROM activite WHERE id = :id');
$stmtAct->execute([':id' => $activite_id]);
$activite = $stmtAct->fetch();

if (!$activite) {
    header('Location: liste.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $assigne_a = !empty($_POST['assigne_a']) ? (int) $_POST['assigne_a'] : null;
    $date_echeance = !empty($_POST['date_echeance']) ? $_POST['date_echeance'] : null;
    $cout_estime = !empty($_POST['cout_estime']) ? (float) $_POST['cout_estime'] : 0.00;
    $statut = $_POST['statut'] ?? 'non_demarre';

    if ($titre !== '') {
        $stmt = $db->prepare('INSERT INTO sous_activite (activite_id, titre, assigne_a, date_echeance, cout_estime, statut) VALUES (:activite_id, :titre, :assigne_a, :date_echeance, :cout_estime, :statut)');
        $stmt->execute([
            ':activite_id' => $activite_id,
            ':titre' => $titre,
            ':assigne_a' => $assigne_a,
            ':date_echeance' => $date_echeance,
            ':cout_estime' => $cout_estime,
            ':statut' => $statut
        ]);
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash_success'] = 'Sous-activité ajoutée avec succès.';
        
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
                    <h4 class="mb-0">Ajouter une sous-activité</h4>
                    <p class="text-muted mb-0">Activité parente : <strong><?= htmlspecialchars($activite['titre']) ?></strong></p>
                </div>
                <div class="card-body">
                    <?php renderFlash(); ?>
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Titre de la sous-activité <span class="text-danger">*</span></label>
                            <input type="text" name="titre" class="form-control" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Assigné à</label>
                                <select name="assigne_a" class="form-select">
                                    <option value="">Non assigné</option>
                                    <?php foreach ($utilisateurs as $u): ?>
                                        <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date d'échéance</label>
                                <input type="date" name="date_echeance" class="form-control">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Coût estimé (FCFA)</label>
                                <input type="number" step="0.01" name="cout_estime" class="form-control" value="0.00">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Statut initial</label>
                                <select name="statut" class="form-select">
                                    <option value="non_demarre">Non démarré</option>
                                    <option value="en_cours">En cours</option>
                                    <option value="termine">Terminé</option>
                                </select>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between mt-4">
                            <a href="detail.php?id=<?= $activite_id ?>" class="btn btn-light">Annuler</a>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../inc/footer.php'; ?>