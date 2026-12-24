<?php
require_once __DIR__ . '/../session_config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../inc/check_auth.php';

requireRole(['responsable_financier', 'assistant_financier']);

$db = getDbConnection();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id === 0) { 
    header('Location: depenses.php'); 
    exit; 
}

$stmt = $db->prepare('SELECT * FROM depense WHERE id = :id');
$stmt->execute([':id' => $id]);
$depense = $stmt->fetch();

if (!$depense || $depense['statut'] !== 'en_attente') {
    header('Location: depenses.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $libelle = trim($_POST['libelle'] ?? '');
    $montant = (float) ($_POST['montant'] ?? 0);
    
    if ($libelle !== '' && $montant > 0) {
        $stmtUpdate = $db->prepare('UPDATE depense SET libelle = :libelle, montant = :montant WHERE id = :id');
        $stmtUpdate->execute([':libelle' => $libelle, ':montant' => $montant, ':id' => $id]);
        
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['flash_success'] = 'Dépense modifiée avec succès.';
        header('Location: depenses.php');
        exit;
    }
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white">
                    <h4 class="mb-0">Modifier la dépense</h4>
                </div>
                <div class="card-body">
                    <?php renderFlash(); ?>
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Libellé <span class="text-danger">*</span></label>
                            <input type="text" name="libelle" class="form-control" value="<?= htmlspecialchars($depense['libelle']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Montant (FCFA) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="montant" class="form-control" value="<?= htmlspecialchars($depense['montant']) ?>" required>
                        </div>
                        <div class="d-flex justify-content-between mt-4">
                            <a href="depenses.php" class="btn btn-light">Annuler</a>
                            <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Enregistrer les modifications</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../inc/footer.php'; ?>