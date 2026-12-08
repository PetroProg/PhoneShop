<?php
require_once __DIR__ . '/security.php';
require_once 'db.php';

require_valid_csrf();

if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}

$produit_id = filter_input(INPUT_POST, 'produit_id', FILTER_VALIDATE_INT);

if ($produit_id && $produit_id > 0) {
    $login = $_SESSION['login'];

    $sql_panier = "SELECT p.panier_id
                   FROM t_panier p
                   INNER JOIN t_client c ON p.client_fk = c.client_id
                   WHERE c.login = ? AND p.statut = 1
                   ORDER BY p.panier_id DESC LIMIT 1";

    $stmt_panier = $db->prepare($sql_panier);
    $stmt_panier->execute([$login]);
    $panier_id = $stmt_panier->fetchColumn();

    if ($panier_id) {
        $sql_delete = "DELETE FROM t_produit_panier
                       WHERE produit_fk = ? AND panier_fk = ?";
        $stmt_delete = $db->prepare($sql_delete);
        $stmt_delete->execute([$produit_id, $panier_id]);
    }

    if (isset($_SESSION['cart'])) {
        $key = array_search($produit_id, $_SESSION['cart']);
        if ($key !== false) {
            unset($_SESSION['cart'][$key]);
            $_SESSION['cart'] = array_values($_SESSION['cart']);
        }
    }
    header('Location: panier.php');
    exit();
}

header('Location: index.php');
exit();
