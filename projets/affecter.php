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

$users = $db->query('SELECT id, nom, email, role FROM utilisateur ORDER BY nom ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
    $allowedProjectRoles = ['chef_projet', 'coordinateur_programme', 'assistant_projet', 'agent', 'responsable_financier'];
    $role = normalizeRole(trim((string) ($_POST['role'] ?? 'agent')));

    if ($userId > 0 && in_array($role, $allowedProjectRoles, true)) {
        $check = $db->prepare('SELECT id FROM membre_projet WHERE projet_id = :projet_id AND user_id = :user_id');
        $check->execute([':projet_id' => $id, ':user_id' => $userId]);
        if ($check->fetch()) {
            $update = $db->prepare('UPDATE membre_projet SET role_projet = :role_projet WHERE projet_id = :projet_id AND user_id = :user_id');
            $update->execute([':role_projet' => $role, ':projet_id' => $id, ':user_id' => $userId]);
        } else {
            $insert = $db->prepare('INSERT INTO membre_projet (projet_id, user_id, role_projet) VALUES (:projet_id, :user_id, :role_projet)');
            $insert->execute([
                ':projet_id'   => $id,
                ':user_id'     => $userId,
                ':role_projet' => $role,
            ]);
            logAction('Affectation membre au projet', 'membre_projet', (int) $db->lastInsertId(), 'Projet : ' . $project['nom']);
        }

        if ($role === 'chef_projet') {
            $db->prepare('UPDATE projet SET chef_projet_id = :uid WHERE id = :pid')->execute([':uid' => $userId, ':pid' => $id]);
        }

        setFlash('success', 'Le membre a bien été affecté au projet.');
        header('Location: ' . appUrl('projets/detail.php?id=' . $id));
        exit;
    }

    setFlash('error', 'Veuillez sélectionner un utilisateur et un rôle de projet valide.');
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-projects mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Équipe projet</span>
        <h2><span class="module-title-icon"><i class="fas fa-user-plus"></i></span> Affecter un membre</h2>
        <p>Ajoutez un collaborateur à <?= htmlspecialchars($project['nom']) ?>.</p>
    </div>
    <a href="<?= appUrl('projets/detail.php?id=' . (int) $project['id']) ?>" class="btn btn-outline-primary"><i class="fas fa-arrow-left"></i> Retour au projet</a>
</div>

<?php renderFlash(); ?>

<div class="card module-form-card">
    <div class="module-form-heading">
        <span class="module-form-heading-icon"><i class="fas fa-users"></i></span>
        <div>
            <h3>Nouveau membre</h3>
            <p>Choisissez un utilisateur et précisez sa fonction dans le projet.</p>
        </div>
    </div>
    <div class="card-body">
        <form method="post" class="module-form">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Utilisateur</label>
                    <select name="user_id" class="form-select" required>
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?= (int) $user['id'] ?>">
                                <?= htmlspecialchars($user['nom']) ?> — <?= htmlspecialchars(formatRoleLabel($user['role'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Rôle sur le projet</label>
                    <select name="role" class="form-select" required>
                        <option value="chef_projet">Chef de projet</option>
                        <option value="assistant_projet">Mobilisateur communautaire</option>
                        <option value="agent">Agent de terrain</option>
                        <option value="coordinateur_programme">Coordonnateur des programmes</option>
                        <option value="responsable_financier">Responsable financier (RAF)</option>
                    </select>
                </div>
                <div class="col-12 module-form-actions">
                    <a href="<?= appUrl('projets/detail.php?id=' . (int) $project['id']) ?>" class="btn btn-light">Annuler</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-user-plus"></i> Affecter</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
