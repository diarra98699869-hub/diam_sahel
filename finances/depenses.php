<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'pca', 'coordinateur_programme', 'responsable_financier', 'assistant_financier']);

$user = getCurrentUser();
$userRoles = getUserRoles($user);
$db = getDbConnection();

$canEdit = (bool) array_intersect($userRoles, ['responsable_financier', 'assistant_financier']);
$canValidate = (bool) array_intersect($userRoles, ['responsable_financier']);

$depenses = $db->query('SELECT d.*, p.nom AS projet_nom, u.nom AS auteur FROM depense d LEFT JOIN projet p ON p.id = d.projet_id LEFT JOIN utilisateur u ON u.id = d.saisi_par ORDER BY d.id DESC')->fetchAll();

$totalAttente = 0;
$totalValide = 0;
foreach ($depenses as $d) {
    if ($d['statut'] === 'en_attente') $totalAttente += $d['montant'];
    if ($d['statut'] === 'valide') $totalValide += $d['montant'];
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Finances</span>
        <h2><span class="module-title-icon"><i class="fas fa-file-invoice-dollar"></i></span> Suivi des Dépenses</h2>
        <p>Enregistrez et validez les dépenses des projets.</p>
    </div>
    <?php if ($canEdit): ?>
    <div class="module-header-actions">
        <a href="ajouter_depense.php" class="btn btn-primary"><i class="fas fa-plus"></i> Nouvelle dépense</a>
    </div>
    <?php endif; ?>
</div>

<?php renderFlash(); ?>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card text-white bg-warning shadow-sm border-0 h-100">
            <div class="card-body">
                <h6 class="card-title"><i class="fas fa-clock"></i> En attente de validation</h6>
                <p class="display-6 mb-0"><?= formatPrice($totalAttente) ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card text-white bg-success shadow-sm border-0 h-100">
            <div class="card-body">
                <h6 class="card-title"><i class="fas fa-check-circle"></i> Dépenses validées</h6>
                <p class="display-6 mb-0"><?= formatPrice($totalValide) ?></p>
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
                        <th>Date</th>
                        <th>Projet</th>
                        <th>Libellé</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th>Saisi par</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$depenses): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Aucune dépense enregistrée.</td></tr>
                    <?php else: ?>
                        <?php foreach ($depenses as $d): ?>
                            <tr>
                                <td><?= htmlspecialchars(date('d/m/Y', strtotime($d['date_depense'] ?? $d['created_at']))) ?></td>
                                <td><?= htmlspecialchars($d['projet_nom'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($d['libelle']) ?></td>
                                <td><?= formatPrice($d['montant']) ?></td>
                                <td>
                                    <?php if ($d['statut'] === 'valide'): ?>
                                        <span class="badge bg-success">Validée</span>
                                    <?php elseif ($d['statut'] === 'rejete'): ?>
                                        <span class="badge bg-danger">Rejetée</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">En attente</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($d['auteur'] ?? '—') ?></td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <!-- BOUTON MODIFIER (Seulement si en attente et si on a le droit) -->
                                        <?php if ($canEdit && $d['statut'] === 'en_attente'): ?>
                                            <a href="modifier_depense.php?id=<?= $d['id'] ?>" class="btn btn-sm btn-outline-warning" title="Modifier"><i class="fas fa-pen"></i></a>
                                        <?php endif; ?>

                                        <!-- BOUTON VALIDER (Seulement pour la RAF et si en attente) -->
                                        <?php if ($canValidate && $d['statut'] === 'en_attente'): ?>
                                            <a href="valider_depense.php?id=<?= $d['id'] ?>&action=valider" class="btn btn-sm btn-success" title="Valider"><i class="fas fa-check"></i></a>
                                            <a href="valider_depense.php?id=<?= $d['id'] ?>&action=rejeter" class="btn btn-sm btn-danger" title="Rejeter"><i class="fas fa-times"></i></a>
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