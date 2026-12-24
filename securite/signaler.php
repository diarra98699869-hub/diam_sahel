<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['securite']);

$db = getDbConnection();
$errors = [];
$old = ['zone' => '', 'description' => '', 'criticite' => 'moyenne'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['zone']        = trim((string) ($_POST['zone'] ?? ''));
    $old['description'] = trim((string) ($_POST['description'] ?? ''));
    $old['criticite']   = (string) ($_POST['criticite'] ?? 'moyenne');

    if ($old['zone'] === '') $errors[] = 'La zone est obligatoire.';
    if ($old['description'] === '') $errors[] = 'La description est obligatoire.';

    if (!$errors) {
        $insert = $db->prepare(
            'INSERT INTO incident (zone, description, criticite, signale_par) 
             VALUES (:zone, :description, :criticite, :signale_par)'
        );
        $insert->execute([
            ':zone'        => $old['zone'],
            ':description' => $old['description'],
            ':criticite'   => $old['criticite'],
            ':signale_par' => getCurrentUserId(),
        ]);

        logAction('Signalement d\'incident de sécurité', 'incident', (int) $db->lastInsertId(), 'Zone : ' . $old['zone'] . ' | Criticité : ' . $old['criticite']);
        setFlash('success', 'L\'incident a été signalé avec succès.');
        header('Location: liste.php');
        exit;
    }
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Sécurité</span>
        <h2><span class="module-title-icon"><i class="fas fa-exclamation-triangle"></i></span> Signaler un incident</h2>
        <p>Enregistrez un nouvel incident identifié sur le terrain.</p>
    </div>
    <a href="liste.php" class="btn btn-outline-primary"><i class="fas fa-arrow-left"></i> Retour</a>
</div>

<?php renderFlash(); ?>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card module-form-card">
    <div class="card-body">
        <form method="post">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Zone de l'incident *</label>
                    <input type="text" name="zone" class="form-control" required value="<?= htmlspecialchars($old['zone']) ?>" placeholder="Ex : Youwarou, Mopti...">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Criticité *</label>
                    <select name="criticite" class="form-select" required>
                        <option value="basse" <?= $old['criticite'] === 'basse' ? 'selected' : '' ?>>Basse</option>
                        <option value="moyenne" <?= $old['criticite'] === 'moyenne' ? 'selected' : '' ?>>Moyenne</option>
                        <option value="haute" <?= $old['criticite'] === 'haute' ? 'selected' : '' ?>>Haute</option>
                        <option value="critique" <?= $old['criticite'] === 'critique' ? 'selected' : '' ?>>Critique</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Description de l'incident *</label>
                    <textarea name="description" class="form-control" rows="4" required placeholder="Décrivez ce qui s'est passé..."><?= htmlspecialchars($old['description']) ?></textarea>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-danger w-100"><i class="fas fa-save"></i> Enregistrer l'incident</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>