# DIAM-SAHEL — Plateforme de gestion intégrée

Application PHP 8 + SQLite de gestion des projets, activités, propositions, finances, logistique, sécurité, utilisateurs et journal d'audit pour l'ONG **DIAM-SAHEL**.

## Architecture technique

- **Backend** : PHP 8+ (PDO SQLite, zéro dépendance Composer)
- **Base de données** : SQLite (`database/diam_sahel.sqlite`), initialisée et pré-remplie automatiquement au premier lancement avec les **15 comptes utilisateurs** officiels et les données initiales.
- **Sécurité** :
  - Hachage `password_hash` (bcrypt) et sessions sécurisées (`httponly`, `samesite=Lax`)
  - Contrôle d'accès par rôle (RBAC) sur toutes les routes et actions
  - Protection `.htaccess` bloquant l'accès HTTP aux dossiers `database/`, `config/`, `sessions/` et l'exécution PHP dans `uploads/`
  - Journal d'audit (date, heure, utilisateur, action, adresse IP) réservé à l'Administratrice

## Les 15 comptes utilisateurs

| Rôle | Nb | Accès au budget global | Droits principaux |
| --- | :---: | :---: | --- |
| Administratrice (Fanta Dicko) | 1 | Oui | CRUD utilisateurs, droits d'accès, lecture seule propositions/logistique/sécurité, **journal d'audit** |
| PCA (Yaya Bamadio) | 1 | Oui | Supervision stratégique en lecture seule (projets, activités, finances) |
| Coordonnateur des programmes (Marc-JP Tessougué) | 1 | Oui | CRUD projets & activités, affectations, examen/ajustement (budget + bailleur) et décision sur propositions |
| RAF (Adiaratou Diarra) | 1 | Oui | Suivi financier, gestion des budgets, **validation/rejet des dépenses** |
| Assistant financier (Modibo Kouyaté) | 1 | Oui | Saisie des dépenses, consultation budgets, réception demandes logistiques |
| Chefs de projet (Mariam, Ayouba, Abdoulaye) | 3 | Non | Projets attribués uniquement, suivi activités, affectation membres aux activités, commentaires/difficultés, propositions |
| Responsable logistique (Alhassane Dicko) | 1 | Non | Gestion besoins logistiques en 5 étapes, transmission à l'assistant financier |
| Responsable sécurité (Issa Kassogué) | 1 | Non | Signalement incidents, criticité et consignation des décisions |
| Mobilisateurs communautaires | 4 | Non | Suivi terrain et renseignement des activités |
| Agent de terrain | 1 | Non | Accès restreint aux activités attribuées, mise à jour et suivi |

## Déploiement sur o2switch

1. Déployer le dépôt sur votre hébergement o2switch (via Git / cPanel ou GitHub Actions FTP/SSH).
2. Vérifier que PHP 8.1+ avec l'extension `pdo_sqlite` est activé dans cPanel (Sélectionner une version PHP).
3. Vérifier que les dossiers `database/`, `sessions/` et `uploads/` sont accessibles en écriture (`chmod 755`).
4. Ouvrir le site dans le navigateur : la base SQLite et les 15 comptes sont créés automatiquement au premier accès !

## Démarrage local

```bash
php -S localhost:8000
```
Puis ouvrir `http://localhost:8000/`.
