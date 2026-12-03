<?php

require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$stmt = db()->prepare(
    'SELECT c.cv_fichier, c.id_etudiant, o.id_entreprise
     FROM candidature c JOIN offre o ON o.id = c.id_offre
     WHERE c.id = ?'
);
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$c = $stmt->fetch();

if (!$c) {
    http_response_code(404);
    exit('Introuvable.');
}

$autorise = $user['role'] === 'admin'
    || ($user['role'] === 'etudiant' && (int) $c['id_etudiant'] === $user['id'])
    || ($user['role'] === 'entreprise' && (int) $c['id_entreprise'] === $user['id']);

if (!$autorise) {
    http_response_code(403);
    exit('Accès refusé.');
}

$path = realpath(__DIR__ . '/../uploads/cv/' . basename($c['cv_fichier']));
if (!$path) {
    http_response_code(404);
    exit('Fichier manquant.');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="cv.pdf"');
readfile($path);
