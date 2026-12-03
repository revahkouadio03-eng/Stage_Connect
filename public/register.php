<?php

require __DIR__ . '/../src/bootstrap.php';

$title = 'Inscription';
$layout = 'auth';
$errors = [];
$old = $_POST;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $role = $_POST['role'] ?? '';
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $ville = trim($_POST['ville'] ?? '');

    if (!in_array($role, ['etudiant', 'entreprise'], true)) {
        $errors[] = 'Choisis un profil.';
    }
    if ($nom === '') {
        $errors[] = 'Le nom est obligatoire.';
    }
    if (mb_strlen($nom) > 100 || mb_strlen($email) > 150 || mb_strlen($ville) > 100) {
        $errors[] = 'Le nom, l\'email ou la ville est trop long.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email invalide.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }
    if (!$errors) {
        $check = db()->prepare('SELECT id FROM utilisateur WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'Cet email est déjà utilisé.';
        }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO utilisateur (nom, email, mot_de_passe, role) VALUES (?, ?, ?, ?)')
            ->execute([$nom, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        $id = (int) $pdo->lastInsertId();

        if ($role === 'etudiant') {
            $pdo->prepare('INSERT INTO profil_etudiant (id_utilisateur, filiere, niveau, ville) VALUES (?, ?, ?, ?)')
                ->execute([$id, trim($_POST['filiere'] ?? ''), trim($_POST['niveau'] ?? ''), $ville]);
        } else {
            $pdo->prepare('INSERT INTO entreprise (id_utilisateur, secteur, ville, description) VALUES (?, ?, ?, ?)')
                ->execute([$id, trim($_POST['secteur'] ?? ''), $ville, trim($_POST['description'] ?? '')]);
        }
        $pdo->commit();

        login_user(['id' => $id, 'nom' => $nom, 'email' => $email, 'role' => $role]);
        flash('Bienvenue sur StageConnect !');
        redirect(home_for($role));
    }
}

require __DIR__ . '/../src/layout/header.php';
$roleActuel = $old['role'] ?? 'etudiant';
?>
<div class="auth">
    <section class="auth-side" aria-label="Présentation">
        <h1>Rejoins StageConnect.</h1>
        <p>Étudiants et entreprises se retrouvent au même endroit, avec un suivi clair de chaque candidature.</p>
        <div class="mini-track" aria-hidden="true">
            <div class="mini-step"><span class="mini-dot"><?= icon('users', 16) ?></span>Crée ton compte</div>
            <div class="mini-step"><span class="mini-dot"><?= icon('briefcase', 16) ?></span>Publie ou postule</div>
            <div class="mini-step"><span class="mini-dot"><?= icon('check', 16) ?></span>Décroche le stage</div>
        </div>
    </section>
    <section class="auth-main">
        <div class="auth-card">
            <h2>Créer un compte</h2>
            <p class="lead-s">Choisis ton profil, le reste du formulaire s'adapte.</p>
            <?php foreach ($errors as $err) : ?>
                <div class="alert alert-danger py-2" role="alert"><?= e($err) ?></div>
            <?php endforeach; ?>
            <form method="post" data-loading="Création du compte…">
                <?= csrf_field() ?>
                <div class="role-cards" role="radiogroup" aria-label="Type de compte">
                    <div class="role-card">
                        <input type="radio" name="role" id="r1" value="etudiant" data-bloc <?= $roleActuel === 'etudiant' ? 'checked' : '' ?>>
                        <label for="r1"><?= icon('users', 22) ?><b>Je suis étudiant</b><small>Je cherche un stage</small></label>
                    </div>
                    <div class="role-card">
                        <input type="radio" name="role" id="r2" value="entreprise" data-bloc <?= $roleActuel === 'entreprise' ? 'checked' : '' ?>>
                        <label for="r2"><?= icon('building', 22) ?><b>Je suis une entreprise</b><small>Je publie des offres</small></label>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="nom">Nom (ou nom de l'entreprise)</label>
                    <input class="form-control" id="nom" name="nom" maxlength="100" autocomplete="name"
                           value="<?= e($old['nom'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" id="email" type="email" name="email" maxlength="150" autocomplete="email"
                           value="<?= e($old['email'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Mot de passe</label>
                    <div class="input-group-pw">
                        <input class="form-control" id="password" type="password" name="password" minlength="8"
                               autocomplete="new-password" data-strength="force" required>
                        <button type="button" class="pw-toggle" data-toggle-password="password" aria-pressed="false">Afficher</button>
                    </div>
                    <div>
                        <div class="strength" id="force" data-level="0"><i></i><i></i><i></i><i></i></div>
                        <div class="strength-label" aria-live="polite"></div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="ville">Ville</label>
                    <input class="form-control" id="ville" name="ville" maxlength="100" value="<?= e($old['ville'] ?? '') ?>">
                </div>

                <div data-role-bloc="etudiant" class="<?= $roleActuel === 'etudiant' ? '' : 'd-none' ?>">
                    <div class="row g-3 mb-3">
                        <div class="col-sm-7">
                            <label class="form-label" for="filiere">Filière</label>
                            <input class="form-control" id="filiere" name="filiere" maxlength="100" placeholder="MIAGE"
                                   value="<?= e($old['filiere'] ?? '') ?>">
                        </div>
                        <div class="col-sm-5">
                            <label class="form-label" for="niveau">Niveau</label>
                            <input class="form-control" id="niveau" name="niveau" maxlength="50" placeholder="Licence 2"
                                   value="<?= e($old['niveau'] ?? '') ?>">
                        </div>
                    </div>
                </div>
                <div data-role-bloc="entreprise" class="<?= $roleActuel === 'entreprise' ? '' : 'd-none' ?>">
                    <div class="mb-3">
                        <label class="form-label" for="secteur">Secteur d'activité</label>
                        <input class="form-control" id="secteur" name="secteur" maxlength="100" value="<?= e($old['secteur'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="description">Présentation</label>
                        <textarea class="form-control" id="description" name="description" rows="3" maxlength="1000"
                                  data-counter="1000"><?= e($old['description'] ?? '') ?></textarea>
                    </div>
                </div>

                <button class="btn btn-primary w-100 py-2 mt-2" type="submit"><span class="btn-text">Créer mon compte</span></button>
            </form>
            <p class="text-center mt-4 mb-0 text-muted">Déjà inscrit ? <a class="fw-semibold" href="/login.php">Connecte-toi</a></p>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
