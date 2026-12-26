<?php
require_once __DIR__ . '/../session_config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../inc/check_auth.php';

requireRole(['administrateur', 'coordinateur_programme', 'chef_projet', 'assistant_projet', 'agent']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $statut = $_POST['statut'] ?? 'non_demarre';

    if ($id > 0) {
        $db = getDbConnection();
        $stmt = $db->prepare('UPDATE activite SET statut = :statut WHERE id = :id');
        $stmt->execute([':statut' => $statut, ':id' => $id]);
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash_success'] = 'Statut de l\'activité mis à jour.';
    }
}

header('Location: liste.php');
exit;