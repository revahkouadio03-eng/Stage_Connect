<?php

/**
 * Script de diagnostic StageConnect (XAMPP).
 *
 * Usage :
 *   php database/debug.php
 *   php database/debug.php email motdepasse     (teste aussi une connexion)
 *
 * Les messages sont volontairement sans accents pour s'afficher
 * correctement dans le terminal Windows.
 */

if (PHP_SAPI !== 'cli') {
    exit('Ce script se lance en ligne de commande.');
}

$racine = dirname(__DIR__);
$erreurs = 0;
$alertes = 0;

function ok(string $msg): void
{
    echo "  [OK]      $msg\n";
}

function ko(string $msg, string $conseil = ''): void
{
    global $erreurs;
    $erreurs++;
    echo "  [ERREUR]  $msg\n";
    if ($conseil !== '') {
        echo "            -> $conseil\n";
    }
}

function warn(string $msg, string $conseil = ''): void
{
    global $alertes;
    $alertes++;
    echo "  [ALERTE]  $msg\n";
    if ($conseil !== '') {
        echo "            -> $conseil\n";
    }
}

function titre(string $t): void
{
    echo "\n=== $t ===\n";
}

echo "DIAGNOSTIC STAGECONNECT\n";

// 1. PHP
titre('1. PHP');
PHP_VERSION_ID >= 80000 ? ok('PHP ' . PHP_VERSION) : ko('PHP ' . PHP_VERSION . ' (8.0 minimum)', 'Utilise le PHP de XAMPP : C:\\xampp\\php\\php.exe');
foreach (['pdo', 'pdo_mysql', 'fileinfo', 'mbstring'] as $ext) {
    extension_loaded($ext)
        ? ok("extension $ext chargee")
        : ko("extension $ext absente", "Dans C:\\xampp\\php\\php.ini, retire le ';' devant extension=$ext puis relance le serveur");
}
$upload = ini_get('upload_max_filesize');
$post = ini_get('post_max_size');
echo "  [INFO]    upload_max_filesize=$upload, post_max_size=$post (le site limite le CV a 2 Mo)\n";
echo '  [INFO]    display_errors=' . (ini_get('display_errors') ?: '0') . "\n";

// 2. Fichier .env
titre('2. Configuration (.env)');
$envPath = $racine . '/.env';
if (!is_file($envPath)) {
    warn('.env introuvable : les valeurs par defaut sont utilisees (127.0.0.1, root, sans mot de passe)', 'Lance : copy .env.example .env');
} else {
    ok('.env trouve');
}
require $racine . '/src/config.php';
echo '  [INFO]    DB_HOST=' . env('DB_HOST', '127.0.0.1') . ' DB_PORT=' . env('DB_PORT', '3306')
    . ' DB_NAME=' . env('DB_NAME', 'stageconnect') . ' DB_USER=' . env('DB_USER', 'root')
    . ' DB_PASS=' . (env('DB_PASS', '') === '' ? '(vide)' : '(renseigne)') . "\n";

// 3. Serveur MySQL
titre('3. Connexion MySQL');
$host = env('DB_HOST', '127.0.0.1');
$port = (int) env('DB_PORT', '3306');
$sock = @fsockopen($host, $port, $errno, $errstr, 2);
if (!$sock) {
    ko("Rien n'ecoute sur $host:$port ($errstr)", 'Demarre MySQL dans le XAMPP Control Panel (bouton Start)');
    echo "\nArret : sans MySQL, les tests suivants sont impossibles.\n";
    exit(1);
}
fclose($sock);
ok("MySQL repond sur $host:$port");

$opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
try {
    $serveur = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", env('DB_USER', 'root'), env('DB_PASS', ''), $opts);
    ok('identifiants MySQL acceptes (utilisateur ' . env('DB_USER', 'root') . ')');
} catch (PDOException $e) {
    ko('connexion refusee : ' . $e->getMessage(), 'Verifie DB_USER et DB_PASS dans .env');
    exit(1);
}

// 4. Base et tables
titre('4. Base de donnees');
$nomBase = env('DB_NAME', 'stageconnect');
$existe = $serveur->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
$existe->execute([$nomBase]);
if (!(int) $existe->fetchColumn()) {
    ko("la base '$nomBase' n'existe pas", 'Importe database/schema.sql ou database/demo.sql dans phpMyAdmin, ou lance : php database/install.php');
    exit(1);
}
ok("base '$nomBase' presente");

$pdo = new PDO("mysql:host=$host;port=$port;dbname=$nomBase;charset=utf8mb4", env('DB_USER', 'root'), env('DB_PASS', ''), $opts);
$compte = [];
foreach (['utilisateur', 'profil_etudiant', 'entreprise', 'offre', 'candidature'] as $table) {
    try {
        $compte[$table] = (int) $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        ok(sprintf('table %-16s %d ligne(s)', $table, $compte[$table]));
    } catch (PDOException $e) {
        ko("table $table absente", 'Reimporte database/schema.sql');
    }
}
if ($erreurs) {
    echo "\nArret : le schema est incomplet.\n";
    exit(1);
}

