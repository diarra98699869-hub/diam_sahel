<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'securite']);

$user = getCurrentUser();
$userRoles = getUserRoles($user);
$db = getDbConnection();

$canCreate = in_array('securite', $userRoles, true);
$canEdit   = in_array('securite', $userRoles, true);

$incidents = $db->query('SELECT * FROM incident ORDER BY id DESC')->fetchAll();

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Sécurité</span>
        <h2><span class="module-title-icon"><i class="fas fa-shield-alt"></i></span> Gestion des Incidents</h2>
        <p><?= $canCreate ? 'Signalez, évaluez la criticité et consignez les décisions prises.' : 'Consultation des incidents de sécurité (lecture seule).' ?></p>
    </div>
    <?php if ($canCreate): ?>
    <div class="module-header-actions">
        <a href="signaler.php" class="btn btn-danger"><i class="fas fa-exclamation-triangle"></i> Signaler un incident</a>
    </div>
    <?php endif; ?>
</div>

<?php renderFlash(); ?>

<div class="card module-detail-card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Zone</th>
                        <th>Description</th>
                        <th>Criticité</th>
                        <th>Décision</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$incidents): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Aucun incident signalé.</td></tr>
                    <?php else: ?>
                        <?php foreach ($incidents as $i): ?>
                            <?php
                            $crit = strtolower((string) ($i['criticite'] ?? 'moyenne'));
                            $critBadge = in_array($crit, ['haute', 'critique'], true) ? 'danger' : ($crit === 'moyenne' ? 'warning text-dark' : 'secondary');
                            ?>
                            <tr>
                                <td><?= formatDate($i['date_heure'] ?? null) ?></td>
                                <td><strong><?= htmlspecialchars($i['zone'] ?? '—') ?></strong></td>
                                <td><?= htmlspecialchars($i['description'] ?? '—') ?></td>
                                <td>
                                    <span class="badge bg-<?= $critBadge ?>">
                                        <?= ucfirst(htmlspecialchars($crit)) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($i['decision'] ?? 'En cours de traitement') ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="detail.php?id=<?= (int) $i['id'] ?>" class="btn btn-outline-primary" title="Voir"><i class="fas fa-eye"></i></a>
                                        <?php if ($canEdit): ?>
                                            <a href="modifier.php?id=<?= (int) $i['id'] ?>" class="btn btn-outline-warning" title="Modifier"><i class="fas fa-pen"></i></a>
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
