<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'logistique', 'assistant_financier']);

$user = getCurrentUser();
$userRoles = getUserRoles($user);
$db = getDbConnection();

$isLogistique         = in_array('logistique', $userRoles, true);
$isAssistantFinancier = in_array('assistant_financier', $userRoles, true) && !$isLogistique;

$canCreate = $isLogistique;
$canEdit   = $isLogistique;

$sql = 'SELECT l.*, p.nom AS projet_nom, u.nom AS demandeur_nom
        FROM logistique_besoin l
        LEFT JOIN projet p ON p.id = l.projet_id
        LEFT JOIN utilisateur u ON u.id = l.demande_par';
if ($isAssistantFinancier) {
    $sql .= ' WHERE l.transmis_finance = 1';
}
$sql .= ' ORDER BY l.id DESC';

$demandes = $db->query($sql)->fetchAll();

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Logistique</span>
        <h2><span class="module-title-icon"><i class="fas fa-truck"></i></span> Gestion Logistique</h2>
        <p><?= $isAssistantFinancier ? 'Demandes de besoins logistiques transmises à l\'assistant financier.' : 'Suivez les demandes de besoins et leur acquisition en cinq étapes.' ?></p>
    </div>
    <?php if ($canCreate): ?>
    <div class="module-header-actions">
        <a href="ajouter.php" class="btn btn-primary"><i class="fas fa-plus"></i> Nouvelle demande</a>
    </div>
    <?php endif; ?>
</div>

<?php renderFlash(); ?>

<div class="card module-detail-card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Titre / Objet</th>
                        <th>Projet</th>
                        <th>Quantité</th>
                        <th>Étape (5 étapes)</th>
                        <th>Transmission Finances</th>
                        <th>Date</th>
                        <?php if ($canEdit): ?><th class="text-end">Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$demandes): ?>
                        <tr><td colspan="<?= $canEdit ? '7' : '6' ?>" class="text-center text-muted py-4">Aucune demande logistique.</td></tr>
                    <?php else: ?>
                        <?php foreach ($demandes as $d): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($d['titre'] ?? '—') ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($d['description'] ?? '') ?></small>
                                </td>
                                <td><?= htmlspecialchars($d['projet_nom'] ?? 'Général') ?></td>
                                <td><?= (int) ($d['quantite'] ?? 1) ?></td>
                                <td>
                                    <span class="badge bg-<?= getLogisticStatusBadge((string) ($d['statut'] ?? 'exprime')) ?>">
                                        <?= htmlspecialchars(getLogisticStatusLabel((string) ($d['statut'] ?? 'exprime'))) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($d['transmis_finance'])): ?>
                                        <span class="badge bg-success"><i class="fas fa-paper-plane"></i> Transmis</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border">Non transmis</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= formatDate($d['date_creation'] ?? null) ?></td>
                                <?php if ($canEdit): ?>
                                <td class="text-end">
                                    <a href="modifier.php?id=<?= (int) $d['id'] ?>" class="btn btn-sm btn-outline-warning" title="Mettre à jour"><i class="fas fa-pen"></i></a>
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
