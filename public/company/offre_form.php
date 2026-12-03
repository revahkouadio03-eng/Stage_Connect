<?php

require __DIR__ . '/../../src/bootstrap.php';

$user = require_login('entreprise');
$errors = [];

// Mode modification : ?id=X (l'offre doit appartenir à l'entreprise connectée)
$idOffre = (int) ($_GET['id'] ?? 0);
$existante = null;
if ($idOffre > 0) {
    $stmt = db()->prepare('SELECT * FROM offre WHERE id = ? AND id_entreprise = ?');
    $stmt->execute([$idOffre, $user['id']]);
    $existante = $stmt->fetch();
    if (!$existante) {
        http_response_code(404);
        exit('Offre introuvable.');
    }
}
$title = $existante ? "Modifier l'offre" : 'Publier une offre';
$old = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : ($existante ?: []);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $lieu = trim($_POST['lieu'] ?? '');
    $mode = $_POST['mode'] ?? '';
    $duree = (int) ($_POST['duree_mois'] ?? 0);
    $competences = trim($_POST['competences'] ?? '');
    $dateLimite = $_POST['date_limite'] ?? '';

    if ($titre === '' || $description === '' || $lieu === '') {
        $errors[] = 'Titre, description et lieu sont obligatoires.';
    }
    if (mb_strlen($titre) > 150 || mb_strlen($lieu) > 100 || mb_strlen($competences) > 255 || mb_strlen($description) > 3000) {
        $errors[] = 'Un des champs dépasse la longueur autorisée.';
    }
    if (!isset(MODES[$mode])) {
        $errors[] = 'Mode invalide.';
    }
    if ($duree < 1 || $duree > 12) {
        $errors[] = 'La durée doit être comprise entre 1 et 12 mois.';
    }
    $dateInchangee = $existante && $dateLimite === $existante['date_limite'];
    $dateValide = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateLimite) && strtotime($dateLimite) !== false;
    if (!$dateValide) {
        $errors[] = 'Date limite invalide.';
    } elseif (!$dateInchangee && $dateLimite < date('Y-m-d')) {
        $errors[] = 'La date limite doit être dans le futur.';
    }

    if (!$errors) {
        if ($existante) {
            db()->prepare(
                'UPDATE offre SET titre = ?, description = ?, lieu = ?, mode = ?, duree_mois = ?,
                 competences = ?, date_limite = ? WHERE id = ? AND id_entreprise = ?'
            )->execute([$titre, $description, $lieu, $mode, $duree, $competences, $dateLimite, $idOffre, $user['id']]);
            flash('Offre modifiée.');
        } else {
            db()->prepare(
                'INSERT INTO offre (id_entreprise, titre, description, lieu, mode, duree_mois, competences, date_limite)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$user['id'], $titre, $description, $lieu, $mode, $duree, $competences, $dateLimite]);
            flash('Offre publiée !');
        }
        redirect('/company/dashboard.php');
    }
}

require __DIR__ . '/../../src/layout/header.php';
$modeActuel = $old['mode'] ?? 'sur_site';
?>
<a class="crumb" href="/company/dashboard.php"><?= icon('arrow', 16) ?> Mes offres</a>
<div class="form-card">
    <div class="page-head">
        <div>
            <h1><?= $existante ? "Modifier l'offre" : 'Publier une offre' ?></h1>
            <p><?= $existante ? 'Tes changements sont visibles tout de suite par les étudiants.' : 'Décris le stage : plus c\'est précis, plus les candidatures sont pertinentes.' ?></p>
        </div>
    </div>
    <div class="surface">
        <?php foreach ($errors as $err) : ?>
            <div class="alert alert-danger py-2" role="alert"><?= e($err) ?></div>
        <?php endforeach; ?>
        <form method="post" data-loading="Enregistrement…">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="titre">Titre du stage</label>
                <input class="form-control" id="titre" name="titre" maxlength="150" data-counter="150"
                       placeholder="Stagiaire développeur web PHP" value="<?= e($old['titre'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="description">Description</label>
                <textarea class="form-control" id="description" name="description" rows="6" maxlength="3000" data-counter="3000"
                          placeholder="Missions, outils utilisés, profil recherché…" required><?= e($old['description'] ?? '') ?></textarea>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label" for="lieu">Lieu</label>
                    <input class="form-control" id="lieu" name="lieu" maxlength="100" placeholder="Abidjan" value="<?= e($old['lieu'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="mode">Mode</label>
                    <select class="form-select" id="mode" name="mode">
                        <?php foreach (MODES as $key => $label) : ?>
                            <option value="<?= $key ?>" <?= $modeActuel === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="duree_mois">Durée (en mois)</label>
                    <input class="form-control" id="duree_mois" type="number" min="1" max="12" name="duree_mois"
                           value="<?= e((string) ($old['duree_mois'] ?? '3')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="date_limite">Date limite de candidature</label>
                    <input class="form-control" id="date_limite" type="date" name="date_limite"
                           min="<?= $existante ? '' : date('Y-m-d') ?>" value="<?= e($old['date_limite'] ?? '') ?>" required>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="competences">Compétences recherchées</label>
                <input class="form-control" id="competences" name="competences" maxlength="255" data-chips="apercu-competences"
                       placeholder="PHP, MySQL, Bootstrap" value="<?= e($old['competences'] ?? '') ?>" aria-describedby="aide-competences">
                <div class="field-hint mt-1" id="aide-competences">Sépare-les par des virgules, elles s'affichent en pastilles.</div>
                <div class="chips-preview" id="apercu-competences" aria-live="polite"></div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <button class="btn btn-primary px-4" type="submit"><span class="btn-text"><?= $existante ? 'Enregistrer les changements' : 'Publier l\'offre' ?></span></button>
                <a class="btn btn-outline-ink" href="/company/dashboard.php">Annuler</a>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../../src/layout/footer.php'; ?>
