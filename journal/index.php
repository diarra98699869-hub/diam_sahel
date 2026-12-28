<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme']);

$db = getDbConnection();
$userRoles = getUserRoles();
$isAdmin = in_array('administrateur', $userRoles, true);

// Suppression d'une entrée ou vidage complet (réservé strictement à l'Administratrice)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isAdmin) {
        setFlash('error', 'Seule l\'Administratrice peut supprimer l\'historique d\'audit.');
        header('Location: index.php');
        exit;
    }

    $action = (string) ($_POST['audit_action'] ?? '');

    if ($action === 'delete_one') {
        $logId = (int) ($_POST['log_id'] ?? 0);
        if ($logId > 0) {
            $stmtDel = $db->prepare('DELETE FROM journal_activites WHERE id = :id');
            $stmtDel->execute([':id' => $logId]);
            setFlash('success', 'L\'entrée d\'audit a été supprimée.');
        }
        header('Location: index.php');
        exit;
    }

    if ($action === 'clear_all') {
        $db->exec('DELETE FROM journal_activites');
        setFlash('success', 'Tout l\'historique du journal d\'audit a été vidé.');
        header('Location: index.php');
        exit;
    }
}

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
        <p><?= $isAdmin ? 'Enregistrement des actions sensibles (date, heure, utilisateur, adresse IP) — gestion complète.' : 'Enregistrement des actions sensibles (date, heure, utilisateur, adresse IP) — consultation en lecture seule.' ?></p>
    </div>
    <?php if ($isAdmin && !empty($logs)): ?>
    <div class="module-header-actions">
        <form method="post" onsubmit="return confirm('Voulez-vous vraiment vider tout l\'historique du journal d\'audit ? Cette action est irréversible.');">
            <input type="hidden" name="audit_action" value="clear_all">
            <button type="submit" class="btn btn-danger">
                <i class="fas fa-trash-alt"></i> Vider l'historique
            </button>
        </form>
    </div>
    <?php endif; ?>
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
                        <?php if ($isAdmin): ?><th class="text-end">Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$logs): ?>
                        <tr><td colspan="<?= $isAdmin ? '6' : '5' ?>" class="text-center text-muted py-4">Aucune activité enregistrée pour le moment.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($log['created_at'] ?? 'now'))) ?></td>
                                <td><strong><?= htmlspecialchars($log['utilisateur_nom'] ?? 'Système') ?></strong></td>
                                <td><span class="badge bg-primary"><?= htmlspecialchars($log['action']) ?></span></td>
                                <td><?= htmlspecialchars($log['details'] ?? '—') ?></td>
                                <td><code><?= htmlspecialchars($log['adresse_ip'] ?? '—') ?></code></td>
                                <?php if ($isAdmin): ?>
                                <td class="text-end">
                                    <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cette entrée du journal d\'audit ?');">
                                        <input type="hidden" name="audit_action" value="delete_one">
                                        <input type="hidden" name="log_id" value="<?= (int) $log['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
