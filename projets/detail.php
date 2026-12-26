<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'pca', 'coordinateur_programme', 'chef_projet', 'assistant_projet', 'responsable_financier', 'assistant_financier']);

$db = getDbConnection();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste.php');
    exit;
}

if (!canAccessProject($id)) {
    setFlash('error', 'Vous n\'avez accès qu\'aux projets qui vous sont attribués.');
    header('Location: liste.php');
    exit;
}

$stmt = $db->prepare('SELECT * FROM projet WHERE id = :id');
$stmt->execute([':id' => $id]);
$projet = $stmt->fetch();

if (!$projet) {
    setFlash('error', 'Projet introuvable.');
    header('Location: liste.php');
    exit;
}

$userRoles = getUserRoles();
$canEdit      = (bool) array_intersect($userRoles, ['administrateur', 'coordinateur_programme']);
$canDelete    = (bool) array_intersect($userRoles, ['administrateur', 'coordinateur_programme']);
$canAffect    = (bool) array_intersect($userRoles, ['administrateur', 'coordinateur_programme']);
$canSeeBudget = canViewGlobalBudget($userRoles);

$stmtMembres = $db->prepare('SELECT u.*, mp.role_projet FROM utilisateur u JOIN membre_projet mp ON mp.user_id = u.id WHERE mp.projet_id = :pid ORDER BY u.nom ASC');
$stmtMembres->execute([':pid' => $id]);
$membres = $stmtMembres->fetchAll();

$stmtActivites = $db->prepare('SELECT a.*, u.nom AS assigne_nom FROM activite a LEFT JOIN utilisateur u ON u.id = a.assigne_a WHERE a.projet_id = :pid ORDER BY a.date_echeance ASC');
$stmtActivites->execute([':pid' => $id]);
$activites = $stmtActivites->fetchAll();

require_once __DIR__ . '/../inc/header.php';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <span class="text-muted text-uppercase small fw-bold">Fiche Projet</span>
            <h2 class="mb-0"><i class="fas fa-folder-open text-primary me-2"></i> <?= htmlspecialchars($projet['nom']) ?></h2>
            <p class="text-muted mb-0"><?= htmlspecialchars($projet['description'] ?? '') ?></p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($canAffect): ?>
                <a href="affecter.php?id=<?= $id ?>" class="btn btn-primary"><i class="fas fa-users"></i> Affecter</a>
            <?php endif; ?>
            <?php if ($canEdit): ?>
                <a href="modifier.php?id=<?= $id ?>" class="btn btn-dark"><i class="fas fa-pen"></i> Modifier</a>
            <?php endif; ?>
            <?php if ($canDelete): ?>
                <a href="supprimer.php?id=<?= $id ?>" class="btn btn-outline-danger"><i class="fas fa-trash"></i> Supprimer</a>
            <?php endif; ?>
            <a href="liste.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
        </div>
    </div>

    <?php renderFlash(); ?>

    <div class="row g-4">
        <div class="col-md-8">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h5 class="card-title mb-4">Informations du projet</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light">
                                <small class="text-muted d-block">ZONE D'INTERVENTION</small>
                                <strong><?= htmlspecialchars($projet['zone'] ?? '—') ?></strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light">
                                <small class="text-muted d-block">BAILLEUR</small>
                                <strong><?= htmlspecialchars($projet['bailleur'] ?? '—') ?></strong>
                            </div>
                        </div>
                        <?php if ($canSeeBudget): ?>
                        <div class="col-md-4">
                            <div class="p-3 border rounded bg-light">
                                <small class="text-muted d-block">BUDGET</small>
                                <strong class="text-success"><?= formatPrice($projet['budget']) ?></strong>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="<?= $canSeeBudget ? 'col-md-4' : 'col-md-6' ?>">
                            <div class="p-3 border rounded bg-light">
                                <small class="text-muted d-block">DATE DE DÉBUT</small>
                                <strong><?= formatDate($projet['date_debut'] ?? null) ?></strong>
                            </div>
                        </div>
                        <div class="<?= $canSeeBudget ? 'col-md-4' : 'col-md-6' ?>">
                            <div class="p-3 border rounded bg-light">
                                <small class="text-muted d-block">DATE DE FIN</small>
                                <strong><?= formatDate($projet['date_fin'] ?? null) ?></strong>
                            </div>
                        </div>
                        <?php if (!empty($projet['document'])): ?>
                        <div class="col-12">
                            <div class="p-3 border rounded bg-light d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-muted d-block">DOCUMENT JOINT (CONVENTION / RAPPORT)</small>
                                    <strong><i class="fas fa-file-pdf text-danger me-1"></i> <?= htmlspecialchars($projet['document']) ?></strong>
                                </div>
                                <a href="<?= appUrl('uploads/' . rawurlencode($projet['document'])) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-download"></i> Ouvrir
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white border-0">
                    <h5 class="card-title mb-0"><i class="fas fa-users text-primary me-2"></i> Membres du projet</h5>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <?php if (!$membres): ?>
                            <li class="list-group-item text-center text-muted py-4">Aucun membre affecté.</li>
                        <?php else: ?>
                            <?php foreach ($membres as $m): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?= htmlspecialchars($m['nom']) ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars($m['email'] ?? '') ?></small><br>
                                        <span class="badge bg-secondary mt-1"><?= htmlspecialchars(formatRoleLabel($m['role_projet'] ?? $m['role'] ?? 'membre')) ?></span>
                                    </div>
                                    <i class="fas fa-user-circle text-muted fa-lg"></i>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mt-4">
        <div class="card-header bg-white border-0">
            <h5 class="card-title mb-0"><i class="fas fa-list-check text-primary me-2"></i> Activités du projet</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Titre de l'activité</th>
                            <th>Responsable</th>
                            <th>Échéance</th>
                            <th>Statut</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$activites): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Aucune activité pour ce projet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($activites as $act): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($act['titre']) ?></strong></td>
                                    <td><?= htmlspecialchars($act['assigne_nom'] ?? '—') ?></td>
                                    <td><?= formatDate($act['date_echeance'] ?? null) ?></td>
                                    <td>
                                        <span class="badge bg-<?= getStatusBadge((string) $act['statut']) ?><?= $act['statut'] === 'en_cours' ? ' text-dark' : '' ?>">
                                            <?= htmlspecialchars(getStatusLabel((string) $act['statut'])) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="../activites/detail.php?id=<?= (int) $act['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
