<?php

require __DIR__ . '/../src/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT o.*, u.nom AS entreprise, e.secteur
     FROM offre o
     JOIN utilisateur u ON u.id = o.id_entreprise
     JOIN entreprise e ON e.id_utilisateur = o.id_entreprise
     WHERE o.id = ?'
);
$stmt->execute([$id]);
$offre = $stmt->fetch();

if (!$offre) {
    http_response_code(404);
    exit('Offre introuvable.');
}

$title = $offre['titre'];
$layout = 'standard';
$user = current_user();
$ouverte = $offre['statut'] === 'active' && $offre['date_limite'] >= date('Y-m-d');
$errors = [];
$dejaPostule = false;

if ($user && $user['role'] === 'etudiant') {
    $check = db()->prepare('SELECT id FROM candidature WHERE id_offre = ? AND id_etudiant = ?');
    $check->execute([$id, $user['id']]);
    $dejaPostule = (bool) $check->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = require_login('etudiant');
    csrf_check();
    $file = $_FILES['cv'] ?? null;

    if (!$ouverte) {
        $errors[] = 'Cette offre est fermée.';
    }
    if ($dejaPostule) {
        $errors[] = 'Tu as déjà postulé à cette offre.';
    }
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Ajoute ton CV au format PDF.';
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        $errors[] = 'Le CV ne doit pas dépasser 2 Mo.';
    } elseif ((new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) !== 'application/pdf') {
        $errors[] = 'Le CV doit être un fichier PDF.';
    }

    if (!$errors) {
        $dossier = __DIR__ . '/../uploads/cv';
        if (!is_dir($dossier)) {
            mkdir($dossier, 0775, true);
        }
        $nomFichier = bin2hex(random_bytes(16)) . '.pdf';
        if (!move_uploaded_file($file['tmp_name'], $dossier . '/' . $nomFichier)) {
            $errors[] = "Impossible d'enregistrer le CV (dossier uploads/cv non accessible en écriture).";
        }
    }

    if (!$errors) {
        try {
            db()->prepare('INSERT INTO candidature (id_offre, id_etudiant, cv_fichier, message) VALUES (?, ?, ?, ?)')
                ->execute([$id, $user['id'], $nomFichier, mb_substr(trim($_POST['message'] ?? ''), 0, 1000)]);
            flash('Candidature envoyée !');
            redirect('/student/candidatures.php');
        } catch (PDOException $ex) {
            // Double envoi (double clic) : la contrainte UNIQUE refuse la 2e candidature
            @unlink(__DIR__ . '/../uploads/cv/' . $nomFichier);
            if ($ex->getCode() === '23000') {
                flash('Tu as déjà postulé à cette offre.', 'warning');
                redirect('/student/candidatures.php');
            }
            throw $ex;
        }
    }
}

[$jours, $delaiTexte, $urgent] = delai($offre['date_limite']);
$competences = array_filter(array_map('trim', explode(',', $offre['competences'])));

require __DIR__ . '/../src/layout/header.php';
?>
<a class="crumb" href="/"><?= icon('arrow', 16) ?> Toutes les offres</a>
<div class="row g-4">
    <div class="col-lg-8">
        <article class="surface">
            <div class="offre-hero">
                <?= avatar($offre['entreprise'], 'avatar-lg') ?>
                <div>
                    <h1><?= e($offre['titre']) ?></h1>
                    <div class="text-muted"><?= e($offre['entreprise']) ?><?= $offre['secteur'] ? ' · ' . e($offre['secteur']) : '' ?></div>
                </div>
            </div>
            <div class="facts">
                <div class="fact"><small>Lieu</small><b><?= e($offre['lieu']) ?></b></div>
                <div class="fact"><small>Mode</small><b><?= e(MODES[$offre['mode']]) ?></b></div>
                <div class="fact"><small>Durée</small><b><?= (int) $offre['duree_mois'] ?> mois</b></div>
                <div class="fact"><small>Date limite</small><b><?= date('d/m/Y', strtotime($offre['date_limite'])) ?></b></div>
            </div>
            <h2 class="h5">Mission</h2>
            <p class="prose"><?= nl2br(e($offre['description'])) ?></p>
            <?php if ($competences) : ?>
                <h2 class="h5 mt-4">Compétences recherchées</h2>
                <div class="tags">
                    <?php foreach ($competences as $c) : ?>
                        <span class="tag"><?= e($c) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>
    </div>

    <div class="col-lg-4">
        <aside class="surface side-sticky">
            <div class="apply-title">
                <h2>Postuler</h2>
                <?php if ($ouverte) : ?>
                    <span class="pill<?= $urgent ? ' is-urgent' : '' ?>"><?= icon('clock', 14) ?><?= e($delaiTexte) ?></span>
                <?php else : ?>
                    <span class="pill is-closed">Offre fermée</span>
                <?php endif; ?>
            </div>

            <?php foreach ($errors as $err) : ?>
                <div class="alert alert-danger py-2"><?= e($err) ?></div>
            <?php endforeach; ?>

            <?php if (!$user) : ?>
                <p class="text-muted">Connecte-toi avec un compte étudiant pour envoyer ta candidature.</p>
                <a class="btn btn-primary w-100 mb-2" href="/login.php">Se connecter</a>
                <a class="btn btn-outline-ink w-100" href="/register.php">Créer un compte</a>
            <?php elseif ($user['role'] !== 'etudiant') : ?>
                <p class="text-muted mb-0">Seuls les comptes étudiants peuvent postuler.</p>
            <?php elseif (!$ouverte) : ?>
                <p class="text-muted mb-0">Cette offre n'accepte plus de candidatures.</p>
            <?php elseif ($dejaPostule) : ?>
                <div class="alert alert-info mb-3">Tu as déjà postulé à cette offre.</div>
                <a class="btn btn-primary w-100" href="/student/candidatures.php">Suivre ma candidature</a>
            <?php else : ?>
                <form method="post" enctype="multipart/form-data" data-loading="Envoi en cours…">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="cv">Ton CV</label>
                        <label class="dropzone" for="cv">
                            <input id="cv" type="file" name="cv" accept="application/pdf,.pdf" required>
                            <span class="dropzone-empty">
                                <span class="dropzone-icon"><?= icon('upload', 28) ?></span>
                                <strong>Glisse ton PDF ici</strong>
                                <small>ou clique pour le choisir · 2 Mo maximum</small>
                            </span>
                            <span class="dropzone-file">
                                <span class="file-badge"><?= icon('file', 20) ?></span>
                                <span><span class="file-name d-block"></span><span class="file-size"></span></span>
                                <button type="button" class="file-remove" aria-label="Retirer le fichier"><?= icon('x', 16) ?></button>
                            </span>
                        </label>
                        <div class="dropzone-error" role="alert"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="message">Message <span class="text-muted fw-normal">(facultatif)</span></label>
                        <textarea class="form-control" id="message" name="message" rows="4" maxlength="1000" data-counter="1000"
                                  placeholder="Présente-toi en deux lignes."></textarea>
                    </div>
                    <button class="btn btn-accent w-100 btn-icon justify-content-center" type="submit">
                        <span class="btn-text">Envoyer ma candidature</span>
                    </button>
                </form>
            <?php endif; ?>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
