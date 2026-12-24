<?php
/**
 * Configuration de la base de données - DIAM-SAHEL
 * Supporte automatiquement MySQL (o2switch via config/config.local.php ou variables d'environnement)
 * et SQLite en fallback local.
 */

$appDebug = getenv('APP_DEBUG') === '1';
error_reporting(E_ALL);
ini_set('display_errors', $appDebug ? '1' : '0');
ini_set('log_errors', '1');

define('DB_DIR', dirname(__DIR__) . '/database');
define('DB_PATH', getenv('DB_PATH') ?: (DB_DIR . '/diam_sahel.sqlite'));

function getDbConfig(): array
{
    $localConfigFile = __DIR__ . '/config.local.php';
    if (is_file($localConfigFile)) {
        $cfg = require $localConfigFile;
        if (is_array($cfg)) {
            return $cfg;
        }
    }

    if (getenv('DB_NAME')) {
        return [
            'driver' => getenv('DB_DRIVER') ?: 'mysql',
            'host'   => getenv('DB_HOST') ?: 'localhost',
            'dbname' => getenv('DB_NAME'),
            'user'   => getenv('DB_USER') ?: 'root',
            'pass'   => getenv('DB_PASS') ?: '',
        ];
    }

    return ['driver' => 'sqlite'];
}

