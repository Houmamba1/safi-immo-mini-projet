document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("signupForm");
  const emailInput = document.getElementById("email");
  const phoneInput = document.getElementById("phone");
  const password = document.getElementById("password");
  const confirmPassword = document.getElementById("confirm_password");
  let emailExists = false; // Variable globale au script pour bloquer le submit

  if (!form) return; // Sécurité si le formulaire n'est pas sur la page

  const showError = (input) => {
    input.parentElement.classList.add("error");
  };

  const removeError = (input) => {
    input.parentElement.classList.remove("error");
  };

  // --- 1. GESTION DU TÉLÉPHONE (+212) ---
  phoneInput.addEventListener("focus", () => {
    if (phoneInput.value.trim() === "") {
      phoneInput.value = "+212 ";
    }
  });

  phoneInput.addEventListener("input", () => {
    if (!phoneInput.value.startsWith("+212")) {
      phoneInput.value = "+212 ";
    }
  });

  // --- 2. SUPPRESSION DES ERREURS EN TEMPS RÉEL ---
  // On sélectionne TOUS les inputs pour leur ajouter un écouteur
  const allInputs = form.querySelectorAll("input");
  allInputs.forEach((input) => {
    input.addEventListener("input", () => {
      // Pour l'email, on valide le format pendant que l'utilisateur tape
      if (input.id === "email") {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (emailRegex.test(input.value.trim())) {
          removeError(input);
        }
      }
      // 2. Validation spécifique Mots de Passe (Casse incluse)
      else if (input.type === "password") {
        if (password.value === confirmPassword.value && password.value !== "") {
          removeError(password);
          removeError(confirmPassword);
        } else if (confirmPassword.value !== "") {
          // Optionnel: montre l'erreur sur la confirmation si ça ne matche pas
          showError(confirmPassword);
        }
      }
      // Pour les autres champs, on enlève l'erreur dès qu'il y a du texte
      if (input.value.trim() !== "" && input.type !== "password") {
        removeError(input);
      }
    });
  });
  
  // --- GESTION EMAIL DÉJÀ EXISTANT (AJAX) ---
  emailInput.addEventListener("blur", () => {
    const email = emailInput.value.trim();
    if (email === "") return;

    fetch("check_email.php", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: "email=" + encodeURIComponent(email),
    })
      .then((response) => response.text())
      .then((data) => {
        if (data === "exists") {
          showError(emailInput);
          emailExists = true;
          // Optionnel : ajouter un petit texte sous l'input
          console.log("Email déjà utilisé");
        } else {
          removeError(emailInput);
          emailExists = false;
        }
      });
  });
  form.addEventListener("submit", (e) => {
    let isValid = true;

    // 1. On retire d'abord toutes les erreurs existantes pour repartir à zéro
    allInputs.forEach((input) => removeError(input));

    // 2. Validation EMAIL
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(emailInput.value.trim())) {
      showError(emailInput);
      isValid = false;
    }

    // 3. Validation PHONE
    const phoneRegex = /^\+212\s?[0-9]{9}$/;
    if (!phoneRegex.test(phoneInput.value.trim())) {
      showError(phoneInput);
      isValid = false;
    }

    // 4. Validation des CHAMPS VIDES
    allInputs.forEach((input) => {
      if (input.value.trim() === "" || input.value.trim() === "+212") {
        showError(input);
        isValid = false;
      }
    });

    // 5. Validation finale des MOTS DE PASSE (Comparaison stricte hajar !== HAJAR)
    // On le met en dernier pour qu'il ait le dernier mot sur l'affichage de l'erreur
    if (password.value !== confirmPassword.value) {
      showError(confirmPassword);
      isValid = false;
      alert("Les mots de passe ne sont pas identiques (vérifiez la casse).");
    }

    if (!isValid || emailExists) {
      e.preventDefault(); // BLOQUE l'envoi si erreur champ OU email déjà pris
      if (emailExists) {
        alert("Cet email appartient déjà à un compte.");
      }
    } else {
      alert("Inscription réussie ✅");
      // Pas besoin de form.submit() ici car isValid est true, le navigateur le fera tout seul
    }
  });
});
