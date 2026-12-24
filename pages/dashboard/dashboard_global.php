<?php
require_once __DIR__ . '/../../inc/check_auth.php';
requireRole(array_keys(getAvailableRoles()));

$user = getCurrentUser();
$userRoles = getUserRoles($user);
$userRoleLabel = implode(' + ', array_map('formatRoleLabel', $userRoles));
$canSeeBudget = canViewGlobalBudget($userRoles);

// Indicateurs globaux (visibles par tous les 15 utilisateurs)
$totalProjets     = getGlobalProjectCount();
$totalMembres     = getMemberCount();
$tauxRealisation  = getGlobalCompletionRate();
$budgetGlobal     = $canSeeBudget ? getTotalBudget() : 0;
$chartData        = getProjectsByStatusForChart();
$dateJour         = date('d/m/Y');

// Cartes d'accès rapide filtrées selon le rôle
$quickLinks = [];
if (canAccessPath($userRoles, '/projets/liste.php')) {
    $quickLinks[] = [
        'title' => 'Projets',
        'desc'  => in_array('chef_projet', $userRoles, true) ? 'Consulter vos projets attribués et proposer de nouveaux projets' : 'Consultation et suivi des projets de DIAM-SAHEL',
        'url'   => appUrl('projets/liste.php'),
        'icon'  => 'fa-folder-open',
        'color' => 'primary',
    ];
}
if (canAccessPath($userRoles, '/activites/liste.php')) {
    $quickLinks[] = [
        'title' => 'Activités',
        'desc'  => in_array('agent', $userRoles, true) ? 'Renseigner et suivre les activités qui vous sont attribuées' : 'Suivi des activités, statuts, commentaires et difficultés',
        'url'   => appUrl('activites/liste.php'),
        'icon'  => 'fa-list-check',
        'color' => 'success',
    ];
}
if (canAccessPath($userRoles, '/finances/depenses.php')) {
    $quickLinks[] = [
        'title' => 'Finances',
        'desc'  => 'Suivi des budgets, dépenses et rapports financiers',
        'url'   => appUrl('finances/depenses.php'),
        'icon'  => 'fa-wallet',
        'color' => 'warning',
    ];
}
if (canAccessPath($userRoles, '/utilisateurs/liste.php')) {
    $quickLinks[] = [
        'title' => 'Utilisateurs',
        'desc'  => 'Gestion des comptes, rôles et zones d\'intervention',
        'url'   => appUrl('utilisateurs/liste.php'),
        'icon'  => 'fa-users-cog',
        'color' => 'info',
    ];
}
if (canAccessPath($userRoles, '/propositions/liste.php')) {
    $quickLinks[] = [
        'title' => 'Propositions',
        'desc'  => in_array('coordinateur_programme', $userRoles, true) ? 'Examiner, ajuster et valider les propositions reçues' : 'Consulter l\'état des propositions de projets et d\'activités',
        'url'   => appUrl('propositions/liste.php'),
        'icon'  => 'fa-inbox',
        'color' => 'primary',
    ];
}
if (canAccessPath($userRoles, '/logistique/liste.php')) {
    $quickLinks[] = [
        'title' => 'Logistique',
        'desc'  => 'Suivi des besoins logistiques et des acquisitions en 5 étapes',
        'url'   => appUrl('logistique/liste.php'),
        'icon'  => 'fa-truck',
        'color' => 'secondary',
    ];
}
if (canAccessPath($userRoles, '/securite/liste.php')) {
    $quickLinks[] = [
        'title' => 'Sécurité',
        'desc'  => 'Signalement des incidents, criticité et décisions prises',
        'url'   => appUrl('securite/liste.php'),
        'icon'  => 'fa-shield-alt',
        'color' => 'danger',
    ];
}
if (canAccessPath($userRoles, '/journal/index.php')) {
    $quickLinks[] = [
        'title' => 'Journal d\'audit',
        'desc'  => 'Traçabilité des actions sensibles et adresses IP (Administratrice)',
        'url'   => appUrl('journal/index.php'),
        'icon'  => 'fa-history',
        'color' => 'dark',
    ];
}

