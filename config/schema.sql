-- Schéma SQLite officiel de l'application DIAM-SAHEL
-- Initialisé automatiquement au premier lancement par config/database.php

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS utilisateur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    username TEXT NULL,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'agent',
    zone TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS utilisateur_role (
    user_id INTEGER NOT NULL,
    role TEXT NOT NULL,
    PRIMARY KEY (user_id, role),
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS projet (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    description TEXT NULL,
    zone TEXT NULL,
    budget REAL DEFAULT 0,
    statut TEXT NOT NULL DEFAULT 'en_cours',
    date_debut DATE NULL,
    date_fin DATE NULL,
    bailleur TEXT NULL,
    document TEXT NULL,
    chef_projet_id INTEGER NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (chef_projet_id) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS activite (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    titre TEXT NOT NULL,
    description TEXT NULL,
    projet_id INTEGER NULL,
    assigne_a INTEGER NULL,
    date_echeance DATE NULL,
    statut TEXT NOT NULL DEFAULT 'non_demarre',
    priorite TEXT DEFAULT 'moyenne',
    avancement INTEGER DEFAULT 0,
    budget REAL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projet_id) REFERENCES projet(id) ON DELETE SET NULL,
    FOREIGN KEY (assigne_a) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS sous_activite (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    activite_id INTEGER NOT NULL,
    titre TEXT NOT NULL,
    assigne_a INTEGER NULL,
    date_echeance DATE NULL,
    cout_estime REAL DEFAULT 0,
    statut TEXT NOT NULL DEFAULT 'non_demarre',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (activite_id) REFERENCES activite(id) ON DELETE CASCADE,
    FOREIGN KEY (assigne_a) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS activite_commentaire (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    activite_id INTEGER NOT NULL,
    user_id INTEGER NULL,
    type TEXT NOT NULL DEFAULT 'commentaire',
    contenu TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (activite_id) REFERENCES activite(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS membre_projet (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    projet_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    role_projet TEXT NOT NULL DEFAULT 'agent',
    date_affectation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projet_id) REFERENCES projet(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
    UNIQUE (projet_id, user_id)
);

CREATE TABLE IF NOT EXISTS proposition (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    titre TEXT NOT NULL,
    description TEXT NOT NULL,
    type TEXT NOT NULL DEFAULT 'projet',
    budget REAL DEFAULT 0,
    bailleur TEXT NULL,
    zone TEXT NULL,
    statut TEXT NOT NULL DEFAULT 'en_attente',
    propose_par INTEGER NOT NULL,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (propose_par) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS depense (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    projet_id INTEGER NULL,
    libelle TEXT NOT NULL,
    montant REAL NOT NULL DEFAULT 0,
    date_depense DATE DEFAULT CURRENT_DATE,
    categorie TEXT NOT NULL DEFAULT 'autre',
    justificatif TEXT NULL,
    saisi_par INTEGER NULL,
    statut TEXT NOT NULL DEFAULT 'en_attente',
    valide_par INTEGER NULL,
    date_validation DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projet_id) REFERENCES projet(id) ON DELETE SET NULL,
    FOREIGN KEY (saisi_par) REFERENCES utilisateur(id) ON DELETE SET NULL,
    FOREIGN KEY (valide_par) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS budget (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    projet_id INTEGER NOT NULL UNIQUE,
    previsionnel REAL NOT NULL DEFAULT 0,
    engage REAL NOT NULL DEFAULT 0,
    liquide REAL NOT NULL DEFAULT 0,
    devise TEXT DEFAULT 'FCFA',
    annee INTEGER NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projet_id) REFERENCES projet(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS logistique_besoin (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    projet_id INTEGER NULL,
    titre TEXT NOT NULL,
    description TEXT NULL,
    quantite INTEGER NOT NULL DEFAULT 1,
    statut TEXT NOT NULL DEFAULT 'exprime',
    transmis_finance INTEGER NOT NULL DEFAULT 0,
    demande_par INTEGER NULL,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projet_id) REFERENCES projet(id) ON DELETE SET NULL,
    FOREIGN KEY (demande_par) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS incident (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    zone TEXT NOT NULL,
    description TEXT NOT NULL,
    criticite TEXT NOT NULL DEFAULT 'moyenne',
    decision TEXT NULL,
    signale_par INTEGER NULL,
    date_heure DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (signale_par) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS notification (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    titre TEXT NOT NULL,
    message TEXT NOT NULL,
    type TEXT NOT NULL DEFAULT 'info',
    lien TEXT NULL,
    lu INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS journal_activites (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NULL,
    action TEXT NOT NULL,
    table_concernee TEXT NULL,
    enregistrement_id INTEGER NULL,
    details TEXT NULL,
    adresse_ip TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE SET NULL
);
