<?php
session_start();

// Si la variable de session 'user' n'existe pas, l'utilisateur n'est pas connecté
if (!isset($_SESSION['user'])) {
  // On le renvoie immédiatement vers la page de connexion
  header('Location: ../connexion/sing_in.php');
  exit(); // Très important : arrête l'exécution du script ici
}
$user_role = $_SESSION['user']['role'];
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Safi - Add New Property</title>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script>
    window.addEventListener("DOMContentLoaded", () => {
      lucide.createIcons();
    });
  </script>
  <!-- Google Fonts: Poppins -->
  <link
    href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap"
    rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.5.0/remixicon.css" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
</head>

<body>
  <!-- Header -->
  <header class="header" id="header">
    <nav class="nav container">
      <div class="nav__logo">
        <i data-lucide="home"></i>
        <span>Safi</span>
      </div>

      <div class="nav__menu" id="nav--menu">
        <ul class="nav__list">
          <li><a href="../affiche_property/index.php" class="nav__link">Accueil</a></li>
          <li><a href="../affiche_property/index.php#services" class="nav__link">Services</a></li>
          <li><a href="../affiche_property/index.php#propre" class="nav__link">Propreites</a></li>
          <li><a href="#products" class="nav__link">A propos</a></li>
          <li><a href="../connexion/deconnexion.php" class="nav__link">Deconnexion</a></li>
          <?php if (!empty($_SESSION['user']) && $user_role === "admin"): ?>
            <li><a href="../admin/admin.php" class="nav__link">Admin</a>
            </li>
          <?php endif; ?>
        </ul>
        <!-- nav close -->
        <div class="nav__close" id="nav--close">
          <i class="ri-close-large-line"></i>
        </div>
      </div>
      <!-- nav toggle -->
      <div class="nav__Toggle" id="nav--Toggle">
        <i class="ri-apps-2-fill"></i>
      </div>
    </nav>
  </header>

  <main class="container">
    <div class="card">
      <h1 class="page-title">Ajouter une nouvelle propriété</h1>

      <!-- Container for JS Alerts -->
      <div id="alertContainer"></div>

      <?php
      if ($_SERVER["REQUEST_METHOD"] == "POST") {
        require_once "../connexion/database.php";

        // 1. Récupération des données
        $user_id     = $_SESSION['user']['id'];
        $type        = $_POST['propertyType'];
        $location    = $_POST['location'];
        $status      = $_POST['status'];
        $rentPrice   = !empty($_POST['rentPrice']) ? $_POST['rentPrice'] : null;
        $rentPeriod  = !empty($_POST['rentPeriod']) ? $_POST['rentPeriod'] : null;
        $salePrice   = !empty($_POST['salePrice']) ? $_POST['salePrice'] : null;
        $surface     = $_POST['surface'] ?? null;
        $rooms       = $_POST['rooms'];
        $bathrooms   = $_POST['bathrooms'];
        $shower      = $_POST['shower'];
        $floor       = $_POST['floor'];
        $furnished   = $_POST['furnished'] ?? 'no';
        $availability = $_POST['availability'];
        $description = $_POST['description'] ?? '';

        // 2. Insertion de la propriété
        $sql = "INSERT INTO properties (user_id, property_type, location, status, rent_price, rent_period, sale_price, surface, rooms, bathrooms, shower, floor, furnished, availability, description) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
          $user_id,
          $type,
          $location,
          $status,
          $rentPrice,
          $rentPeriod,
          $salePrice,
          $surface,
          $rooms,
          $bathrooms,
          $shower,
          $floor,
          $furnished,
          $availability,
          $description
        ]);

        $property_id = $pdo->lastInsertId();

        // 3. Insertion des équipements (Amenities)
        if (isset($_POST['amenities']) && is_array($_POST['amenities'])) {
          $stmtA = $pdo->prepare("INSERT INTO property_amenities (property_id, amenity_name) VALUES (?, ?)");
          foreach ($_POST['amenities'] as $amenity) {
            $stmtA->execute([$property_id, $amenity]);
          }
        }

        // 4. Gestion des Photos (Upload physique)
        if (isset($_FILES['photos'])) {
          $uploadDir = '../uploads/';
          if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

          foreach ($_FILES['photos']['tmp_name'] as $key => $tmpName) {
            if ($_FILES['photos']['error'][$key] === 0) {
              $fileName = time() . '_' . $_FILES['photos']['name'][$key];
              $targetPath = $uploadDir . $fileName;

              if (move_uploaded_file($tmpName, $targetPath)) {
                $stmtP = $pdo->prepare("INSERT INTO property_photos (property_id, photo_path, is_main) VALUES (?, ?, ?)");
                // La première photo est définie comme principale (is_main = 1)
                $isMain = ($key === 0) ? 1 : 0;
                $stmtP->execute([$property_id, $fileName, $isMain]);
              }
            }
          }
        }

        header("Location: form.php?success=1");
        exit();
      }
      ?>
      <form id="addPropertyForm" method="post" enctype="multipart/form-data">
        <!-- Section B: Property Details -->
        <section class="form-section">
          <div id="alertContainer">
            <?php if (isset($_GET['success'])): ?>
              <div class="alert alert-success">
                <strong>Succès !</strong> Votre propriété a été enregistrée avec succès dans la base de données.
              </div>
              <script>
                setTimeout(function() {
                  window.location.href = "../affiche_property/index.php#Proprietes";
                }, 1000); // 2 secondes
              </script>
            <?php endif; ?>
          </div>
          <h2 class="section-title">Détails de la propriété</h2>
          <div class="form-grid">
            <div class="form-group">
              <label for="propertyType">Type de propriété <span class="required">*</span></label>
              <select id="propertyType" name="propertyType">
                <option value="">-- Choisir --</option>
                <option value="villa">Villa</option>
                <option value="appartement">Appartement</option>
                <option value="riad">Riad</option>
                <option value="studio">Studio</option>
              </select>
            </div>

            <div class="form-group">
              <label for="location">Lieu <span class="required">*</span></label>
              <select name="location" id="location">
                <option value="">-- Choisir --</option>
                <option value="azib_derai">Azib Derai</option>
                <option value="achbar">Achbar</option>
                <option value="bled_eljed">Bled Eljed</option>
                <option value="bahia">Bahia</option>
                <option value="biar">Biar</option>
                <option value="biyada">Biyada</option>
                <option value="chenguite">Chenguite</option>
                <option value="darb_lfarrane">Darb Lfarrane</option>
                <option value="darb_moulay_hassan">Darb Moulay Hassan</option>
                <option value="hay_anas">Hay Anas</option>
                <option value="driba_lamziwka">Driba Lamziwka</option>
                <option value="hay_el_bouwab">Hay El Bouwab</option>
                <option value="hay_el_majd">Hay El Majd</option>
                <option value="hay_essaada">Hay Essaâda</option>
                <option value="hay_oued_el_bacha">Hay Oued El Bacha</option>
                <option value="hrayat_albayde">Hrayat Albayde</option>
                <option value="el_matar_cite_aviation">El Matar (Cité Aviation)</option>
                <option value="essaada">Essaada</option>
                <option value="el_massira_boukalli">El Massira BOUKALLI</option>
                <option value="ijennane">Ijennane</option>
                <option value="jawhara">Jawhara</option>
                <option value="jerifat">Jerifat</option>
                <option value="jnane_el_mestari">Jnane El Mestari</option>
                <option value="jnane_chkouri">Jnane Chkouri</option>
                <option value="jnane_colonne_1_2">Jnane Colonne 1 et 2</option>
                <option value="jnane_illane">Jnane Illane</option>
                <option value="jnane_zitoune">Jnane Zitoune (Tajziate)</option>
                <option value="kawki">Kawki</option>
                <option value="koudia_al_baida">Koudia al Baida</option>
                <option value="korse">Korse</option>
                <option value="lala_hnia_hamria">Lala Hnia Hamria</option>
                <option value="mdina_kdima">M'dina K'dima (l'ancienne médina)</option>
                <option value="miftah_el_kheir">Miftah el kheir</option>
                <option value="mouna">Mouna</option>
                <option value="ourida_1_2">Ourida 1 et 2</option>
                <option value="plateau">Plateau</option>
                <option value="rhat_a_rih">Rhat A Rih</option>
                <option value="saaida_1_2">Saâida 1 et 2</option>
              </select>

            </div>

            <div class="form-group">
              <label>Statut <span class="required">*</span></label>
              <select id="status" name="status">
                <option value="">-- Choisir --</option>
                <option value="rent">À louer</option>
                <option value="sale">À vendre</option>
              </select>
            </div>

            <div class="form-group" id="rentPriceGroup">
              <label>Prix de location <span class="required">*</span></label>
              <input type="number" id="rentPrice" name="rentPrice" placeholder="ex: 2500" />

              <select id="rentPeriod" name="rentPeriod">
                <option value="month">Par mois</option>
                <option value="day">Par jour</option>
              </select>
            </div>

            <div class="form-group" id="salePriceGroup">
              <label>Prix de vente <span class="required">*</span></label>
              <input type="number" id="salePrice" name="salePrice" placeholder="ex: 750000" />
            </div>

            <div class="form-group">
              <label for="surface">Surface (m²)</label>
              <input type="number" id="surface" placeholder="ex: 90" name="surface" />
            </div>

            <div class="form-group">
              <label for="rooms">Nombre de chambres <span class="required">*</span></label>
              <input type="number" id="rooms" name="rooms" placeholder="ex: 3" />

            </div>

            <div class="form-group">
              <label for="bathrooms">Nombre de toilette
                <span class="required">*</span></label>
              <input type="number" id="bathrooms" name="bathrooms" placeholder="ex: 2" />

            </div>

            <div class="form-group">
              <label for="shower">Nombre de douche
                <span class="required">*</span></label>
              <input type="number" id="shower" placeholder="ex: 2" name="shower" />

            </div>

            <div class="form-group">
              <label for="floor">Étage <span class="required">*</span></label>
              <input type="number" id="floor" name="floor" placeholder="e.g. 2 sur 5" />
            </div>

            <div class="form-group">
              <label for="furnished">Meublé ?</label>
              <select id="furnished" name="furnished">
                <option value="yes">Oui</option>
                <option value="no">Non</option>
              </select>
            </div>

            <div class="form-group">
              <label for="availability">Disponibilité <span class="required">*</span></label>
              <input type="date" id="availability" name="availability" />

            </div>
          </div>

          <div class="form-group full-width">
            <label for="description">Description</label>
            <textarea
              id="description"
              rows="5"
              name="description"
              placeholder="Parlez-nous de votre propriété..."></textarea>
          </div>

          <!-- Photo Upload Area -->
          <div class="form-group full-width">
            <label>Photos</label>
            <div class="photo-upload-area">
              <div class="upload-icon">📷</div>
              <p>Glissez et déposez les photos ici</p>
              <p class="sub-text">ou cliquez pour parcourir</p>
              <input type="file" name="photos[]" multiple hidden />
              <small>1 ere photo a enregistrer considerer comme photo principale qui sera afficher dans la page principale du site !!</small>
            </div>
          </div>

          <!-- Amenities -->
          <div class="form-group full-width">
            <label>Équipements</label>
            <div class="amenities-grid">
              <label class="checkbox-label"><input type="checkbox" name="amenities[]" value="Piscine" /> Piscine</label>
              <label class="checkbox-label"><input type="checkbox" name="amenities[]" value="Jardin" /> Jardin</label>
              <label class="checkbox-label"><input type="checkbox" name="amenities[]" value="Vue sur la mer" /> Vue sur la mer</label>
              <label class="checkbox-label"><input type="checkbox" name="amenities[]" value="WiFi" /> WiFi</label>
              <label class="checkbox-label"><input type="checkbox" name="amenities[]" value="Parking" /> Parking</label>
              <label class="checkbox-label"><input type="checkbox" name="amenities[]" value="Climatisation" /> Climatisation</label>
              <label class="checkbox-label"><input type="checkbox" name="amenities[]" value="Ascenseur" /> Ascenseur</label>
              <label class="checkbox-label"><input type="checkbox" name="amenities[]" value="Balcon" /> Balcon</label>
            </div>
          </div>
        </section>

        <div class="form-footer">
          <button type="submit" class="submit-btn" name="soumettre">
            Soumettre la propriété
          </button>
        </div>
      </form>
    </div>
  </main>

  <script src="script.js"></script>
</body>

</html>