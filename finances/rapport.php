<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'pca', 'coordinateur_programme', 'responsable_financier', 'assistant_financier']);

$db = getDbConnection();
$userRoles = getUserRoles();

// Seuls la RAF, le PCA et le Coordinateur peuvent imprimer le rapport financier
$canPrint = (bool) array_intersect($userRoles, ['responsable_financier', 'pca', 'coordinateur_programme']);

$sql = "SELECT p.nom AS projet_nom, COALESCE(SUM(d.montant), 0) AS total_depenses 
        FROM projet p 
        LEFT JOIN depense d ON d.projet_id = p.id AND d.statut = 'valide' 
        GROUP BY p.id 
        ORDER BY p.nom ASC";
$rapports = $db->query($sql)->fetchAll();

$grandTotal = 0;
foreach ($rapports as $r) {
    $grandTotal += (float) $r['total_depenses'];
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Gestion & Transparence</span>
        <h2><span class="module-title-icon"><i class="fas fa-chart-pie"></i></span> Rapport financier</h2>
        <p>Consultez une synthèse claire des dépenses par projet.</p>
    </div>
    <div class="module-header-actions">
        <?php if ($canPrint): ?>
            <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print"></i> Imprimer le rapport</button>
        <?php endif; ?>
        <a href="depenses.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Retour aux dépenses</a>
    </div>
</div>

<?php renderFlash(); ?>

<div class="card module-detail-card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Projet</th>
                        <th class="text-end">Dépenses totales (validées)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rapports): ?>
                        <tr><td colspan="2" class="text-center text-muted py-4">Aucun rapport disponible.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rapports as $r): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($r['projet_nom']) ?></strong></td>
                                <td class="text-end"><?= formatPrice($r['total_depenses']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <th class="text-end">TOTAL GÉNÉRAL :</th>
                        <th class="text-end"><?= formatPrice($grandTotal) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>