document.addEventListener("DOMContentLoaded", () => {
  // --- EXISTING UI INTERACTIONS ---

  // Photo Upload Interaction
  const photoUploadArea = document.querySelector(".photo-upload-area");
  if (photoUploadArea) {
    const fileInput = photoUploadArea.querySelector('input[type="file"]');

    photoUploadArea.addEventListener("click", () => {
      fileInput.click();
    });

    photoUploadArea.addEventListener("dragover", (e) => {
      e.preventDefault();
      photoUploadArea.style.backgroundColor = "rgba(255, 255, 255, 0.1)";
      photoUploadArea.style.borderColor = "#4b6d94";
    });

    photoUploadArea.addEventListener("dragleave", () => {
      photoUploadArea.style.backgroundColor = "rgba(86, 124, 166, 0.05)";
      photoUploadArea.style.borderColor = "#567CA6";
    });

    photoUploadArea.addEventListener("drop", (e) => {
      e.preventDefault();
      photoUploadArea.style.backgroundColor = "rgba(86, 124, 166, 0.05)";
      photoUploadArea.style.borderColor = "#567CA6";

      if (e.dataTransfer.files.length > 0) {
        const fileCount = e.dataTransfer.files.length;
        photoUploadArea.querySelector("p").textContent =
          `${fileCount} photo(s) selected`;
      }
    });

    fileInput.addEventListener("change", () => {
      if (fileInput.files.length > 0) {
        const fileCount = fileInput.files.length;
        photoUploadArea.querySelector("p").textContent =
          `${fileCount} photo(s) selected`;
      }
    });
  }

  // Mobile Menu Layout
  const navMenu = document.getElementById("nav--menu"),
    navToggle = document.getElementById("nav--Toggle"),
    navClose = document.getElementById("nav--close");

  if (navToggle) {
    navToggle.addEventListener("click", () => {
      navMenu.classList.add("show--menu");
    });
  }
  if (navClose) {
    navClose.addEventListener("click", () => {
      navMenu.classList.remove("show--menu");
    });
  }

  const navLink = document.querySelectorAll(".nav__link");
  const linkAction = () => {
    const navMenu = document.getElementById("nav--menu");
    navMenu.classList.remove("show--menu");
  };
  navLink.forEach((n) => n.addEventListener("click", linkAction));


  // Status Toggle (Rent vs Sale)
  const status = document.getElementById("status");
  const rentGroup = document.getElementById("rentPriceGroup");
  const saleGroup = document.getElementById("salePriceGroup");
  const rentPrice = document.getElementById("rentPrice");
  const salePrice = document.getElementById("salePrice");

  if (status) {
    status.addEventListener("change", () => {
      if (status.value === "rent") {
        rentGroup.style.display = "block";
        saleGroup.style.display = "none";
        // Client-side validation handles 'required' logically, 
        // but we can toggle HTML attribute for native hints if desired.
        // For this task, strict custom JS validation is the priority.
      } else if (status.value === "sale") {
        saleGroup.style.display = "block";
        rentGroup.style.display = "none";
      } else {
        rentGroup.style.display = "none";
        saleGroup.style.display = "none";
      }
    });
  }

  // Default Date
const availabilityInput = document.getElementById("availability");
if (availabilityInput && !availabilityInput.value) {
  availabilityInput.value = new Date().toISOString().split("T")[0];
}


 ///HEEEEEEEEEREEEEEEEEEEEEEEEEEEEEE !!!!!!!!!!!!!!!!!!!


  // --- NEW VALIDATION LOGIC ---

  const form = document.getElementById("addPropertyForm");
  const alertContainer = document.getElementById("alertContainer");

  if (form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault(); // Stop default submission

      // 1. Reset Errors
      document.querySelectorAll(".is-invalid").forEach((el) => {
        el.classList.remove("is-invalid");
      });
      alertContainer.innerHTML = "";
      
      let errors = [];
      let firstErrorField = null;

      // Helper to add error
      const addError = (field, message) => {
        if (field) {
            field.classList.add("is-invalid");
            if (!firstErrorField) firstErrorField = field;
        }
        errors.push(message);
      };

      // 2. Validate Required Fields
      const requiredIds = [
        { id: "propertyType", msg: "Le type de propriété est requis." },
        { id: "location", msg: "Le lieu est requis." },
        { id: "status", msg: "Le statut est requis." },
        { id: "rooms", msg: "Le nombre de chambres est requis." },
        { id: "bathrooms", msg: "Le nombre de toilettes est requis." },
        { id: "shower", msg: "Le nombre de douches est requis." },
        { id: "floor", msg: "L'étage est requis." },
        { id: "availability", msg: "La disponibilité est requise." },
      ];

      requiredIds.forEach((item) => {
        const field = document.getElementById(item.id);
        if (field && !field.value.trim()) {
          addError(field, item.msg);
        }
      });

      // 3. Conditional Logic
      if (status.value === "rent") {
        if (!rentPrice.value.trim()) {
          addError(rentPrice, "Le prix de location est requis.");
        }
        // Rent period is a select, usually has value, but good to check
        const rentPeriod = document.getElementById("rentPeriod");
        if (rentPeriod && !rentPeriod.value) {
            addError(rentPeriod, "La période de location est requise.");
        }
      } else if (status.value === "sale") {
        if (!salePrice.value.trim()) {
          addError(salePrice, "Le prix de vente est requis.");
        }
      }

      // 4. Handle Results
      if (errors.length > 0) {
        // Show Global Error
        const alertDiv = document.createElement("div");
        alertDiv.className = "alert alert-danger";
        alertDiv.role = "alert";
        alertDiv.innerHTML = `
          <strong>ATTENTION !! :</strong>
          <ul style="margin-top: 5px; margin-bottom: 0;">
            ${errors.map((err) => `<li>- ${err}</li>`).join("")}
          </ul>
        `;
        alertContainer.appendChild(alertDiv);

        // Scroll to first error
        if (firstErrorField) {
          firstErrorField.scrollIntoView({ behavior: "smooth", block: "center" });
          firstErrorField.focus(); 
        }
        
        // Scroll to top to see alert if no field focused (rare) or just to be safe
        if (!firstErrorField) {
            alertContainer.scrollIntoView({ behavior: "smooth" });
        }

      } else {
        // Success
        const alertDiv = document.createElement("div");
        alertDiv.className = "alert alert-success";
        alertDiv.role = "alert";
        alertDiv.innerHTML = `<strong>Succès !</strong> Données prêtes à l'envoi !`;
        alertContainer.appendChild(alertDiv);
        
        // Scroll to message
        alertContainer.scrollIntoView({ behavior: "smooth" });

        setTimeout(() => {
          form.submit(); // Envoie les données au PHP
        }, 500);
        
        // Reset Logic dependent on state
        rentGroup.style.display = "none";
        saleGroup.style.display = "none";
        if (availabilityInput && !availabilityInput.value) {
          availabilityInput.value = new Date().toISOString().split("T")[0];
        }
      }
    });

    // UX: Remove red border on input
    form.addEventListener("input", (e) => {
        if (e.target.classList.contains("is-invalid")) {
            e.target.classList.remove("is-invalid");
        }
        // Also remove if simple change (select)
    });
    form.addEventListener("change", (e) => {
        if (e.target.classList.contains("is-invalid")) {
            e.target.classList.remove("is-invalid");
        }
    });
  }
});

