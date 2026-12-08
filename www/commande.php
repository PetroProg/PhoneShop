<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$items_in_cart = [];
$panier_id = null;
$total = 0;
$login = currentUserLogin();
$client_id = getCurrentClientId($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buttonfinish']) && $client_id) {
    require_valid_csrf();

    try {
        $db->beginTransaction();

        $sql = "UPDATE t_client SET nom = ?, prenom = ?, telephone = ?, rue = ?, localite = ?, npa = ? WHERE client_id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            trim($_POST['surname'] ?? ''),
            trim($_POST['name'] ?? ''),
            trim($_POST['tel'] ?? ''),
            trim($_POST['adresse'] ?? ''),
            trim($_POST['city'] ?? ''),
            trim($_POST['npa'] ?? ''),
            $client_id,
        ]);

        $sql = "SELECT panier_id FROM t_panier WHERE client_fk = ? AND statut = 1 FOR UPDATE";
        $stmt = $db->prepare($sql);
        $stmt->execute([$client_id]);
        $panier_id = $stmt->fetchColumn();

        if (!$panier_id) {
            $db->rollBack();
            header("Location: panier.php");
            exit;
        }

        if (!isset($_POST['quantity']) || !is_array($_POST['quantity']) || empty($_POST['quantity'])) {
            $db->rollBack();
            header("Location: panier.php?error=empty");
            exit;
        }

        $sql_check_item = "SELECT COUNT(*) FROM t_produit_panier WHERE panier_fk = ? AND produit_fk = ?";
        $stmt_check_item = $db->prepare($sql_check_item);

        $sql_check_stock = "SELECT quantite FROM t_produit WHERE produit_id = ? FOR UPDATE";
        $stmt_check_stock = $db->prepare($sql_check_stock);

        $sql_panier = "UPDATE t_produit_panier SET quantite = ? WHERE panier_fk = ? AND produit_fk = ?";
        $stmt_panier = $db->prepare($sql_panier);

        $sql_stock = "UPDATE t_produit SET quantite = quantite - ? WHERE produit_id = ? AND quantite >= ?";
        $stmt_stock = $db->prepare($sql_stock);

        foreach ($_POST['quantity'] as $product_id => $quantity) {
            $pid = filter_var($product_id, FILTER_VALIDATE_INT);
            $qty = filter_var($quantity, FILTER_VALIDATE_INT);

            if ($pid === false || $pid <= 0 || $qty === false || $qty <= 0) {
                throw new RuntimeException('Invalid product or quantity.');
            }

            $stmt_check_item->execute([$panier_id, $pid]);
            if ((int)$stmt_check_item->fetchColumn() === 0) {
                throw new RuntimeException('Product not in cart.');
            }

            $stmt_check_stock->execute([$pid]);
            $availableStock = $stmt_check_stock->fetchColumn();
            if ($availableStock === false || (int)$availableStock < $qty) {
                throw new RuntimeException('Insufficient stock.');
            }

            $stmt_panier->execute([$qty, $panier_id, $pid]);
            $stmt_stock->execute([$qty, $pid, $qty]);
            if ($stmt_stock->rowCount() !== 1) {
                throw new RuntimeException('Stock update failed.');
            }
        }

        $sql = "UPDATE t_produit_panier pp
                INNER JOIN t_produit p ON pp.produit_fk = p.produit_id
                SET pp.prix_unitaire = p.prix
                WHERE pp.panier_fk = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$panier_id]);

        $sql = "UPDATE t_panier SET statut = 2 WHERE panier_id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$panier_id]);

        $db->commit();

        header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
        exit;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log("Order processing error: " . $e->getMessage());
        header("Location: panier.php?error=stock");
        exit;
    }
}

if (!$panier_id && $client_id) {
    $sql_last_panier = "SELECT panier_id FROM t_panier WHERE client_fk = ? AND statut = 2 ORDER BY date_ajout DESC LIMIT 1";
    $stmt_last = $db->prepare($sql_last_panier);
    $stmt_last->execute([$client_id]);
    $panier_id = $stmt_last->fetchColumn();
}

