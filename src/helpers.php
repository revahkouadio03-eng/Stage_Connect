<?php

declare(strict_types=1);

const MODES = [
    'sur_site' => 'Sur site',
    'hybride' => 'Hybride',
    'distance' => 'À distance',
];

function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Session expirée, recharge la page.');
    }
}

function statut_label(string $statut): array
{
    return match ($statut) {
        'envoyee' => ['Envoyée', 'secondary'],
        'en_cours' => ["En cours d'examen", 'warning'],
        'acceptee' => ['Acceptée', 'success'],
        'refusee' => ['Refusée', 'danger'],
        default => [$statut, 'light'],
    };
}

/**
 * Icône SVG en ligne (style trait, hérite de la couleur du texte).
 */
function icon(string $name, int $size = 18): string
{
    $paths = [
        'search' => '<circle cx="11" cy="11" r="7.5"/><path d="m21 21-4.3-4.3"/>',
        'pin' => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'clock' => '<circle cx="12" cy="12" r="9.5"/><path d="M12 6.5V12l3.5 2"/>',
        'briefcase' => '<rect x="2.5" y="7" width="19" height="13.5" rx="2"/><path d="M16 7V4.5a1.5 1.5 0 0 0-1.5-1.5h-5A1.5 1.5 0 0 0 8 4.5V7"/>',
        'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'check' => '<path d="m20 6-11 11-5-5"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5M12 3v12"/>',
        'building' => '<rect x="4" y="2.5" width="16" height="19" rx="2"/><path d="M9 21.5v-4h6v4M8.5 7h.01M12 7h.01M15.5 7h.01M8.5 11h.01M12 11h.01M15.5 11h.01"/>',
        'trash' => '<path d="M3 6h18M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6M10 11v6M14 11v6M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'edit' => '<path d="M17 3a2.83 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>',
        'arrow' => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'file' => '<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5Z"/><path d="M14 2v6h6"/>',
        'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11Z"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
    ];
    $d = $paths[$name] ?? '';

    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" '
        . 'stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" '
        . 'aria-hidden="true" focusable="false">' . $d . '</svg>';
}

/**
 * Pastille ronde avec les initiales ; la teinte dépend du nom (toujours la même pour un même nom).
 */
function avatar(string $nom, string $classe = ''): string
{
    $mots = preg_split('/\s+/', trim($nom)) ?: [];
    $initiales = '';
    foreach (array_slice($mots, 0, 2) as $mot) {
        $initiales .= mb_strtoupper(mb_substr($mot, 0, 1));
    }
    $teinte = crc32($nom) % 360;

    return '<span class="avatar ' . e($classe) . '" style="--h:' . $teinte . '" aria-hidden="true">'
        . e($initiales ?: '?') . '</span>';
}

/**
 * Délai avant une date limite : [jours, texte, urgent].
 */
function delai(string $dateLimite): array
{
    $jours = (int) (new DateTime('today'))->diff(new DateTime($dateLimite))->format('%r%a');

    if ($jours < 0) {
        return [$jours, 'Terminée', false];
    }
    if ($jours === 0) {
        return [0, "Dernier jour", true];
    }
    if ($jours === 1) {
        return [1, 'Demain', true];
    }

    return [$jours, 'Encore ' . $jours . ' jours', $jours <= 7];
}

/**
 * Position d'une candidature dans le suivi : 1 = envoyée, 2 = en cours, 3 = décision.
 */
function etape_candidature(string $statut): int
{
    return match ($statut) {
        'en_cours' => 2,
        'acceptee', 'refusee' => 3,
        default => 1,
    };
}
