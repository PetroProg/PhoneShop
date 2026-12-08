<?php
require_once __DIR__ . '/../security.php';

function currentUserLogin(): ?string
{
    return $_SESSION['login'] ?? null;
}

function getCurrentClientId(PDO $db): ?int
{
    $login = currentUserLogin();
    if ($login === null) {
        return null;
    }

    if (empty($_SESSION['client_id'])) {
        $stmt = $db->prepare("SELECT client_id FROM t_client WHERE login = ?");
        $stmt->execute([$login]);
        $clientId = $stmt->fetchColumn();
        $_SESSION['client_id'] = $clientId !== false ? (int)$clientId : null;
    }

    return $_SESSION['client_id'] !== null ? (int)$_SESSION['client_id'] : null;
}

function getCurrentPrivilege(PDO $db): ?int
{
    $login = currentUserLogin();
    if ($login === null) {
        return null;
    }

    $stmt = $db->prepare("SELECT privilege_fk FROM t_client WHERE login = ?");
    $stmt->execute([$login]);
    $privilege = $stmt->fetchColumn();

    return $privilege !== false ? (int)$privilege : null;
}

function requireAdmin(PDO $db): void
{
    if (getCurrentPrivilege($db) !== 3) {
        header("Location: error.php");
        exit;
    }
}

function redirectAdminToDashboard(PDO $db): void
{
    $privilege = getCurrentPrivilege($db);
    if ($privilege !== null && $privilege >= 3) {
        header("Location: dashboard-adm.php");
        exit;
    }
}
