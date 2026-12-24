<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme', 'chef_projet']);

$db = getDbConnection();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste.php');
    exit;
}

$stmt = $db->prepare('SELECT p.*, u.nom AS auteur FROM proposition p JOIN utilisateur u ON u.id = p.propose_par WHERE p.id = ?');
$stmt->execute([$id]);
$proposition = $stmt->fetch();

if (!$proposition) {
    setFlash('error', 'Proposition introuvable.');
    header('Location: liste.php');
    exit;
}

$userRoles   = getUserRoles();
$peutTraiter = in_array('coordinateur_programme', $userRoles, true);

// Un chef de projet ne peut consulter que ses propres propositions
if (in_array('chef_projet', $userRoles, true) && !$peutTraiter && !in_array('administrateur', $userRoles, true)) {
    if ((int) $proposition['propose_par'] !== getCurrentUserId()) {
        setFlash('error', 'Accès non autorisé à cette proposition.');
        header('Location: liste.php');
        exit;
    }
}

// Traitement du formulaire (réservé au Coordonnateur des programmes)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_proposition'])) {
    if (!$peutTraiter) {
        setFlash('error', 'Seul le Coordonnateur des programmes peut modifier une proposition.');
        header('Location: detail.php?id=' . $id);
        exit;
    }

    $nouveauBudget = isset($_POST['budget']) ? (float) $_POST['budget'] : 0;
    $bailleur      = trim((string) ($_POST['bailleur'] ?? ''));

    $stmtUpdate = $db->prepare('UPDATE proposition SET budget = ?, bailleur = ? WHERE id = ?');
    $stmtUpdate->execute([$nouveauBudget, $bailleur ?: null, $id]);

    logAction('Mise à jour de proposition', 'proposition', $id, 'Budget : ' . formatPrice($nouveauBudget) . ' | Bailleur : ' . ($bailleur ?: '—'));
    setFlash('success', 'Le budget et le bailleur ont bien été mis à jour.');
    header('Location: detail.php?id=' . $id);
    exit;
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Coordination</span>
        <h2><span class="module-title-icon"><i class="fas fa-file-lines"></i></span> Détail de la proposition</h2>
    </div>
    <div class="module-header-actions">
        <a href="liste.php" class="btn btn-light"><i class="fas fa-arrow-left"></i> Retour à la liste</a>
    </div>
</div>

<?php renderFlash(); ?>

<div class="card module-detail-card">
    <div class="card-body">
        <ul class="list-group list-group-flush">
            <li class="list-group-item"><strong>Type :</strong>
                <span class="badge bg-<?= $proposition['type'] === 'projet' ? 'primary' : 'info text-dark' ?>">
                    <?= ucfirst(htmlspecialchars($proposition['type'])) ?>
                </span>
            </li>
            <li class="list-group-item"><strong>Titre :</strong> <?= htmlspecialchars($proposition['titre']) ?></li>
            <li class="list-group-item"><strong>Description :</strong><br><?= nl2br(htmlspecialchars($proposition['description'])) ?></li>
            <li class="list-group-item"><strong>Zone :</strong> <?= htmlspecialchars($proposition['zone'] ?? '—') ?></li>
            <li class="list-group-item"><strong>Bailleur :</strong> <?= htmlspecialchars($proposition['bailleur'] ?? 'Non renseigné') ?></li>
            <li class="list-group-item"><strong>Budget proposé :</strong> <?= formatPrice($proposition['budget'] ?? 0) ?></li>
            <li class="list-group-item"><strong>Proposé par :</strong> <?= htmlspecialchars($proposition['auteur']) ?></li>
            <li class="list-group-item"><strong>Date :</strong> <?= formatDate($proposition['date_creation'] ?? $proposition['created_at'] ?? null) ?></li>
            <li class="list-group-item"><strong>Statut :</strong>
                <span class="badge bg-<?= getStatusBadge((string) $proposition['statut']) ?>">
                    <?= htmlspecialchars(getStatusLabel((string) $proposition['statut'])) ?>
                </span>
            </li>
        </ul>

        <?php if ($peutTraiter && $proposition['statut'] === 'en_attente'): ?>
            <div class="card bg-light mt-4">
                <div class="card-body">
                    <h6><i class="fas fa-pen"></i> Modifier le budget et renseigner le bailleur avant décision</h6>
                    <form method="post" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Budget (FCFA)</label>
                            <input type="number" step="0.01" min="0" name="budget" class="form-control" value="<?= htmlspecialchars((string) ($proposition['budget'] ?? 0)) ?>" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Bailleur de fonds</label>
                            <input type="text" name="bailleur" class="form-control" value="<?= htmlspecialchars((string) ($proposition['bailleur'] ?? '')) ?>" placeholder="Ex : UNICEF, Union Européenne, PNUD...">
                        </div>
                        <div class="col-md-3">
                            <button type="submit" name="update_proposition" value="1" class="btn btn-outline-primary w-100">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="d-flex gap-2 mt-4">
                <a href="traiter.php?id=<?= (int) $proposition['id'] ?>&action=valider" class="btn btn-success">
                    <i class="fas fa-check"></i> Accepter la proposition
                </a>
                <a href="traiter.php?id=<?= (int) $proposition['id'] ?>&action=rejeter" class="btn btn-danger">
                    <i class="fas fa-times"></i> Rejeter la proposition
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
