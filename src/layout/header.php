<?php
$user = current_user();
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// $layout : 'standard' (défaut), 'hero' (accueil, pleine largeur) ou 'auth' (connexion / inscription)
$layout = $layout ?? 'standard';
$page = $_SERVER['SCRIPT_NAME'] ?? '';
$actif = static fn(string $chemin): string => $page === $chemin ? ' active' : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0e5a43">
    <title><?= e($title ?? 'StageConnect') ?> – StageConnect</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%230e5a43'/%3E%3Ccircle cx='21' cy='11' r='5' fill='%23f28c00'/%3E%3Cpath d='M7 24l7-8 4 4 7-7' stroke='%23fff' stroke-width='2.5' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script>try{var t=localStorage.getItem('sc-theme')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light');document.documentElement.setAttribute('data-theme',t)}catch(e){}</script>
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body class="layout-<?= e($layout) ?>">
<a class="skip-link" href="#contenu">Aller au contenu</a>
<nav class="navbar navbar-expand-lg sc-navbar" id="navbar">
    <div class="container">
        <a class="navbar-brand" href="/">
            <span class="brand-mark" aria-hidden="true"></span>StageConnect
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"
                aria-controls="nav" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <li class="nav-item"><a class="nav-link<?= $actif('/index.php') . $actif('/') ?>" href="/">Offres</a></li>
                <?php if ($user && $user['role'] === 'etudiant') : ?>
                    <li class="nav-item"><a class="nav-link<?= $actif('/student/candidatures.php') ?>" href="/student/candidatures.php">Mes candidatures</a></li>
                <?php elseif ($user && $user['role'] === 'entreprise') : ?>
                    <li class="nav-item"><a class="nav-link<?= $actif('/company/dashboard.php') ?>" href="/company/dashboard.php">Mes offres</a></li>
                    <li class="nav-item"><a class="nav-link<?= $actif('/company/offre_form.php') ?>" href="/company/offre_form.php">Publier une offre</a></li>
                <?php elseif ($user && $user['role'] === 'admin') : ?>
                    <li class="nav-item"><a class="nav-link<?= $actif('/admin/dashboard.php') ?>" href="/admin/dashboard.php">Administration</a></li>
                <?php endif; ?>
                <li class="nav-item ms-lg-1">
                    <button type="button" class="theme-toggle" id="theme-toggle" aria-label="Changer de thème">
                        <span class="i-moon"><?= icon('moon', 18) ?></span><span class="i-sun"><?= icon('sun', 18) ?></span>
                    </button>
                </li>
                <?php if ($user) : ?>
                    <li class="nav-item d-flex align-items-center gap-2 ms-lg-2 nav-user">
                        <?= avatar($user['nom'], 'avatar-sm') ?>
                        <span class="nav-user-name"><?= e($user['nom']) ?></span>
                    </li>
                    <li class="nav-item ms-lg-2"><a class="btn btn-sm btn-outline-ink" href="/logout.php">Déconnexion</a></li>
                <?php else : ?>
                    <li class="nav-item"><a class="nav-link<?= $actif('/login.php') ?>" href="/login.php">Connexion</a></li>
                    <li class="nav-item ms-lg-2"><a class="btn btn-sm btn-accent" href="/register.php">Créer un compte</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="toast-stack" id="toasts" aria-live="polite" aria-atomic="false">
    <?php if ($flash) : ?>
        <div class="sc-toast sc-toast-<?= e($flash['type']) ?>" role="status">
            <span class="sc-toast-icon"><?= icon($flash['type'] === 'success' ? 'check' : 'x', 16) ?></span>
            <span class="sc-toast-text"><?= e($flash['message']) ?></span>
            <button type="button" class="sc-toast-close" aria-label="Fermer"><?= icon('x', 14) ?></button>
        </div>
    <?php endif; ?>
</div>

<main id="contenu"<?= $layout === 'standard' ? ' class="container page"' : '' ?>>
