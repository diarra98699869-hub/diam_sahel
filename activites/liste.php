<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'pca', 'coordinateur_programme', 'chef_projet', 'assistant_projet', 'responsable_financier', 'assistant_financier', 'agent']);

$db = getDbConnection();
$userRoles = getUserRoles();
$currentUser = getCurrentUser();
$uid = (int) ($currentUser['id'] ?? 0);
$userZone = getUserZone();

$isGlobalViewer = (bool) array_intersect($userRoles, ['administrateur', 'pca', 'coordinateur_programme', 'responsable_financier', 'assistant_financier']);
$isAdmin        = in_array('administrateur', $userRoles, true);
$isCoordinateur = in_array('coordinateur_programme', $userRoles, true);
$isChefProjet   = in_array('chef_projet', $userRoles, true);
$isMobilisateur = in_array('assistant_projet', $userRoles, true);
$isAgent        = in_array('agent', $userRoles, true);

$canCreate  = $isAdmin || $isCoordinateur;
$canPropose = $isChefProjet;
$canEdit    = $isAdmin || $isCoordinateur || $isChefProjet;
$canDelete  = $isAdmin || $isCoordinateur;
$canAffect  = $isAdmin || $isCoordinateur || $isChefProjet;

$projects = getProjectList();

$filterProjet = isset($_GET['projet_id']) ? (int) $_GET['projet_id'] : 0;
$filterStatut = trim((string) ($_GET['statut'] ?? ''));

$sql = "SELECT a.*, p.nom AS projet_nom, p.zone AS projet_zone, u.nom AS assigne_nom
        FROM activite a
        LEFT JOIN projet p ON p.id = a.projet_id
        LEFT JOIN utilisateur u ON u.id = a.assigne_a
        WHERE 1=1";
$params = [];

if (!$isGlobalViewer) {
    if ($isChefProjet) {
        $sql .= " AND (a.assigne_a = :uid1 OR a.projet_id IN (SELECT id FROM projet WHERE chef_projet_id = :uid2 UNION SELECT projet_id FROM membre_projet WHERE user_id = :uid3))";
        $params[':uid1'] = $uid;
        $params[':uid2'] = $uid;
        $params[':uid3'] = $uid;
    } elseif ($isMobilisateur) {
        if ($userZone) {
            $sql .= " AND (a.assigne_a = :uid1 OR p.zone LIKE :zone OR a.projet_id IN (SELECT projet_id FROM membre_projet WHERE user_id = :uid2))";
            $params[':uid1'] = $uid;
            $params[':zone'] = '%' . $userZone . '%';
            $params[':uid2'] = $uid;
        } else {
            $sql .= " AND (a.assigne_a = :uid1 OR a.projet_id IN (SELECT projet_id FROM membre_projet WHERE user_id = :uid2))";
            $params[':uid1'] = $uid;
            $params[':uid2'] = $uid;
        }
    } elseif ($isAgent) {
        // Agent de terrain : accès strictement restreint aux activités qui lui sont attribuées
        $sql .= " AND a.assigne_a = :uid";
        $params[':uid'] = $uid;
    }
}

if ($filterProjet > 0) {
    $sql .= " AND a.projet_id = :projet_id";
    $params[':projet_id'] = $filterProjet;
}

if ($filterStatut !== '') {
    $sql .= " AND a.statut = :statut";
    $params[':statut'] = $filterStatut;
}

$sql .= " ORDER BY a.date_echeance ASC, a.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$activites = $stmt->fetchAll();

$totalActivites = count($activites);
$enCours = 0;
$terminees = 0;
$planifiees = 0;