function getDbConnection(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $cfg = getDbConfig();
    $driver = strtolower((string) ($cfg['driver'] ?? 'sqlite'));

    try {
        if ($driver === 'mysql') {
            $host   = $cfg['host'] ?? 'localhost';
            $dbname = $cfg['dbname'] ?? '';
            $user   = $cfg['user'] ?? '';
            $pass   = $cfg['pass'] ?? '';

            $pdo = new PDO(
                "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
            $schemaFlag = DB_DIR . '/.schema_ready_mysql';
            if (!is_file($schemaFlag)) {
                initializeMysqlSchema($pdo);
                seedInitialDataIfEmpty($pdo);
                if (!is_dir(DB_DIR)) {
                    @mkdir(DB_DIR, 0755, true);
                }
                @file_put_contents($schemaFlag, date('c'));
            }
        } else {
            if (!is_dir(DB_DIR)) {
                mkdir(DB_DIR, 0755, true);
            }
            $pdo = new PDO(
                'sqlite:' . DB_PATH,
                null,
                null,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
            $pdo->exec('PRAGMA foreign_keys = ON;');
            $pdo->exec('PRAGMA journal_mode = WAL;');
            $pdo->exec('PRAGMA busy_timeout = 5000;');
            $schemaFlag = DB_DIR . '/.schema_ready_sqlite';
            if (!is_file($schemaFlag)) {
                initializeSqliteSchema($pdo);
                seedInitialDataIfEmpty($pdo);
                @file_put_contents($schemaFlag, date('c'));
            }
        }
    } catch (PDOException $e) {
        error_log('Erreur DB DIAM-SAHEL (' . $driver . ') : ' . $e->getMessage());
        http_response_code(500);
        die('Erreur de connexion à la base de données. Veuillez contacter l\'administratrice.');
    }

    return $pdo;
}

function initializeMysqlSchema(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) {
        return;
    }
    $initialized = true;

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS utilisateur (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(120) NOT NULL,
            email VARCHAR(150) NOT NULL UNIQUE,
            username VARCHAR(100) NULL,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(50) NOT NULL DEFAULT 'agent',
            zone VARCHAR(100) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS utilisateur_role (
            user_id INT NOT NULL,
            role VARCHAR(50) NOT NULL,
            PRIMARY KEY (user_id, role),
            CONSTRAINT fk_utilisateur_role_user FOREIGN KEY (user_id)
                REFERENCES utilisateur(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS projet (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(160) NOT NULL,
            description TEXT NULL,
            zone VARCHAR(100) NULL,
            budget DECIMAL(14,2) DEFAULT 0,
            statut VARCHAR(30) NOT NULL DEFAULT 'en_cours',
            date_debut DATE NULL,
            date_fin DATE NULL,
            bailleur VARCHAR(150) NULL,
            document VARCHAR(255) NULL,
            chef_projet_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_projet_chef FOREIGN KEY (chef_projet_id)
                REFERENCES utilisateur(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS activite (
            id INT AUTO_INCREMENT PRIMARY KEY,
            titre VARCHAR(180) NOT NULL,
            description TEXT NULL,
            projet_id INT NULL,
            assigne_a INT NULL,
            date_echeance DATE NULL,
            statut VARCHAR(30) NOT NULL DEFAULT 'non_demarre',
            priorite VARCHAR(30) DEFAULT 'moyenne',
            avancement INT DEFAULT 0,
            budget DECIMAL(14,2) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_activite_projet FOREIGN KEY (projet_id)
                REFERENCES projet(id) ON DELETE SET NULL,
            CONSTRAINT fk_activite_user FOREIGN KEY (assigne_a)
                REFERENCES utilisateur(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS sous_activite (
            id INT AUTO_INCREMENT PRIMARY KEY,
            activite_id INT NOT NULL,
            titre VARCHAR(180) NOT NULL,
            assigne_a INT NULL,
            date_echeance DATE NULL,
            cout_estime DECIMAL(14,2) DEFAULT 0,
            statut VARCHAR(30) NOT NULL DEFAULT 'non_demarre',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_sous_activite_parent FOREIGN KEY (activite_id)
                REFERENCES activite(id) ON DELETE CASCADE,
            CONSTRAINT fk_sous_activite_user FOREIGN KEY (assigne_a)
                REFERENCES utilisateur(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS activite_commentaire (
            id INT AUTO_INCREMENT PRIMARY KEY,
            activite_id INT NOT NULL,
            user_id INT NULL,
            type VARCHAR(30) NOT NULL DEFAULT 'commentaire',
            contenu TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_comment_activite FOREIGN KEY (activite_id)
                REFERENCES activite(id) ON DELETE CASCADE,
            CONSTRAINT fk_comment_user FOREIGN KEY (user_id)
                REFERENCES utilisateur(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS membre_projet (
            id INT AUTO_INCREMENT PRIMARY KEY,
            projet_id INT NOT NULL,
            user_id INT NOT NULL,
            role_projet VARCHAR(50) NOT NULL DEFAULT 'agent',
            date_affectation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_membre_projet FOREIGN KEY (projet_id)
                REFERENCES projet(id) ON DELETE CASCADE,
            CONSTRAINT fk_membre_user FOREIGN KEY (user_id)
                REFERENCES utilisateur(id) ON DELETE CASCADE,
            UNIQUE KEY unique_membre (projet_id, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS proposition (
            id INT AUTO_INCREMENT PRIMARY KEY,
            titre VARCHAR(180) NOT NULL,
            description TEXT NOT NULL,
            type VARCHAR(30) NOT NULL DEFAULT 'projet',
            budget DECIMAL(14,2) DEFAULT 0,
            bailleur VARCHAR(150) NULL,
            zone VARCHAR(100) NULL,
            statut VARCHAR(30) NOT NULL DEFAULT 'en_attente',
            propose_par INT NOT NULL,
            date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_proposition_user FOREIGN KEY (propose_par)
                REFERENCES utilisateur(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS depense (
            id INT AUTO_INCREMENT PRIMARY KEY,
            projet_id INT NULL,
            libelle VARCHAR(200) NOT NULL,
            montant DECIMAL(14,2) NOT NULL DEFAULT 0,
            date_depense DATE NULL,
            categorie VARCHAR(50) NOT NULL DEFAULT 'autre',
            justificatif VARCHAR(255) NULL,
            saisi_par INT NULL,
            statut VARCHAR(30) NOT NULL DEFAULT 'en_attente',
            valide_par INT NULL,
            date_validation DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_depense_projet FOREIGN KEY (projet_id)
                REFERENCES projet(id) ON DELETE SET NULL,
            CONSTRAINT fk_depense_user FOREIGN KEY (saisi_par)
                REFERENCES utilisateur(id) ON DELETE SET NULL,
            CONSTRAINT fk_depense_validateur FOREIGN KEY (valide_par)
                REFERENCES utilisateur(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS budget (
            id INT AUTO_INCREMENT PRIMARY KEY,
            projet_id INT NOT NULL UNIQUE,
            previsionnel DECIMAL(14,2) NOT NULL DEFAULT 0,
            engage DECIMAL(14,2) NOT NULL DEFAULT 0,
            liquide DECIMAL(14,2) NOT NULL DEFAULT 0,
            devise VARCHAR(10) DEFAULT 'FCFA',
            annee INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_budget_projet FOREIGN KEY (projet_id)
                REFERENCES projet(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS logistique_besoin (
            id INT AUTO_INCREMENT PRIMARY KEY,
            projet_id INT NULL,
            titre VARCHAR(180) NOT NULL,
            description TEXT NULL,
            quantite INT NOT NULL DEFAULT 1,
            statut VARCHAR(30) NOT NULL DEFAULT 'exprime',
            transmis_finance TINYINT(1) NOT NULL DEFAULT 0,
            demande_par INT NULL,
            date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_logistique_projet FOREIGN KEY (projet_id)
                REFERENCES projet(id) ON DELETE SET NULL,
            CONSTRAINT fk_logistique_user FOREIGN KEY (demande_par)
                REFERENCES utilisateur(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS incident (
            id INT AUTO_INCREMENT PRIMARY KEY,
            zone VARCHAR(120) NOT NULL,
            description TEXT NOT NULL,
            criticite VARCHAR(30) NOT NULL DEFAULT 'moyenne',
            decision TEXT NULL,
            signale_par INT NULL,
            date_heure TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_incident_user FOREIGN KEY (signale_par)
                REFERENCES utilisateur(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notification (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            titre VARCHAR(150) NOT NULL,
            message TEXT NOT NULL,
            type VARCHAR(30) NOT NULL DEFAULT 'info',
            lien VARCHAR(255) NULL,
            lu TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_notification_user FOREIGN KEY (user_id)
                REFERENCES utilisateur(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS journal_activites (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            action VARCHAR(255) NOT NULL,
            table_concernee VARCHAR(100) NULL,
            enregistrement_id INT NULL,
            details TEXT NULL,
            adresse_ip VARCHAR(45) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_journal_user FOREIGN KEY (user_id)
                REFERENCES utilisateur(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
}

function initializeSqliteSchema(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) {
        return;
    }
    $initialized = true;

    $pdo->exec("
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
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS utilisateur_role (
            user_id INTEGER NOT NULL,
            role TEXT NOT NULL,
            PRIMARY KEY (user_id, role),
            FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE
        );
    ");

    $pdo->exec("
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
    ");

    $pdo->exec("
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
    ");

    $pdo->exec("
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
    ");

    $pdo->exec("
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
    ");

    $pdo->exec("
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
    ");

    $pdo->exec("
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
    ");

    $pdo->exec("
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
    ");

    $pdo->exec("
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
    ");

    $pdo->exec("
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
    ");

    $pdo->exec("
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
    ");

    $pdo->exec("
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
    ");

    $pdo->exec("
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
    ");
}

function seedInitialDataIfEmpty(PDO $pdo): void
{
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM utilisateur')->fetchColumn();
    if ($userCount > 0) {
        return;
    }

    $pdo->beginTransaction();
    try {
        // 15 comptes utilisateurs officiels de DIAM-SAHEL
        $users = [
            ['Fanta Dicko', 'cisseadja158@gmail.com', 'fanta.dicko', 'Maman123', 'administrateur', null],
            ['Yaya Bamadio', 'yaya.bamadio@diam-sahel.org', 'yaya.bamadio', 'yaya78', 'pca', null],
            ['Marc-JP Tessougué', 'marc-jp.tessougue@diamsahel.org', 'marc.tessougue', 'coordi-chef 1', 'coordinateur_programme', null],
            ['Adiaratou Diarra', 'adjadiarra2020@gmail.com', 'adiaratou.diarra', 'Diarra14', 'responsable_financier', null],
            ['Modibo Kouyaté', 'kouyatemodibo234@gmail.com', 'modibo.kouyate', 'Diam finance', 'assistant_financier', null],
            ['Mariam Touré', 'mariatour311@gmail.com', 'mariam.toure', 'Mira311', 'chef_projet', 'Sikasso'],
            ['Ayouba Ongoiba', 'ong_ay@yahoo.fr', 'ayouba.ongoiba', 'youbamopti', 'chef_projet', 'Mopti'],
            ['Abdoulaye Barakou', 'badiale2011@gmail.com', 'abdoulaye.barakou', 'GoundamDiré', 'chef_projet', 'Tombouctou'],
            ['Alhassane Dicko', 'abrassanedicko@gmail.com', 'alhassane.dicko', 'DICKO25', 'logistique', null],
            ['Issa Kassogué', 'issakassogue5@gmail.com', 'issa.kassogue', 'KASS99', 'securite', null],
            ['Nouhoum Touré', 'tourenouhoum35@gmail.com', 'nouhoum.toure', '7915', 'assistant_projet', 'Mopti'],
            ['Adama Naparé', 'adamanapare86@gmail.com', 'adama.napare', 'mpti', 'assistant_projet', 'Mopti'],
            ['Moulaye Oumar Haïdara', 'moulaiyeoumarhaidara88@gmail.com', 'moulaye.haidara', 'MOBI123', 'assistant_projet', 'Tombouctou'],
            ['Souleymane Diarra', 'id771199@gmail.com', 'souleymane.diarra', '18SOUL', 'assistant_projet', 'Sikasso'],
            ['Agent Terrain DIAM-SAHEL', 'agentdiam-sahel@gmail.com', 'agent.terrain', 'BMST', 'agent', 'Mopti'],
        ];

        $insertUser = $pdo->prepare(
            'INSERT INTO utilisateur (nom, email, username, password_hash, role, zone)
             VALUES (:nom, :email, :username, :password_hash, :role, :zone)'
        );
        $insertRole = $pdo->prepare(
            'INSERT INTO utilisateur_role (user_id, role) VALUES (:user_id, :role)'
        );

        $userIds = [];
        foreach ($users as [$nom, $email, $username, $password, $role, $zone]) {
            $insertUser->execute([
                ':nom' => $nom,
                ':email' => $email,
                ':username' => $username,
                ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ':role' => $role,
                ':zone' => $zone,
            ]);
            $uid = (int) $pdo->lastInsertId();
            $insertRole->execute([':user_id' => $uid, ':role' => $role]);
            $userIds[$email] = $uid;
        }

        $projects = [
            [
                'Résilience Alimentaire et Sécurité Nutritionnelle',
                'Appui aux ménages vulnérables de la région de Mopti à travers le maraîchage et la sensibilisation nutritionnelle.',
                'Mopti',
                45000000,
                'en_cours',
                '2026-01-15',
                '2026-12-31',
                'UNICEF / PAM',
                $userIds['ong_ay@yahoo.fr'],
            ],
            [
                'Accès à l\'Eau Potable et Assainissement (WASH)',
                'Réhabilitation des points d\'eau communautaires et formation des comités de gestion dans les cercles de Goundam et Diré.',
                'Tombouctou',
                38000000,
                'en_cours',
                '2026-02-01',
                '2027-01-31',
                'Union Européenne',
                $userIds['badiale2011@gmail.com'],
            ],
            [
                'Autonomisation Économique des Femmes Rurales',
                'Accompagnement des groupements féminins de Sikasso en transformation agroalimentaire et gestion financière.',
                'Sikasso',
                27500000,
                'en_cours',
                '2026-03-01',
                '2026-11-30',
                'PNUD',
                $userIds['mariatour311@gmail.com'],
            ],
        ];

        $insertProj = $pdo->prepare(
            'INSERT INTO projet (nom, description, zone, budget, statut, date_debut, date_fin, bailleur, chef_projet_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insertMembre = $pdo->prepare(
            'INSERT INTO membre_projet (projet_id, user_id, role_projet) VALUES (?, ?, ?)'
        );
        $insertBudget = $pdo->prepare(
            'INSERT INTO budget (projet_id, previsionnel, engage, liquide, annee) VALUES (?, ?, ?, ?, 2026)'
        );

        $projectIds = [];
        foreach ($projects as $p) {
            $insertProj->execute($p);
            $pid = (int) $pdo->lastInsertId();
            $projectIds[] = $pid;
            $insertMembre->execute([$pid, $p[8], 'chef_projet']);
            $insertBudget->execute([$pid, $p[3], round($p[3] * 0.45), round($p[3] * 0.25)]);
        }

        $insertMembre->execute([$projectIds[0], $userIds['tourenouhoum35@gmail.com'], 'assistant_projet']);
        $insertMembre->execute([$projectIds[0], $userIds['adamanapare86@gmail.com'], 'assistant_projet']);
        $insertMembre->execute([$projectIds[0], $userIds['agentdiam-sahel@gmail.com'], 'agent']);
        $insertMembre->execute([$projectIds[1], $userIds['moulaiyeoumarhaidara88@gmail.com'], 'assistant_projet']);
        $insertMembre->execute([$projectIds[2], $userIds['id771199@gmail.com'], 'assistant_projet']);

        $insertAct = $pdo->prepare(
            'INSERT INTO activite (titre, description, projet_id, assigne_a, date_echeance, statut, priorite, avancement, budget)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $activites = [
            ['Recensement des ménages bénéficiaires à Youwarou', 'Identification et enregistrement des ménages vulnérables.', $projectIds[0], $userIds['tourenouhoum35@gmail.com'], '2026-04-30', 'termine', 'haute', 100, 2500000],
            ['Distribution des kits maraîchers à Mopti', 'Remise des semences et outils agricoles aux bénéficiaires.', $projectIds[0], $userIds['agentdiam-sahel@gmail.com'], '2026-06-15', 'en_cours', 'haute', 60, 8500000],
            ['Diagnostic des forages à Goundam et Diré', 'Évaluation technique des points d\'eau existants.', $projectIds[1], $userIds['moulaiyeoumarhaidara88@gmail.com'], '2026-05-20', 'termine', 'moyenne', 100, 3200000],
            ['Réhabilitation de 5 pompes hydrauliques', 'Travaux de remise en état des équipements WASH.', $projectIds[1], $userIds['badiale2011@gmail.com'], '2026-08-30', 'en_cours', 'haute', 40, 14000000],
            ['Atelier de formation en gestion financière', 'Renforcement des capacités des coopératives féminines de Sikasso.', $projectIds[2], $userIds['id771199@gmail.com'], '2026-07-15', 'en_cours', 'moyenne', 50, 4000000],
            ['Suivi post-formation des groupements', 'Évaluation trimestrielle des activités génératrices de revenus.', $projectIds[2], $userIds['mariatour311@gmail.com'], '2026-10-15', 'non_demarre', 'basse', 0, 1800000],
        ];
        foreach ($activites as $a) {
            $insertAct->execute($a);
        }

        $insertDep = $pdo->prepare(
            'INSERT INTO depense (projet_id, libelle, montant, date_depense, categorie, saisi_par, statut, valide_par)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insertDep->execute([$projectIds[0], 'Achat de semences et outils maraîchers', 4200000, '2026-04-10', 'materiel', $userIds['kouyatemodibo234@gmail.com'], 'valide', $userIds['adjadiarra2020@gmail.com']]);
        $insertDep->execute([$projectIds[1], 'Transport matériel de forage vers Goundam', 1850000, '2026-05-05', 'logistique', $userIds['kouyatemodibo234@gmail.com'], 'en_attente', null]);

        $pdo->prepare(
            'INSERT INTO logistique_besoin (projet_id, titre, description, quantite, statut, transmis_finance, demande_par)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $projectIds[0],
            'Kits d\'arrosage et semences maraîchères',
            'Lot de 50 arrosoirs, tuyaux et semences certifiées pour la zone de Mopti.',
            50,
            'commande',
            1,
            $userIds['abrassanedicko@gmail.com'],
        ]);

        $pdo->prepare(
            'INSERT INTO incident (zone, description, criticite, decision, signale_par)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([
            'Mopti - Axe Youwarou',
            'Ralentissement routier signalé sur l\'axe principal lors du convoi de suivi.',
            'moyenne',
            'Report du déplacement au créneau matinal et coordination avec les autorités locales.',
            $userIds['issakassogue5@gmail.com'],
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('Erreur seed DIAM-SAHEL : ' . $e->getMessage());
    }
}

function getConnection(): PDO
{
    return getDbConnection();
}