require_once __DIR__ . '/../../inc/header.php';
?>
<div class="module-page-header module-projects mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Tableau de bord global</span>
        <h2>
            <span class="module-title-icon"><i class="fas fa-grip"></i></span>
            Bonjour <?= htmlspecialchars((string) $user['nom']) ?>
        </h2>
        <p>Aujourd'hui le <?= $dateJour ?> • Profil : <strong><?= htmlspecialchars($userRoleLabel) ?></strong><?php if (!empty($user['zone'])): ?> • Zone : <strong><?= htmlspecialchars((string) $user['zone']) ?></strong><?php endif; ?></p>
    </div>
</div>

<?php renderFlash(); ?>

<!-- Indicateurs globaux accessibles à tous les rôles -->
<div class="row g-3 mb-4">
    <div class="<?= $canSeeBudget ? 'col-sm-6 col-xl-3' : 'col-sm-6 col-md-4' ?>">
        <div class="card module-stat-card module-stat-blue h-100">
            <div class="card-body">
                <span class="module-stat-icon"><i class="fas fa-folder-open"></i></span>
                <h6>Total projets DIAM-SAHEL</h6>
                <p class="display-6 mb-0"><?= $totalProjets ?></p>
            </div>
        </div>
    </div>
    <div class="<?= $canSeeBudget ? 'col-sm-6 col-xl-3' : 'col-sm-6 col-md-4' ?>">
        <div class="card module-stat-card module-stat-green h-100">
            <div class="card-body">
                <span class="module-stat-icon"><i class="fas fa-users"></i></span>
                <h6>Total membres</h6>
                <p class="display-6 mb-0"><?= $totalMembres ?></p>
            </div>
        </div>
    </div>
    <div class="<?= $canSeeBudget ? 'col-sm-6 col-xl-3' : 'col-12 col-md-4' ?>">
        <div class="card module-stat-card module-stat-blue h-100">
            <div class="card-body">
                <span class="module-stat-icon"><i class="fas fa-chart-line"></i></span>
                <h6>Taux global de réalisation</h6>
                <p class="display-6 mb-0"><?= $tauxRealisation ?>%</p>
            </div>
        </div>
    </div>
    <?php if ($canSeeBudget): ?>
    <div class="col-sm-6 col-xl-3">
        <div class="card module-stat-card module-stat-green h-100">
            <div class="card-body">
                <span class="module-stat-icon"><i class="fas fa-coins"></i></span>
                <h6>Budget global</h6>
                <p class="h4 fw-bold mb-0 mt-2"><?= formatPrice($budgetGlobal) ?></p>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card module-detail-card h-100">
            <div class="card-body">
                <h5 class="mb-3"><i class="fas fa-chart-pie text-primary me-2"></i> Répartition des projets par statut</h5>
                <?php if (empty($chartData['data'])): ?>
                    <p class="text-muted text-center py-5 mb-0">Aucun projet enregistré pour le moment.</p>
                <?php else: ?>
                    <div style="max-width: 280px; margin: 0 auto;">
                        <canvas id="projectsStatusChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card module-detail-card h-100">
            <div class="card-body">
                <h5 class="mb-3"><i class="fas fa-bolt text-success me-2"></i> Accès rapides</h5>
                <div class="row g-3">
                    <?php foreach ($quickLinks as $link): ?>
                        <div class="col-md-6">
                            <div class="p-3 border rounded h-100 d-flex flex-column justify-content-between bg-light">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <span class="badge bg-<?= htmlspecialchars($link['color']) ?> p-2">
                                            <i class="fas <?= htmlspecialchars($link['icon']) ?>"></i>
                                        </span>
                                        <h6 class="mb-0 fw-bold"><?= htmlspecialchars($link['title']) ?></h6>
                                    </div>
                                    <p class="text-muted small mb-3"><?= htmlspecialchars($link['desc']) ?></p>
                                </div>
                                <a href="<?= htmlspecialchars($link['url']) ?>" class="btn btn-sm btn-outline-primary w-100">
                                    Ouvrir <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($chartData['data'])): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('projectsStatusChart');
    if (!ctx || typeof Chart === 'undefined') return;
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($chartData['labels'], JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{
                data: <?= json_encode($chartData['data']) ?>,
                backgroundColor: ['#0d6efd', '#198754', '#6c757d', '#dc3545', '#ffc107'],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../inc/footer.php'; ?>