foreach ($activites as $act) {
    if ($act['statut'] === 'en_cours') $enCours++;
    if ($act['statut'] === 'termine') $terminees++;
    if ($act['statut'] === 'non_demarre') $planifiees++;
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-activities mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Exécution & résultats</span>
        <h2><span class="module-title-icon"><i class="fas fa-list-check"></i></span> Gestion des activités</h2>
        <p><?= $isAgent ? 'Suivez et renseignez les activités qui vous sont attribuées.' : 'Planifiez les tâches, suivez les responsables et gardez un œil sur les échéances.' ?></p>
    </div>
    <div class="module-header-actions">
        <?php if ($canCreate): ?>
            <a href="ajouter.php" class="btn btn-primary"><i class="fas fa-plus"></i> Nouvelle activité</a>
        <?php elseif ($canPropose): ?>
            <a href="proposer.php" class="btn btn-warning"><i class="fas fa-lightbulb"></i> Proposer une activité</a>
        <?php endif; ?>
    </div>
</div>

<?php renderFlash(); ?>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card module-stat-card module-stat-blue h-100">
            <div class="card-body">
                <span class="module-stat-icon"><i class="fas fa-list"></i></span>
                <h6>Activités affichées</h6>
                <p class="display-6 mb-0"><?= $totalActivites ?></p>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card module-stat-card module-stat-green h-100">
            <div class="card-body">
                <span class="module-stat-icon"><i class="fas fa-spinner"></i></span>
                <h6>En cours</h6>
                <p class="display-6 mb-0"><?= $enCours ?></p>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card module-stat-card module-stat-light h-100">
            <div class="card-body">
                <span class="module-stat-icon"><i class="fas fa-circle-check"></i></span>
                <h6>Terminées</h6>
                <p class="display-6 mb-0"><?= $terminees ?></p>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card module-stat-card module-stat-blue h-100">
            <div class="card-body">
                <span class="module-stat-icon"><i class="fas fa-calendar"></i></span>
                <h6>Non démarrées</h6>
                <p class="display-6 mb-0"><?= $planifiees ?></p>
            </div>
        </div>
    </div>
</div>

<div class="card module-form-card mb-4">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <?php if (!$isAgent): ?>
            <div class="col-md-5">
                <label class="form-label">Projet</label>
                <select name="projet_id" class="form-select">
                    <option value="">Tous les projets</option>
                    <?php foreach ($projects as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $filterProjet === (int) $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="<?= $isAgent ? 'col-md-8' : 'col-md-4' ?>">
                <label class="form-label">Statut</label>
                <select name="statut" class="form-select">
                    <option value="">Tous</option>
                    <option value="non_demarre" <?= $filterStatut === 'non_demarre' ? 'selected' : '' ?>>Non démarré</option>
                    <option value="en_cours" <?= $filterStatut === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                    <option value="termine" <?= $filterStatut === 'termine' ? 'selected' : '' ?>>Terminé</option>
                </select>
            </div>
            <div class="<?= $isAgent ? 'col-md-4' : 'col-md-3' ?> d-flex gap-2">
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
                        <th>Titre</th>
                        <th>Projet</th>
                        <th>Zone</th>
                        <th>Assigné à</th>
                        <th>Échéance</th>
                        <th>Priorité</th>
                        <th>Statut</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$activites): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Aucune activité enregistrée.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($activites as $activite): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($activite['titre'] ?? 'Sans titre') ?></strong></td>
                                <td><?= htmlspecialchars($activite['projet_nom'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($activite['projet_zone'] ?? '—') ?></td>
                                <td><strong><?= htmlspecialchars($activite['assigne_nom'] ?? 'Non assigné') ?></strong></td>
                                <td><?= formatDate($activite['date_echeance'] ?? null) ?></td>
                                <td>
                                    <span class="badge bg-<?= ($activite['priorite'] ?? '') === 'haute' ? 'danger' : (($activite['priorite'] ?? '') === 'moyenne' ? 'warning text-dark' : 'secondary') ?>">
                                        <?= ucfirst(htmlspecialchars($activite['priorite'] ?? 'Moyenne')) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?= getStatusBadge((string) ($activite['statut'] ?? 'non_demarre')) ?><?= ($activite['statut'] ?? '') === 'en_cours' ? ' text-dark' : '' ?>">
                                        <?= htmlspecialchars(getStatusLabel((string) ($activite['statut'] ?? 'non_demarre'))) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="detail.php?id=<?= (int) $activite['id'] ?>" class="btn btn-outline-primary" title="Voir / Suivre"><i class="fas fa-eye"></i></a>
                                        <?php if ($canAffect): ?>
                                            <a href="affecter.php?id=<?= (int) $activite['id'] ?>" class="btn btn-outline-primary" title="Affecter"><i class="fas fa-user-plus"></i></a>
                                        <?php endif; ?>
                                        <?php if ($canEdit): ?>
                                            <a href="modifier.php?id=<?= (int) $activite['id'] ?>" class="btn btn-outline-warning" title="Modifier"><i class="fas fa-pen"></i></a>
                                        <?php endif; ?>
                                        <?php if ($canDelete): ?>
                                            <a href="supprimer.php?id=<?= (int) $activite['id'] ?>" class="btn btn-outline-danger" title="Supprimer"><i class="fas fa-trash"></i></a>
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
