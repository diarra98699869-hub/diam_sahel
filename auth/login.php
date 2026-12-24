<?php
require_once __DIR__ . '/../session_config.php';
session_start();
require_once __DIR__ . '/../inc/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    try {
        $db = getDbConnection();
        $stmt = $db->prepare('SELECT * FROM utilisateur WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && !empty($user['password_hash']) && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $roles = getUserRolesById((int) $user['id'], $user['role']);
            $_SESSION['user'] = [
                'id' => $user['id'],
                'nom' => $user['nom'],
                'role' => $user['role'],
                'zone' => $user['zone'] ?? null,
                'roles' => $roles,
                'poste' => getAvailableRoles()[$user['role']] ?? '',
                'email' => $user['email'],
            ];
            logAction('Connexion au système', 'utilisateur', (int) $user['id'], 'Email : ' . $user['email']);
            header('Location: ' . appUrl(getRoleDashboard($user['role'])));
            exit;
        }
        $_SESSION['flash_error'] = 'Email ou mot de passe incorrect.';
    } catch (Throwable $e) {
        error_log('Erreur login : ' . $e->getMessage());
        $_SESSION['flash_error'] = 'Une erreur technique est survenue lors de la connexion.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Diam Sahel</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; }
        body {
            background: #eef3f9;
            font-family: 'Outfit', 'Segoe UI', Arial, sans-serif;
            color: #1a2b4a;
            display: flex;
            flex-direction: column;
        }
        .topbar {
            width: 100%;
            background: linear-gradient(90deg, #173d7a 0%, #1e6b88 55%, #2a9d8f 100%);
            color: #ffffff;
            padding: 12px 26px;
            display: flex;
            align-items: center;
            gap: 14px;
            font-weight: 800;
            font-size: 23px;
            letter-spacing: 0.4px;
            flex-shrink: 0;
            text-shadow: 0 1px 3px rgba(0,0,0,0.25);
        }
        .topbar img {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            background: #ffffff;
            padding: 0;
            object-fit: contain;
            image-rendering: -webkit-optimize-contrast;
            image-rendering: crisp-edges;
            box-shadow: 0 2px 6px rgba(0,0,0,0.2);
        }
        .main-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        .login-wrapper {
            width: 100%;
            max-width: 1180px;
            background: #fff;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(16, 46, 92, 0.16);
            display: flex;
            min-height: 640px;
        }
        .login-left {
            flex: 0 0 44%;
            background: linear-gradient(145deg, #1e50a8 0%, #0f3576 55%, #0c5e5c 100%);
            color: #fff;
            padding: 55px 48px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        /* PETIT CARRE BLANC ARRONDI */
        /* CARRE BLANC AUX COINS ARRONDIS */
/* CARRE BLANC ARRONDI */
/* CARRE BLANC ARRONDI */
/* CARRE BLANC PLUS GRAND, COINS ARRONDIS */
/* CARRE BLANC ARRONDI */
/* CARRE BLANC ARRONDI */
/* CARRE BLANC ARRONDI */
/* CARRE BLANC ARRONDI */
.logo-box {
    width: 116px;
    height: 116px;
    border-radius: 14px;
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    margin-bottom: 28px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.25);
    flex-shrink: 0;
}

/* LOGO AGRANDI SANS DÉPASSER */
.logo-box img {
    width: 105%;
    height: 105%;
    object-fit: cover;
    display: block;
    image-rendering: -webkit-optimize-contrast;
}
        .login-left .eyebrow {
            font-size: 13px;
            letter-spacing: 2.8px;
            text-transform: uppercase;
            margin-bottom: 20px;
            color: #f7cf3a;
            font-weight: 700;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
        }
        .login-left h1 {
            font-size: 44px;
            font-weight: 800;
            line-height: 1.15;
            margin-bottom: 24px;
            color: #ffffff;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        .login-left p {
            font-size: 17px;
            margin-bottom: 36px;
            line-height: 1.65;
            color: #eef6fc;
            max-width: 330px;
            font-weight: 400;
        }
        .login-feature {
            display: flex;
            align-items: center;
            gap: 16px;
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 18px;
            color: #ffffff;
        }
        .login-feature .circle {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: rgba(255,255,255,0.18);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .login-feature .circle svg {
            width: 17px;
            height: 17px;
            fill: #f7cf3a;
        }
        .login-left small {
            margin-top: 38px;
            font-size: 12px;
            letter-spacing: 1.8px;
            color: #dbe7f5;
            text-transform: uppercase;
            font-weight: 500;
        }
        .login-right {
            flex: 1;
            padding: 60px 68px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .login-right .kicker {
            font-size: 13px;
            letter-spacing: 2.8px;
            text-transform: uppercase;
            color: #b8860b;
            font-weight: 700;
        }
        .login-right h2 {
            font-size: 34px;
            font-weight: 800;
            margin: 12px 0 10px;
            color: #154b8f;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .login-right h2 svg {
            width: 30px;
            height: 30px;
            fill: #27957f;
        }
        .login-right p.sub {
            font-size: 17px;
            color: #465a73;
            margin-bottom: 30px;
            font-weight: 400;
        }
        .login-right label {
            font-size: 16px;
            font-weight: 700;
            color: #14253f;
            margin-bottom: 8px;
            display: block;
        }
        .login-right input {
            width: 100%;
            padding: 15px 18px;
            border-radius: 10px;
            border: 1.5px solid #c7d3e2;
            font-size: 16px;
            margin-bottom: 20px;
            background: #fff;
            color: #14253f;
        }
        .login-right input::placeholder {
            color: #8a9bb0;
            font-size: 15px;
        }
        .login-right input:focus {
            outline: none;
            border-color: #1b5ca8;
            box-shadow: 0 0 0 3px rgba(27,92,168,0.18);
        }
        .password-box {
            display: flex;
            align-items: center;
            border: 1.5px solid #c7d3e2;
            border-radius: 10px;
            background: #f4f7fb;
            overflow: hidden;
            margin-bottom: 22px;
        }
        .password-box input {
            border: none;
            background: transparent;
            flex: 1;
            margin: 0;
            padding: 15px 18px;
        }
        .password-box input:focus { box-shadow: none; }
        .password-toggle {
            border: none;
            background: #fff;
            padding: 13px 16px;
            cursor: pointer;
            display: flex;
            align-items: center;
            border-left: 1.5px solid #c7d3e2;
        }
        .password-toggle svg {
            width: 22px;
            height: 22px;
            fill: #334a66;
        }
        .login-submit {
            width: 100%;
            padding: 16px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(90deg, #194a8f, #27957f);
            color: #ffffff;
            font-weight: 700;
            font-size: 17px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            letter-spacing: 0.2px;
            box-shadow: 0 4px 12px rgba(25,74,143,0.25);
        }
        .login-submit svg {
            width: 20px;
            height: 20px;
            fill: #ffffff;
        }
        .alert {
            font-size: 15px;
            padding: 13px;
            border-radius: 8px;
            background: #f8d7da;
            color: #721c24;
            margin-bottom: 18px;
            font-weight: 500;
        }
        @media (max-width: 900px) {
            .main-container { padding: 20px 14px; }
            .login-wrapper { flex-direction: column; min-height: auto; border-radius: 18px; }
            .login-left { flex: none; padding: 30px 26px; }
            .login-left h1 { font-size: 30px; margin-bottom: 14px; }
            .login-left p { font-size: 15px; margin-bottom: 20px; max-width: none; }
            .logo-box { width: 80px; height: 80px; margin-bottom: 16px; }
            .login-right { padding: 32px 26px; }
            .login-right h2 { font-size: 26px; }
        }
        @media (max-width: 575.98px) {
            .topbar { padding: 10px 16px; font-size: 19px; }
            .topbar img { width: 38px; height: 38px; }
            .main-container { padding: 14px 10px; align-items: flex-start; }
            .login-left { padding: 22px 20px; }
            .login-left h1 { font-size: 24px; }
            .login-left .login-feature, .login-left small { display: none; }
            .login-left p { margin-bottom: 0; font-size: 14px; }
            .login-right { padding: 24px 20px; }
            .login-right h2 { font-size: 23px; }
            .login-right p.sub { font-size: 14px; margin-bottom: 20px; }
            .login-right label { font-size: 14px; }
            .login-right input, .password-box input { padding: 13px 14px; font-size: 15px; }
            .login-submit { padding: 14px; font-size: 15px; }
        }
    </style>
</head>
<body>

<div class="topbar">
    <img src="<?= appUrl('assets/img/Logo de Diam-Sahel.jpg') ?>" alt="Logo Diam Sahel">
    <span>Diam Sahel</span>
</div>

<div class="main-container">
    <div class="login-wrapper">
        <div class="login-left">
            <div class="logo-box">
                <img src="<?= appUrl('assets/img/Logo de Diam-Sahel.jpg') ?>" alt="Logo">
            </div>
            <div class="eyebrow">Espace de travail sécurisé</div>
            <h1>Ensemble,<br>faisons avancer<br>les projets.</h1>
            <p>Retrouvez au même endroit le suivi des projets, des activités et des ressources de Diam Sahel.</p>
            
            <div class="login-feature">
                <span class="circle">
                    <svg viewBox="0 0 512 512"><path d="M256 0c4.6 0 9.2 1 13.4 2.9L457.7 82.8c22 9.3 38.4 31 38.3 55.2c-.5 99.2-41.3 280.7-213.6 363.2c-16.7 8-36.1 8-52.8 0C57.3 418.7 16.5 237.2 16 138c-.1-24.2 16.3-45.9 38.3-55.2L242.6 2.9C246.8 1 251.4 0 256 0z"/></svg>
                </span>
                Un accès adapté à votre rôle
            </div>
            <div class="login-feature">
                <span class="circle">
                    <svg viewBox="0 0 576 512"><path d="M304 240V16.6c0-9 7-16.6 16-16.6C443.7 0 544 100.3 544 224c0 9-7.6 16-16.6 16H304zM32 272C32 150.7 122.1 50.3 239 34.3c9.2-1.3 17 6.1 17 15.4V288L412.5 444.5c6.7 6.7 6.2 17.7-1.5 23.1C371.8 495.6 323.8 512 272 512C139.5 512 32 404.6 32 272zm526.4 16c9.6 0 17.4 8.9 15.7 18.3c-7.4 40.9-27.3 77.8-55.9 106.8c-6.4 6.5-17.2 6.2-23.4-.5L367.9 281.5c-4.3-4.4-4.3-11.4 0-15.8l59.4-59.4c4.3-4.3 11.3-4.4 15.7-.1C483.6 246.3 512 287.3 512 336c0 8.8 7.2 16 16 16h30.4z"/></svg>
                </span>
                Une vision claire des résultats
            </div>
            <div class="login-feature">
                <span class="circle">
                    <svg viewBox="0 0 640 512"><path d="M96 128a128 128 0 1 1 256 0A128 128 0 1 1 96 128zm94.5 200.2l18.6 31L175.8 483.1l-36-146.9c-2-8.1-9.8-13.4-17.9-11.3C51.9 342.4 0 403.9 0 480c0 17.7 14.3 32 32 32h160c17.7 0 32-14.3 32-32V281.3L190.5 328.2zm-5.6-140.6c4.9-8.8 9.8-17.6 14.7-26.4C218.6 124.4 274.9 96 336 96c61.1 0 117.4 28.4 136.4 65.2c4.9 8.8 9.8 17.6 14.7 26.4c-12.3 4.8-21.6 14.2-25.9 26.5L416 341.3V480c0 17.7-14.3 32-32 32H288c-17.7 0-32-14.3-32-32V341.3L210.9 214.1c-4.3-12.4-13.6-21.7-25.9-26.5zM432 128a64 64 0 1 1 128 0 64 64 0 1 1-128 0zm-16 224c0-44.2 35.8-80 80-80s80 35.8 80 80v80c0 17.7-14.3 32-32 32H448c-17.7 0-32-14.3-32-32v-80z"/></svg>
                </span>
                Une équipe connectée
            </div>
            
            <small>DIAM SAHEL • Projets, impact, avenir</small>
        </div>

        <div class="login-right">
            <div class="kicker">Bienvenue</div>
            <h2>
                <svg viewBox="0 0 512 512"><path d="M217.9 105.9L340.7 228.7c7.2 7.2 11.3 17.1 11.3 27.3s-4.1 20.1-11.3 27.3L217.9 406.1c-6.4 6.4-15 9.9-24 9.9c-18.7 0-33.9-15.2-33.9-33.9l0-62.1L32 320c-17.7 0-32-14.3-32-32l0-64c0-17.7 14.3-32 32-32l128 0 0-62.1c0-18.7 15.2-33.9 33.9-33.9c9 0 17.6 3.6 24 9.9zM352 416l64 0c17.7 0 32-14.3 32-32l0-256c0-17.7-14.3-32-32-32l-64 0c-17.7 0-32-14.3-32-32s14.3-32 32-32l64 0c53 0 96 43 96 96l0 256c0 53-43 96-96 96l-64 0c-17.7 0-32-14.3-32-32s14.3-32 32-32z"/></svg>
                Connexion
            </h2>
            <p class="sub">Connectez-vous à votre espace Diam Sahel.</p>

            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div class="alert"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>

            <form method="post">
                <label for="login-email">Email</label>
                <input id="login-email" type="email" name="email" required autocomplete="username" placeholder="votre@email.org">

                <label for="login-password">Mot de passe</label>
                <div class="password-box">
                    <input id="login-password" type="password" name="password" required autocomplete="current-password" placeholder="Votre mot de passe">
                    <button type="button" class="password-toggle" id="togglePassword">
                        <svg id="eyeIcon" viewBox="0 0 576 512"><path d="M288 32c-80.8 0-145.5 36.8-192.6 80.6C48.6 156 17.3 208 2.5 243.7c-3.3 7.9-3.3 16.7 0 24.6C17.3 304 48.6 356 95.4 399.4C142.5 443.2 207.2 480 288 480s145.5-36.8 192.6-80.6c46.8-43.5 78.1-95.4 93-131.1c3.3-7.9 3.3-16.7 0-24.6c-14.9-35.7-46.2-87.7-93-131.1C433.5 68.8 368.8 32 288 32zM144 256a144 144 0 1 1 288 0 144 144 0 1 1-288 0zm144-64c0 35.3-28.7 64-64 64c-7.1 0-13.9-1.2-20.3-3.3c-5.5-1.8-11.9 1.6-11.7 7.4c.3 6.9 1.3 13.8 3.2 20.7c13.7 51.2 66.4 81.6 117.6 67.9s81.6-66.4 67.9-117.6c-11.1-41.5-47.8-69.4-88.6-71.1c-5.8-.2-9.2 6.1-7.4 11.7c2.1 6.4 3.3 13.2 3.3 20.3z"/></svg>
                    </button>
                </div>

                <button type="submit" class="login-submit">
                    <svg viewBox="0 0 448 512"><path d="M144 144v48H304V144c0-44.2-35.8-80-80-80s-80 35.8-80 80zM80 192V144C80 64.5 144.5 0 224 0s144 64.5 144 144v48h16c35.3 0 64 28.7 64 64V448c0 35.3-28.7 64-64 64H64c-35.3 0-64-28.7-64-64V256c0-35.3 28.7-64 64-64H80z"/></svg>
                    Se connecter en toute sécurité
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const togglePassword = document.querySelector("#togglePassword");
    const password = document.querySelector("#login-password");
    const eyeIcon = document.querySelector("#eyeIcon");

    togglePassword.addEventListener("click", function () {
        const type = password.getAttribute("type") === "password" ? "text" : "password";
        password.setAttribute("type", type);
        eyeIcon.style.fill = type === "text" ? "#1b5ca8" : "#4a5a70";
    });
});
</script>

</body>
</html>