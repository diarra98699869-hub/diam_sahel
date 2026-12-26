<?php
require_once __DIR__ . '/../inc/check_auth.php';
requireRole(['administrateur', 'coordinateur_programme']);

$db = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim((string) ($_POST['nom'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $zone = trim((string) ($_POST['zone'] ?? ''));
    $budget = (float) ($_POST['budget'] ?? 0);
    $statut = trim((string) ($_POST['statut'] ?? 'en_cours'));
    $dateDebut = trim((string) ($_POST['date_debut'] ?? ''));
    $dateFin = trim((string) ($_POST['date_fin'] ?? ''));
    $bailleur = trim((string) ($_POST['bailleur'] ?? ''));

    if ($nom === '') {
        setFlash('error', 'Le nom du projet est obligatoire.');
    } else {
        $stmt = $db->prepare('INSERT INTO projet (nom, description, zone, budget, statut, date_debut, date_fin, bailleur) VALUES (:nom, :description, :zone, :budget, :statut, :date_debut, :date_fin, :bailleur)');
        $stmt->execute([
            ':nom' => $nom,
            ':description' => $description,
            ':zone' => $zone,
            ':budget' => $budget,
            ':statut' => $statut,
            ':date_debut' => $dateDebut ?: null,
            ':date_fin' => $dateFin ?: null,
            ':bailleur' => $bailleur,
        ]);

        logAction('Création de projet', 'projet', (int) $db->lastInsertId(), 'Projet : ' . $nom);

        setFlash('success', 'Le projet a bien été ajouté.');
        header('Location: liste.php');
        exit;
    }
}

require_once __DIR__ . '/../inc/header.php';
?>
<div class="module-page-header module-projects mb-4">
    <div class="module-title-block">
        <span class="module-eyebrow">Pilotage & suivi</span>
        <h2><span class="module-title-icon"><i class="fas fa-folder-plus"></i></span> Ajouter un projet</h2>
        <p>Renseignez les informations principales pour créer un nouveau projet.</p>
    </div>
    <a href="liste.php" class="btn btn-outline-primary"><i class="fas fa-arrow-left"></i> Retour aux projets</a>
</div>

<?php renderFlash(); ?>

<div class="card module-form-card">
    <div class="module-form-heading">
        <span class="module-form-heading-icon"><i class="fas fa-clipboard-list"></i></span>
        <div>
            <h3>Informations du projet</h3>
            <p>Les champs marqués d’un astérisque sont obligatoires.</p>
        </div>
    </div>
    <div class="card-body">
        <form method="post" class="module-form">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nom du projet <span class="text-danger">*</span></label>
                    <input type="text" name="nom" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Zone d'intervention</label>
                    <input type="text" name="zone" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Bailleur</label>
                    <input type="text" name="bailleur" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Budget</label>
                    <input type="number" step="0.01" min="0" name="budget" class="form-control" value="0">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Date de début</label>
                    <input type="date" name="date_debut" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Date de fin</label>
                    <input type="date" name="date_fin" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Statut</label>
                    <select name="statut" class="form-select">
                        <option value="en_attente">En attente</option>
                        <option value="en_cours">En cours</option>
                        <option value="termine">Terminé</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="4"></textarea>
                </div>
                <div class="col-12 module-form-actions">
                    <a href="liste.php" class="btn btn-light">Annuler</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>