<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'responsable_financier', 'assistant_financier']);

$user = getCurrentUser();
$userRoles = getUserRoles($user);
$canEdit = (bool) array_intersect($userRoles, ['responsable_financier', 'assistant_financier']);

if (!$canEdit) {
    setFlash('error', 'Vous n\'avez pas le droit de saisir une dépense.');
    header('Location: depenses.php');
    exit;
}

$db = getDbConnection();
$projets = $db->query('SELECT id, nom FROM projet ORDER BY nom ASC')->fetchAll();
$errors = [];
$old = ['projet_id' => '', 'libelle' => '', 'montant' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['projet_id'] = (int) ($_POST['projet_id'] ?? 0);
    $old['libelle']   = trim((string) ($_POST['libelle'] ?? ''));
    $old['montant']   = (float) ($_POST['montant'] ?? 0);

    if ($old['projet_id'] <= 0) $errors[] = 'Veuillez sélectionner un projet.';
    if ($old['libelle'] === '') $errors[] = 'Le libellé est obligatoire.';
    if ($old['montant'] <= 0) $errors[] = 'Le montant doit être supérieur à 0.';

    if (!$errors) {
        $insert = $db->prepare('INSERT INTO depense (projet_id, libelle, montant, date_depense, saisi_par, statut) VALUES (:projet_id, :libelle, :montant, CURRENT_DATE, :saisi_par, \'en_attente\')');
        $insert->execute([
            ':projet_id' => $old['projet_id'],
            ':libelle'   => $old['libelle'],
            ':montant'   => $old['montant'],
            ':saisi_par' => getCurrentUserId(),
        ]);

        logAction('Saisie de dépense', 'depense', (int) $db->lastInsertId(), 'Libellé : ' . $old['libelle'] . ' - Montant : ' . formatPrice($old['montant']));

        setFlash('success', 'La dépense a été enregistrée. En attente de validation par le RAF.');
        header('Location: depenses.php');
        exit;
    }
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Finances</span>
        <h2><span class="module-title-icon"><i class="fas fa-plus"></i></span> Nouvelle dépense</h2>
        <p>Enregistrez une pièce comptable pour un projet.</p>
    </div>
    <a href="depenses.php" class="btn btn-outline-primary"><i class="fas fa-arrow-left"></i> Retour</a>
</div>

<?php renderFlash(); ?>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="card module-form-card">
    <div class="card-body">
        <form method="post">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Projet concerné *</label>
                    <select name="projet_id" class="form-select" required>
                        <option value="">-- Sélectionner un projet --</option>
                        <?php foreach ($projets as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= $old['projet_id'] == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Montant (FCFA) *</label>
                    <input type="number" name="montant" class="form-control" required value="<?= htmlspecialchars($old['montant']) ?>" placeholder="Ex : 150000">
                </div>
                <div class="col-12">
                    <label class="form-label">Libellé de la dépense *</label>
                    <input type="text" name="libelle" class="form-control" required value="<?= htmlspecialchars($old['libelle']) ?>" placeholder="Ex : Achat de fournitures de bureau">
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save"></i> Enregistrer la dépense</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>