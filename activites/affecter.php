<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme', 'chef_projet']);

$db = getDbConnection();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste.php');
    exit;
}

// Récupérer l'activité et le nom du projet associé
$stmt = $db->prepare('SELECT a.*, p.nom AS projet_nom FROM activite a LEFT JOIN projet p ON p.id = a.projet_id WHERE a.id = ?');
$stmt->execute([$id]);
$activite = $stmt->fetch();

if (!$activite) {
    die("Activité introuvable.");
}

// Récupérer uniquement les colonnes existantes : id, nom, role
$stmtUsers = $db->query('SELECT id, nom, role FROM utilisateur ORDER BY nom ASC');
$users = $stmtUsers->fetchAll();

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $assigneA = isset($_POST['assigne_a']) ? (int) $_POST['assigne_a'] : 0;

    if ($assigneA > 0) {
        $stmtUpdate = $db->prepare('UPDATE activite SET assigne_a = ? WHERE id = ?');
        $stmtUpdate->execute([$assigneA, $id]);
        logAction('Affectation d\'activité', 'activite', $id, 'Activité : ' . ($activite['titre'] ?? ''));
        setFlash('success', "L'activité a bien été affectée.");
        header('Location: liste.php');
        exit;
    } else {
        $error = "Veuillez sélectionner un membre.";
    }
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-activities mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Affectation</span>
        <h2><span class="module-title-icon"><i class="fas fa-user-plus"></i></span> Affecter une activité</h2>
        <p>Choisissez un membre du personnel pour prendre en charge cette activité.</p>
    </div>
    <div class="module-header-actions">
        <a href="liste.php" class="btn btn-light"><i class="fas fa-arrow-left"></i> Retour à la liste</a>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card module-form-card">
            <div class="card-body">
                <h5 class="mb-3">Détails de l'activité</h5>
                <ul class="list-group mb-4">
                    <li class="list-group-item"><strong>Titre :</strong> <?= htmlspecialchars($activite['titre'] ?? 'Sans titre') ?></li>
                    <li class="list-group-item"><strong>Projet associé :</strong> <?= htmlspecialchars($activite['projet_nom'] ?? 'Aucun') ?></li>
                    <li class="list-group-item"><strong>Statut actuel :</strong> <?= htmlspecialchars($activite['statut'] ?? '—') ?></li>
                </ul>

                <form method="post">
                    <div class="mb-3">
                        <label for="assigne_a" class="form-label">Membre à affecter <span class="text-danger">*</span></label>
                        <select name="assigne_a" id="assigne_a" class="form-select" required>
                            <option value="">-- Sélectionner un membre --</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?= (int) $u['id'] ?>" <?= ((int)($activite['assigne_a'] ?? 0) === (int)$u['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(($u['nom'] ?? '') . ' (' . ($u['role'] ?? '') . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Enregistrer l'affectation</button>
                        <a href="liste.php" class="btn btn-secondary">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>