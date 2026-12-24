<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme']);

$db = getDbConnection();
$search = trim((string) ($_GET['q'] ?? ''));
$roleFilter = trim((string) ($_GET['role'] ?? ''));

$sql = 'SELECT u.* FROM utilisateur u WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (u.nom LIKE :search OR u.email LIKE :search OR u.username LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

if ($roleFilter !== '') {
    $sql .= ' AND u.id IN (SELECT user_id FROM utilisateur_role WHERE role = :role)';
    $params[':role'] = $roleFilter;
}

$sql .= ' ORDER BY u.nom ASC';

$stmt = $db->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$allRoles = getAvailableRoles();
$canDelete = in_array('administrateur', getUserRoles(), true);

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Administration</span>
        <h2><span class="module-title-icon"><i class="fas fa-users-cog"></i></span> Gestion des utilisateurs</h2>
        <p>Gérez les comptes, les rôles et les accès au système.</p>
    </div>
    <div class="module-header-actions">
        <a href="ajouter.php" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Nouvel utilisateur
        </a>
    </div>
</div>

<?php renderFlash(); ?>

<div class="card module-form-card mb-4">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Rechercher</label>
                <input type="text" name="q" class="form-control" 
                       value="<?= htmlspecialchars($search) ?>" 
                       placeholder="Nom, email ou identifiant...">
            </div>
            <div class="col-md-4">
                <label class="form-label">Rôle</label>
                <select name="role" class="form-select">
                    <option value="">Tous les rôles</option>
                    <?php foreach ($allRoles as $key => $label): ?>
                        <option value="<?= htmlspecialchars($key) ?>" <?= $roleFilter === $key ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search"></i> Filtrer
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card module-detail-card">
    <div class="card-body">
        <h5 class="mb-3">
            <i class="fas fa-list"></i> 
            <?= count($users) ?> utilisateur<?= count($users) > 1 ? 's' : '' ?>
        </h5>

        <?php if (!$users): ?>
            <p class="text-muted mb-0">Aucun utilisateur trouvé.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Zone</th>
                            <th>Rôles</th>
                            <th>Créé le</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <?php $userRoles = getUserRolesById((int) $user['id'], $user['role']); ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($user['nom']) ?></strong>
                                </td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>
                                    <?php if (!empty($user['zone'])): ?>
                                        <span class="badge bg-light text-dark border"><?= htmlspecialchars($user['zone']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Toutes zones</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($userRoles): ?>
                                        <?php foreach ($userRoles as $role): ?>
                                            <span class="badge bg-primary me-1">
                                                <?= htmlspecialchars(formatRoleLabel($role)) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-muted">Aucun rôle</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars(date('d/m/Y', strtotime($user['created_at'] ?? 'now'))) ?></td>
                                <td class="text-end">
                                    <a href="<?= appUrl('utilisateurs/detail.php?id=' . (int) $user['id']) ?>" 
                                       class="btn btn-sm btn-outline-secondary" title="Voir">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="<?= appUrl('utilisateurs/modifier.php?id=' . (int) $user['id']) ?>" 
                                       class="btn btn-sm btn-outline-primary" title="Modifier">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <?php if ($canDelete && (int) $user['id'] !== getCurrentUserId()): ?>
                                        <a href="<?= appUrl('utilisateurs/supprimer.php?id=' . (int) $user['id']) ?>" 
                                           class="btn btn-sm btn-outline-danger" title="Supprimer"
                                           onclick="return confirm('Supprimer définitivement <?= htmlspecialchars($user['nom'], ENT_QUOTES) ?> ?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>