if ($panier_id) {
    $sql_products = "SELECT p.produit_id, p.nom, pp.prix_unitaire AS prix, pp.quantite, img.url,
                            MAX(v_storage.valeur) AS storage_value,
                            GROUP_CONCAT(DISTINCT CASE WHEN a_color.nom = 'Color' THEN v_color.valeur END SEPARATOR ', ') AS colors_list
                     FROM t_produit_panier pp
                     INNER JOIN t_produit p ON pp.produit_fk = p.produit_id
                     LEFT JOIN t_image img ON p.produit_id = img.produit_fk
                     LEFT JOIN t_produit_attribut pa_color ON p.produit_id = pa_color.produit_fk
                     LEFT JOIN t_valeur v_color ON pa_color.valeur_fk = v_color.valeur_id
                     LEFT JOIN t_attribut a_color ON v_color.attribut_fk = a_color.attribut_id AND a_color.nom = 'Color'
                     LEFT JOIN t_produit_attribut pa_storage ON p.produit_id = pa_storage.produit_fk
                     LEFT JOIN t_valeur v_storage ON pa_storage.valeur_fk = v_storage.valeur_id AND v_storage.attribut_fk = 2
                     WHERE pp.panier_fk = ?
                     GROUP BY p.produit_id";
                     
    $stmt_products = $db->prepare($sql_products);
    $stmt_products->execute([$panier_id]);
    $items_in_cart = $stmt_products->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items_in_cart as $product) {
        $total += ($product['prix'] * $product['quantite']);
    }
}

if ($client_id) {
    $sql_orders = "SELECT * FROM t_panier 
                   WHERE client_fk = ? AND statut = 2 
                   ORDER BY date_ajout DESC";
    $stmt_orders = $db->prepare($sql_orders);
    $stmt_orders->execute([$client_id]);
    $orders = $stmt_orders->fetchAll();
}


redirectAdminToDashboard($db);
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindplus/elements@1" type="module"></script>
    <style>
        @media only screen and (max-width: 770px) {
            h1 {
                font-size: 14px;
            }

            .barre-rech {
                display: none;
            }

            .but-p,
            .head-p {
                width: 65px;
                font-size: 11px;
                padding: 5px;
            }
        }
    </style>
    <title>Commande - DemoMot</title>
</head>

