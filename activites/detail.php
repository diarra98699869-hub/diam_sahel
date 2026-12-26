<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'pca', 'coordinateur_programme', 'chef_projet', 'assistant_projet', 'responsable_financier', 'assistant_financier', 'agent']);

$db = getDbConnection();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste.php');
    exit;
}

$stmt = $db->prepare('SELECT a.*, p.nom AS projet_nom, u.nom AS assigne_nom FROM activite a LEFT JOIN projet p ON p.id = a.projet_id LEFT JOIN utilisateur u ON u.id = a.assigne_a WHERE a.id = :id');
$stmt->execute([':id' => $id]);
$activite = $stmt->fetch();

if (!$activite || !canAccessActivity($activite)) {
    setFlash('error', 'Activité introuvable ou accès non autorisé.');
    header('Location: liste.php');
    exit;
}

$userRoles    = getUserRoles();
$canEdit      = (bool) array_intersect($userRoles, ['administrateur', 'coordinateur_programme', 'chef_projet']);
$canDelete    = (bool) array_intersect($userRoles, ['administrateur', 'coordinateur_programme']);
$canAffect    = (bool) array_intersect($userRoles, ['administrateur', 'coordinateur_programme', 'chef_projet']);
$canTrack     = (bool) array_intersect($userRoles, ['administrateur', 'coordinateur_programme', 'chef_projet', 'assistant_projet', 'agent']);
$canReport    = (bool) array_intersect($userRoles, ['chef_projet', 'assistant_projet', 'agent']);
$canSeeBudget = canViewGlobalBudget($userRoles);

// Traitement des formulaires (statut, commentaire, signalement de difficulté)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = (string) ($_POST['form_action'] ?? '');

    if ($formAction === 'update_statut' && $canTrack) {
        $nouveauStatut = (string) ($_POST['statut'] ?? 'non_demarre');
        if (in_array($nouveauStatut, ['non_demarre', 'en_cours', 'termine'], true)) {
            $avancement = $nouveauStatut === 'termine' ? 100 : ($nouveauStatut === 'en_cours' ? 50 : 0);
            $db->prepare('UPDATE activite SET statut = :statut, avancement = :av WHERE id = :id')
               ->execute([':statut' => $nouveauStatut, ':av' => $avancement, ':id' => $id]);
            logAction('Mise à jour statut activité', 'activite', $id, 'Activité : ' . $activite['titre'] . ' -> ' . $nouveauStatut);
            setFlash('success', 'Statut de l\'activité mis à jour.');
        }
        header('Location: detail.php?id=' . $id);
        exit;
    }

    if ($formAction === 'add_comment' && $canTrack) {
        $contenu = trim((string) ($_POST['contenu'] ?? ''));
        if ($contenu !== '') {
            $db->prepare("INSERT INTO activite_commentaire (activite_id, user_id, type, contenu) VALUES (:aid, :uid, 'commentaire', :contenu)")
               ->execute([':aid' => $id, ':uid' => getCurrentUserId(), ':contenu' => $contenu]);
            logAction('Commentaire sur activité', 'activite', $id, 'Activité : ' . $activite['titre']);
            setFlash('success', 'Votre commentaire a été enregistré.');
        } else {
            setFlash('error', 'Veuillez saisir un commentaire.');
        }
        header('Location: detail.php?id=' . $id);
        exit;
    }

    if ($formAction === 'report_difficulty' && $canReport) {
        $contenu = trim((string) ($_POST['difficulte'] ?? ''));
        if ($contenu !== '') {
            $db->prepare("INSERT INTO activite_commentaire (activite_id, user_id, type, contenu) VALUES (:aid, :uid, 'difficulte', :contenu)")
               ->execute([':aid' => $id, ':uid' => getCurrentUserId(), ':contenu' => $contenu]);

            // Notifier le Coordonnateur des programmes
            $coordIds = $db->query("SELECT id FROM utilisateur WHERE role = 'coordinateur_programme'")->fetchAll(PDO::FETCH_COLUMN);
            $notifStmt = $db->prepare("INSERT INTO notification (user_id, titre, message, type, lien) VALUES (?, ?, ?, 'avertissement', ?)");
            foreach ($coordIds as $coordId) {
                $notifStmt->execute([
                    (int) $coordId,
                    'Difficulté signalée : ' . $activite['titre'],
                    $contenu,
                    'activites/detail.php?id=' . $id,
                ]);
            }

            logAction('Signalement de difficulté', 'activite', $id, 'Activité : ' . $activite['titre'] . ' — ' . $contenu);
            setFlash('success', 'La difficulté a été signalée au Coordonnateur des programmes.');
        } else {
            setFlash('error', 'Veuillez décrire la difficulté rencontrée.');
        }
        header('Location: detail.php?id=' . $id);
        exit;
    }
}

