<?php
require_once __DIR__ . '/inc/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['user'])) {
    $dashboard = getRoleDashboard($_SESSION['user']['role']);
    if ($dashboard !== 'index.php') {
        header('Location: ' . appUrl($dashboard));
        exit;
    }
} else {
    header('Location: ' . appUrl('auth/login.php'));
    exit;
}

require_once __DIR__ . '/inc/header.php';
$user = getCurrentUser();
?>
<div class="row g-4 align-items-stretch">
    <div class="col-lg-8">
        <div class="home-hero card border-0 shadow-lg">
            <div class="card-body p-4 p-lg-5">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <img src="assets/img/Logo de Diam-Sahel.jpg" alt="Logo Diam Sahel" class="home-logo">
                        <div>
                            <div class="home-kicker">Plateforme de gestion</div>
                            <h1 class="home-title mb-0">Bienvenue sur Diam Sahel</h1>
                        </div>
                    </div>
                    <span class="home-badge">ONG • Gestion moderne</span>
                </div>

                <p class="home-subtitle mb-4">Centralisez la gestion de vos projets, activités et finances en un seul espace, avec une vue d’ensemble claire et rapide.</p>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="metric-card">
                            <span class="metric-icon blue"><i class="fas fa-diagram-project"></i></span>
                            <div>
                                <small>Projets</small>
                                <strong>12</strong>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="metric-card">
                            <span class="metric-icon green"><i class="fas fa-list-check"></i></span>
                            <div>
                                <small>Activités</small>
                                <strong>48</strong>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="metric-card">
                            <span class="metric-icon gold"><i class="fas fa-wallet"></i></span>
                            <div>
                                <small>Budget</small>
                                <strong>€ 24K</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <a href="pages/dashboard/dashboard_global.php" class="home-action home-action-primary w-100">
                            <span class="home-action-icon"><i class="fas fa-chart-line"></i></span>
                            <span>Tableau de bord global</span>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="projets/liste.php" class="home-action home-action-secondary w-100">
                            <span class="home-action-icon"><i class="fas fa-folder-open"></i></span>
                            <span>Gérer les projets</span>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="activites/liste.php" class="home-action home-action-success w-100">
                            <span class="home-action-icon"><i class="fas fa-list-check"></i></span>
                            <span>Gérer les activités</span>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="finances/depenses.php" class="home-action home-action-warning w-100">
                            <span class="home-action-icon"><i class="fas fa-wallet"></i></span>
                            <span>Suivre les finances</span>
                        </a>
                    </div>
                </div>

                <div class="home-quick mt-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="quick-icon"><i class="fas fa-bolt"></i></span>
                        <h5 class="mb-0">Accès rapide</h5>
                    </div>
                    <p class="mb-0">Suivez vos tableaux de bord, gérez les tâches et contrôlez l’avancement en temps réel.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-lg border-0 profile-card h-100">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-4 profile-header">
                    <div class="profile-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div>
                        <span class="profile-label">Profil utilisateur</span>
                        <h3 class="h5 mb-0"><?= htmlspecialchars($user['nom']) ?></h3>
                    </div>
                </div>

                <ul class="profile-list">
                    <li><span>Nom</span><strong><?= htmlspecialchars($user['nom']) ?></strong></li>
                    <li><span>Rôle</span><strong><?= htmlspecialchars($user['role']) ?></strong></li>
                    <li><span>Email</span><strong><?= htmlspecialchars($user['email']) ?></strong></li>
                </ul>

                <a href="auth/logout.php" class="btn btn-outline-secondary mt-4 w-100 btn-logout">
                    <i class="fas fa-sign-out-alt me-2"></i> Se déconnecter
                </a>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/inc/footer.php'; ?>
