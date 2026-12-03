<?php

require __DIR__ . '/../src/bootstrap.php';

if ($argc < 3) {
    exit("Usage : php database/create_admin.php email motdepasse\n");
}

[$email, $password] = [trim($argv[1]), $argv[2]];

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    exit("Email invalide ou mot de passe trop court (8 caractères min.).\n");
}

$check = db()->prepare('SELECT id FROM utilisateur WHERE email = ?');
$check->execute([$email]);
if ($check->fetch()) {
    exit("Cet email existe déjà.\n");
}

db()->prepare(
    "INSERT INTO utilisateur (nom, email, mot_de_passe, role) VALUES ('Administrateur', ?, ?, 'admin')"
)->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);

echo "Administrateur créé.\n";
