<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme']);

$db = getDbConnection();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ' . appUrl('projets/liste.php'));
    exit;
}

$stmt = $db->prepare('SELECT * FROM projet WHERE id = :id');
$stmt->execute([':id' => $id]);
$project = $stmt->fetch();

if (!$project) {
    setFlash('error', 'Projet introuvable.');
    header('Location: ' . appUrl('projets/liste.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db->prepare('DELETE FROM projet WHERE id = :id')->execute([':id' => $id]);
    
    logAction('Suppression de projet', 'projet', $id, 'Projet : ' . $project['nom']);
    
    setFlash('success', 'Le projet a bien été supprimé.');
    header('Location: ' . appUrl('projets/liste.php'));
    exit;
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-1"><i class="fas fa-trash"></i> Supprimer le projet</h2>
        <p class="text-muted mb-0">Cette action est irréversible.</p>
    </div>
    <a href="<?= appUrl('projets/liste.php') ?>" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <p>Voulez-vous vraiment supprimer le projet suivant ?</p>
        <div class="alert alert-warning">
            <strong><?= htmlspecialchars((string) $project['nom']) ?></strong>
        </div>

        <form method="post">
            <button type="submit" class="btn btn-danger"><i class="fas fa-trash"></i> Confirmer la suppression</button>
            <a href="<?= appUrl('projets/detail.php?id=' . (int) $project['id']) ?>" class="btn btn-outline-secondary">Annuler</a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>