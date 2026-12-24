<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme']);

$db = getDbConnection();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ' . appUrl('activites/liste.php'));
    exit;
}

$stmt = $db->prepare('SELECT * FROM activite WHERE id = :id');
$stmt->execute([':id' => $id]);
$activity = $stmt->fetch();

if (!$activity) {
    setFlash('error', 'Activité introuvable.');
    header('Location: ' . appUrl('activites/liste.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db->prepare('DELETE FROM activite WHERE id = :id')->execute([':id' => $id]);
    
    logAction('Suppression d\'activité', 'activite', $id, 'Titre : ' . $activity['titre']);
    
    setFlash('success', 'L’activité a bien été supprimée.');
    header('Location: ' . appUrl('activites/liste.php'));
    exit;
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-1"><i class="fas fa-trash"></i> Supprimer l’activité</h2>
        <p class="text-muted mb-0">Cette action est irréversible.</p>
    </div>
    <a href="<?= appUrl('activites/liste.php') ?>" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <p>Voulez-vous vraiment supprimer l’activité suivante ?</p>
        <div class="alert alert-warning">
            <strong><?= htmlspecialchars((string) $activity['titre']) ?></strong>
        </div>

        <form method="post">
            <button type="submit" class="btn btn-danger"><i class="fas fa-trash"></i> Confirmer la suppression</button>
            <a href="<?= appUrl('activites/detail.php?id=' . (int) $activity['id']) ?>" class="btn btn-outline-secondary">Annuler</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>