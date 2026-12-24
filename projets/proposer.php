<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['chef_projet']);

$db = getDbConnection();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre       = trim((string) ($_POST['titre'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $zone        = trim((string) ($_POST['zone'] ?? (getUserZone() ?? '')));
    $budget      = isset($_POST['budget']) ? (float) $_POST['budget'] : 0;
    $proposePar  = getCurrentUserId();

    if ($proposePar <= 0) {
        $error = "Erreur : impossible d'identifier le chef de projet connecté.";
    } elseif ($titre === '' || $description === '' || $budget <= 0) {
        $error = "Veuillez remplir tous les champs et saisir un budget valide.";
    } else {
        try {
            $stmt = $db->prepare(
                "INSERT INTO proposition (titre, description, type, budget, zone, statut, propose_par, date_creation, created_at)
                 VALUES (?, ?, 'projet', ?, ?, 'en_attente', ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)"
            );
            $stmt->execute([$titre, $description, $budget, $zone ?: null, $proposePar]);

            logAction('Proposition de projet', 'proposition', (int) $db->lastInsertId(), 'Titre : ' . $titre);
            setFlash('success', "Votre proposition de projet a bien été envoyée au Coordonnateur des programmes.");
            header('Location: ' . appUrl('propositions/liste.php'));
            exit;
        } catch (Throwable $e) {
            error_log('Erreur proposition projet : ' . $e->getMessage());
            $error = "Erreur lors de l'enregistrement de la proposition.";
        }
    }
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Proposition</span>
        <h2><span class="module-title-icon"><i class="fas fa-lightbulb"></i></span> Proposer un projet</h2>
        <p>Soumettez une nouvelle idée de projet au Coordonnateur des programmes pour examen.</p>
    </div>
    <div class="module-header-actions">
        <a href="liste.php" class="btn btn-light"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card module-form-card">
            <div class="card-body">
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Titre du projet <span class="text-danger">*</span></label>
                        <input type="text" name="titre" class="form-control" required value="<?= htmlspecialchars($_POST['titre'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Zone d'intervention</label>
                        <input type="text" name="zone" class="form-control" value="<?= htmlspecialchars($_POST['zone'] ?? (getUserZone() ?? '')) ?>" placeholder="Ex : Mopti, Tombouctou, Sikasso">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description <span class="text-danger">*</span></label>
                        <textarea name="description" rows="4" class="form-control" required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Budget proposé (FCFA) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="budget" class="form-control" required value="<?= htmlspecialchars($_POST['budget'] ?? '') ?>" placeholder="Ex: 5000000">
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Envoyer la proposition</button>
                        <a href="liste.php" class="btn btn-secondary">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
