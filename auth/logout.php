<?php
require_once __DIR__ . '/../session_config.php';
session_start();
require_once __DIR__ . '/../inc/functions.php';

if (!empty($_SESSION['user']['id'])) {
    logAction('Déconnexion du système', 'utilisateur', (int) $_SESSION['user']['id'], 'Email : ' . ($_SESSION['user']['email'] ?? ''));
}

session_unset();
session_destroy();
header('Location: ' . appUrl('auth/login.php'));
exit;
