<?php
require_once __DIR__ . '/security.php';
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
</head>

<body class="bg-slate-50 text-slate-900">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <main class="w-full min-h-screen bg-slate-50 flex justify-center py-5">
        <section class="max-w-4xl w-full bg-white border border-slate-200/70 rounded-2xl p-8 md:p-12 shadow-sm">

            <div class="border-b border-slate-100 pb-8 mb-10">
                <h1 class="text-4xl md:text-5xl font-extrabold text-slate-900 text-center tracking-tight">
                    Mentions légales
                </h1>
            </div>

            <div class="mb-12">
                <h2 class="text-2xl font-bold text-slate-800 mb-6 text-center">Éditeur et hébergeur du site</h2>
                <div class="grid md:grid-cols-2 gap-6">
                    <div class="bg-slate-50 border border-slate-100 rounded-2xl p-6 shadow-inner">
                        <p class="text-sm font-bold text-slate-500 uppercase tracking-wider mb-3">Hébergeur:</p>
                        <p class="text-slate-700 leading-relaxed">
                            Maksym Tsybulevskyi <br> Rue de la Gare 20 <br> 1348 Le Brassus <br> +41 76 542 80 89 <br> Apprenti ETML 1er anée
                        </p>
                    </div>
                    <div class="bg-slate-50 border border-slate-100 rounded-2xl p-6 shadow-inner">
                        <p class="text-sm font-bold text-slate-500 uppercase tracking-wider mb-3">Hébergeur:</p>
                        <p class="text-slate-700 leading-relaxed">
                            Mon Premier Site Sàrl <br> Route de Lausanne 170 <br> 1400 Yverdon-Les-Bains <br> +41 22 333 44 55 <br> IDE: CHE-203.574.xxx
                        </p>
                    </div>
                </div>
            </div>

            <div class="space-y-10 text-slate-700 leading-relaxed">

                <section>
                    <h2 class="text-2xl font-bold text-slate-800 mb-4 border-l-4 border-indigo-500 pl-4">Conditions d’utilisation</h2>
                    <p>Ce site est proposé en différents langages web (HTML, PHP, Javascript, CSS, etc…) pour un meilleur confort d’utilisation et un graphisme plus agréable, nous vous recommandons de recourir à des navigateurs modernes comme Edge, Safari, Firefox, Google Chrome, etc….</p>
                    <p class="mt-4">DemoMot met en œuvre tous les moyens dont elle dispose, pour assurer une information fiable et une mise à jour fiable de ses sites internet. Toutefois, des erreurs ou omissions peuvent survenir. L’internaute devra donc s’assurer de l’exactitude des informations auprès de DemoMot, et signaler toutes modifications du site qu’il jugerait utile. DemoMot n’est en aucun cas responsable de l’utilisation faite de ces informations, et de tout préjudice direct ou indirect pouvant en découler.</p>
                </section>

                <section>
                    <h2 class="text-2xl font-bold text-slate-800 mb-4 border-l-4 border-indigo-500 pl-4">Cookies</h2>
                    <p>Ce site peut être amené à vous demander l’acceptation des cookies pour des besoins de statistiques et d’affichage. Un cookie est une information déposée sur votre disque dur par le serveur du site que vous visitez. Il contient plusieurs données qui sont stockées sur votre ordinateur dans un simple fichier texte auquel un serveur accède pour lire et enregistrer des informations. Certaines parties de ce site ne peuvent être fonctionnelles sans l’acceptation de cookies.</p>
                </section>

                <section>
                    <h2 class="text-2xl font-bold text-slate-800 mb-4 border-l-4 border-indigo-500 pl-4">Propriété intellectuelle</h2>
                    <p>Le site DemoMot est propriétaire exclusif de tous les droits de propriété intellectuelle ou détient les droits d’usage sur tous les éléments de contenus accessibles sur le site, tant sur la structure que sur les textes, images, graphismes, logo, icônes, sons … Toute reproduction totale ou partielle de ce site, représentation, modification, publication, adaptation totale ou partielle de l'un quelconque de ces éléments, quel que soit le moyen ou le procédé utilisé, est interdite, sauf autorisation écrite préalable de DemoMot.</p>
                </section>

                <section class="bg-indigo-50/50 p-8 rounded-2xl border border-indigo-100">
                    <h2 class="text-2xl font-bold text-indigo-900 mb-6">Politique de confidentialité</h2>
                    <div class="space-y-6">
                        <div>
                            <h3 class="font-bold text-slate-900 mb-2">Consentement</h3>
                            <p class="text-sm">En vous inscrivant à nos services ou en remplissant un formulaire de contact sur notre site, vous acceptez que le site DemoMot puisse recolleter, traiter, stocker et/ou utiliser vos données personnelles.</p>
                        </div>

                        <div>
                            <h3 class="font-bold text-slate-900 mb-2">Quelles sont les données personnelles traitées ?</h3>
                            <p class="text-sm">Il s’agit des données que vous nous communiquez au travers de notre site Internet lorsque vous utilisez un des formulaires de contact. Nous utilisons ces données (noms, prénoms, emails, téléphones) pour pouvoir vous recontacter et vous envoyer des newsletters.</p>
                        </div>

                        <div>
                            <h3 class="font-bold text-slate-900 mb-2">Quels sont mes droits sur ces données ?</h3>
                            <p class="text-sm">Vous disposez pendant toute la durée du traitement du droit de demander au responsable du traitement l'accès aux données, la rectification ou l'effacement de celles-ci, ou une limitation du traitement.</p>
                        </div>
                    </div>
                </section>

                <section>
                    <h2 class="text-2xl font-bold text-slate-800 mb-4 border-l-4 border-indigo-500 pl-4">Litiges</h2>
                    <p>Les présentes conditions sont régies par le droit Suisse dont dépend le siège social de la société DemoMot.</p>
                </section>
            </div>
        </section>
    </main>
    <?php require __DIR__ . '/includes/footer.php'; ?>
    <script src="./media/js/script.js"></script>
</body>

</html>