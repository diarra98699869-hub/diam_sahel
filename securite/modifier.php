<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['securite']);

$db = getDbConnection();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    setFlash('error', 'Incident invalide.');
    header('Location: liste.php');
    exit;
}

$stmt = $db->prepare('SELECT * FROM incident WHERE id = :id');
$stmt->execute([':id' => $id]);
$incident = $stmt->fetch();

if (!$incident) {
    setFlash('error', 'Incident introuvable.');
    header('Location: liste.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $zone        = trim((string) ($_POST['zone'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $criticite   = (string) ($_POST['criticite'] ?? 'moyenne');
    $decision    = trim((string) ($_POST['decision'] ?? ''));

    if ($zone === '') $errors[] = 'La zone est obligatoire.';
    if ($description === '') $errors[] = 'La description est obligatoire.';

    if (!$errors) {
        $update = $db->prepare(
            'UPDATE incident 
             SET zone = :zone, description = :description, criticite = :criticite, decision = :decision
             WHERE id = :id'
        );
        $update->execute([
            ':zone'        => $zone,
            ':description' => $description,
            ':criticite'   => $criticite,
            ':decision'    => $decision ?: null,
            ':id'          => $id,
        ]);

        logAction('Mise à jour incident de sécurité', 'incident', $id, 'Zone : ' . $zone . ' | Criticité : ' . $criticite);
        setFlash('success', 'L\'incident a été modifié avec succès.');
        header('Location: liste.php');
        exit;
    }

    $incident['zone'] = $zone;
    $incident['description'] = $description;
    $incident['criticite'] = $criticite;
    $incident['decision'] = $decision;
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Sécurité</span>
        <h2><span class="module-title-icon"><i class="fas fa-pen"></i></span> Modifier l'incident</h2>
        <p>Mettez à jour les informations de l'incident signalé.</p>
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
                    <input type="text" name="zone" class="form-control" required value="<?= htmlspecialchars($incident['zone']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Criticité *</label>
                    <select name="criticite" class="form-select" required>
                        <option value="basse" <?= $incident['criticite'] === 'basse' ? 'selected' : '' ?>>Basse</option>
                        <option value="moyenne" <?= $incident['criticite'] === 'moyenne' ? 'selected' : '' ?>>Moyenne</option>
                        <option value="haute" <?= $incident['criticite'] === 'haute' ? 'selected' : '' ?>>Haute</option>
                        <option value="critique" <?= $incident['criticite'] === 'critique' ? 'selected' : '' ?>>Critique</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Description de l'incident *</label>
                    <textarea name="description" class="form-control" rows="3" required><?= htmlspecialchars($incident['description']) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Décision prise (Optionnel)</label>
                    <textarea name="decision" class="form-control" rows="2" placeholder="Quelle décision a été prise suite à cet incident ?"><?= htmlspecialchars($incident['decision'] ?? '') ?></textarea>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save"></i> Enregistrer les modifications</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>