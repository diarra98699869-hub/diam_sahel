<?php
require_once __DIR__ . '/inc/check_auth.php';
if (empty($_SESSION['user'])) {
    header('Location: auth/login.php');
    exit;
}
requireRole(array_keys(getAvailableRoles()));

$db = getDbConnection();
$user = getCurrentUser();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword     = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        $errors[] = 'Tous les champs sont obligatoires.';
    } elseif ($newPassword !== $confirmPassword) {
        $errors[] = 'Les deux nouveaux mots de passe ne correspondent pas.';
    } elseif (strlen($newPassword) < 6) {
        $errors[] = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
    } else {
        $stmt = $db->prepare('SELECT password_hash FROM utilisateur WHERE id = :id');
        $stmt->execute([':id' => $user['id']]);
        $stored = $stmt->fetch();

        if (!$stored || !password_verify($currentPassword, $stored['password_hash'])) {
            $errors[] = 'Votre mot de passe actuel est incorrect.';
        } else {
            $update = $db->prepare('UPDATE utilisateur SET password_hash = :hash WHERE id = :id');
            $update->execute([
                ':hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                ':id'   => $user['id']
            ]);
            setFlash('success', 'Votre mot de passe a été modifié avec succès.');
            header('Location: profil.php');
            exit;
        }
    }
}

require_once __DIR__ . '/inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Mon compte</span>
        <h2><span class="module-title-icon"><i class="fas fa-user-shield"></i></span> Mon Profil</h2>
        <p>Gérez vos informations de connexion et votre mot de passe.</p>
    </div>
</div>

<?php renderFlash(); ?>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-md-5">
        <div class="card module-detail-card">
            <div class="card-body text-center">
                <div class="mb-3">
                    <span class="sidebar-avatar" style="width: 80px; height: 80px; font-size: 40px; margin: 0 auto; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-user"></i>
                    </span>
                </div>
                <h4><?= htmlspecialchars($user['nom']) ?></h4>
                <p class="text-muted mb-1"><?= htmlspecialchars($user['email']) ?></p>
                <span class="badge bg-primary"><?= htmlspecialchars(formatRoleLabel($user['role'])) ?></span>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div class="card module-form-card">
            <div class="card-body">
                <h5 class="mb-3"><i class="fas fa-lock"></i> Changer de mot de passe</h5>
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Mot de passe actuel *</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nouveau mot de passe *</label>
                        <input type="password" name="new_password" class="form-control" required placeholder="Au moins 6 caractères">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Confirmer le nouveau mot de passe *</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save"></i> Mettre à jour le mot de passe</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/inc/footer.php'; ?>