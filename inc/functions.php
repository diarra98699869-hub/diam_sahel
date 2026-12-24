<?php
require_once __DIR__ . '/../session_config.php';
require_once __DIR__ . '/../config/database.php';

function normalizeRole(?string $role): string {
    return strtolower(trim((string) $role));
}

function formatDate($date): string {
    if (empty($date)) {
        return '—';
    }
    $timestamp = strtotime((string) $date);
    return $timestamp ? date('d/m/Y', $timestamp) : '—';
}

function formatPrice($value): string {
    return number_format((float) $value, 0, ',', ' ') . ' FCFA';
}

function getStatusBadge(string $status): string {
    $map = [
        'en_cours'    => 'warning',
        'termine'     => 'success',
        'en_attente'  => 'secondary',
        'non_demarre' => 'secondary',
        'suspendu'    => 'danger',
        'valide'      => 'success',
        'validee'     => 'success',
        'rejete'      => 'danger',
        'rejetee'     => 'danger',
    ];
    return $map[$status] ?? 'secondary';
}

function getStatusLabel(string $status): string {
    $labels = [
        'en_cours'    => 'En cours',
        'termine'     => 'Terminé',
        'en_attente'  => 'En attente',
        'non_demarre' => 'Non démarré',
        'suspendu'    => 'Suspendu',
        'valide'      => 'Validé',
        'validee'     => 'Validée',
        'rejete'      => 'Rejeté',
        'rejetee'     => 'Rejetée',
        'planifie'    => 'Planifié',
    ];
    return $labels[$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function getLogisticStatusLabel(string $status): string {
    $labels = [
        'exprime'  => '1. Besoin exprimé',
        'negocie'  => '2. En négociation',
        'commande' => '3. Commandé',
        'recu'     => '4. Reçu',
        'stocke'   => '5. En stock',
    ];
    return $labels[$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function getLogisticStatusBadge(string $status): string {
    $map = [
        'exprime'  => 'warning text-dark',
        'negocie'  => 'info text-dark',
        'commande' => 'primary',
        'recu'     => 'success',
        'stocke'   => 'dark',
    ];
    return $map[$status] ?? 'secondary';
}

function getAvailableRoles(): array {
    return [
        'administrateur'         => 'Administratrice',
        'pca'                    => 'Président du Conseil d\'Administration (PCA)',
        'coordinateur_programme' => 'Coordonnateur des programmes',
        'responsable_financier'  => 'Responsable administratif et financier (RAF)',
        'assistant_financier'    => 'Assistant financier',
        'chef_projet'            => 'Chef de projet',
        'logistique'             => 'Responsable logistique',
        'securite'               => 'Responsable sécurité',
        'assistant_projet'       => 'Mobilisateur communautaire',
        'agent'                  => 'Agent de terrain',
    ];
}

function canViewGlobalBudget(?array $roles = null): bool {
    $roles = $roles ?? getUserRoles();
    $allowed = [
        'administrateur',
        'pca',
        'coordinateur_programme',
        'responsable_financier',
        'assistant_financier',
    ];
    return (bool) array_intersect($roles, $allowed);
}

function getAppBasePath(): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? ''));
    if (preg_match('#^(/diam_sahel)(?:/|$)#i', $script, $m)) {
        return $m[1];
    }
    return '';
}

function appUrl(string $path): string {
    $base = getAppBasePath();
    $path = ltrim($path, '/');
    return $base === '' ? '/' . $path : $base . '/' . $path;
}

function getRoleDashboard(string $role): string {
    $normalizedRole = normalizeRole($role);
    return array_key_exists($normalizedRole, getAvailableRoles())
        ? 'pages/dashboard/dashboard_global.php'
        : 'auth/login.php';
}

function getUserRolesById(int $userId, string $fallbackRole): array {
    try {
        $stmt = getDbConnection()->prepare('SELECT role FROM utilisateur_role WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $userId]);
        $roles = array_column($stmt->fetchAll(), 'role');
        if ($roles) {
            $normalized = array_map('normalizeRole', $roles);
            $normalized = array_values(array_unique(array_filter(
                $normalized,
                static fn($role) => array_key_exists($role, getAvailableRoles())
            )));
            if ($normalized) {
                return $normalized;
            }
        }
    } catch (Throwable $e) {
    }

    $fallback = normalizeRole($fallbackRole);
    return array_key_exists($fallback, getAvailableRoles()) ? [$fallback] : [];
}

function getAllowedRolesForPath(?string $path = null): array {
    $path = str_replace('\\', '/', $path ?? ($_SERVER['SCRIPT_NAME'] ?? ''));
    $path = '/' . ltrim($path, '/');
    $allRoles = array_keys(getAvailableRoles());

    $financeRoles = ['administrateur', 'pca', 'coordinateur_programme', 'responsable_financier', 'assistant_financier'];
    $fieldRoles   = ['coordinateur_programme', 'chef_projet', 'assistant_projet', 'agent'];

    if (str_contains($path, '/auth/') || $path === '/index.php' || str_ends_with($path, '/diam_sahel/index.php')) {
        return [];
    }

    if (str_contains($path, '/pages/dashboard/') || str_ends_with($path, '/profil.php')) {
        return $allRoles;
    }

    if (str_contains($path, '/projets/')) {
        $file = basename($path);
        if (in_array($file, ['ajouter.php', 'modifier.php', 'affecter.php'], true)) {
            return ['coordinateur_programme'];
        }
        if ($file === 'supprimer.php') {
            return ['administrateur', 'coordinateur_programme'];
        }
        if ($file === 'proposer.php') {
            return ['chef_projet'];
        }
        return ['administrateur', 'pca', 'coordinateur_programme', 'chef_projet', 'assistant_projet', 'responsable_financier', 'assistant_financier'];
    }

    if (str_contains($path, '/activites/')) {
        $file = basename($path);
        if (in_array($file, ['ajouter.php', 'supprimer.php'], true)) {
            return ['coordinateur_programme'];
        }
        if (in_array($file, ['modifier.php', 'affecter.php'], true)) {
            return ['coordinateur_programme', 'chef_projet'];
        }
        if (in_array($file, ['ajouter_sous_activite.php', 'modifier_sous_activite.php'], true)) {
            return $fieldRoles;
        }
        if ($file === 'proposer.php') {
            return ['chef_projet'];
        }
        if ($file === 'update_statut.php') {
            return $fieldRoles;
        }
        return ['administrateur', 'pca', 'coordinateur_programme', 'chef_projet', 'assistant_projet', 'responsable_financier', 'assistant_financier', 'agent'];
    }

    if (str_contains($path, '/finances/')) {
        $file = strtolower(basename($path));
        if (in_array($file, ['valider_depense.php', 'ajouter_budget.php', 'modifier_budget.php'], true)) {
            return ['responsable_financier'];
        }
        if (in_array($file, ['ajouter_depense.php', 'modifier_depense.php'], true)) {
            return ['responsable_financier', 'assistant_financier'];
        }
        return $financeRoles;
    }

    if (str_contains($path, '/utilisateurs/')) {
        $file = basename($path);
        if ($file === 'supprimer.php') {
            return ['administrateur'];
        }
        return ['administrateur', 'coordinateur_programme'];
    }

    if (str_contains($path, '/propositions/')) {
        $file = basename($path);
        if ($file === 'traiter.php') {
            return ['coordinateur_programme'];
        }
        return ['administrateur', 'coordinateur_programme', 'chef_projet'];
    }

    if (str_contains($path, '/logistique/')) {
        $file = basename($path);
        if (in_array($file, ['ajouter.php', 'modifier.php'], true)) {
            return ['logistique'];
        }
        return ['administrateur', 'logistique', 'assistant_financier'];
    }

    if (str_contains($path, '/securite/')) {
        $file = basename($path);
        if (in_array($file, ['signaler.php', 'modifier.php'], true)) {
            return ['securite'];
        }
        return ['administrateur', 'securite'];
    }

    if (str_contains($path, '/journal/')) {
        return ['administrateur', 'coordinateur_programme'];
    }

    return $allRoles;
}

function canAccessPath($userRoles, string $path): bool {
    $allowedRoles = getAllowedRolesForPath($path);
    if (empty($allowedRoles)) {
        return true;
    }
    $userRoles = (array) $userRoles;
    return !empty(array_intersect($userRoles, $allowedRoles));
}

function isProtectedPath(?string $path = null): bool {
    return !empty(getAllowedRolesForPath($path));
}

function getCurrentUser(): array {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!empty($_SESSION['user'])) {
        return $_SESSION['user'];
    }

    return [
        'id'    => 0,
        'nom'   => '',
        'role'  => '',
        'roles' => [],
        'email' => '',
        'zone'  => null,
    ];
}

function getCurrentUserId(): int {
    return (int) (getCurrentUser()['id'] ?? 0);
}

function getUserScope(?array $user = null): string {
    $user = $user ?? getCurrentUser();
    $roles = getUserRoles($user);

    $globalRoles = [
        'administrateur',
        'pca',
        'coordinateur_programme',
        'responsable_financier',
        'assistant_financier',
        'logistique',
        'securite',
    ];

    if (array_intersect($roles, $globalRoles)) {
        return 'global';
    }

    if (in_array('chef_projet', $roles, true)) {
        return 'assigned_projects';
    }

    if (in_array('assistant_projet', $roles, true)) {
        return 'zone';
    }

    return 'own';
}

function getUserZone(?array $user = null): ?string {
    $user = $user ?? getCurrentUser();
    $zone = trim((string) ($user['zone'] ?? ''));
    return $zone !== '' ? $zone : null;
}

function getProjectWhereClause(): array {
    $roles = getUserRoles();
    $currentUser = getCurrentUser();
    $uid = (int) ($currentUser['id'] ?? 0);

    if (in_array('chef_projet', $roles, true) && !array_intersect($roles, ['administrateur', 'pca', 'coordinateur_programme', 'responsable_financier', 'assistant_financier'])) {
        return [
            'sql'    => ' WHERE (chef_projet_id = :filter_chef OR id IN (SELECT projet_id FROM membre_projet WHERE user_id = :filter_user))',
            'params' => [':filter_chef' => $uid, ':filter_user' => $uid],
        ];
    }

    if (in_array('assistant_projet', $roles, true)) {
        $zone = getUserZone($currentUser);
        if ($zone !== null) {
            return [
                'sql'    => ' WHERE (zone LIKE :filter_zone OR id IN (SELECT projet_id FROM membre_projet WHERE user_id = :filter_user))',
                'params' => [':filter_zone' => '%' . $zone . '%', ':filter_user' => $uid],
            ];
        }
        return [
            'sql'    => ' WHERE id IN (SELECT projet_id FROM membre_projet WHERE user_id = :filter_user)',
            'params' => [':filter_user' => $uid],
        ];
    }

    return ['sql' => '', 'params' => []];
}

function canAccessProject(int $projectId, ?array $user = null): bool {
    $user = $user ?? getCurrentUser();
    $roles = getUserRoles($user);
    $uid = (int) ($user['id'] ?? 0);

    if (array_intersect($roles, ['administrateur', 'pca', 'coordinateur_programme', 'responsable_financier', 'assistant_financier'])) {
        return true;
    }

    $db = getDbConnection();
    if (in_array('chef_projet', $roles, true)) {
        $stmt = $db->prepare('SELECT COUNT(*) FROM projet WHERE id = :pid AND (chef_projet_id = :uid1 OR id IN (SELECT projet_id FROM membre_projet WHERE user_id = :uid2))');
        $stmt->execute([':pid' => $projectId, ':uid1' => $uid, ':uid2' => $uid]);
        return (int) $stmt->fetchColumn() > 0;
    }

    if (in_array('assistant_projet', $roles, true)) {
        $zone = getUserZone($user);
        if ($zone !== null) {
            $stmt = $db->prepare('SELECT COUNT(*) FROM projet WHERE id = :pid AND (zone LIKE :zone OR id IN (SELECT projet_id FROM membre_projet WHERE user_id = :uid))');
            $stmt->execute([':pid' => $projectId, ':zone' => '%' . $zone . '%', ':uid' => $uid]);
            return (int) $stmt->fetchColumn() > 0;
        }
        $stmt = $db->prepare('SELECT COUNT(*) FROM membre_projet WHERE projet_id = :pid AND user_id = :uid');
        $stmt->execute([':pid' => $projectId, ':uid' => $uid]);
        return (int) $stmt->fetchColumn() > 0;
    }

    return false;
}

function canAccessActivity(array $activite, ?array $user = null): bool {
    $user = $user ?? getCurrentUser();
    $roles = getUserRoles($user);
    $uid = (int) ($user['id'] ?? 0);

    if (array_intersect($roles, ['administrateur', 'pca', 'coordinateur_programme', 'responsable_financier', 'assistant_financier'])) {
        return true;
    }

    if (in_array('chef_projet', $roles, true)) {
        if ((int) ($activite['assigne_a'] ?? 0) === $uid) {
            return true;
        }
        if (!empty($activite['projet_id'])) {
            return canAccessProject((int) $activite['projet_id'], $user);
        }
        return false;
    }

    if (in_array('assistant_projet', $roles, true)) {
        if ((int) ($activite['assigne_a'] ?? 0) === $uid) {
            return true;
        }
        if (!empty($activite['projet_id'])) {
            return canAccessProject((int) $activite['projet_id'], $user);
        }
        return false;
    }

    if (in_array('agent', $roles, true)) {
        return (int) ($activite['assigne_a'] ?? 0) === $uid;
    }

    return false;
}

function getProjectCount(): int {
    try {
        $db = getDbConnection();
        $filter = getProjectWhereClause();
        $stmt = $db->prepare('SELECT COUNT(*) FROM projet' . $filter['sql']);
        $stmt->execute($filter['params']);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function getGlobalProjectCount(): int {
    try {
        $db = getDbConnection();
        return (int) $db->query('SELECT COUNT(*) FROM projet')->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function getProjectCountByStatus(string $status): int {
    try {
        $db = getDbConnection();
        $filter = getProjectWhereClause();
        $where = $filter['sql'] === '' ? ' WHERE statut = :status' : $filter['sql'] . ' AND statut = :status';
        $params = array_merge($filter['params'], [':status' => $status]);
        $stmt = $db->prepare('SELECT COUNT(*) FROM projet' . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function getMemberCount(): int {
    try {
        $db = getDbConnection();
        return (int) $db->query('SELECT COUNT(*) FROM utilisateur')->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function getTotalBudget(): float {
    try {
        $db = getDbConnection();
        return (float) $db->query('SELECT COALESCE(SUM(budget), 0) FROM projet')->fetchColumn();
    } catch (Throwable $e) {
        return 0.0;
    }
}

function getTotalExpenseAmount(): float {
    try {
        $db = getDbConnection();
        return (float) $db->query("SELECT COALESCE(SUM(montant), 0) FROM depense WHERE statut = 'valide'")->fetchColumn();
    } catch (Throwable $e) {
        return 0.0;
    }
}

function getTotalBudgetAmount(): float {
    try {
        $db = getDbConnection();
        return (float) $db->query('SELECT COALESCE(SUM(previsionnel), 0) FROM budget')->fetchColumn();
    } catch (Throwable $e) {
        return 0.0;
    }
}

function getThisMonthExpenseAmount(): float {
    try {
        $db = getDbConnection();
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $stmt = $db->query("SELECT COALESCE(SUM(montant), 0) FROM depense WHERE strftime('%Y-%m', created_at) = strftime('%Y-%m', 'now')");
        } else {
            $stmt = $db->query("SELECT COALESCE(SUM(montant), 0) FROM depense WHERE MONTH(created_at) = MONTH(CURRENT_DATE) AND YEAR(created_at) = YEAR(CURRENT_DATE)");
        }
        return (float) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0.0;
    }
}

function getGlobalCompletionRate(): int {
    try {
        $db = getDbConnection();
        $totalActivites = (int) $db->query('SELECT COUNT(*) FROM activite')->fetchColumn();
        if ($totalActivites === 0) {
            return 0;
        }
        $activitesTerminees = (int) $db->query("SELECT COUNT(*) FROM activite WHERE statut IN ('termine', 'terminee', 'valide')")->fetchColumn();
        return (int) round(($activitesTerminees / $totalActivites) * 100);
    } catch (Throwable $e) {
        return 0;
    }
}

function getRecentProjects(int $limit = 5): array {
    try {
        $db = getDbConnection();
        $filter = getProjectWhereClause();
        $sql = 'SELECT * FROM projet' . $filter['sql'] . ' ORDER BY id DESC LIMIT :limit';
        $stmt = $db->prepare($sql);
        foreach ($filter['params'] as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function getProjectsByStatusForChart(): array {
    $labels = [];
    $data = [];
    try {
        $db = getDbConnection();
        $stmt = $db->query('SELECT statut, COUNT(*) AS total FROM projet GROUP BY statut');
        foreach ($stmt->fetchAll() as $row) {
            $labels[] = getStatusLabel((string) $row['statut']);
            $data[] = (int) $row['total'];
        }
    } catch (Throwable $e) {
        return ['labels' => [], 'data' => []];
    }
    return ['labels' => $labels, 'data' => $data];
}

function getProjectList(): array {
    try {
        $db = getDbConnection();
        $filter = getProjectWhereClause();
        $stmt = $db->prepare('SELECT * FROM projet' . $filter['sql'] . ' ORDER BY nom ASC');
        $stmt->execute($filter['params']);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function getProjectById(int $id): ?array {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare('SELECT * FROM projet WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

function getUserProjects(int $userId): array {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare('SELECT p.* FROM projet p JOIN membre_projet mp ON mp.projet_id = p.id WHERE mp.user_id = :user_id ORDER BY p.nom ASC');
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function getActivityComments(int $activiteId): array {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare(
            'SELECT c.*, u.nom AS auteur_nom, u.role AS auteur_role
             FROM activite_commentaire c
             LEFT JOIN utilisateur u ON u.id = c.user_id
             WHERE c.activite_id = :id
             ORDER BY c.id DESC'
        );
        $stmt->execute([':id' => $activiteId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function requireRole($roles): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['user'])) {
        $_SESSION['flash_error'] = 'Veuillez vous connecter pour accéder à cette page.';
        header('Location: ' . appUrl('auth/login.php'));
        exit;
    }

    $user = getCurrentUser();
    $allowed = is_array($roles) ? $roles : [$roles];
    $userRoles = getUserRoles($user);

    if (empty($userRoles) || !array_intersect($userRoles, $allowed)) {
        $_SESSION['flash_error'] = 'Accès interdit pour votre rôle.';
        header('Location: ' . appUrl('pages/dashboard/dashboard_global.php'));
        exit;
    }
}

function setFlash(string $type, string $message): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash_' . $type] = $message;
}

function renderFlash(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $types = ['success', 'error', 'info'];
    foreach ($types as $type) {
        if (!empty($_SESSION['flash_' . $type])) {
            $message = htmlspecialchars((string) $_SESSION['flash_' . $type], ENT_QUOTES, 'UTF-8');
            echo '<div class="alert alert-' . ($type === 'error' ? 'danger' : $type) . ' mt-3">' . $message . '</div>';
            unset($_SESSION['flash_' . $type]);
        }
    }
}

function getUserRoles(?array $user = null): array {
    $user ??= getCurrentUser();
    $rawRoles = $user['roles'] ?? [$user['role'] ?? ''];
    $roles = array_map('normalizeRole', (array) $rawRoles);
    $roles = array_values(array_unique(array_filter(
        $roles,
        static fn($role) => array_key_exists($role, getAvailableRoles())
    )));

    if ($roles) {
        return $roles;
    }

    $fallbackRole = normalizeRole($user['role'] ?? '');
    return array_key_exists($fallbackRole, getAvailableRoles()) ? [$fallbackRole] : [];
}

function formatRoleLabel(?string $role): string {
    $role = normalizeRole($role);
    $labels = [
        'administrateur'         => 'Administratrice',
        'pca'                    => 'PCA',
        'coordinateur_programme' => 'Coordonnateur des programmes',
        'chef_projet'            => 'Chef de projet',
        'responsable_financier'  => 'RAF',
        'assistant_financier'    => 'Assistant financier',
        'assistant_projet'       => 'Mobilisateur communautaire',
        'agent'                  => 'Agent de terrain',
        'logistique'             => 'Responsable logistique',
        'securite'               => 'Responsable sécurité',
        'chef'                   => 'Chef de projet',
        'coordinateur'           => 'Coordonnateur des programmes',
        'raf'                    => 'RAF',
        'membre'                 => 'Membre',
    ];

    return $labels[$role] ?? ucfirst(str_replace('_', ' ', $role));
}

function logAction(string $action, ?string $table = null, ?int $id = null, ?string $details = null): void {
    try {
        $db = getDbConnection();
        $uid = getCurrentUserId();
        $stmt = $db->prepare(
            'INSERT INTO journal_activites (user_id, action, table_concernee, enregistrement_id, details, adresse_ip)
             VALUES (:user_id, :action, :table, :id, :details, :ip)'
        );
        $stmt->execute([
            ':user_id' => $uid > 0 ? $uid : null,
            ':action'  => $action,
            ':table'   => $table,
            ':id'      => $id,
            ':details' => $details,
            ':ip'      => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? null),
        ]);
    } catch (Throwable $e) {
        error_log('Erreur logAction : ' . $e->getMessage());
    }
}

function getSousActivites(int $activiteId): array {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare('SELECT s.*, u.nom AS assigne_nom FROM sous_activite s LEFT JOIN utilisateur u ON u.id = s.assigne_a WHERE s.activite_id = :id ORDER BY s.id ASC');
        $stmt->execute([':id' => $activiteId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function getTotalCoutSousActivites(int $activiteId): float {
    try {
        $db = getDbConnection();
        $stmt = $db->prepare('SELECT COALESCE(SUM(cout_estime), 0) FROM sous_activite WHERE activite_id = :id');
        $stmt->execute([':id' => $activiteId]);
        return (float) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0.0;
    }
}

function getTauxRealisationSousActivites(int $activiteId): int {
    try {
        $db = getDbConnection();
        $stmtTotal = $db->prepare('SELECT COUNT(*) FROM sous_activite WHERE activite_id = :id');
        $stmtTotal->execute([':id' => $activiteId]);
        $total = (int) $stmtTotal->fetchColumn();

        if ($total === 0) {
            $stmtAct = $db->prepare('SELECT statut FROM activite WHERE id = :id');
            $stmtAct->execute([':id' => $activiteId]);
            $statut = (string) $stmtAct->fetchColumn();
            if ($statut === 'termine') return 100;
            if ($statut === 'en_cours') return 50;
            return 0;
        }

        $stmtTerminees = $db->prepare("SELECT COUNT(*) FROM sous_activite WHERE activite_id = :id AND statut = 'termine'");
        $stmtTerminees->execute([':id' => $activiteId]);
        $terminees = (int) $stmtTerminees->fetchColumn();

        return (int) round(($terminees / $total) * 100);
    } catch (Throwable $e) {
        return 0;
    }
}
