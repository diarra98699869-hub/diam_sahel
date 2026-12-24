<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    setFlash('error', 'Utilisateur invalide.');
    header('Location: ' . appUrl('utilisateurs/liste.php'));
    exit;
}

$db = getDbConnection();
$stmt = $db->prepare('SELECT * FROM utilisateur WHERE id = :id');
$stmt->execute([':id' => $id]);
$utilisateur = $stmt->fetch();

if (!$utilisateur) {
    setFlash('error', 'Utilisateur introuvable.');
    header('Location: ' . appUrl('utilisateurs/liste.php'));
    exit;
}

$userRoles = getUserRolesById((int) $utilisateur['id'], $utilisateur['role']);

$projectsStmt = $db->prepare(
    'SELECT p.id, p.nom, p.zone, mp.role_projet 
     FROM projet p 
     JOIN membre_projet mp ON mp.projet_id = p.id 
     WHERE mp.user_id = :user_id 
     ORDER BY p.nom ASC'
);
$projectsStmt->execute([':user_id' => $id]);
$userProjects = $projectsStmt->fetchAll();

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Administration</span>
        <h2><span class="module-title-icon"><i class="fas fa-user-circle"></i></span> <?= htmlspecialchars($utilisateur['nom']) ?></h2>
        <p>Détails du compte et activités associées.</p>
    </div>
    <div class="module-header-actions">
        <a href="<?= appUrl('utilisateurs/modifier.php?id=' . (int) $utilisateur['id']) ?>" class="btn btn-primary">
            <i class="fas fa-pen"></i> Modifier
        </a>
        <a href="<?= appUrl('utilisateurs/liste.php') ?>" class="btn btn-light">
            <i class="fas fa-arrow-left"></i> Retour
        </a>
    </div>
</div>

<?php renderFlash(); ?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card module-detail-card">
            <div class="card-body">
                <h4 class="mb-3">Informations du compte</h4>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="module-info-tile h-100">
                            <small class="text-muted d-block">Nom complet</small>
                            <strong><?= htmlspecialchars($utilisateur['nom']) ?></strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="module-info-tile h-100">
                            <small class="text-muted d-block">Email</small>
                            <strong><?= htmlspecialchars($utilisateur['email']) ?></strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="module-info-tile h-100">
                            <small class="text-muted d-block">Identifiant de connexion</small>
                            <strong><?= htmlspecialchars($utilisateur['username'] ?? '—') ?></strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="module-info-tile h-100">
                            <small class="text-muted d-block">Créé le</small>
                            <strong><?= htmlspecialchars(date('d/m/Y à H:i', strtotime($utilisateur['created_at'] ?? 'now'))) ?></strong>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <h6 class="text-muted mb-2">Rôles attribués</h6>
                    <?php if ($userRoles): ?>
                        <?php foreach ($userRoles as $role): ?>
                            <span class="badge bg-primary me-1 mb-1"><?= htmlspecialchars(formatRoleLabel($role)) ?></span>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span class="text-muted">Aucun rôle</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card module-detail-card">
            <div class="card-body">
                <h5 class="mb-3"><i class="fas fa-folder-open"></i> Projets affectés</h5>
                <?php if (!$userProjects): ?>
                    <p class="text-muted mb-0">Aucun projet pour le moment.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush module-member-list">
                        <?php foreach ($userProjects as $p): ?>
                            <li class="list-group-item px-0">
                                <a href="<?= appUrl('projets/detail.php?id=' . (int) $p['id']) ?>" class="fw-bold text-decoration-none">
                                    <?= htmlspecialchars($p['nom']) ?>
                                </a><br>
                                <small class="text-muted">
                                    <?= htmlspecialchars($p['zone'] ?: '—') ?> · 
                                    <?= htmlspecialchars(formatRoleLabel($p['role_projet'])) ?>
                                </small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>