$sousActivites = getSousActivites($id);
$budgetPrevu   = getTotalCoutSousActivites($id);
$taux          = getTauxRealisationSousActivites($id);
$commentaires  = getActivityComments($id);

require_once __DIR__ . '/../inc/header.php';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <span class="text-muted text-uppercase small fw-bold">Fiche Activité</span>
            <h2 class="mb-0"><?= htmlspecialchars($activite['titre']) ?></h2>
            <p class="text-muted mb-0">Informations, responsable, échéance et avancement de l'activité.</p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($canAffect): ?>
                <a href="affecter.php?id=<?= $id ?>" class="btn btn-primary"><i class="fas fa-user-plus"></i> Affecter</a>
            <?php endif; ?>
            <?php if ($canEdit): ?>
                <a href="modifier.php?id=<?= $id ?>" class="btn btn-dark"><i class="fas fa-pen"></i> Modifier</a>
            <?php endif; ?>
            <?php if ($canDelete): ?>
                <a href="supprimer.php?id=<?= $id ?>" class="btn btn-outline-danger"><i class="fas fa-trash"></i> Supprimer</a>
            <?php endif; ?>
            <a href="liste.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
        </div>
    </div>

    <?php renderFlash(); ?>

    <div class="row g-4">
        <div class="col-md-8">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white pb-0 border-0">
                    <h5 class="card-title mb-0"><?= htmlspecialchars($activite['titre']) ?></h5>
                    <p class="text-muted small mb-3"><?= nl2br(htmlspecialchars($activite['description'] ?? 'Aucune description.')) ?></p>
                </div>
                <div class="card-body pt-0">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light">
                                <small class="text-muted d-block">PROJET</small>
                                <strong><?= htmlspecialchars($activite['projet_nom'] ?? '—') ?></strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light">
                                <small class="text-muted d-block">ASSIGNÉ À</small>
                                <strong><?= htmlspecialchars($activite['assigne_nom'] ?? 'Non assigné') ?></strong>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 border rounded bg-light">
                                <small class="text-muted d-block">ÉCHÉANCE</small>
                                <strong><?= formatDate($activite['date_echeance'] ?? null) ?></strong>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 border rounded bg-light">
                                <small class="text-muted d-block">PRIORITÉ</small>
                                <span class="badge bg-<?= ($activite['priorite'] ?? '') === 'haute' ? 'danger' : (($activite['priorite'] ?? '') === 'moyenne' ? 'warning text-dark' : 'secondary') ?>">
                                    <?= ucfirst(htmlspecialchars($activite['priorite'] ?? 'Moyenne')) ?>
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 border rounded bg-light">
                                <small class="text-muted d-block">STATUT ACTUEL</small>
                                <span class="badge bg-<?= getStatusBadge((string) $activite['statut']) ?><?= $activite['statut'] === 'en_cours' ? ' text-dark' : '' ?>">
                                    <?= htmlspecialchars(getStatusLabel((string) $activite['statut'])) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0">
                    <h6 class="mb-0"><i class="fas fa-comments text-muted"></i> Commentaires & Signalements (<?= count($commentaires) ?>)</h6>
                </div>
                <div class="card-body">
                    <?php if ($canTrack): ?>
                    <form method="post" class="mb-4">
                        <input type="hidden" name="form_action" value="add_comment">
                        <textarea name="contenu" class="form-control mb-2" rows="3" placeholder="Renseigner une information de suivi ou un commentaire..." required></textarea>
                        <div class="text-end">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-paper-plane"></i> Envoyer</button>
                        </div>
                    </form>
                    <?php endif; ?>

                    <?php if (empty($commentaires)): ?>
                        <p class="text-muted small mb-0">Aucun commentaire ou signalement pour cette activité.</p>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($commentaires as $c): ?>
                                <div class="p-3 rounded border <?= $c['type'] === 'difficulte' ? 'border-danger bg-danger-subtle' : 'bg-light' ?>">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <div>
                                            <strong><?= htmlspecialchars($c['auteur_nom'] ?? 'Utilisateur') ?></strong>
                                            <small class="text-muted">(<?= htmlspecialchars(formatRoleLabel($c['auteur_role'] ?? '')) ?>)</small>
                                            <?php if ($c['type'] === 'difficulte'): ?>
                                                <span class="badge bg-danger ms-1"><i class="fas fa-exclamation-triangle"></i> Difficulté signalée</span>
                                            <?php endif; ?>
                                        </div>
                                        <small class="text-muted"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($c['created_at'] ?? 'now'))) ?></small>
                                    </div>
                                    <p class="mb-0"><?= nl2br(htmlspecialchars($c['contenu'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 mb-4 bg-light">
                <div class="card-body text-center">
                    <h6 class="text-muted mb-3">Avancement de l'activité</h6>
                    <h1 class="display-4 text-primary fw-bold mb-0"><?= $taux ?>%</h1>
                    <div class="progress mt-3" style="height: 8px;">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $taux ?>%;"></div>
                    </div>
                    <?php if ($canSeeBudget): ?>
                    <hr>
                    <h6 class="text-muted mb-1">Coût estimé des sous-activités</h6>
                    <h4 class="text-success fw-bold"><?= formatPrice($budgetPrevu) ?></h4>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($canTrack): ?>
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white border-0">
                    <h6 class="mb-0"><i class="fas fa-sync text-muted"></i> Mettre à jour le statut</h6>
                </div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="form_action" value="update_statut">
                        <select name="statut" class="form-select mb-2">
                            <option value="non_demarre" <?= $activite['statut'] === 'non_demarre' ? 'selected' : '' ?>>Non démarré</option>
                            <option value="en_cours" <?= $activite['statut'] === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                            <option value="termine" <?= $activite['statut'] === 'termine' ? 'selected' : '' ?>>Terminé</option>
                        </select>
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save"></i> Enregistrer</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($canReport): ?>
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0">
                    <h6 class="mb-0"><i class="fas fa-exclamation-triangle text-warning"></i> Signaler une difficulté</h6>
                </div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="form_action" value="report_difficulty">
                        <textarea name="difficulte" class="form-control mb-2" rows="2" placeholder="Décrivez la difficulté rencontrée..." required></textarea>
                        <button type="submit" class="btn btn-danger w-100"><i class="fas fa-flag"></i> Signaler au Coordonnateur</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow-sm border-0 mt-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-list-check text-primary me-2"></i> Suivi des sous-activités</h5>
            <?php if ($canTrack): ?>
            <a href="ajouter_sous_activite.php?activite_id=<?= $id ?>" class="btn btn-sm btn-success">
                <i class="fas fa-plus"></i> Ajouter une sous-activité
            </a>
            <?php endif; ?>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tâche / Sous-activité</th>
                            <th>Assigné à</th>
                            <th>Échéance</th>
                            <?php if ($canSeeBudget): ?><th>Coût estimé</th><?php endif; ?>
                            <th>Statut</th>
                            <?php if ($canTrack): ?><th class="text-end">Actions</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sousActivites)): ?>
                            <tr><td colspan="<?= ($canSeeBudget ? 1 : 0) + ($canTrack ? 5 : 4) ?>" class="text-center text-muted py-4">Aucune sous-activité enregistrée pour le moment.</td></tr>
                        <?php else: ?>
                            <?php foreach ($sousActivites as $sa): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($sa['titre']) ?></strong></td>
                                    <td><?= htmlspecialchars($sa['assigne_nom'] ?? 'Non assigné') ?></td>
                                    <td><?= formatDate($sa['date_echeance'] ?? null) ?></td>
                                    <?php if ($canSeeBudget): ?><td><?= formatPrice($sa['cout_estime']) ?></td><?php endif; ?>
                                    <td>
                                        <span class="badge bg-<?= getStatusBadge((string) $sa['statut']) ?><?= $sa['statut'] === 'en_cours' ? ' text-dark' : '' ?>">
                                            <?= htmlspecialchars(getStatusLabel((string) $sa['statut'])) ?>
                                        </span>
                                    </td>
                                    <?php if ($canTrack): ?>
                                    <td class="text-end">
                                        <a href="modifier_sous_activite.php?id=<?= (int) $sa['id'] ?>" class="btn btn-sm btn-outline-primary" title="Modifier"><i class="fas fa-pen"></i></a>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
