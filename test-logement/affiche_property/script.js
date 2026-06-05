document.addEventListener("DOMContentLoaded", () => {
  // 1. Initialisation des icônes Lucide (si vous les utilisez encore via JS)
  if (window.lucide) {
    window.lucide.createIcons();
  }

  // 2. Gestion du Menu Mobile (Layout)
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

  // Fermer le menu mobile lors du clic sur un lien
  const navLinks = document.querySelectorAll(".nav__link");
  navLinks.forEach((n) => n.addEventListener("click", () => {
      navMenu.classList.remove("show--menu");
  }));
});