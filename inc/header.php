<?php
require_once __DIR__ . '/../session_config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/functions.php';

$baseUrl = getAppBasePath();
$rolesMap = getAvailableRoles();

if (isProtectedPath()) {
    requireRole(getAllowedRolesForPath());
}

$isLoggedIn = !empty($_SESSION['user']);
$user = $isLoggedIn ? getCurrentUser() : null;
$userRoles = $isLoggedIn ? getUserRoles($user) : [];
$userRoleDisplay = implode(' + ', array_map(
    static fn(string $role): string => formatRoleLabel($role),
    $userRoles
));

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/';
$currentPath = ($baseUrl !== '' && str_starts_with($requestPath, $baseUrl))
    ? '/' . ltrim(substr($requestPath, strlen($baseUrl)), '/')
    : $requestPath;

$stylePath = __DIR__ . '/../assets/css/style.css';
$styleVersion = is_file($stylePath) ? filemtime($stylePath) : time();

$isActive = static fn(string $needle): bool => str_contains($currentPath, $needle);
$ariaCurrent = static fn(string $needle): string => str_contains($currentPath, $needle) ? ' aria-current="page"' : '';
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DIAM-SAHEL — Gestion intégrée</title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES) ?>/assets/css/style.css?v=<?= $styleVersion ?>">
</head>
<body class="app-body">
<?php if ($isLoggedIn): ?>
<div class="app-layout">
    <aside class="app-sidebar" id="appSidebar" aria-label="Navigation principale">
        <div class="sidebar-head-row">
            <a class="sidebar-brand" href="<?= $baseUrl ?>/pages/dashboard/dashboard_global.php">
                <img src="<?= $baseUrl ?>/assets/img/Logo%20de%20Diam-Sahel.jpg" alt="Logo Diam Sahel">
                <span><strong>DIAM-SAHEL</strong><small>Gestion intégrée</small></span>
            </a>
            <button type="button" class="sidebar-close-btn" data-sidebar-close aria-label="Fermer le menu">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="sidebar-section-label">ESPACE DE TRAVAIL</div>
        <nav class="sidebar-nav">
            <a class="sidebar-link <?= $isActive('/pages/dashboard/') ? 'active' : '' ?>"<?= $ariaCurrent('/pages/dashboard/') ?> href="<?= $baseUrl ?>/pages/dashboard/dashboard_global.php">
                <i class="fas fa-grip"></i><span>Tableau de bord</span>
            </a>
            <?php if (canAccessPath($userRoles, '/projets/liste.php')): ?>
                <a class="sidebar-link <?= $isActive('/projets/') ? 'active' : '' ?>"<?= $ariaCurrent('/projets/') ?> href="<?= $baseUrl ?>/projets/liste.php">
                    <i class="fas fa-folder-open"></i><span>Projets</span><i class="fas fa-chevron-right sidebar-chevron"></i>
                </a>
            <?php endif; ?>
            <?php if (canAccessPath($userRoles, '/activites/liste.php')): ?>
                <a class="sidebar-link <?= $isActive('/activites/') ? 'active' : '' ?>"<?= $ariaCurrent('/activites/') ?> href="<?= $baseUrl ?>/activites/liste.php">
                    <i class="fas fa-list-check"></i><span>Activités</span><i class="fas fa-chevron-right sidebar-chevron"></i>
                </a>
            <?php endif; ?>
            <?php if (canAccessPath($userRoles, '/finances/depenses.php')): ?>
                <a class="sidebar-link <?= $isActive('/finances/depenses.php') ? 'active' : '' ?>"<?= $ariaCurrent('/finances/depenses.php') ?> href="<?= $baseUrl ?>/finances/depenses.php">
                    <i class="fas fa-wallet"></i><span>Finances</span><i class="fas fa-chevron-right sidebar-chevron"></i>
                </a>
                <?php if (canAccessPath($userRoles, '/finances/budget.php')): ?>
                    <a class="sidebar-sublink <?= $isActive('/finances/budget.php') ? 'active' : '' ?>"<?= $ariaCurrent('/finances/budget.php') ?> href="<?= $baseUrl ?>/finances/budget.php">Budgets</a>
                <?php endif; ?>
                <?php if (canAccessPath($userRoles, '/finances/rapport.php')): ?>
                    <a class="sidebar-sublink <?= $isActive('/finances/rapport.php') ? 'active' : '' ?>"<?= $ariaCurrent('/finances/rapport.php') ?> href="<?= $baseUrl ?>/finances/rapport.php">Rapports financiers</a>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (canAccessPath($userRoles, '/utilisateurs/liste.php')): ?>
                <a class="sidebar-link <?= $isActive('/utilisateurs/') ? 'active' : '' ?>"<?= $ariaCurrent('/utilisateurs/') ?> href="<?= $baseUrl ?>/utilisateurs/liste.php">
                    <i class="fas fa-users-cog"></i><span>Utilisateurs</span><i class="fas fa-chevron-right sidebar-chevron"></i>
                </a>
            <?php endif; ?>
            <?php if (canAccessPath($userRoles, '/propositions/liste.php')): ?>
                <a class="sidebar-link <?= $isActive('/propositions/') ? 'active' : '' ?>"<?= $ariaCurrent('/propositions/') ?> href="<?= $baseUrl ?>/propositions/liste.php">
                    <i class="fas fa-inbox"></i><span>Propositions</span><i class="fas fa-chevron-right sidebar-chevron"></i>
                </a>
            <?php endif; ?>
            <?php if (canAccessPath($userRoles, '/logistique/liste.php')): ?>
                <a class="sidebar-link <?= $isActive('/logistique/') ? 'active' : '' ?>"<?= $ariaCurrent('/logistique/') ?> href="<?= $baseUrl ?>/logistique/liste.php">
                    <i class="fas fa-truck"></i><span>Logistique</span><i class="fas fa-chevron-right sidebar-chevron"></i>
                </a>
            <?php endif; ?>
            <?php if (canAccessPath($userRoles, '/securite/liste.php')): ?>
                <a class="sidebar-link <?= $isActive('/securite/') ? 'active' : '' ?>"<?= $ariaCurrent('/securite/') ?> href="<?= $baseUrl ?>/securite/liste.php">
                    <i class="fas fa-shield-alt"></i><span>Sécurité</span><i class="fas fa-chevron-right sidebar-chevron"></i>
                </a>
            <?php endif; ?>
            <?php if (canAccessPath($userRoles, '/journal/index.php')): ?>
                <a class="sidebar-link <?= $isActive('/journal/') ? 'active' : '' ?>"<?= $ariaCurrent('/journal/') ?> href="<?= $baseUrl ?>/journal/index.php">
                    <i class="fas fa-history"></i><span>Journal d'audit</span><i class="fas fa-chevron-right sidebar-chevron"></i>
                </a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-bottom">
            <div class="sidebar-user">
                <span class="sidebar-avatar"><i class="fas fa-user"></i></span>
                <span class="sidebar-user-copy">
                    <strong><?= htmlspecialchars((string) ($user['nom'] ?? ''), ENT_QUOTES) ?></strong>
                    <small><?= htmlspecialchars($userRoleDisplay, ENT_QUOTES) ?></small>
                </span>
            </div>
            <a class="sidebar-logout mb-1" href="<?= $baseUrl ?>/profil.php"><i class="fas fa-user-shield"></i><span>Mon Profil</span></a>
            <a class="sidebar-logout" href="<?= $baseUrl ?>/auth/logout.php"><i class="fas fa-arrow-right-from-bracket"></i><span>Déconnexion</span></a>
        </div>
    </aside>
    <div class="app-main">
        <header class="app-topbar">
            <button class="sidebar-toggle" type="button" aria-label="Ouvrir le menu" aria-controls="appSidebar" aria-expanded="false"><i class="fas fa-bars"></i></button>
            <div class="topbar-context"><span class="topbar-kicker">DIAM-SAHEL</span><strong>Espace de gestion</strong></div>
            <div class="topbar-right">
                <span class="topbar-status"><i class="fas fa-circle"></i> Connecté</span>
                <span class="topbar-date"><i class="far fa-calendar"></i> <?= date('d/m/Y') ?></span>
            </div>
        </header>
        <main class="app-content">
<?php else: ?>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar">
    <div class="container-fluid px-3 px-lg-5">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= $baseUrl ?>/index.php">
            <img src="<?= $baseUrl ?>/assets/img/Logo%20de%20Diam-Sahel.jpg" alt="Diam Sahel" height="40">
            <span>Diam Sahel</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainMenu" aria-controls="mainMenu" aria-expanded="false" aria-label="Basculer la navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainMenu">
            <div class="ms-auto">
                <a href="<?= $baseUrl ?>/auth/login.php" class="btn btn-outline-light btn-sm">Connexion</a>
            </div>
        </div>
    </div>
</nav>
<div class="container py-4">
<?php endif; ?>
