<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'securite']);

$db = getDbConnection();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste.php');
    exit;
}

$stmt = $db->prepare('SELECT i.*, u.nom AS auteur FROM incident i LEFT JOIN utilisateur u ON u.id = i.signale_par WHERE i.id = :id');
$stmt->execute([':id' => $id]);
$incident = $stmt->fetch();

if (!$incident) {
    header('Location: liste.php');
    exit;
}

$crit = strtolower((string) ($incident['criticite'] ?? 'moyenne'));
$critBadge = in_array($crit, ['haute', 'critique'], true) ? 'danger' : ($crit === 'moyenne' ? 'warning text-dark' : 'secondary');

require_once __DIR__ . '/../inc/header.php';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <span class="text-muted text-uppercase small fw-bold">Fiche Incident</span>
            <h2 class="mb-0"><i class="fas fa-shield-alt text-primary me-2"></i> Détails de l'incident</h2>
        </div>
        <div>
            <a href="liste.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
        </div>
    </div>

    <?php renderFlash(); ?>

    <div class="row g-4">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5 class="card-title mb-4">Informations de l'incident</h5>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="p-3 border rounded bg-light">
                                <small class="text-muted d-block">ZONE</small>
                                <strong><?= htmlspecialchars($incident['zone'] ?? '—') ?></strong>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 border rounded bg-light">
                                <small class="text-muted d-block">DATE & HEURE</small>
                                <strong><?= htmlspecialchars(date('d/m/Y H:i', strtotime($incident['date_heure'] ?? 'now'))) ?></strong>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 border rounded bg-light">
                                <small class="text-muted d-block">CRITICITÉ</small>
                                <span class="badge bg-<?= $critBadge ?>">
                                    <?= ucfirst(htmlspecialchars($crit)) ?>
                                </span>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="p-3 border rounded bg-light">
                                <small class="text-muted d-block">DESCRIPTION</small>
                                <p class="mb-0"><?= nl2br(htmlspecialchars($incident['description'] ?? 'Aucune description.')) ?></p>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="p-3 border rounded bg-light">
                                <small class="text-muted d-block">DÉCISION / RÉSOLUTION</small>
                                <p class="mb-0"><?= nl2br(htmlspecialchars($incident['decision'] ?? 'En cours de traitement')) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0">
                    <h6 class="mb-0"><i class="fas fa-user text-muted"></i> Signalé par</h6>
                </div>
                <div class="card-body text-center">
                    <i class="fas fa-user-circle fa-3x text-muted mb-3"></i>
                    <h5><?= htmlspecialchars($incident['auteur'] ?? 'Inconnu') ?></h5>
                    <p class="text-muted small">Responsable Sécurité</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
