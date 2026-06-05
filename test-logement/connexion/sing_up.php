<?php

// phpMailer setting =========================

// Import PHPMailer classes into the global namespace
//These must be at the top of your script, not inside a function
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

//  function sendMail
function sendMail($email, $token, $firstname)
{

    //required files
    require 'PHPMailer/src/Exception.php';
    require 'PHPMailer/src/PHPMailer.php';
    require 'PHPMailer/src/SMTP.php';

    $mail = new PHPMailer(true);

    try {

        $mail->isSMTP();
        $mail->SMTPDebug = 0;
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'safiestates7@gmail.com';
        $mail->Password = 'vhfwjmwoqzrfxodc';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;            //Enable implicit TLS encryption
        $mail->Port  = 465;
        $mail->setFrom('safiestates7@gmail.com', 'Safi Estates');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = "Verification de votre compte";
        $mail->Body = "
                Bonjour $firstname,<br><br>
                Cliquez ici pour verifier votre compte :<br>
                <a href='http://localhost/test-logement/connexion/sing_up.php?token=$token'>
                    Verifier mon compte
                </a>
            ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}



if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $lastname = $_POST['nom'];
    $firstname = $_POST['prenom'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $pwd = $_POST['password'];
    $confirm_pwd = $_POST['confirm_password'];



    if (!empty($lastname) && !empty($firstname) && !empty($phone) && !empty($email) && !empty($address) && !empty($pwd)) {
        // 1. Vérifier si l'email existe déjà
        require_once 'database.php';
        $checkEmail = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $checkEmail->execute([$email]);
        if ($checkEmail->rowCount() == 0) {
            if ($pwd === $confirm_pwd) {
                // creation de token
                $token = bin2hex(random_bytes(32));
                $hash = password_hash($pwd, PASSWORD_DEFAULT);
                $sqlState = $pdo->prepare('INSERT INTO users (nom, prenom, email, phone, adresse, password, verification_token, verified) VALUES (?,?,?,?,?,?,?,0)');
                $sqlState->execute([$lastname, $firstname, $email, $phone, $address, $hash, $token]);

                if (sendMail($email, $token, $firstname)) {
                    $message = "Voir votre email pour vérifier votre compte";
                    $type = "success";
                } else {
                    $message = "Erreur lors de l'envoi de l'email";
                    $type = "error";
                }
            }
        }
    }
}
require_once 'database.php';

$message = "";
$type = "";

/* =========================
   VERIFICATION DU TOKEN
========================= */
if (isset($_GET['token'])) {

    $token = $_GET['token'];

    $stmt = $pdo->prepare("SELECT id, verified FROM users WHERE verification_token = ?");
    $stmt->execute([$token]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {

        if ($user['verified'] == 0) {

            $pdo->prepare("UPDATE users 
                SET verified = 1, verification_token = NULL 
                WHERE id = ?")
                ->execute([$user['id']]);

            $message = "Compte vérifié avec succès";
            $type = "success";
        } else {
            $message = "Email déjà vérifié";
            $type = "error";
        }
    } else {
        $message = "Token invalide ou déjà utilisé";
        $type = "error";
    }
}


?>



<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="register.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body>
    <div class="container">
        <div class="form-box">
            <div id="alertContainer">
                <h1 id="title">S'inscrire</h1>
                <?php if (!empty($message)): ?>
                    <div class="<?= $type ?>">
                        <?= $message ?>
                    </div>
                <?php endif; ?>
                <form id="signupForm" method="post">
                    <div class="input-group">
                        <div class="input-field" id="nameField">
                            <label for="">Nom:</label>
                            <input type="text" placeholder="Nom" name="nom">
                        </div>

                        <div class="input-field" id="prenomField">
                            <label for="">Prenom:</label>
                            <input type="text" placeholder="Prenom" name="prenom">
                        </div>

                        <div class="input-field" id="emailField">
                            <label for="email">Email:</label>
                            <input type="email" placeholder="Email" id="email" name="email">
                        </div>

                        <div class="input-field" id="phoneField">
                            <label for="">Telephone:</label>
                            <input type="tel" placeholder="+212 600000000" id="phone" name="phone">
                        </div>

                        <div class="input-field" id="addressField">
                            <label for="">Adresse:</label>
                            <input type="text" placeholder="Address" name="address">
                        </div>

                        <div class="input-field">
                            <label for="">Mot de passe:</label>
                            <input type="password" placeholder="Mot de passe" name="password" id="password">
                        </div>

                        <div class="input-field">
                            <label for="">Confirmer le mot de passe:</label>
                            <input type="password" placeholder="Confirmer votre mot de passe" name="confirm_password" id="confirm_password">
                        </div>

                    </div>

                    <div class="form-footer">
                        <button type="submit" id="signupBtn" class="submit-btn" name="singup"
                            style="width:100%; min-width:unset;">S'inscrire</button>
                    </div>

                    <p style="margin-top: 20px;"> Déjà inscrit ? <a href="sing_in.php">Se connecter</a> </p>
                </form>
            </div>
        </div>

        <script src="auth.js"></script>
</body>

</html>