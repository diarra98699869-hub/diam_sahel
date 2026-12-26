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
    $nom = trim((string) ($_POST['nom'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $zone = trim((string) ($_POST['zone'] ?? ''));
    $budget = (float) ($_POST['budget'] ?? 0);
    $statut = trim((string) ($_POST['statut'] ?? 'en_cours'));
    $dateDebut = trim((string) ($_POST['date_debut'] ?? ''));
    $dateFin = trim((string) ($_POST['date_fin'] ?? ''));
    $bailleur = trim((string) ($_POST['bailleur'] ?? ''));
    $document = $project['document'];

    if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileName = time() . '_' . basename($_FILES['document']['name']);
        $uploadFile = $uploadDir . $fileName;
        
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
        
        if (in_array($extension, $allowed)) {
            if (move_uploaded_file($_FILES['document']['tmp_name'], $uploadFile)) {
                if (!empty($document) && file_exists($uploadDir . $document)) {
                    unlink($uploadDir . $document);
                }
                $document = $fileName;
            }
        } else {
            setFlash('error', 'Format de fichier non autorisé (PDF, JPG, PNG, DOC).');
        }
    }

    if ($nom === '') {
        setFlash('error', 'Le nom du projet est obligatoire.');
    } else {
        $update = $db->prepare('UPDATE projet SET nom = :nom, description = :description, zone = :zone, budget = :budget, statut = :statut, date_debut = :date_debut, date_fin = :date_fin, bailleur = :bailleur, document = :document WHERE id = :id');
        $update->execute([
            ':nom' => $nom,
            ':description' => $description,
            ':zone' => $zone,
            ':budget' => $budget,
            ':statut' => $statut,
            ':date_debut' => $dateDebut ?: null,
            ':date_fin' => $dateFin ?: null,
            ':bailleur' => $bailleur,
            ':document' => $document,
            ':id' => $id,
        ]);

        logAction('Modification de projet', 'projet', $id, 'Projet : ' . $nom);

        setFlash('success', 'Le projet a bien été modifié.');
        header('Location: ' . appUrl('projets/detail.php?id=' . $id));
        exit;
    }
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-projects mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Pilotage & suivi</span>
        <h2><span class="module-title-icon"><i class="fas fa-pen-to-square"></i></span> Modifier le projet</h2>
        <p>Mettez à jour les informations de <?= htmlspecialchars((string) $project['nom']) ?>.</p>
    </div>
    <a href="<?= appUrl('projets/detail.php?id=' . (int) $project['id']) ?>" class="btn btn-outline-primary"><i class="fas fa-arrow-left"></i> Retour au projet</a>
</div>

<?php renderFlash(); ?>

<div class="card module-form-card">
    <div class="module-form-heading">
        <span class="module-form-heading-icon"><i class="fas fa-clipboard-list"></i></span>
        <div>
            <h3>Informations du projet</h3>
            <p>Modifiez les champs souhaités puis enregistrez les changements.</p>
        </div>
    </div>
    <div class="card-body">
        <form method="post" enctype="multipart/form-data" class="module-form">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nom du projet</label>
                    <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars((string) $project['nom']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Zone d'intervention</label>
                    <input type="text" name="zone" class="form-control" value="<?= htmlspecialchars((string) ($project['zone'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Bailleur</label>
                    <input type="text" name="bailleur" class="form-control" value="<?= htmlspecialchars((string) ($project['bailleur'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Budget</label>
                    <input type="number" step="0.01" min="0" name="budget" class="form-control" value="<?= htmlspecialchars((string) ($project['budget'] ?? 0)) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Date de début</label>
                    <input type="date" name="date_debut" class="form-control" value="<?= htmlspecialchars((string) ($project['date_debut'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Date de fin</label>
                    <input type="date" name="date_fin" class="form-control" value="<?= htmlspecialchars((string) ($project['date_fin'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Statut</label>
                    <select name="statut" class="form-select">
                        <option value="en_cours" <?= (($project['statut'] ?? '') === 'en_cours') ? 'selected' : '' ?>>En cours</option>
                        <option value="en_attente" <?= (($project['statut'] ?? '') === 'en_attente') ? 'selected' : '' ?>>En attente</option>
                        <option value="suspendu" <?= (($project['statut'] ?? '') === 'suspendu') ? 'selected' : '' ?>>Suspendu</option>
                        <option value="termine" <?= (($project['statut'] ?? '') === 'termine') ? 'selected' : '' ?>>Terminé</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Document joint (PDF, Image)</label>
                    <input type="file" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                    <?php if (!empty($project['document'])): ?>
                        <small class="text-success d-block mt-1"><i class="fas fa-paperclip"></i> Fichier actuel : <?= htmlspecialchars($project['document']) ?></small>
                    <?php endif; ?>
                </div>
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars((string) ($project['description'] ?? '')) ?></textarea>
                </div>
                <div class="col-12 module-form-actions">
                    <a href="<?= appUrl('projets/detail.php?id=' . (int) $project['id']) ?>" class="btn btn-light">Annuler</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>