// 5. Donnees
titre('5. Donnees');
$roles = $pdo->query('SELECT role, COUNT(*) AS n FROM utilisateur GROUP BY role')->fetchAll();
foreach ($roles as $r) {
    echo "  [INFO]    {$r['role']} : {$r['n']}\n";
}
$admins = (int) $pdo->query("SELECT COUNT(*) FROM utilisateur WHERE role = 'admin'")->fetchColumn();
$admins > 0 ? ok("$admins compte(s) admin") : ko('aucun compte admin', 'Lance : php database/create_admin.php admin@stageconnect.ci MotDePasse123');

$actives = (int) $pdo->query("SELECT COUNT(*) FROM offre WHERE statut = 'active' AND date_limite >= CURDATE()")->fetchColumn();
echo "  [INFO]    offres visibles sur l'accueil : $actives sur {$compte['offre']}\n";
if ($compte['offre'] > 0 && $actives === 0) {
    warn("toutes les offres sont cloturees ou expirees, l'accueil sera vide", 'Cree une offre avec une date limite future');
}

$sansProfil = (int) $pdo->query(
    "SELECT COUNT(*) FROM utilisateur u LEFT JOIN profil_etudiant p ON p.id_utilisateur = u.id
     WHERE u.role = 'etudiant' AND p.id_utilisateur IS NULL"
)->fetchColumn();
$sansProfil ? ko("$sansProfil etudiant(s) sans profil_etudiant (ils ne peuvent pas postuler)") : ok('chaque etudiant a un profil');

$sansEntreprise = (int) $pdo->query(
    "SELECT COUNT(*) FROM utilisateur u LEFT JOIN entreprise e ON e.id_utilisateur = u.id
     WHERE u.role = 'entreprise' AND e.id_utilisateur IS NULL"
)->fetchColumn();
$sansEntreprise ? ko("$sansEntreprise entreprise(s) sans ligne dans la table entreprise (elles ne peuvent pas publier)") : ok('chaque entreprise a sa fiche');

$mdpClair = (int) $pdo->query("SELECT COUNT(*) FROM utilisateur WHERE mot_de_passe NOT LIKE '\$2y\$%' AND mot_de_passe NOT LIKE '\$argon2%'")->fetchColumn();
$mdpClair ? ko("$mdpClair mot(s) de passe non hache(s) : la connexion echouera pour ces comptes", 'Recree ces comptes via le site') : ok('tous les mots de passe sont haches');

// 6. Dossier des CV
titre('6. Dossier des CV (uploads/cv)');
$dossier = $racine . '/uploads/cv';
if (!is_dir($dossier)) {
    warn('dossier uploads/cv absent', 'Il sera cree au premier depot de CV');
} else {
    is_writable($dossier) ? ok('dossier accessible en ecriture') : ko('dossier non accessible en ecriture', "Clic droit sur le dossier > Proprietes > decoche 'Lecture seule'");
    $fichiers = glob($dossier . '/*.pdf') ?: [];
    echo '  [INFO]    ' . count($fichiers) . " fichier(s) PDF\n";
    $manquants = 0;
    foreach ($pdo->query('SELECT id, cv_fichier FROM candidature') as $c) {
        if (!is_file($dossier . '/' . basename($c['cv_fichier']))) {
            $manquants++;
            echo "            candidature #{$c['id']} : fichier {$c['cv_fichier']} manquant\n";
        }
    }
    $manquants ? warn("$manquants CV introuvable(s) : le bouton 'Voir' affichera 'Fichier manquant'", 'Copie les PDF de demo dans uploads/cv') : ok('tous les CV references existent');
}

// 7. Test de connexion (optionnel)
if ($argc >= 3) {
    titre('7. Test de connexion pour ' . $argv[1]);
    $stmt = $pdo->prepare('SELECT * FROM utilisateur WHERE email = ?');
    $stmt->execute([trim($argv[1])]);
    $u = $stmt->fetch();
    if (!$u) {
        ko('aucun utilisateur avec cet email', 'Liste des emails : mysql -u root -e "SELECT email, role FROM ' . $nomBase . '.utilisateur;"');
    } else {
        ok("utilisateur trouve (id {$u['id']}, role {$u['role']})");
        password_verify($argv[2], $u['mot_de_passe'])
            ? ok('mot de passe correct : la connexion doit fonctionner')
            : ko('mot de passe incorrect pour ce compte', 'Verifie majuscules/minuscules ou recree le compte');
    }
} else {
    echo "\n  Astuce : php database/debug.php email motdepasse  teste aussi une connexion.\n";
}

titre('RESUME');
echo "  $erreurs erreur(s), $alertes alerte(s)\n";
echo $erreurs === 0 ? "  Tout est en ordre. Lance : php -S localhost:8000 -t public\n" : "  Corrige les erreurs ci-dessus puis relance ce script.\n";
exit($erreurs === 0 ? 0 : 1);