<body class="bg-slate-50 text-slate-900 font-sans min-h-screen flex flex-col">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <main class="max-w-4xl w-full mx-auto p-6 md:py-12 flex-grow">
        <div class="mb-10 text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 mb-4">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <h1 class="text-3xl font-extrabold text-slate-900">Commande validée !</h1>
            <p class="text-slate-500 mt-2">Merci pour votre confiance. Voici le récapitulatif de vos achats.</p>
        </div>

        <div id="cart-items-container" class="space-y-4">
            <?php foreach ($items_in_cart as $product): ?>
                <div id="product-card-<?= $product['produit_id'] ?>" data-price="<?= $product['prix'] ?>" class="cart-item flex flex-col sm:flex-row items-center gap-6 bg-white border border-slate-200/80 hover:border-slate-300 rounded-2xl p-5 transition-all duration-200 hover:shadow-md group">
                    <div class="w-24 h-24 bg-slate-50 rounded-xl p-2 flex-shrink-0 flex items-center justify-center">
                        <?php
                        if (!empty($product['url'])) {
                            $fileName = basename($product['url']);
                            $imagePath = '/media/images/' . trim($fileName);
                        } else {
                            $imagePath = '/media/images/no-photo.png';
                        }
                        ?>
                        <img class="max-w-full max-h-full object-contain mix-blend-multiply"
                            src="<?= htmlspecialchars($imagePath) ?>"
                            alt="Photo de <?= htmlspecialchars($product['nom']) ?>">
                    </div>

                    <div class="flex-grow">
                        <h4 class="font-semibold text-lg text-slate-900 group-hover:text-indigo-600 transition duration-150"><?= htmlspecialchars($product['nom']) ?></h4>
                        <p class="text-sm text-slate-500">Quantité : <?= $product['quantite'] ?></p>
                    </div>

                    <div class="text-right">
                        <p class="font-black text-slate-900 text-lg">
                            <?= number_format($product['prix'] * $product['quantite'], 2) ?> CHF
                        </p>
                    </div>
                    <button type="button" command="show-modal" commandfor="dialog-<?= $product['produit_id'] ?>" class="bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold py-2.5 px-4 rounded-xl border border-slate-200 transition text-xs cursor-pointer">
                        Détails d'un produit
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
        <?php foreach ($items_in_cart as $product): ?>
            <dialog id="dialog-<?= $product['produit_id'] ?>" aria-labelledby="title-<?= $product['produit_id'] ?>" class="fixed inset-0 m-auto rounded-2xl bg-white p-0 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-xs max-w-md w-full border border-slate-100 open:animate-fade-in">
                <div class="p-6">
                    <div class="flex items-center gap-x-3 mb-4">
                        <div class="w-10 h-10 bg-indigo-50 rounded-full flex items-center justify-center text-indigo-600 shrink-0">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 111.084 1.084l-.041.02a.75.75 0 11-1.084-1.084zM12 21a9 9 0 100-18 9 9 0 000 18z" />
                            </svg>
                        </div>
                        <h3 id="title-<?= $product['produit_id'] ?>" class="text-xl font-bold text-slate-900 leading-tight"><?= htmlspecialchars($product['nom']) ?></h3>
                    </div>

                    <div class="space-y-3 border-t border-b border-slate-100 py-4 text-sm text-slate-600">
                        <div class="flex justify-between"><span class="text-slate-400">Prix:</span> <span class="font-bold text-emerald-600 text-base"><?= htmlspecialchars($product['prix']) ?> CHF</span></div>
                        <p class="flex justify-between">
                            <span class="text-slate-400">Couleurs:</span>
                            <span class="font-medium text-slate-800">
                                <?= !empty($product['colors_list']) ? htmlspecialchars($product['colors_list']) : 'N/A' ?>
                            </span>
                        </p>
                        <div class="flex justify-between"><span class="text-slate-400">Mémoire:</span> <span class="font-medium text-slate-800"><?= htmlspecialchars($product['storage_value'] ?? 'N/A') ?></span></div>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <button type="button" command="close" commandfor="dialog-<?= $product['produit_id'] ?>" class="w-full sm:w-auto bg-slate-900 hover:bg-slate-800 text-white font-semibold py-2.5 px-5 rounded-xl transition cursor-pointer text-sm text-center">Fermer</button>
                    </div>
                </div>
            </dialog>
        <?php endforeach; ?>
        <div class="relative my-8">
            <div class="absolute inset-0 flex items-center" aria-hidden="true">
                <div class="w-full border-t border-slate-200"></div>
            </div>
            <div class="relative flex justify-center text-xs uppercase">
                <span class="bg-slate-50 px-3 text-slate-400 font-medium tracking-wider">Liens utiles</span>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 text-left mb-8">
            <a href="index.php" class="p-4 bg-white border border-slate-200/60 rounded-xl shadow-xs hover:border-indigo-500/50 hover:shadow-md transition duration-200 group">
                <p class="text-sm font-semibold text-slate-800 group-hover:text-indigo-600 transition">Boutique</p>
                <p class="text-xs text-slate-400 mt-1">Retourner au catalogue</p>
            </a>
            <a href="panier.php" class="p-4 bg-white border border-slate-200/60 rounded-xl shadow-xs hover:border-indigo-500/50 hover:shadow-md transition duration-200 group">
                <p class="text-sm font-semibold text-slate-800 group-hover:text-indigo-600 transition">Mon panier</p>
                <p class="text-xs text-slate-400 mt-1">Voir vos articles sélectionnés</p>
            </a>
        </div>
    </main>
    <?php require __DIR__ . '/includes/footer.php'; ?>
    <script>
        document.querySelectorAll('.js-delete-btn').forEach(button => {
            button.addEventListener('click', () => {
                sessionStorage.setItem('sidebar_scroll', window.scrollY);
            });
        });

        window.addEventListener('DOMContentLoaded', () => {
            const scrollPosition = sessionStorage.getItem('sidebar_scroll');
            if (scrollPosition) {
                window.scrollTo({
                    top: parseInt(scrollPosition, 10),
                    behavior: 'auto'
                });
                sessionStorage.removeItem('sidebar_scroll');
            }
        });
        (function() {
            const updateCartTotal = () => {
                let total = 0;
                const selects = document.querySelectorAll('.js-quantity-select');

                selects.forEach(select => {
                    const card = select.closest('.cart-item');
                    if (card) {
                        const price = parseFloat(card.getAttribute('data-price'));
                        const quantity = parseInt(select.value);
                        total += price * quantity;
                    }
                });

                const subtotalEl = document.getElementById('js-subtotal-price');
                const totalEl = document.getElementById('js-total-price');

                if (subtotalEl) subtotalEl.innerText = total.toFixed(2);
                if (totalEl) totalEl.innerText = total.toFixed(2);
            };

            document.addEventListener('DOMContentLoaded', () => {

                const scrollPosition = sessionStorage.getItem('sidebar_scroll');
                if (scrollPosition) {
                    window.scrollTo({
                        top: parseInt(scrollPosition, 10),
                        behavior: 'auto'
                    });
                    sessionStorage.removeItem('sidebar_scroll');
                }

                document.querySelectorAll('.js-delete-btn').forEach(button => {
                    button.addEventListener('click', () => {
                        sessionStorage.setItem('sidebar_scroll', window.scrollY);
                    });
                });

                document.querySelectorAll('.js-quantity-select').forEach(select => {
                    select.addEventListener('change', updateCartTotal);
                });
            });
        })();
    </script>
</body>

</html>