<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$login = currentUserLogin();
requireAdmin($db);

$selectProducts = $db->prepare("
    SELECT 
        panier.panier_id, p.produit_id, p.nom, p.prix,pp.quantite AS quantite_commandee, (p.prix * pp.quantite) AS total_position, 
        p.quantite AS quantite_stock, IF(p.quantite > 0, 'En stock', 'Rupture de stock') AS disponibilite, MIN(img.url) AS url, 
        MAX(CASE WHEN a.nom = 'Color' THEN v.valeur END) AS color_valeur,
        MAX(CASE WHEN a_storage.nom = 'Storage' THEN v_storage.valeur END) AS memoire,      
        c.login AS client_login, panier.statut AS statut,
        CONCAT_WS(' ', c.prenom, c.nom) AS client_fullname,
        CONCAT(c.rue, ', ', c.npa, ' ', c.localite) AS client_fulladdress
    FROM t_produit p
    INNER JOIN t_produit_panier pp ON p.produit_id = pp.produit_fk
    INNER JOIN t_panier panier ON pp.panier_fk = panier.panier_id
    INNER JOIN t_client c ON panier.client_fk = c.client_id
    
    LEFT JOIN t_image img ON p.produit_id = img.produit_fk
    LEFT JOIN t_produit_attribut pa ON p.produit_id = pa.produit_fk
    LEFT JOIN t_valeur v ON pa.valeur_fk = v.valeur_id
    LEFT JOIN t_attribut a ON v.attribut_fk = a.attribut_id AND a.nom = 'Color'
    LEFT JOIN t_produit_attribut pa_storage ON p.produit_id = pa_storage.produit_fk
    LEFT JOIN t_valeur v_storage ON pa_storage.valeur_fk = v_storage.valeur_id
    LEFT JOIN t_attribut a_storage ON v_storage.attribut_fk = a_storage.attribut_id AND a_storage.nom = 'Storage'
    
    WHERE panier.statut = 'valide'
    GROUP BY p.produit_id, panier.panier_id
");

$selectProducts->execute();
$products = $selectProducts->fetchAll(PDO::FETCH_ASSOC);

$panierCount = count($products);

$sql = "SELECT panier_id FROM t_panier WHERE client_fk = (SELECT client_id FROM t_client WHERE login = ?) AND statut = 'valide'";
$stmt = $db->prepare($sql);
$stmt->execute([$login]);
$panier_id = $stmt->fetchColumn();


$sql = "SELECT SUM(p.prix * pp.quantite) AS total 
        FROM t_produit_panier pp
        INNER JOIN t_produit p ON pp.produit_fk = p.produit_id
        WHERE pp.panier_fk = ?";

$stmt = $db->prepare($sql);
$stmt->execute([$panier_id]);
$total_commande = $stmt->fetchColumn() ?: 0;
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
    <title>Dashboard Admin - DemoMot</title>
</head>

<body class="bg-slate-50 text-slate-900 font-sans min-h-screen flex flex-col">
    <?php
    $ordersHref = 'dashboard-adm.php';
    require __DIR__ . '/includes/header.php';
    ?>
    <main id="main-admin-dashboard" class="max-w-7xl w-full mx-auto px-6 py-10 flex-grow">

        <div class="mb-8 bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                    <span class="w-2.5 h-6 bg-indigo-600 rounded-full inline-block"></span>
                    Dashboard Admin
                </h1>
                <p class="mt-1 text-sm text-slate-500 max-w-2xl">Bienvenue sur le dashboard admin de DemoMot. Ici, vous pouvez voir les produits commandés et l'information précise sur les commandes.</p>
            </div>
            <div class="bg-slate-50 border border-slate-100 rounded-xl px-4 py-2.5 text-right shrink-0 self-stretch md:self-auto flex md:flex-col justify-between items-center md:items-end">
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Commandes</span>
                <span class="text-xl font-extrabold text-slate-900"><?= $panierCount ?></span>
            </div>
        </div>
        <?php if ($panierCount === 0): ?>
            <div class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm text-center">
                <p class="text-sm text-slate-500">Aucune commande disponible.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($products as $product): ?>
                    <div class="bg-white border border-slate-200/70 hover:border-slate-300 rounded-2xl p-4 flex gap-4 shadow-xs hover:shadow-md transition-all duration-200 group">

                        <div class="w-28 h-28 bg-slate-50 rounded-xl p-2 flex-shrink-0 flex items-center justify-center border border-slate-100 overflow-hidden relative">
                            <?php
                            if (!empty($product['url'])) {
                                $fileName = basename($product['url']);
                                $imagePath = 'media/images/' . trim($fileName);
                            } else {
                                $imagePath = 'media/images/no-photo.png';
                            }
                            ?>
                            <img class="max-w-full max-h-full object-contain mix-blend-multiply"
                                src="<?= htmlspecialchars($imagePath) ?>"
                                alt="Photo de <?= htmlspecialchars($product['nom']) ?>">
                        </div>

                        <div class="flex-grow flex flex-col justify-between min-w-0 py-1">
                            <div>
                                <h3 class="font-bold text-slate-900 text-sm line-clamp-1 group-hover:text-indigo-600 transition duration-150" title="<?= htmlspecialchars($product['nom']) ?>">
                                    <?= htmlspecialchars($product['nom']) ?>
                                </h3>
                                <p class="text-base font-black text-emerald-600 mt-0.5"><?= htmlspecialchars($product['prix']) ?> CHF</p>
                            </div>

                            <div class="flex items-center gap-2">
                                <?php $isStock = ($product['disponibilite'] ?? 'En stock') === 'En stock'; ?>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-bold <?= $isStock ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/50' : 'bg-amber-50 text-amber-700 border border-amber-200/50' ?>">
                                    <span class="w-1.5 h-1.5 rounded-full <?= $isStock ? 'bg-emerald-500' : 'bg-amber-500' ?>"></span>
                                    <?= htmlspecialchars($product['disponibilite'] ?? 'En stock') ?>
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-col gap-1.5 justify-center shrink-0 border-l border-slate-100 pl-4">
                            <button command="show-modal" commandfor="dialog-details-<?= $product['produit_id'] ?>" class="inline-flex items-center justify-center bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold py-2 px-3 rounded-xl text-center transition text-xs border border-indigo-100/50 whitespace-nowrap cursor-pointer">
                                Détails d'achat
                            </button>

                            <button command="show-modal" commandfor="dialog-device-<?= $product['produit_id'] ?>" class="inline-flex items-center justify-center bg-slate-50 hover:bg-slate-100 text-slate-600 font-semibold py-2 px-3 rounded-xl border border-slate-200 transition text-xs whitespace-nowrap cursor-pointer">
                                Appareil
                            </button>
                        </div>

                        <el-dialog>
                            <dialog id="dialog-details-<?= $product['produit_id'] ?>" aria-labelledby="title-details-<?= $product['produit_id'] ?>" class="fixed inset-0 size-auto max-h-none max-w-none overflow-y-auto bg-transparent backdrop:bg-transparent">
                                <el-dialog-backdrop class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity data-closed:opacity-0 data-enter:duration-300 data-enter:ease-out data-leave:duration-200 data-leave:ease-in"></el-dialog-backdrop>

                                <div class="flex min-h-full items-center justify-center p-4 text-center">
                                    <el-dialog-panel class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all data-closed:scale-95 data-closed:opacity-0 data-enter:duration-300 data-enter:ease-out data-leave:duration-200 data-leave:ease-in sm:my-8 sm:w-full sm:max-w-md">
                                        <div class="bg-white p-6">
                                            <div class="flex items-center gap-3 mb-4">
                                                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5 text-indigo-600">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 111.084 1.084l-.041.02a.75.75 0 11-1.084-1.084zM12 21a9 9 0 100-18 9 9 0 000 18z" />
                                                    </svg>
                                                </div>
                                                <h3 id="title-details-<?= $product['produit_id'] ?>" class="text-base font-black text-slate-900 leading-tight">Détails d'achat: <?= htmlspecialchars($product['nom']) ?></h3>
                                            </div>

                                            <div class="space-y-2.5 border-t border-b border-slate-100 py-3 text-xs text-slate-600">
                                                <div class="space-y-2.5 border-t border-b border-slate-100 py-3 text-xs text-slate-600">
                                                    <div class="flex justify-between">
                                                        <span class="text-slate-400">Client:</span>
                                                        <span class="font-bold text-indigo-600"><?= htmlspecialchars($product['client_login']) ?></span>
                                                    </div>
                                                    <div class="flex justify-between">
                                                        <span class="text-slate-400">Nom:</span>
                                                        <span class="font-bold text-indigo-600"><?= htmlspecialchars($product['client_fullname']) ?></span>
                                                    </div>
                                                    <div class="flex justify-between">
                                                        <span class="text-slate-400">Adresse:</span>
                                                        <span class="font-bold text-indigo-600"><?= htmlspecialchars($product['client_fulladdress']) ?></span>
                                                    </div>
                                                    <div class="flex justify-between">
                                                        <span class="text-slate-400">Prix total:</span>
                                                        <span class="font-extrabold text-emerald-600"><?= htmlspecialchars($product['total_position']) ?> CHF</span>
                                                    </div>
                                                    <div class="flex justify-between">
                                                        <span class="text-slate-400">Quantité commanée:</span>
                                                        <span class="font-extrabold text-emerald-600"><?= htmlspecialchars($product['quantite_commandee']) ?></span>
                                                    </div>
                                                    <div class="flex justify-between">
                                                        <span class="text-slate-400">Statut de la commande:</span>
                                                        <span class="font-bold text-slate-800">
                                                            <?php
                                                            if ($product['statut'] === 'valide') {
                                                                echo '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/50">Validée</span>';
                                                            }


                                                            ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>

                                        </div>
                                        <div class="bg-slate-50 px-6 py-3 flex sm:flex-row-reverse">
                                            <button type="button" command="close" commandfor="dialog-details-<?= $product['produit_id'] ?>" class="w-full sm:w-auto bg-slate-900 hover:bg-slate-800 text-white font-bold py-2 px-4 rounded-xl shadow-sm transition text-xs cursor-pointer">Fermer</button>
                                        </div>
                                    </el-dialog-panel>
                                </div>
                            </dialog>
                        </el-dialog>

                        <el-dialog>
                            <dialog id="dialog-device-<?= $product['produit_id'] ?>" aria-labelledby="title-device-<?= $product['produit_id'] ?>" class="fixed inset-0 size-auto max-h-none max-w-none overflow-y-auto bg-transparent backdrop:bg-transparent">
                                <el-dialog-backdrop class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity data-closed:opacity-0 data-enter:duration-300 data-enter:ease-out data-leave:duration-200 data-leave:ease-in"></el-dialog-backdrop>

                                <div class="flex min-h-full items-center justify-center p-4 text-center">
                                    <el-dialog-panel class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all data-closed:scale-95 data-closed:opacity-0 data-enter:duration-300 data-enter:ease-out data-leave:duration-200 data-leave:ease-in sm:my-8 sm:w-full sm:max-w-md">
                                        <div class="bg-white p-6">
                                            <div class="flex items-center gap-3 mb-4">
                                                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-slate-100">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5 text-slate-600">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H13.5M10.5 22.5H13.5M19.5 4.5V19.5C19.5 20.6046 18.6046 21.5 17.5 21.5H6.5C5.39543 21.5 4.5 20.6046 4.5 19.5V4.5C4.5 3.39543 5.39543 2.5 6.5 2.5H17.5C18.6046 2.5 19.5 3.39543 19.5 4.5Z" />
                                                    </svg>
                                                </div>
                                                <h3 id="title-device-<?= $product['produit_id'] ?>" class="text-base font-black text-slate-900 leading-tight"><?= htmlspecialchars($product['nom']) ?></h3>
                                            </div>

                                            <div class="space-y-2.5 border-t border-b border-slate-100 py-3 text-xs text-slate-600">
                                                <div class="flex justify-between"><span class="text-slate-400">Couleurs:</span> <span class="font-bold text-slate-800"><?= htmlspecialchars($product['color_valeur'] ?? 'N/A') ?></span></div>
                                                <div class="flex justify-between"><span class="text-slate-400">Stockage:</span> <span class="font-bold text-slate-800"><?= htmlspecialchars($product['memoire'] ?? 'N/A') ?></span></div>
                                                <div class="flex justify-between"><span class="text-slate-400">Disponibilité:</span> <span class="font-bold text-indigo-600"><?= htmlspecialchars($product['disponibilite'] ?? 'En stock') ?></span></div>
                                            </div>
                                        </div>
                                        <div class="bg-slate-50 px-6 py-3 flex sm:flex-row-reverse">
                                            <button type="button" command="close" commandfor="dialog-device-<?= $product['produit_id'] ?>" class="w-full sm:w-auto bg-slate-900 hover:bg-slate-800 text-white font-bold py-2 px-4 rounded-xl shadow-sm transition text-xs cursor-pointer">Fermer</button>
                                        </div>
                                    </el-dialog-panel>
                                </div>
                            </dialog>
                        </el-dialog>

                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <script>
            document.querySelectorAll('.js-add-to-cart').forEach(button => {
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
        </script>
    </main>

    <?php require __DIR__ . '/includes/footer.php'; ?>
    <script src="/media/js/script.js"></script>
</body>

</html>