<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['responsable_financier']);

$db = getDbConnection();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: budget.php');
    exit;
}

$stmt = $db->prepare('SELECT b.*, p.nom AS projet_nom FROM budget b LEFT JOIN projet p ON p.id = b.projet_id WHERE b.id = :id');
$stmt->execute([':id' => $id]);
$budget = $stmt->fetch();

if (!$budget) {
    setFlash('error', 'Budget introuvable.');
    header('Location: budget.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $previsionnel = (float) ($_POST['previsionnel'] ?? 0);
    $engage       = (float) ($_POST['engage'] ?? 0);
    $liquide      = (float) ($_POST['liquide'] ?? 0);

    $update = $db->prepare('UPDATE budget SET previsionnel = :prev, engage = :eng, liquide = :liq, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
    $update->execute([
        ':prev' => $previsionnel,
        ':eng'  => $engage,
        ':liq'  => $liquide,
        ':id'   => $id,
    ]);

    logAction('Modification de budget', 'budget', $id, 'Projet : ' . ($budget['projet_nom'] ?? '') . ' | Prévisionnel : ' . formatPrice($previsionnel));
    setFlash('success', 'Le budget a été mis à jour avec succès.');
    header('Location: budget.php');
    exit;
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-finance mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Finances</span>
        <h2><span class="module-title-icon"><i class="fas fa-pen"></i></span> Modifier le budget</h2>
        <p>Projet : <strong><?= htmlspecialchars($budget['projet_nom'] ?? '—') ?></strong></p>
    </div>
    <a href="budget.php" class="btn btn-outline-primary"><i class="fas fa-arrow-left"></i> Retour</a>
</div>

<?php renderFlash(); ?>

<div class="card module-form-card">
    <div class="card-body">
        <form method="post">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Montant Prévisionnel (FCFA) *</label>
                    <input type="number" step="0.01" min="0" name="previsionnel" class="form-control" required value="<?= htmlspecialchars((string) $budget['previsionnel']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Montant Engagé (FCFA)</label>
                    <input type="number" step="0.01" min="0" name="engage" class="form-control" value="<?= htmlspecialchars((string) $budget['engage']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Montant Liquidé (FCFA)</label>
                    <input type="number" step="0.01" min="0" name="liquide" class="form-control" value="<?= htmlspecialchars((string) $budget['liquide']) ?>">
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save"></i> Enregistrer les modifications</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
