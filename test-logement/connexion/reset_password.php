<?php
session_start();
require_once "database.php";

$token = $_GET['token'] ?? '';
$token = trim($token);

$errorMsg = "";
$successMsg = "";

if (empty($token)) {
    die("Token manquant.");
}

// Vérifier token
$stmt = $pdo->prepare("SELECT id, reset_expires FROM users WHERE reset_token = ? LIMIT 1");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Lien invalide.");
}

if (strtotime($user['reset_expires']) < time()) {
    die("Lien expiré. Refaites une demande.");
}

// Traitement changement password
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $pwd = $_POST['password'] ?? '';
    $pwd2 = $_POST['password2'] ?? '';

    if (strlen($pwd) < 6) {
        $errorMsg = "Mot de passe trop court (min 6 caractères).";
    } elseif ($pwd !== $pwd2) {
        $errorMsg = "Les mots de passe ne correspondent pas.";
    } else {
        $hash = password_hash($pwd, PASSWORD_DEFAULT);

        // Update + invalider token
        $up = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
        $up->execute([$hash, $user['id']]);

        $successMsg = "Mot de passe modifié avec succès. Vous pouvez vous connecter.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="register.css" />
    <title>Réinitialiser le mot de passe</title>
</head>

<body>
    <div class="container">
        <div class="form-box">
            <h1 id="title">Nouveau mot de passe</h1>

            <?php if ($successMsg): ?>
                <div class="alert alert-success" style="background:#d1e7dd;color:#0f5132;padding:15px;border-radius:10px;margin-bottom:20px;font-weight:bold ;">
                    <?= htmlspecialchars($successMsg) ?>
                </div>
                <a href="sing_in.php" class="submit-btn" style="display:block;text-align:center;margin-top:10px;text-decoration: none;">Aller à la connexion</a>
            <?php else: ?>

                <?php if ($errorMsg): ?>
                    <div class="alert alert-danger" style="background:#f8d7da;color:#721c24;padding:15px;border-radius:10px;margin-bottom:20px;font-weight:bold ;">
                        <?= htmlspecialchars($errorMsg) ?>
                    </div>
                <?php endif; ?>

                <form id="resetForm" method="post">
                    <div class="input-group">
                        <div class="input-field">
                            <label for="password">Nouveau mot de passe:</label>
                            <input type="password" id="password" name="password" required />
                        </div>

                        <div class="input-field">
                            <label for="password2">Confirmer:</label>
                            <input type="password" id="password2" name="password2" required />
                        </div>
                    </div>

                    <div class="form-footer">
                        <button type="submit" class="submit-btn" style="width:100%;">
                            Modifier
                        </button>
                    </div>
                </form>

                <script>
                    document.addEventListener("DOMContentLoaded", () => {
                        const form = document.getElementById("resetForm");
                        const p1 = document.getElementById("password");
                        const p2 = document.getElementById("password2");

                        const showError = (input) => input.parentElement.classList.add("error");
                        const removeError = (input) => input.parentElement.classList.remove("error");

                        [p1, p2].forEach(inp => inp.addEventListener("input", () => removeError(inp)));

                        form.addEventListener("submit", (e) => {
                            let success = true;
                            if (p1.value.trim().length < 6) {
                                showError(p1);
                                success = false;
                            }
                            if (p2.value.trim() !== p1.value.trim()) {
                                showError(p2);
                                success = false;
                            }
                            if (!success) e.preventDefault();
                        });
                    });
                </script>

            <?php endif; ?>
        </div>
    </div>
</body>

</html>