<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur']);

$db = getDbConnection();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    setFlash('error', 'Utilisateur invalide.');
    header('Location: liste.php');
    exit;
}

if ($id === getCurrentUserId()) {
    setFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
    header('Location: liste.php');
    exit;
}

$stmt = $db->prepare('SELECT * FROM utilisateur WHERE id = :id');
$stmt->execute([':id' => $id]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('error', 'Utilisateur introuvable.');
    header('Location: liste.php');
    exit;
}

$adminStmt = $db->query("SELECT COUNT(*) FROM utilisateur WHERE role = 'administrateur'");
$adminCount = (int) $adminStmt->fetchColumn();

if ($user['role'] === 'administrateur' && $adminCount <= 1) {
    setFlash('error', 'Impossible de supprimer le dernier administrateur du système.');
    header('Location: liste.php');
    exit;
}

try {
    $db->beginTransaction();
    $db->prepare('DELETE FROM utilisateur_role WHERE user_id = :id')->execute([':id' => $id]);
    $db->prepare('DELETE FROM membre_projet WHERE user_id = :id')->execute([':id' => $id]);
    $db->prepare('DELETE FROM utilisateur WHERE id = :id')->execute([':id' => $id]);
    $db->commit();

    logAction('Suppression d\'utilisateur', 'utilisateur', $id, 'Utilisateur : ' . $user['nom'] . ' (' . $user['email'] . ')');
    setFlash('success', 'L\'utilisateur « ' . $user['nom'] . ' » a été supprimé.');
} catch (Throwable $e) {
    $db->rollBack();
    setFlash('error', 'Erreur lors de la suppression : ' . $e->getMessage());
}

header('Location: liste.php');
exit;