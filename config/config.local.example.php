<?php
/**
 * Copiez ce fichier vers config/config.local.php sur votre serveur o2switch
 * et renseignez vos identifiants MySQL cPanel.
 */
return [
    'driver' => 'mysql', // 'mysql' pour o2switch, 'sqlite' pour local
    'host'   => 'localhost',
    'dbname' => 'votre_base_mysql',
    'user'   => 'votre_utilisateur_mysql',
    'pass'   => 'votre_mot_de_passe_mysql',
];
