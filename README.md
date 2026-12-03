# StageConnect

Plateforme web de recherche et de gestion des stages : les étudiants trouvent
des offres et postulent avec leur CV, les entreprises publient et traitent les
candidatures, l'administrateur supervise.

## Stack
PHP 8+ (natif, PDO) · MySQL · Bootstrap 5

## Installation (XAMPP, Windows)

1. Dézipper le projet, par exemple dans `C:\xampp\stageconnect` (pas besoin de `htdocs`).
2. Ouvrir le **XAMPP Control Panel** et démarrer **MySQL** (Apache n'est pas nécessaire).
3. Double-cliquer sur `start-xampp.bat` : il copie `.env.example` en `.env`, crée la base,
   les tables et le compte admin (`admin@stageconnect.ci` / `MotDePasse123`), puis lance le serveur.
4. Ouvrir http://localhost:8000

Équivalent en ligne de commande :
```bat
copy .env.example .env
C:\xampp\php\php.exe database\install.php admin@stageconnect.ci MotDePasse123
C:\xampp\php\php.exe -S localhost:8000 -t public
```

Le serveur doit être lancé avec `-t public` (les liens sont en `/login.php`, etc.).
Si ton mot de passe MySQL root n'est pas vide, renseigne-le dans `.env` (`DB_PASS`).
En cas de problème (connexion impossible, base vide…) : `C:\xampp\php\php.exe database\debug.php`
(ou `database\debug.php email motdepasse` pour tester une connexion).
Optionnel : `composer install` puis `composer lint` pour le linter.

## Rôles
- **Étudiant** : recherche, candidature avec CV (PDF), suivi du statut
- **Entreprise** : publication d'offres, traitement des candidatures
- **Admin** : statistiques et modération des offres

## Structure
- `public/` : pages accessibles (racine web)
- `src/` : configuration, base de données, authentification, mise en page
- `database/` : schéma SQL et script de création de l'admin
- `docs/` : cadrage, kick-off, onboarding, ADR
- `uploads/cv/` : CV déposés (non accessibles directement)
