<?php
session_start() ;
// details.php - Page de détails d'une propriété
require_once '../connexion/database.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  die("ID de propriété manquant ou invalide.");
}

$id = (int)$_GET['id'];
$user_role = $_SESSION['user']['role'];

try {
  $stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ?");
  $stmt->execute([$id]);
  $property = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$property) die("Propriété non trouvée.");

  $stmtPhotos = $pdo->prepare("SELECT photo_path FROM property_photos WHERE property_id = ? ORDER BY is_main DESC");
  $stmtPhotos->execute([$id]);
  $photos = $stmtPhotos->fetchAll(PDO::FETCH_COLUMN);

  $mainImage = !empty($photos) ? '../uploads/' . $photos[0] : 'https://static.vecteezy.com/ti/vecteur-libre/p1/7872974-fichier-introuvable-illustration-avec-personnes-confuses-tenant-grosse-loupe-recherche-aucun-resultat-donnees-introuvables-concept-peut-etre-utilise-pour-site-web-landing-page-animation-etc-vectoriel.jpg';

  // Images secondaires (toutes sauf la principale)
  $secondaryImages = array_slice($photos, 1);

  $stmtAmenities = $pdo->prepare("SELECT amenity_name FROM property_amenities WHERE property_id = ?");
  $stmtAmenities->execute([$id]);
  $amenities = $stmtAmenities->fetchAll(PDO::FETCH_COLUMN);

  $stmtEmail_phone = $pdo->prepare("SELECT users.email, users.phone FROM properties JOIN users ON properties.user_id = users.id WHERE properties.id = ?");
  $stmtEmail_phone->execute([$id]);
  $user = $stmtEmail_phone->fetch(PDO::FETCH_ASSOC);
  $user['phone'] = ltrim($user['phone'], "0");
} catch (PDOException $e) {
  die("Erreur de base de données : " . $e->getMessage());
}
?>

