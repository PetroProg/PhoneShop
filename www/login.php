<?php
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/config/database.php';

$error_message = '';
$success_message = '';


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['buttonfinish'])) {
    require_valid_csrf();

    $login = filter_var($_POST['login'] ?? '', FILTER_SANITIZE_EMAIL);
    $passwordRaw = $_POST['password'] ?? '';

    if ($_POST['buttonfinish'] === "S'inscrire") {
        if (!filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Error: Invalid email format.";
        } elseif (strlen($passwordRaw) < 8) {
            $error_message = "Error: Password must be at least 8 characters long.";
        } else {
            $domain = substr(strrchr($login, "@"), 1);

            if (!checkdnsrr($domain, "MX")) {
                $error_message = "Error: This email domain does not exist.";
            } else {
                $checkStmt = $db->prepare("SELECT COUNT(*) FROM t_client WHERE login = ?");
                $checkStmt->execute([$login]);

                if ($checkStmt->fetchColumn() > 0) {
                    $error_message = "Error: This email is already registered.";
                } else {
                    $hashedPassword = password_hash($passwordRaw, PASSWORD_DEFAULT);
                    $insertStmt = $db->prepare("INSERT INTO t_client (login, password, privilege_fk) VALUES (?, ?, 2)");
                    $insertStmt->execute([$login, $hashedPassword]);
                    $success_message = "Vous avez bien créé votre compte !";
                }
            }
        }
    }
    if ($_POST['buttonfinish'] === "Login") {
        $stmt = $db->prepare("SELECT * FROM t_client WHERE login = ?");
        $stmt->execute([$login]);
        $user = $stmt->fetch();

        if ($user && password_verify($passwordRaw, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['login'] = $user['login'];
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['client_id'] = $user['client_id'];

            if ((int)$user['privilege_fk'] === 3) {
                header("Location: dashboard-adm.php");
            } else {
                header("Location: homepage.php");
            }


            exit;
        } else {
            $error_message = "Invalid email or password.";
        }
    }
}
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
    <title>Login - DemoMot</title>
</head>

<body class="min-h-screen flex flex-col">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <main class="flex items-center justify-center flex-grow relative z-10 bg-slate-50 backdrop-blur-md">
        <section class="w-full max-w-7xl mx-auto px-4 flex items-center justify-center">

            <form id="form-login" class=" formsInscr w-full max-w-md bg-white/90 backdrop-blur-md border border-slate-200/80 p-8 sm:p-10 rounded-2xl shadow-xl shadow-slate-200/50 hover:shadow-2xl hover:shadow-slate-200/60 transition duration-300" action="" method="post">
                <?= csrf_field() ?>
                <div class="w-full">
                    <div class="mb-8 text-center">
                        <h2 class="text-3xl font-black text-slate-900 tracking-tight mb-2">Login</h2>
                        <p class="text-sm text-slate-500 font-medium">Heureux de vous revoir !</p>
                    </div>

                    <?php if (!empty($error_message) && ($_POST['buttonfinish'] ?? '') === "Login"): ?>
                        <div class="mb-5 p-4 bg-red-50 border border-red-200 text-red-700 text-sm font-medium rounded-xl flex items-center gap-2 animate-shake">
                            <span class="w-1.5 h-1.5 bg-red-500 rounded-full shrink-0"></span>
                            <p><?php echo htmlspecialchars($error_message); ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($success_message)): ?>
                        <div class="mb-5 p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-medium rounded-xl flex items-center gap-2">
                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full shrink-0"></span>
                            <p><?php echo htmlspecialchars($success_message); ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="space-y-4 mb-6">
                        <div>
                            <label for="login" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5 ml-1">Email</label>
                            <input class="w-full border border-slate-200 bg-slate-50/50 rounded-xl py-3 px-4 text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition duration-200 text-sm font-medium" required type="email" name="login" id="login" placeholder="Entrez votre login">
                        </div>
                        <div>
                            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5 ml-1">Mot de passe</label>
                            <input class="w-full border border-slate-200 bg-slate-50/50 rounded-xl py-3 px-4 text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition duration-200 text-sm font-medium" required type="password" name="password" id="password" placeholder="Entrez votre mot de passe">
                        </div>
                    </div>

                    <div class="flex flex-col items-center gap-5">
                        <div>
                            <p class="text-sm font-semibold text-slate-600 hover:text-indigo-600 transition duration-200 cursor-pointer" id="change-to-registry">Créer un nouveau compte</p>
                        </div>

                        <div class="w-full relative group/btn">
                            <div class="absolute -inset-0.5 bg-gradient-to-r from-indigo-500 to-cyan-500 rounded-xl blur-md opacity-30 group-hover/btn:opacity-60 transition duration-300"></div>
                            <input type="submit" name="buttonfinish" id="envoyer" value="Login" class="relative w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3.5 px-4 rounded-xl transition duration-200 text-sm tracking-wide shadow-md shadow-indigo-200 cursor-pointer active:scale-[0.99]">
                        </div>
                    </div>
                </div>
            </form>

            <form id="form-registry" class="formsInscr hidden w-full max-w-md bg-white/90 backdrop-blur-md border border-slate-200/80 p-8 sm:p-10 rounded-2xl shadow-xl shadow-slate-200/50 hover:shadow-2xl hover:shadow-slate-200/60 transition duration-300" action="" method="post">
                <?= csrf_field() ?>
                <div class="w-full">
                    <div class="mb-8 text-center">
                        <h2 class="text-3xl font-black text-slate-900 tracking-tight mb-2">Inscription</h2>
                        <p class="text-sm text-slate-500 font-medium">Rejoignez-nous en quelques clics</p>
                    </div>

                    <?php if (!empty($error_message) && ($_POST['buttonfinish'] ?? '') === "S'inscrire"): ?>
                        <div class="error-registry mb-5 p-4 bg-red-50 border border-red-200 text-red-700 text-sm font-medium rounded-xl flex items-center gap-2 animate-shake">
                            <span class="w-1.5 h-1.5 bg-red-500 rounded-full shrink-0"></span>
                            <p><?php echo htmlspecialchars($error_message); ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($success_message)): ?>
                        <div class="mb-5 p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-medium rounded-xl flex items-center gap-2">
                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full shrink-0"></span>
                            <p><?php echo htmlspecialchars($success_message); ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="space-y-4 mb-6">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5 ml-1">Email</label>
                            <input class="w-full border border-slate-200 bg-slate-50/50 rounded-xl py-3 px-4 text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition duration-200 text-sm font-medium" required type="email" name="login" id="login" placeholder="Entrez votre login">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5 ml-1">Mot de passe</label>
                            <input class="w-full border border-slate-200 bg-slate-50/50 rounded-xl py-3 px-4 text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition duration-200 text-sm font-medium" required type="password" name="password" id="password" placeholder="Entrez votre mot de passe">
                        </div>
                    </div>

                    <div class="flex flex-col items-center gap-5">
                        <div>
                            <p class="text-sm font-semibold text-slate-600 hover:text-indigo-600 transition duration-200 cursor-pointer" id="change-to-login">Entrer dans une compte existant</p>
                        </div>

                        <div class="w-full relative group/btn">
                            <div class="absolute -inset-0.5 bg-gradient-to-r from-indigo-500 to-cyan-500 rounded-xl blur-md opacity-30 group-hover/btn:opacity-60 transition duration-300"></div>
                            <input type="submit" name="buttonfinish" id="envoyer" value="S'inscrire" class="relative w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3.5 px-4 rounded-xl transition duration-200 text-sm tracking-wide shadow-md shadow-indigo-200 cursor-pointer active:scale-[0.99]">
                        </div>
                    </div>
                </div>
            </form>
        </section>
    </main>
    <?php require __DIR__ . '/includes/footer.php'; ?>
    <script src="./media/js/script.js"></script>
</body>

</html>