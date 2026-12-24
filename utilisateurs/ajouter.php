<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme']);

$db = getDbConnection();
$allRoles = getAvailableRoles();

$errors = [];
$old = [
    'nom' => '',
    'email' => '',
    'username' => '',
    'zone' => '',
    'role' => 'agent',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nom']      = trim((string) ($_POST['nom'] ?? ''));
    $old['email']    = trim((string) ($_POST['email'] ?? ''));
    $old['username'] = trim((string) ($_POST['username'] ?? ''));
    $old['zone']     = trim((string) ($_POST['zone'] ?? ''));
    $old['role']     = normalizeRole((string) ($_POST['role'] ?? 'agent'));
    $password        = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if ($old['nom'] === '') {
        $errors[] = 'Le nom est obligatoire.';
    }
    if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'L\'adresse email est invalide.';
    }
    if ($password === '') {
        $errors[] = 'Le mot de passe est obligatoire.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Les deux mots de passe ne correspondent pas.';
    }
    if (!array_key_exists($old['role'], $allRoles)) {
        $errors[] = 'Le rôle sélectionné est invalide.';
    }

    if (!$errors) {
        $check = $db->prepare('SELECT id FROM utilisateur WHERE email = :email');
        $check->execute([':email' => $old['email']]);
        if ($check->fetch()) {
            $errors[] = 'Cet email est déjà utilisé par un autre compte.';
        }
    }

    if (!$errors) {
        $insert = $db->prepare(
            'INSERT INTO utilisateur (nom, email, username, password_hash, role, zone)
             VALUES (:nom, :email, :username, :password_hash, :role, :zone)'
        );
        $insert->execute([
            ':nom'           => $old['nom'],
            ':email'         => $old['email'],
            ':username'      => $old['username'] ?: null,
            ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ':role'          => $old['role'],
            ':zone'          => $old['zone'] ?: null,
        ]);

        $newId = (int) $db->lastInsertId();
        $roleInsert = $db->prepare('INSERT INTO utilisateur_role (user_id, role) VALUES (:user_id, :role)');
        $roleInsert->execute([':user_id' => $newId, ':role' => $old['role']]);

        logAction('Création d\'utilisateur', 'utilisateur', $newId, 'Nom : ' . $old['nom']);

        setFlash('success', 'L\'utilisateur a été créé avec succès.');
        header('Location: liste.php');
        exit;
    }
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-users mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Administration</span>
        <h2><span class="module-title-icon"><i class="fas fa-user-plus"></i></span> Nouvel utilisateur</h2>
        <p>Créez un compte et attribuez un rôle.</p>
    </div>
    <a href="liste.php" class="btn btn-outline-primary">
        <i class="fas fa-arrow-left"></i> Retour à la liste
    </a>
</div>

<?php renderFlash(); ?>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card module-form-card">
    <div class="module-form-heading">
        <span class="module-form-heading-icon"><i class="fas fa-user-circle"></i></span>
        <div>
            <h3>Informations du compte</h3>
            <p>Les champs marqués d'un astérisque sont obligatoires.</p>
        </div>
    </div>
    <div class="card-body">
        <form method="post" class="module-form">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nom complet *</label>
                    <input type="text" name="nom" class="form-control" required
                           value="<?= htmlspecialchars($old['nom']) ?>"
                           placeholder="Ex : Mariam Touré">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" required
                           value="<?= htmlspecialchars($old['email']) ?>"
                           placeholder="exemple@diam-sahel.org">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Identifiant de connexion</label>
                    <input type="text" name="username" class="form-control"
                           value="<?= htmlspecialchars($old['username']) ?>"
                           placeholder="Ex : mariam">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Zone d'intervention</label>
                    <input type="text" name="zone" class="form-control"
                           value="<?= htmlspecialchars($old['zone']) ?>"
                           placeholder="Ex : Mopti, Tombouctou, Sikasso">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Rôle *</label>
                    <select name="role" class="form-select" required>
                        <?php foreach ($allRoles as $key => $label): ?>
                            <option value="<?= htmlspecialchars($key) ?>" <?= $old['role'] === $key ? 'selected' : '' ?>>
                                <?= htmlspecialchars($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Mot de passe *</label>
                    <input type="password" name="password" class="form-control" required
                           placeholder="Mot de passe">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Confirmer le mot de passe *</label>
                    <input type="password" name="password_confirm" class="form-control" required
                           placeholder="Confirmer le mot de passe">
                </div>
                <div class="col-12 module-form-actions">
                    <a href="liste.php" class="btn btn-light">Annuler</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>