<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme', 'chef_projet']);

$db = getDbConnection();
$userRoles = getUserRoles();
$isCoordinateur = in_array('coordinateur_programme', $userRoles, true);
$isChefProjet   = in_array('chef_projet', $userRoles, true) && !$isCoordinateur;
$peutTraiter    = $isCoordinateur;

if ($isChefProjet) {
    $stmt = $db->prepare('SELECT p.*, u.nom AS auteur FROM proposition p JOIN utilisateur u ON u.id = p.propose_par WHERE p.propose_par = :uid ORDER BY p.id DESC');
    $stmt->execute([':uid' => getCurrentUserId()]);
    $propositions = $stmt->fetchAll();
} else {
    $stmt = $db->query('SELECT p.*, u.nom AS auteur FROM proposition p JOIN utilisateur u ON u.id = p.propose_par ORDER BY CASE WHEN p.statut = \'en_attente\' THEN 0 ELSE 1 END, p.id DESC');
    $propositions = $stmt->fetchAll();
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Coordination</span>
        <h2><span class="module-title-icon"><i class="fas fa-inbox"></i></span> <?= $isChefProjet ? 'Mes propositions' : 'Propositions de projets et d\'activités' ?></h2>
        <?php if ($peutTraiter): ?>
            <p>Examinez les propositions, ajustez le budget ou le bailleur, puis acceptez ou rejetez.</p>
        <?php elseif ($isChefProjet): ?>
            <p>Suivez le statut des propositions soumises au Coordonnateur des programmes.</p>
        <?php else: ?>
            <p>Consultation des propositions (lecture seule).</p>
        <?php endif; ?>
    </div>
    <?php if ($isChefProjet): ?>
    <div class="module-header-actions d-flex gap-2">
        <a href="<?= appUrl('projets/proposer.php') ?>" class="btn btn-primary"><i class="fas fa-folder-plus"></i> Proposer un projet</a>
        <a href="<?= appUrl('activites/proposer.php') ?>" class="btn btn-warning"><i class="fas fa-lightbulb"></i> Proposer une activité</a>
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
                        <th>Type</th>
                        <th>Titre</th>
                        <th>Bailleur</th>
                        <th>Budget</th>
                        <th>Proposé par</th>
                        <th>Statut</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$propositions): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Aucune proposition enregistrée.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($propositions as $p): ?>
                            <tr>
                                <td><?= formatDate($p['date_creation'] ?? $p['created_at'] ?? null) ?></td>
                                <td>
                                    <span class="badge bg-<?= $p['type'] === 'projet' ? 'primary' : 'info text-dark' ?>">
                                        <?= ucfirst(htmlspecialchars($p['type'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="detail.php?id=<?= (int) $p['id'] ?>" class="text-decoration-none">
                                        <strong><?= htmlspecialchars($p['titre']) ?></strong>
                                    </a><br>
                                    <small class="text-muted"><?= htmlspecialchars($p['description']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($p['bailleur'] ?? '—') ?></td>
                                <td><strong><?= formatPrice($p['budget'] ?? 0) ?></strong></td>
                                <td><?= htmlspecialchars($p['auteur']) ?></td>
                                <td>
                                    <span class="badge bg-<?= getStatusBadge((string) $p['statut']) ?>">
                                        <?= htmlspecialchars(getStatusLabel((string) $p['statut'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="detail.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-primary" title="Voir le détail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($peutTraiter && $p['statut'] === 'en_attente'): ?>
                                        <a href="traiter.php?id=<?= (int) $p['id'] ?>&action=valider" class="btn btn-sm btn-success" title="Accepter">
                                            <i class="fas fa-check"></i>
                                        </a>
                                        <a href="traiter.php?id=<?= (int) $p['id'] ?>&action=rejeter" class="btn btn-sm btn-danger" title="Rejeter">
                                            <i class="fas fa-times"></i>
                                        </a>
                                    <?php endif; ?>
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
