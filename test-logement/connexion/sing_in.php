
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="stylesheet" href="register.css" />
  <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body>
  <div class="container">
    <div class="form-box">
      <h1 id="title">Se connecter</h1>

      <?php

      session_start();
      if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $email = $_POST['email'];
        $pwd = $_POST['password'];


        if (!empty($email) && !empty($pwd)) {
          require_once "database.php";

          $sqlState = $pdo->prepare('SELECT * FROM users WHERE email=?');
          $sqlState->execute([$email]);
          $user = $sqlState->fetch();
        
        

        if ($user && password_verify($pwd, $user['password'])) {
            if($user['verified'] == 0) {
              echo "<div style='color: red ;' class='alert alert-warning'>
                          Veuillez vérifier votre email avant de vous connecter.
                    </div>";
            }
            else {
              $_SESSION['user'] = $user;
              header('location:../ajout_property/form.php');
              exit();
            }
            
          } else {
      ?>
            <div class="alert alert-danger" role="alert" style="background-color: #f8d7da; color: #721c24; padding: 15px; border: 1px solid #f5c6cb; border-radius: 10px; margin-bottom: 20px; font-size:15px;">
              <strong>Email</strong> et <strong>mot de passe</strong> sont incorrects !!
            </div>
        
      <?php
          }

          
        }
      }
      ?>

      <form id="signinForm" method="post">
        <div class="input-group">
          <div class="input-field" id="emailField">
            <label for="email">Email:</label>
            <input type="email" placeholder="Email" id="email" name="email" />
          </div>

          <div class="input-field">
            <label for="">Mot de passe:</label>
            <input type="password" placeholder="Mot de passe" id="password" name="password" />
          </div>
        </div>
        <p>Mot de passe oublié ? <a href="mp_oublier.php">Cliquez ici !</a></p>

        <div class="form-footer">
          <button
            type="submit"
            id="signinBtn"
            class="submit-btn"
            name="singin"
            style="width: 100%; min-width: unset">
            Se connecter
          </button>
        </div>

        <p style="margin-top: 20px">
          Pas encore de compte ? <a href="sing_up.php">S'inscrire</a>
        </p>
      </form>
    </div>
  </div>

  <script>
    document.addEventListener("DOMContentLoaded", () => {
      const form = document.getElementById("signinForm"); // ou id de ton formulaire Sign In

      if (!form) return;

      const emailInput = document.getElementById("email");
      const passwordInput = document.getElementById("password"); // ajoute id="password" à ton champ

      const showError = (input) => input.parentElement.classList.add("error");
      const removeError = (input) =>
        input.parentElement.classList.remove("error");

      // Retirer l'erreur dès que l'utilisateur tape
      [emailInput, passwordInput].forEach((input) => {
        input.addEventListener("input", () => removeError(input));
      });

      form.addEventListener("submit", (e) => {
        e.preventDefault();
        let isValid = true;

        // VALIDATION EMAIL
        const emailValue = emailInput.value.trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(emailValue)) {
          showError(emailInput);
          isValid = false;
        } else {
          removeError(emailInput);
        }

        // VALIDATION PASSWORD
        const passwordValue = passwordInput.value.trim();
        if (passwordValue === "") {
          showError(passwordInput);
          isValid = false;
        } else {
          removeError(passwordInput);
        }

        if (isValid) {
          form.submit(); // Cela force l'envoi du formulaire vers le PHP
        }
      });
    });
  </script>
</body>

</html>