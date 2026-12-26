<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'pca', 'coordinateur_programme', 'chef_projet', 'assistant_projet', 'responsable_financier', 'assistant_financier']);

$db = getDbConnection();
$userRoles = getUserRoles();
$currentUser = getCurrentUser();
$userZone = getUserZone();

$isAdmin        = in_array('administrateur', $userRoles, true);
$isCoordinateur = in_array('coordinateur_programme', $userRoles, true);
$isChefProjet   = in_array('chef_projet', $userRoles, true);
$isMobilisateur = in_array('assistant_projet', $userRoles, true);
$canSeeBudget   = canViewGlobalBudget($userRoles);

$canCreate  = $isAdmin || $isCoordinateur;
$canEdit    = $isAdmin || $isCoordinateur;
$canDelete  = $isAdmin || $isCoordinateur;
$canAffect  = $isAdmin || $isCoordinateur;
$canPropose = $isChefProjet;

$filterZone = trim((string) ($_GET['zone'] ?? ''));

$sql = "SELECT p.* FROM projet p WHERE 1=1";
$params = [];

if ($isChefProjet && !$isCoordinateur) {
    $sql .= " AND (p.chef_projet_id = :uid1 OR p.id IN (SELECT projet_id FROM membre_projet WHERE user_id = :uid2))";
    $params[':uid1'] = (int) $currentUser['id'];
    $params[':uid2'] = (int) $currentUser['id'];
} elseif ($isMobilisateur && !$isCoordinateur) {
    if ($userZone) {
        $sql .= " AND (p.zone LIKE :zone OR p.id IN (SELECT projet_id FROM membre_projet WHERE user_id = :uid))";
        $params[':zone'] = '%' . $userZone . '%';
        $params[':uid'] = (int) $currentUser['id'];
    } else {
        $sql .= " AND p.id IN (SELECT projet_id FROM membre_projet WHERE user_id = :uid)";
        $params[':uid'] = (int) $currentUser['id'];
    }
}

if ($filterZone !== '') {
    $sql .= " AND p.zone LIKE :fzone";
    $params[':fzone'] = '%' . $filterZone . '%';
}

$sql .= " ORDER BY p.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$projets = $stmt->fetchAll();

$totalProjets = count($projets);
$enCours = 0;
$termines = 0;
$budgetTotal = 0;

foreach ($projets as $p) {
    if ($p['statut'] === 'en_cours') $enCours++;
    if ($p['statut'] === 'termine') $termines++;
    $budgetTotal += (float) $p['budget'];
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-projects mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Pilotage & suivi</span>
        <h2><span class="module-title-icon"><i class="fas fa-folder-open"></i></span> Gestion des projets</h2>
        <p><?= $isChefProjet ? 'Consultez les projets qui vous sont attribués et suivez leur avancement.' : 'Suivez les projets et leurs affectations.' ?></p>
    </div>
    <div class="module-header-actions">
        <?php if ($canCreate): ?>
            <a href="ajouter.php" class="btn btn-primary"><i class="fas fa-plus"></i> Nouveau projet</a>
        <?php endif; ?>
        <?php if ($canPropose): ?>
            <a href="proposer.php" class="btn btn-warning"><i class="fas fa-lightbulb"></i> Proposer un projet</a>
        <?php endif; ?>
    </div>
</div>

<?php renderFlash(); ?>

<div class="row g-3 mb-4">
    <div class="<?= $canSeeBudget ? 'col-6 col-xl-3' : 'col-6 col-md-4' ?>">
        <div class="card module-stat-card module-stat-blue h-100">
            <div class="card-body">
                <span class="module-stat-icon"><i class="fas fa-folder"></i></span>
                <h6>Total projets</h6>
                <p class="display-6 mb-0"><?= $totalProjets ?></p>
            </div>
        </div>
    </div>
    <div class="<?= $canSeeBudget ? 'col-6 col-xl-3' : 'col-6 col-md-4' ?>">
        <div class="card module-stat-card module-stat-green h-100">
            <div class="card-body">
                <span class="module-stat-icon"><i class="fas fa-spinner"></i></span>
                <h6>En cours</h6>
                <p class="display-6 mb-0"><?= $enCours ?></p>
            </div>
        </div>
    </div>
    <div class="<?= $canSeeBudget ? 'col-6 col-xl-3' : 'col-12 col-md-4' ?>">
        <div class="card module-stat-card module-stat-light h-100">
            <div class="card-body">
                <span class="module-stat-icon"><i class="fas fa-circle-check"></i></span>
                <h6>Terminés</h6>
                <p class="display-6 mb-0"><?= $termines ?></p>
            </div>
        </div>
    </div>
    <?php if ($canSeeBudget): ?>
    <div class="col-6 col-xl-3">
        <div class="card module-stat-card module-stat-blue h-100">
            <div class="card-body">
                <span class="module-stat-icon"><i class="fas fa-coins"></i></span>
                <h6>Budget total</h6>
                <p class="h4 fw-bold mb-0 mt-2"><?= formatPrice($budgetTotal) ?></p>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="card module-form-card mb-4">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Zone</label>
                <input type="text" name="zone" class="form-control" value="<?= htmlspecialchars($filterZone) ?>" placeholder="Rechercher une zone...">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter"></i> Filtrer</button>
                <a href="liste.php" class="btn btn-light w-100">Réinitialiser</a>
            </div>
        </form>
    </div>
</div>

<div class="card module-table-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Projet</th>
                        <th>Zone</th>
                        <th>Bailleur</th>
                        <?php if ($canSeeBudget): ?><th>Budget</th><?php endif; ?>
                        <th>Statut</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$projets): ?>
                        <tr>
                            <td colspan="<?= $canSeeBudget ? '6' : '5' ?>" class="text-center text-muted py-4">Aucun projet trouvé.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($projets as $projet): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($projet['nom']) ?></strong></td>
                                <td><?= htmlspecialchars($projet['zone'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($projet['bailleur'] ?? '—') ?></td>
                                <?php if ($canSeeBudget): ?>
                                    <td><?= formatPrice($projet['budget']) ?></td>
                                <?php endif; ?>
                                <td>
                                    <span class="badge bg-<?= getStatusBadge((string) $projet['statut']) ?><?= $projet['statut'] === 'en_cours' ? ' text-dark' : '' ?>">
                                        <?= htmlspecialchars(getStatusLabel((string) $projet['statut'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="detail.php?id=<?= (int) $projet['id'] ?>" class="btn btn-outline-primary" title="Voir"><i class="fas fa-eye"></i></a>
                                        <?php if ($canAffect): ?>
                                            <a href="affecter.php?id=<?= (int) $projet['id'] ?>" class="btn btn-outline-primary" title="Affecter"><i class="fas fa-user-plus"></i></a>
                                        <?php endif; ?>
                                        <?php if ($canEdit): ?>
                                            <a href="modifier.php?id=<?= (int) $projet['id'] ?>" class="btn btn-outline-warning" title="Modifier"><i class="fas fa-pen"></i></a>
                                        <?php endif; ?>
                                        <?php if ($canDelete): ?>
                                            <a href="supprimer.php?id=<?= (int) $projet['id'] ?>" class="btn btn-outline-danger" title="Supprimer"><i class="fas fa-trash"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
