<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['responsable_financier']);

$db = getDbConnection();
$errors = [];
$old = ['projet_id' => '', 'previsionnel' => '', 'engage' => '', 'liquide' => ''];

$projets = $db->query('SELECT id, nom FROM projet ORDER BY nom ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['projet_id'] = (int) ($_POST['projet_id'] ?? 0);
    $old['previsionnel'] = (float) ($_POST['previsionnel'] ?? 0);
    $old['engage'] = (float) ($_POST['engage'] ?? 0);
    $old['liquide'] = (float) ($_POST['liquide'] ?? 0);

    if ($old['projet_id'] <= 0) {
        $errors[] = 'Veuillez sélectionner un projet.';
    }

    if (!$errors) {
        $check = $db->prepare('SELECT id FROM budget WHERE projet_id = :projet_id');
        $check->execute([':projet_id' => $old['projet_id']]);
        
        if ($check->fetch()) {
            $errors[] = 'Un budget existe déjà pour ce projet. Veuillez le modifier au lieu d\'en créer un nouveau.';
        } else {
            $insert = $db->prepare('INSERT INTO budget (projet_id, previsionnel, engage, liquide) VALUES (:projet_id, :previsionnel, :engage, :liquide)');
            $insert->execute([
                ':projet_id' => $old['projet_id'],
                ':previsionnel' => $old['previsionnel'],
                ':engage' => $old['engage'],
                ':liquide' => $old['liquide'],
            ]);

            logAction('Création de budget', 'budget', (int) $db->lastInsertId(), 'Prévisionnel : ' . formatPrice($old['previsionnel']));
            setFlash('success', 'Le budget a été enregistré avec succès.');
            header('Location: budget.php');
            exit;
        }
    }
}

require_once __DIR__ . '/../inc/header.php';
?>

<div class="module-page-header module-finance mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Finances</span>
        <h2><span class="module-title-icon"><i class="fas fa-plus"></i></span> Ajouter un budget</h2>
        <p>Définissez le budget prévisionnel pour un projet.</p>
    </div>
    <a href="budget.php" class="btn btn-outline-primary"><i class="fas fa-arrow-left"></i> Retour</a>
</div>

<?php renderFlash(); ?>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card module-form-card">
    <div class="card-body">
        <form method="post">
            <div class="row g-3">
                <div class="col-md-12">
                    <label class="form-label">Projet concerné *</label>
                    <select name="projet_id" class="form-select" required>
                        <option value="">-- Sélectionner un projet --</option>
                        <?php foreach ($projets as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= $old['projet_id'] == $p['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label">Montant Prévisionnel (FCFA) *</label>
                    <input type="number" step="0.01" min="0" name="previsionnel" class="form-control" required value="<?= htmlspecialchars($old['previsionnel']) ?>" placeholder="Ex : 10000000">
                </div>
                
                <div class="col-md-4">
                    <label class="form-label">Montant Engagé (FCFA)</label>
                    <input type="number" step="0.01" min="0" name="engage" class="form-control" value="<?= htmlspecialchars($old['engage']) ?>" placeholder="Ex : 5000000">
                </div>
                
                <div class="col-md-4">
                    <label class="form-label">Montant Liquide (FCFA)</label>
                    <input type="number" step="0.01" min="0" name="liquide" class="form-control" value="<?= htmlspecialchars($old['liquide']) ?>" placeholder="Ex : 2000000">
                </div>

                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save"></i> Enregistrer le budget</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>