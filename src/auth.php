<?php

declare(strict_types=1);

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'nom' => $user['nom'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
}

function require_login(?string $role = null): array
{
    $user = current_user();
    if ($user === null) {
        flash('Connecte-toi pour continuer.', 'warning');
        redirect('/login.php');
    }
    if ($role !== null && $user['role'] !== $role) {
        http_response_code(403);
        exit('Accès refusé.');
    }
    return $user;
}

function home_for(string $role): string
{
    return match ($role) {
        'entreprise' => '/company/dashboard.php',
        'admin' => '/admin/dashboard.php',
        default => '/',
    };
}
