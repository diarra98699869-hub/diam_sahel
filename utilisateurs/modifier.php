<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme']);

$db = getDbConnection();
$allRoles = getAvailableRoles();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    setFlash('error', 'Utilisateur invalide.');
    header('Location: ' . appUrl('utilisateurs/liste.php'));
    exit;
}

$stmt = $db->prepare('SELECT * FROM utilisateur WHERE id = :id');
$stmt->execute([':id' => $id]);
$utilisateur = $stmt->fetch();

if (!$utilisateur) {
    setFlash('error', 'Utilisateur introuvable.');
    header('Location: ' . appUrl('utilisateurs/liste.php'));
    exit;
}

$userRole = $utilisateur['role'] ?? 'agent';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom      = trim((string) ($_POST['nom'] ?? ''));
    $email    = trim((string) ($_POST['email'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $zone     = trim((string) ($_POST['zone'] ?? ''));
    $role     = normalizeRole((string) ($_POST['role'] ?? 'agent'));
    $password        = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if ($nom === '') $errors[] = 'Le nom est obligatoire.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'L\'adresse email est invalide.';
    if (!array_key_exists($role, $allRoles)) $errors[] = 'Le rôle sélectionné est invalide.';

    if (!$errors) {
        $check = $db->prepare('SELECT id FROM utilisateur WHERE email = :email AND id != :id');
        $check->execute([':email' => $email, ':id' => $id]);
        if ($check->fetch()) $errors[] = 'Cet email est déjà utilisé.';
    }

    if ($password !== '' && $password !== $passwordConfirm) $errors[] = 'Les deux mots de passe ne correspondent pas.';

    if (!$errors) {
        $sql = 'UPDATE utilisateur SET nom = :nom, email = :email, username = :username, zone = :zone, role = :role';
        $params = [
            ':nom'      => $nom,
            ':email'    => $email,
            ':username' => $username ?: null,
            ':zone'     => $zone ?: null,
            ':role'     => $role,
            ':id'       => $id,
        ];

        if ($password !== '') {
            $sql .= ', password_hash = :password_hash';
            $params[':password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $sql .= ' WHERE id = :id';
        $update = $db->prepare($sql);
        $update->execute($params);

        $db->prepare('DELETE FROM utilisateur_role WHERE user_id = :id')->execute([':id' => $id]);
        $db->prepare('INSERT INTO utilisateur_role (user_id, role) VALUES (:user_id, :role)')->execute([':user_id' => $id, ':role' => $role]);

        logAction('Modification d\'utilisateur', 'utilisateur', $id, 'Utilisateur : ' . $nom);

        setFlash('success', 'L\'utilisateur a été modifié avec succès.');
        header('Location: ' . appUrl('utilisateurs/liste.php'));
        exit;
    }

    $utilisateur['nom']      = $nom;
    $utilisateur['email']    = $email;
    $utilisateur['username'] = $username;
    $userRole         = $role;
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Administration</span>
        <h2><span class="module-title-icon"><i class="fas fa-user-pen"></i></span> Modifier un utilisateur</h2>
        <p>Mettez à jour les informations de <?= htmlspecialchars($utilisateur['nom']) ?>.</p>
    </div>
    <a href="<?= appUrl('utilisateurs/liste.php') ?>" class="btn btn-outline-primary"><i class="fas fa-arrow-left"></i> Retour à la liste</a>
</div>

<?php renderFlash(); ?>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card module-form-card">
    <div class="module-form-heading">
        <span class="module-form-heading-icon"><i class="fas fa-user-circle"></i></span>
        <div>
            <h3>Informations du compte</h3>
            <p>Laissez le mot de passe vide pour le conserver.</p>
        </div>
    </div>
    <div class="card-body">
        <form method="post" class="module-form">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nom complet *</label>
                    <input type="text" name="nom" class="form-control" required value="<?= htmlspecialchars($utilisateur['nom']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($utilisateur['email']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Identifiant de connexion</label>
                    <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($utilisateur['username'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Zone d'intervention</label>
                    <input type="text" name="zone" class="form-control" value="<?= htmlspecialchars($utilisateur['zone'] ?? '') ?>" placeholder="Ex : Mopti, Tombouctou, Sikasso">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Rôle *</label>
                    <select name="role" class="form-select" required>
                        <?php foreach ($allRoles as $key => $label): ?>
                            <option value="<?= htmlspecialchars($key) ?>" <?= $userRole === $key ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <hr class="my-3">
                    <p class="text-muted small mb-2"><i class="fas fa-info-circle"></i> Laissez les champs ci-dessous vides pour ne pas changer le mot de passe.</p>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Nouveau mot de passe</label>
                    <input type="password" name="password" class="form-control" placeholder="Laisser vide pour ne pas changer">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Confirmer le mot de passe</label>
                    <input type="password" name="password_confirm" class="form-control" placeholder="Confirmer">
                </div>
                <div class="col-12 module-form-actions">
                    <a href="<?= appUrl('utilisateurs/liste.php') ?>" class="btn btn-light">Annuler</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>