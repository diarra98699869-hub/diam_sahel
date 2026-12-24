<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme']);

$db = getDbConnection();

$sql = "SELECT j.*, u.nom AS utilisateur_nom
        FROM journal_activites j
        LEFT JOIN utilisateur u ON u.id = j.user_id
        ORDER BY j.id DESC LIMIT 200";
$logs = $db->query($sql)->fetchAll();

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Audit & Traçabilité</span>
        <h2><span class="module-title-icon"><i class="fas fa-history"></i></span> Journal d'audit</h2>
        <p>Enregistrement des actions sensibles (date, heure, utilisateur, adresse IP) — consultation en lecture seule.</p>
    </div>
</div>

<?php renderFlash(); ?>

<div class="card module-detail-card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Date & Heure</th>
                        <th>Utilisateur</th>
                        <th>Action</th>
                        <th>Détails</th>
                        <th>Adresse IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$logs): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Aucune activité enregistrée pour le moment.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($log['created_at'] ?? 'now'))) ?></td>
                                <td><strong><?= htmlspecialchars($log['utilisateur_nom'] ?? 'Système') ?></strong></td>
                                <td><span class="badge bg-primary"><?= htmlspecialchars($log['action']) ?></span></td>
                                <td><?= htmlspecialchars($log['details'] ?? '—') ?></td>
                                <td><code><?= htmlspecialchars($log['adresse_ip'] ?? '—') ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
