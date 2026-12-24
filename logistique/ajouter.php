<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['logistique']);

$db = getDbConnection();
$projets = $db->query('SELECT id, nom FROM projet ORDER BY nom ASC')->fetchAll();
$errors = [];
$old = ['projet_id' => '', 'titre' => '', 'description' => '', 'quantite' => 1, 'transmis_finance' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['projet_id']        = (int) ($_POST['projet_id'] ?? 0);
    $old['titre']            = trim((string) ($_POST['titre'] ?? ''));
    $old['description']      = trim((string) ($_POST['description'] ?? ''));
    $old['quantite']         = (int) ($_POST['quantite'] ?? 1);
    $old['transmis_finance'] = !empty($_POST['transmis_finance']) ? 1 : 0;

    if ($old['titre'] === '') $errors[] = 'Le titre est obligatoire.';
    if ($old['description'] === '') $errors[] = 'La description est obligatoire.';
    if ($old['quantite'] <= 0) $errors[] = 'La quantité doit être supérieure à 0.';

    if (!$errors) {
        $insert = $db->prepare(
            'INSERT INTO logistique_besoin (projet_id, titre, description, quantite, statut, transmis_finance, demande_par)
             VALUES (:projet_id, :titre, :description, :quantite, \'exprime\', :transmis_finance, :demande_par)'
        );
        $insert->execute([
            ':projet_id'        => $old['projet_id'] ?: null,
            ':titre'            => $old['titre'],
            ':description'      => $old['description'],
            ':quantite'         => $old['quantite'],
            ':transmis_finance' => $old['transmis_finance'],
            ':demande_par'      => getCurrentUserId(),
        ]);

        logAction('Création besoin logistique', 'logistique_besoin', (int) $db->lastInsertId(), 'Objet : ' . $old['titre']);
        setFlash('success', 'Le besoin logistique a été enregistré avec succès.');
        header('Location: liste.php');
        exit;
    }
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Logistique</span>
        <h2><span class="module-title-icon"><i class="fas fa-plus"></i></span> Nouveau besoin logistique</h2>
        <p>Exprimez un besoin d'achat, de fourniture ou d'acquisition pour un projet.</p>
    </div>
    <a href="liste.php" class="btn btn-outline-primary"><i class="fas fa-arrow-left"></i> Retour</a>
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
                    <label class="form-label">Titre du besoin *</label>
                    <input type="text" name="titre" class="form-control" required value="<?= htmlspecialchars($old['titre']) ?>" placeholder="Ex : Achat de 10 ordinateurs portables">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Projet concerné</label>
                    <select name="projet_id" class="form-select">
                        <option value="">-- Général / Siège --</option>
                        <?php foreach ($projets as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= (int) $old['projet_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Quantité *</label>
                    <input type="number" name="quantite" class="form-control" required value="<?= (int) $old['quantite'] ?>" min="1">
                </div>
                <div class="col-12">
                    <label class="form-label">Description / Cahier des charges *</label>
                    <textarea name="description" class="form-control" rows="4" required placeholder="Précisez les caractéristiques techniques, la marque, etc."><?= htmlspecialchars($old['description']) ?></textarea>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="transmis_finance" value="1" id="transmisFinance" <?= $old['transmis_finance'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="transmisFinance">
                            Transmettre immédiatement cette demande à l'Assistant financier
                        </label>
                    </div>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save"></i> Enregistrer le besoin</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
