<?php
require_once __DIR__ . '/security.php';

// Remove legacy insecure auth cookie if present in the client's browser.
if (isset($_COOKIE['utilisateur'])) {
    setcookie('utilisateur', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE['utilisateur']);
}
