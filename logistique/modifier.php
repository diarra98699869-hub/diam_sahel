<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['logistique']);

$db = getDbConnection();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    setFlash('error', 'Besoin invalide.');
    header('Location: liste.php');
    exit;
}

$stmt = $db->prepare('SELECT * FROM logistique_besoin WHERE id = :id');
$stmt->execute([':id' => $id]);
$besoin = $stmt->fetch();

if (!$besoin) {
    setFlash('error', 'Besoin introuvable.');
    header('Location: liste.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $statut          = (string) ($_POST['statut'] ?? 'exprime');
    $transmisFinance = !empty($_POST['transmis_finance']) ? 1 : 0;

    $update = $db->prepare('UPDATE logistique_besoin SET statut = :statut, transmis_finance = :transmis WHERE id = :id');
    $update->execute([':statut' => $statut, ':transmis' => $transmisFinance, ':id' => $id]);

    logAction('Mise à jour besoin logistique', 'logistique_besoin', $id, 'Objet : ' . $besoin['titre'] . ' | Étape : ' . $statut);
    setFlash('success', 'Le suivi du besoin a été mis à jour avec succès.');
    header('Location: liste.php');
    exit;
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Logistique</span>
        <h2><span class="module-title-icon"><i class="fas fa-pen"></i></span> Suivi d'acquisition (5 étapes)</h2>
        <p>Article : <strong><?= htmlspecialchars($besoin['titre']) ?></strong></p>
    </div>
    <a href="liste.php" class="btn btn-outline-primary"><i class="fas fa-arrow-left"></i> Retour</a>
</div>

<?php renderFlash(); ?>

<div class="card module-form-card">
    <div class="card-body">
        <form method="post">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Étape du processus d'acquisition</label>
                    <select name="statut" class="form-select">
                        <option value="exprime" <?= $besoin['statut'] === 'exprime' ? 'selected' : '' ?>>1. Besoin exprimé</option>
                        <option value="negocie" <?= $besoin['statut'] === 'negocie' ? 'selected' : '' ?>>2. En négociation</option>
                        <option value="commande" <?= $besoin['statut'] === 'commande' ? 'selected' : '' ?>>3. Commandé</option>
                        <option value="recu" <?= $besoin['statut'] === 'recu' ? 'selected' : '' ?>>4. Reçu</option>
                        <option value="stocke" <?= $besoin['statut'] === 'stocke' ? 'selected' : '' ?>>5. En stock</option>
                    </select>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="transmis_finance" value="1" id="transmisFinance" <?= !empty($besoin['transmis_finance']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="transmisFinance">
                            Transmis à l'Assistant financier pour prise en charge budgétaire
                        </label>
                    </div>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save"></i> Mettre à jour</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
