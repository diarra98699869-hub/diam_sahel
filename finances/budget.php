<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'pca', 'coordinateur_programme', 'responsable_financier', 'assistant_financier']);

$db = getDbConnection();
$user = getCurrentUser();
$userRoles = getUserRoles($user);

// Seule la RAF valide/modifie les budgets ; les autres rôles financiers sont en consultation
$canEditFinance = in_array('responsable_financier', $userRoles, true);

// Récupération des budgets
$sql = "SELECT b.*, p.nom AS projet_nom FROM budget b LEFT JOIN projet p ON p.id = b.projet_id ORDER BY b.id DESC";
$budgets = $db->query($sql)->fetchAll();

$totalPrevisionnel = 0;
$totalEngage = 0;
$totalLiquide = 0;

foreach ($budgets as $b) {
    $totalPrevisionnel += (float) ($b['previsionnel'] ?? 0);
    $totalEngage += (float) ($b['engage'] ?? 0);
    $totalLiquide += (float) ($b['liquide'] ?? 0);
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Gestion & Transparence</span>
        <h2><span class="module-title-icon"><i class="fas fa-wallet"></i></span> Budget des projets</h2>
        <p>Comparez les montants prévus, engagés et liquidés.</p>
    </div>
    <div class="module-header-actions">
        <a href="depenses.php" class="btn btn-outline-primary"><i class="fas fa-file-invoice-dollar"></i> Dépenses</a>
        
        <?php if ($canEditFinance): ?>
            <a href="ajouter_budget.php" class="btn btn-primary"><i class="fas fa-plus"></i> Ajouter un budget</a>
        <?php endif; ?>
    </div>
</div>

<?php renderFlash(); ?>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card text-white bg-primary shadow-sm border-0 h-100">
            <div class="card-body">
                <h6 class="card-title"><i class="fas fa-chart-pie"></i> Prévisionnel</h6>
                <p class="display-6 mb-0"><?= formatPrice($totalPrevisionnel) ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-warning shadow-sm border-0 h-100">
            <div class="card-body">
                <h6 class="card-title"><i class="fas fa-hand-holding-usd"></i> Engagé</h6>
                <p class="display-6 mb-0"><?= formatPrice($totalEngage) ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-success shadow-sm border-0 h-100">
            <div class="card-body">
                <h6 class="card-title"><i class="fas fa-check-double"></i> Liquidé</h6>
                <p class="display-6 mb-0"><?= formatPrice($totalLiquide) ?></p>
            </div>
        </div>
    </div>
</div>

<div class="card module-detail-card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Projet</th>
                        <th>Prévisionnel</th>
                        <th>Engagé</th>
                        <th>Liquidé</th>
                        <?php if ($canEditFinance): ?><th class="text-end">Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$budgets): ?>
                        <tr><td colspan="<?= $canEditFinance ? '5' : '4' ?>" class="text-center text-muted py-4">Aucun budget enregistré.</td></tr>
                    <?php else: ?>
                        <?php foreach ($budgets as $b): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($b['projet_nom'] ?? '—') ?></strong></td>
                                <td><?= formatPrice($b['previsionnel'] ?? 0) ?></td>
                                <td><?= formatPrice($b['engage'] ?? 0) ?></td>
                                <td><?= formatPrice($b['liquide'] ?? 0) ?></td>
                                <?php if ($canEditFinance): ?>
                                <td class="text-end">
                                    <a href="modifier_budget.php?id=<?= $b['id'] ?>" class="btn btn-sm btn-outline-warning" title="Modifier"><i class="fas fa-pen"></i></a>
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