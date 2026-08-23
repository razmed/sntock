<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/assets_inline.php';

$error = null;
$redirect = $_GET['redirect'] ?? ($_POST['redirect'] ?? 'index.php');
// Securite : n'autorise que les redirections internes (chemins relatifs commencant par une lettre)
if (!preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $redirect)) {
    $redirect = 'index.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (check_credentials($username, $password)) {
        $_SESSION['is_admin'] = true;
        $_SESSION['admin_username'] = $username;
        header('Location: ' . $redirect);
        exit;
    }
    $error = "Nom d'utilisateur ou mot de passe incorrect.";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connexion administrateur - SNTP</title>
<style><?php echo app_css(); ?></style>
</head>
<body>
<div class="dash">
    <?= render_sidebar('login') ?>

    <div class="dash-main">
        <?= render_dashboard_header('Connexion administrateur', 'Acces restreint') ?>

        <div class="dash-body">
            <div class="centered-shell">
                <div class="centered-box">
                    <div class="hero-block">
                        <h1>Connexion</h1>
                        <p>Reserve a l'administrateur (Gestion du Stock / Historique des decharges)</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <?php if (defined('ADMIN_PASSWORD_HASH') && ADMIN_PASSWORD_HASH === 'PASTE_YOUR_HASH_HERE'): ?>
                        <div class="alert">Le mot de passe administrateur n'a pas encore ete configure. Ouvrez <code>generate_hash.php</code>, copiez le hash affiche, et collez-le dans <code>auth.php</code>.</div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-header">Identification</div>
                        <div class="card-body">
                            <form method="post">
                                <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
                                <div class="field">
                                    <label>Nom d'utilisateur</label>
                                    <input type="text" name="username" required autofocus>
                                </div>
                                <div class="field">
                                    <label>Mot de passe</label>
                                    <input type="password" name="password" required>
                                </div>
                                <button type="submit" class="btn btn-blue btn-block">Se connecter</button>
                            </form>
                        </div>
                    </div>

                    <p class="muted small" style="text-align:center;"><a href="index.php">&larr; Retour a l'accueil</a></p>
                </div>
            </div>
        </div>
    </div>
</div>
<script><?php echo app_shell_js(); ?></script>
</body>
</html>
