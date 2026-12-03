<?php

// Installation en une commande (XAMPP) : crée la base, les tables et l'admin.
// Usage : php database/install.php [email] [motdepasse]

require __DIR__ . '/../src/config.php';

$email = $argv[1] ?? 'admin@stageconnect.ci';
$password = $argv[2] ?? 'MotDePasse123';

$dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', env('DB_HOST', '127.0.0.1'), env('DB_PORT', '3306'));
try {
    $pdo = new PDO($dsn, env('DB_USER', 'root'), env('DB_PASS', ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    exit("Connexion MySQL impossible : démarre MySQL dans XAMPP. (" . $e->getMessage() . ")\n");
}

$pdo->exec((string) file_get_contents(__DIR__ . '/schema.sql'));
echo "Base et tables créées.\n";

$pdo->exec('USE ' . preg_replace('/\W/', '', env('DB_NAME', 'stageconnect')));
$check = $pdo->prepare('SELECT id FROM utilisateur WHERE email = ?');
$check->execute([$email]);
if ($check->fetch()) {
    exit("Admin déjà existant ($email).\n");
}
$pdo->prepare("INSERT INTO utilisateur (nom, email, mot_de_passe, role) VALUES ('Administrateur', ?, ?, 'admin')")
    ->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
echo "Administrateur créé : $email / $password\n";