<!doctype html>
<html lang="fr">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo htmlspecialchars(ucfirst($property['property_type']) . ' à ' . $property['location']); ?> - Safi Estates</title>
  <link rel="stylesheet" href="style.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.5.0/remixicon.css" />
  <link rel="stylesheet" href="../ajout_property/style.css" />
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    .details-main {
      padding: 120px 20px;
      max-width: 1200px;
      margin: 0 auto;
    }

    .detail-wrapper {
      background: white;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
      display: flex;
      flex-wrap: wrap;
    }

    .detail-image-container {
      flex: 1;
      min-width: 400px;
      height: auto;
      position: relative;
    }

    .detail-image-container img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      min-height: 400px;
    }

    .detail-content {
      flex: 1;
      padding: 40px;
      min-width: 300px;
    }

    .detail-header {
      margin-bottom: 20px;
      border-bottom: 1px solid #eee;
      padding-bottom: 20px;
    }

    .detail-title {
      font-size: 2rem;
      color: #1e3a52;
      margin-bottom: 10px;
    }

    .detail-price {
      font-size: 1.5rem;
      color: #5b85aa;
      font-weight: 700;
    }

    .detail-location {
      color: #666;
      margin-top: 10px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .detail-features {
      display: flex;
      gap: 15px;
      margin: 20px 0;
      flex-wrap: wrap;
    }

    .feature-tag {
      background: #f0f7ff;
      color: #5b85aa;
      padding: 8px 15px;
      border-radius: 50px;
      font-size: 0.9rem;
      display: flex;
      align-items: center;
      gap: 5px;
    }

    .detail-description {
      line-height: 1.6;
      color: #555;
      margin-bottom: 30px;
      white-space: pre-line;
    }

    .contact-agent-box {
      background: #fdfaf5;
      padding: 25px;
      border-radius: 15px;
      border: 1px solid #eee;
    }

    .contact-agent-box h3 {
      margin-bottom: 15px;
      color: #1e3a52;
    }

    .back-link {
      display: inline-block;
      margin-bottom: 20px;
      color: #5b85aa;
      text-decoration: none;
      font-weight: 500;
    }

    .back-link:hover {
      text-decoration: underline;
    }

    .card-btn-whatsapp {
      background-color: #23AD7D;
    }

    .card-btn-email {
      background-color: white;
    }

    .card-btn-whatsapp:hover {
      background-color: #2F6652;
    }

    .card-btn-email:hover {
      background-color: #3B6A7D;
      color: white !important;
      /* pour que le texte reste lisible */
    }

    /* ===== GALERIE SECONDAIRE ===== */
    .gallery-section {
      margin-top: 40px;
      background: white;
      border-radius: 20px;
      padding: 35px;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
    }

    .gallery-section h2 {
      color: #1e3a52;
      font-size: 1.4rem;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .gallery-section h2::after {
      content: '';
      flex: 1;
      height: 1px;
      background: #eee;
    }

    .gallery-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
      gap: 14px;
    }

    .gallery-item {
      position: relative;
      border-radius: 12px;
      overflow: hidden;
      aspect-ratio: 4/3;
      cursor: pointer;
      background: #f0f4f8;
    }

    .gallery-item img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
      transition: transform 0.4s ease;
    }

    .gallery-item:hover img {
      transform: scale(1.06);
    }

    .gallery-item-overlay {
      position: absolute;
      inset: 0;
      background: rgba(30, 58, 82, 0);
      display: flex;
      align-items: center;
      justify-content: center;
      transition: background 0.3s;
    }

    .gallery-item:hover .gallery-item-overlay {
      background: rgba(30, 58, 82, 0.35);
    }

    .gallery-item-overlay span {
      color: white;
      font-size: 2rem;
      opacity: 0;
      transition: opacity 0.3s;
    }

    .gallery-item:hover .gallery-item-overlay span {
      opacity: 1;
    }

    .gallery-empty {
      color: #aaa;
      font-style: italic;
      text-align: center;
      padding: 30px 0;
    }

    /* ===== LIGHTBOX ===== */
    .lightbox {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.92);
      z-index: 2000;
      align-items: center;
      justify-content: center;
      flex-direction: column;
      gap: 16px;
      padding: 20px;
    }

    .lightbox.open {
      display: flex;
    }

    .lightbox-img-wrap {
      position: relative;
      max-width: 90vw;
      max-height: 80vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .lightbox-img-wrap img {
      max-width: 100%;
      max-height: 80vh;
      border-radius: 12px;
      object-fit: contain;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
    }

    .lightbox-nav {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      background: rgba(255, 255, 255, 0.15);
      border: none;
      color: white;
      width: 44px;
      height: 44px;
      border-radius: 50%;
      font-size: 1.3rem;
      cursor: pointer;
      backdrop-filter: blur(4px);
      transition: background 0.2s;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .lightbox-nav:hover {
      background: rgba(255, 255, 255, 0.3);
    }

    .lightbox-nav.prev {
      left: -56px;
    }

    .lightbox-nav.next {
      right: -56px;
    }

    .lightbox-counter {
      color: rgba(255, 255, 255, 0.6);
      font-size: 0.9rem;
      letter-spacing: 0.05em;
    }

    .lightbox-close {
      position: fixed;
      top: 20px;
      right: 20px;
      background: rgba(255, 255, 255, 0.15);
      border: none;
      color: white;
      width: 44px;
      height: 44px;
      border-radius: 50%;
      font-size: 1.2rem;
      cursor: pointer;
      backdrop-filter: blur(4px);
      transition: background 0.2s;
    }

    .lightbox-close:hover {
      background: rgba(255, 255, 255, 0.3);
    }

    /* Miniatures lightbox */
    .lightbox-thumbs {
      display: flex;
      gap: 8px;
      overflow-x: auto;
      max-width: 90vw;
      padding: 4px 0;
    }

    .lightbox-thumbs::-webkit-scrollbar {
      height: 4px;
    }

    .lightbox-thumbs::-webkit-scrollbar-thumb {
      background: rgba(255, 255, 255, 0.3);
      border-radius: 2px;
    }

    .lightbox-thumb {
      width: 60px;
      height: 45px;
      border-radius: 6px;
      object-fit: cover;
      cursor: pointer;
      opacity: 0.5;
      border: 2px solid transparent;
      transition: all 0.2s;
      flex-shrink: 0;
    }

    .lightbox-thumb.active,
    .lightbox-thumb:hover {
      opacity: 1;
      border-color: #5b85aa;
    }

    @media (max-width: 768px) {
      .detail-wrapper {
        flex-direction: column;
      }

      .detail-image-container {
        min-width: 100%;
        min-height: 300px;
      }

      .detail-content {
        padding: 20px;
      }

      .gallery-grid {
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
      }

      .lightbox-nav.prev {
        left: -8px;
      }

      .lightbox-nav.next {
        right: -8px;
      }

      .gallery-section {
        padding: 20px;
      }
    }
  </style>
</head>

<body>
  <header class="header" id="header">
    <nav class="nav container">
      <div class="nav__logo">
        <i data-lucide="home"></i>
        <span>Safi Immo</span>
      </div>
      <div class="nav__menu" id="nav--menu">
        <ul class="nav__list">
          <li><a href="../affiche_property/index.php#Acceuil" class="nav__link">Accueil</a></li>
          <li><a href="../affiche_property/index.php#services" class="nav__link">Services</a></li>
          <li><a href="../affiche_property/index.php#Proprietes" class="nav__link">Propreites</a></li>
          <li><a href="../affiche_property/index.php#apropos" class="nav__link">A propos</a></li>
          <li><?php if (!empty($_SESSION['user'])) {?>
              <a href="../connexion/deconnexion.php" class="nav__link">Deconnexion</a>
            <?php } else { ?>
              <a href="../connexion/sing_in.php" class="nav__link">Connexion</a>
            <?php } ?>
          </li>
          <?php if (!empty($_SESSION['user']) && $user_role === "admin"): ?>
            <li><a href="../admin/admin.php" class="nav__link">Admin</a>
            </li>
          <?php endif; ?>
        </ul>
        <div class="nav__close" id="nav--close">
          <i class="ri-close-large-line"></i>
        </div>
      </div>
      <div class="nav__Toggle" id="nav--Toggle">
        <i class="ri-apps-2-fill"></i>
      </div>
    </nav>
  </header>

  <main class="details-main">
    <a href="../affiche_property/" class="back-link">← Retour aux propriétés</a>

    <div class="detail-wrapper">
      <div class="detail-image-container">
        <img src="<?php echo htmlspecialchars($mainImage); ?>" alt="<?php echo htmlspecialchars($property['property_type']); ?>">
      </div>

      <div class="detail-content">
        <div class="detail-header">
          <h1 class="detail-title">
            <?php echo htmlspecialchars(ucfirst($property['property_type']) . ' à ' . $property['location']); ?>
          </h1>
          <span class="detail-price">
            <?php
            if ($property['status'] === 'rent') {
              $price = number_format($property['rent_price'], 0, ',', ' ');
              $period = ($property['rent_period'] === 'month') ? 'Mois' : 'Jour';
              echo $price . ' MAD / ' . $period;
            } else {
              echo number_format($property['sale_price'], 0, ',', ' ') . ' MAD';
            }
            ?>
          </span>
          <div class="detail-location">
            <i data-lucide="map-pin"></i> <?php echo htmlspecialchars($property['location']); ?>
          </div>
        </div>

        <div class="detail-features">
          <?php if (!empty($property['rooms'])): ?>
            <span class="feature-tag"><i data-lucide="bed"></i> <?php echo $property['rooms']; ?> Chambres</span>
          <?php endif; ?>
          <?php if (!empty($property['bathrooms'])): ?>
            <span class="feature-tag"><i data-lucide="bath"></i> <?php echo $property['bathrooms']; ?> Sdb</span>
          <?php endif; ?>
          <?php if (!empty($property['surface'])): ?>
            <span class="feature-tag"><i data-lucide="maximize"></i> <?php echo $property['surface']; ?> m²</span>
          <?php endif; ?>
          <span class="feature-tag"><?php echo htmlspecialchars(ucfirst($property['property_type'])); ?></span>
        </div>

        <div class="detail-features">
          <?php foreach ($amenities as $amenity): ?>
            <span class="feature-tag" style="background:#e3f2fd; color:#1565c0;">
              <?php echo htmlspecialchars($amenity); ?>
            </span>
          <?php endforeach; ?>
        </div>

        <div class="detail-description">
          <?php echo nl2br(htmlspecialchars($property['description'])); ?>
        </div>

        <div class="contact-agent-box">
          <h3>Intéressé par ce bien ?</h3>
          <p style="margin-bottom:15px;">Contactez notre agent pour une visite.</p>
          <button id="submitBtnWhatsapp" class="card-btn card-btn-whatsapp" style="display:flex; align-items:center; justify-content:center; gap:8px; padding:8px 12px;  border:none; border-radius:5px; cursor:pointer;"
            onclick="EnvoyerWhatsapp()">
            <a style="color: white ;display:flex; align-items:center; gap:8px;"> <img src="https://upload.wikimedia.org/wikipedia/commons/6/6b/WhatsApp.svg"
                alt="WhatsApp"
                width="20"
                height="20"> <?php echo $user['phone']; ?></a>
          </button>
          <?php $user['phone'] = preg_replace('/[^0-9]/', '', $user['phone']); ?>
          <button
            class="card-btn card-btn-email"
            id="submitBtnEmail"
            style="color:#1e3a52; border:1px solid #1e3a52; margin-top:10px; "
            onclick="EnvoyerEmail()">
            ✉ Envoyer un email
          </button>
        </div>
      </div>
    </div>

    <!-- ===== GALERIE SECONDAIRE ===== -->
    <?php if (!empty($secondaryImages)): ?>
      <div class="gallery-section">
        <h2>📷 L'interieure du propriété</h2>

        <div class="gallery-grid" id="galleryGrid">
          <?php foreach ($secondaryImages as $index => $photo): ?>
            <div class="gallery-item" onclick="openLightbox(<?php echo $index; ?>)">
              <img
                src="../uploads/<?php echo htmlspecialchars($photo); ?>"
                alt="Photo <?php echo $index + 1; ?> de la propriété"
                loading="lazy" />
              <div class="gallery-item-overlay">
                <span>🔍</span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php else: ?>
      <div class="gallery-section">
        <h2>📷 Photos du propriété</h2>
        <p class="gallery-empty">Aucune photo supplémentaire disponible pour ce bien.</p>
      </div>
    <?php endif; ?>

  </main>

  <!-- ===== LIGHTBOX ===== -->
  <div class="lightbox" id="lightbox">
    <button class="lightbox-close" onclick="closeLightbox()">✕</button>

    <div class="lightbox-img-wrap">
      <button class="lightbox-nav prev" onclick="changeImage(-1)">‹</button>
      <img id="lightboxImg" src="" alt="Vue agrandie" />
      <button class="lightbox-nav next" onclick="changeImage(1)">›</button>
    </div>

    <p class="lightbox-counter" id="lightboxCounter"></p>

    <div class="lightbox-thumbs" id="lightboxThumbs"></div>
  </div>

  <script>
    // Tableau des images secondaires passé depuis PHP
    const galleryImages = <?php echo json_encode(array_map(fn($p) => '../uploads/' . $p, $secondaryImages)); ?>;
    let currentIndex = 0;

    function openLightbox(index) {
      currentIndex = index;
      document.getElementById("lightbox").classList.add("open");
      buildThumbs();
      updateLightbox();
    }

    function closeLightbox() {
      document.getElementById("lightbox").classList.remove("open");
    }

    function changeImage(dir) {
      currentIndex = (currentIndex + dir + galleryImages.length) % galleryImages.length;
      updateLightbox();
    }

    function updateLightbox() {
      document.getElementById("lightboxImg").src = galleryImages[currentIndex];
      document.getElementById("lightboxCounter").textContent = (currentIndex + 1) + " / " + galleryImages.length;

      // Mettre à jour la miniature active
      document.querySelectorAll(".lightbox-thumb").forEach((t, i) => {
        t.classList.toggle("active", i === currentIndex);
      });

      // Scroll vers la miniature active
      const activeThumb = document.querySelector(".lightbox-thumb.active");
      if (activeThumb) activeThumb.scrollIntoView({
        behavior: "smooth",
        block: "nearest",
        inline: "center"
      });
    }

    function buildThumbs() {
      const container = document.getElementById("lightboxThumbs");
      if (container.children.length > 0) return; // Déjà construit
      galleryImages.forEach((src, i) => {
        const img = document.createElement("img");
        img.src = src;
        img.className = "lightbox-thumb";
        img.alt = "Miniature " + (i + 1);
        img.onclick = () => {
          currentIndex = i;
          updateLightbox();
        };
        container.appendChild(img);
      });
    }

    // Fermer en cliquant sur le fond
    document.getElementById("lightbox").addEventListener("click", function(e) {
      if (e.target === this) closeLightbox();
    });

    // Navigation clavier
    document.addEventListener("keydown", e => {
      if (!document.getElementById("lightbox").classList.contains("open")) return;
      if (e.key === "ArrowRight") changeImage(1);
      if (e.key === "ArrowLeft") changeImage(-1);
      if (e.key === "Escape") closeLightbox();
    });

    // Initialisation Lucide + Menu mobile
    document.addEventListener("DOMContentLoaded", () => {
      lucide.createIcons();

      const navMenu = document.getElementById("nav--menu"),
        navToggle = document.getElementById("nav--Toggle"),
        navClose = document.getElementById("nav--close");

      if (navToggle) navToggle.addEventListener("click", () => navMenu.classList.add("show--menu"));
      if (navClose) navClose.addEventListener("click", () => navMenu.classList.remove("show--menu"));

      document.querySelectorAll(".nav__link").forEach(n =>
        n.addEventListener("click", () => navMenu.classList.remove("show--menu"))
      );
    });


    function EnvoyerEmail() {

      const to = "<?php echo htmlspecialchars($user['email']); ?>";
      const subject = encodeURIComponent("Demande concernant votre propriété");
      const body = encodeURIComponent(
        "Bonjour, je suis intéressé par votre <?php echo htmlspecialchars($property['property_type']); ?> situé à <?php echo htmlspecialchars($property['location']); ?>."
      );

      //  Ouvre Gmail directement dans le navigateur
      const gmailUrl = `https://mail.google.com/mail/?view=cm&to=${to}&su=${subject}&body=${body}`;

      const btn = document.getElementById('submitBtnEmail');
      btn.textContent = 'Opening Gmail...';
      btn.disabled = true;

      setTimeout(() => {
        window.open(gmailUrl, '_blank');
        btn.textContent = 'Send Message';
        btn.disabled = false;

      }, 1000);
    }

    function EnvoyerWhatsapp() {
      // Le numéro est déjà nettoyé par ltrim() en PHP (sans le 0)
      const phone = "<?php echo htmlspecialchars($user['phone']); ?>";

      const message = encodeURIComponent(
        "Bonjour, je suis intéressé par votre <?php echo htmlspecialchars($property['property_type']); ?> situé à <?php echo htmlspecialchars($property['location']); ?>."
      );

      const whatsappUrl = `https://wa.me/${phone}?text=${message}`;

      const btn = document.getElementById('submitBtnWhatsapp');
      btn.disabled = true;

      setTimeout(() => {
        window.open(whatsappUrl, '_blank');
        btn.disabled = false;
      }, 1000);
    }
  </script>
</body>

</html>