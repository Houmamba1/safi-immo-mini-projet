<?php
session_start();
require_once "database.php";

// PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

//required files
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';


$successMsg = "";
$errorMsg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $errorMsg = "Veuillez entrer votre email.";
    } else {

        // On cherche l'utilisateur
        $stmt = $pdo->prepare("SELECT id, email FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Pour éviter l’énumération (sécurité) : on affiche un message succès même si email n’existe pas
        if ($user) {
            // Générer token + expiration
            $token = bin2hex(random_bytes(32)); // 64 chars
            $expires = date("Y-m-d H:i:s", time() + 3600); // 1h

            $up = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
            $up->execute([$token, $expires, $user['id']]);


            // Envoyer mail via PHPMailer
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';        // ou ton SMTP
                $mail->SMTPAuth = true;
                $mail->Username = 'safiestates7@gmail.com';
                $mail->Password = 'vhfwjmwoqzrfxodc';  // mot de passe d’application (Gmail)
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                $mail->Port = 465;

                $mail->setFrom('safiestates7@gmail.com', 'Safi Estates');
                $mail->addAddress($email);

                $mail->isHTML(true);
                $mail->Subject = 'Réinitialisation de votre mot de passe';
                $mail->Body = "
                    <h2>Réinitialisation du mot de passe</h2>
                    <p>Vous avez demandé à réinitialiser votre mot de passe.</p>
                    <p>Cliquez sur ce lien (valable 1 heure) :</p>
                    <p><a href='http://localhost/version_houmam_chatboot/test-logement/connexion/reset_password.php?token=$token'>Cliquer ici</a></p>
                ";

                $mail->send();
                header("Location: mp_oublier.php?sent=1");
                exit();
            } catch (Exception $e) {
                echo "Mailer Error: " . $mail->ErrorInfo;
            }
        }

        
    }
}

if (isset($_GET['sent'])) {
            $successMsg = "Si cet email existe dans notre système, vous recevrez un lien de réinitialisation.";
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="register.css" />
    <script src="https://unpkg.com/lucide@latest"></script>
    <title>Mot de passe oublié</title>
</head>

<body>
    <div class="container">
        <div class="form-box">
            <h1 id="title">Mot de passe oublié</h1>

            <?php if ($successMsg): ?>
                <div class="alert alert-success" style="background:#d1e7dd;color:#0f5132;padding:15px;border-radius:10px;margin-bottom:20px;font-weight:bold ;">
                    <?= htmlspecialchars($successMsg) ?>
                </div>
            <?php endif; ?>

            <?php if ($errorMsg): ?>
                <div class="alert alert-danger" style="background:#f8d7da;color:#721c24;padding:15px;border-radius:10px;margin-bottom:20px;font-weight:bold ;">
                    <?= htmlspecialchars($errorMsg) ?>
                </div>
            <?php endif; ?>

            <form id="forgotForm" method="post">
                <div class="input-group">
                    <div class="input-field" id="emailField">
                        <label for="email">Email:</label>
                        <input type="email" placeholder="Email" id="email" name="email" required />
                    </div>
                </div>

                <div class="form-footer">
                    <button type="submit" class="submit-btn" style="width:100%;">
                        Envoyer le lien
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const form = document.getElementById("forgotForm");
            const emailInput = document.getElementById("email");
            if (!form) return;

            const showError = (input) => input.parentElement.classList.add("error");
            const removeError = (input) => input.parentElement.classList.remove("error");

            emailInput.addEventListener("input", () => removeError(emailInput));

            form.addEventListener("submit", (e) => {
                const emailValue = emailInput.value.trim();
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(emailValue)) {
                    e.preventDefault();
                    showError(emailInput);
                }
            });
        });
    </script>
</body>

</html>