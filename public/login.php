<?php

require __DIR__ . '/../src/bootstrap.php';

$title = 'Connexion';
$layout = 'auth';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $stmt = db()->prepare('SELECT * FROM utilisateur WHERE email = ?');
    $stmt->execute([trim($_POST['email'] ?? '')]);
    $user = $stmt->fetch();

    if ($user && password_verify($_POST['password'] ?? '', $user['mot_de_passe'])) {
        login_user($user);
        redirect(home_for($user['role']));
    }
    $error = 'Email ou mot de passe incorrect.';
}

require __DIR__ . '/../src/layout/header.php';
?>
<div class="auth">
    <section class="auth-side" aria-label="Présentation">
        <h1>Ton prochain stage commence ici.</h1>
        <p>Une seule plateforme pour trouver une offre, postuler et suivre la réponse de l'entreprise.</p>
        <div class="mini-track" aria-hidden="true">
            <div class="mini-step"><span class="mini-dot"><?= icon('search', 16) ?></span>Trouve une offre</div>
            <div class="mini-step"><span class="mini-dot"><?= icon('upload', 16) ?></span>Envoie ton CV</div>
            <div class="mini-step"><span class="mini-dot"><?= icon('check', 16) ?></span>Suis la réponse</div>
        </div>
    </section>
    <section class="auth-main">
        <div class="auth-card">
            <h2>Connexion</h2>
            <p class="lead-s">Content de te revoir. Entre tes identifiants pour continuer.</p>
            <?php if ($error) : ?>
                <div class="alert alert-danger py-2" role="alert"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="post" data-loading="Connexion…">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" id="email" type="email" name="email" autocomplete="email"
                           value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Mot de passe</label>
                    <div class="input-group-pw">
                        <input class="form-control" id="password" type="password" name="password" autocomplete="current-password" required>
                        <button type="button" class="pw-toggle" data-toggle-password="password" aria-pressed="false">Afficher</button>
                    </div>
                </div>
                <button class="btn btn-primary w-100 py-2" type="submit"><span class="btn-text">Se connecter</span></button>
            </form>
            <p class="text-center mt-4 mb-0 text-muted">Pas encore de compte ? <a class="fw-semibold" href="/register.php">Crée-le en une minute</a></p>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
