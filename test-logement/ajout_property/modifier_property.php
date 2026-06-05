<?php
session_start();
require_once '../connexion/database.php';


// Auth
if (!isset($_SESSION['user'])) {
    header('Location: ../connexion/sing_in.php');
    exit();
}

// Validate ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID de propriété manquant ou invalide.");
}

$id     = (int) $_GET['id'];
$userId = (int) $_SESSION['user']['id'];

//  Petite fonction pour charger la propriété + photos + amenities

function loadProperty(PDO $pdo, int $id, int $userId): array
{
    // Propriété (sécurisée par user_id)
    $stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $userId]);
    $property = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$property) {
        die("Propriété non trouvée ou accès refusé.");
    }

    // Photos (main first)
    $stmtPhotos = $pdo->prepare("SELECT id, photo_path, is_main FROM property_photos WHERE property_id = ? ORDER BY is_main DESC, id DESC");
    $stmtPhotos->execute([$id]);
    $photos = $stmtPhotos->fetchAll(PDO::FETCH_ASSOC);

    // Amenities
    $stmtAmenities = $pdo->prepare("SELECT amenity_name FROM property_amenities WHERE property_id = ?");
    $stmtAmenities->execute([$id]);
    $amenities = $stmtAmenities->fetchAll(PDO::FETCH_COLUMN);

    return [$property, $photos, $amenities];
}

//  Upload multiple photos, returns array of saved file names

function uploadPhotos(array $files): array
{
    $saved = [];

    // dossier uploads
    $uploadDir = __DIR__ . '/../uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    // si aucun fichier
    if (empty($files['name'][0])) {
        return $saved;
    }

    for ($i = 0; $i < count($files['name']); $i++) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;

        $tmp  = $files['tmp_name'][$i];
        $name = $files['name'][$i];

        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ext, $allowed)) continue;

        // nom unique
        $newName = uniqid('prop_', true) . '.' . $ext;
        $dest = $uploadDir . $newName;

        if (move_uploaded_file($tmp, $dest)) {
            $saved[] = $newName;
        }
    }

    return $saved;
}

// 3) TRAITEMENT POST (UPDATE)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['modifier'])) {

    // Récupération inputs
    $propertyType = $_POST['propertyType'] ?? '';
    $location     = $_POST['location'] ?? '';
    $status       = $_POST['status'] ?? '';

    $rentPrice  = isset($_POST['rentPrice']) && $_POST['rentPrice'] !== '' ? (float) $_POST['rentPrice'] : null;
    $rentPeriod = isset($_POST['rent_period']) && $_POST['rent_period'] !== '' ? $_POST['rent_period'] : null;

    $salePrice  = isset($_POST['salePrice']) && $_POST['salePrice'] !== '' ? (float) $_POST['salePrice'] : null;

    $surface      = isset($_POST['surface']) && $_POST['surface'] !== '' ? (float) $_POST['surface'] : null;
    $rooms        = isset($_POST['rooms']) && $_POST['rooms'] !== '' ? (int) $_POST['rooms'] : null;
    $bathrooms    = isset($_POST['bathrooms']) && $_POST['bathrooms'] !== '' ? (int) $_POST['bathrooms'] : null;
    $shower       = isset($_POST['shower']) && $_POST['shower'] !== '' ? (int) $_POST['shower'] : null;
    $floor        = isset($_POST['floor']) && $_POST['floor'] !== '' ? (int) $_POST['floor'] : null;
    $furnished    = $_POST['furnished'] ?? '';
    $availability = $_POST['availability'] ?? null;
    $description  = $_POST['description'] ?? '';

    // Nettoyage selon status
    if ($status === 'rent') {
        $salePrice = null;
    } elseif ($status === 'sale') {
        $rentPrice = null;
        $rentPeriod = null;
    }

    // Validation
    if (empty($propertyType) || empty($location) || empty($status) || empty($availability)) {
        die("Champs obligatoires manquants.");
    }
    if ($status === 'rent' && ($rentPrice === null || $rentPeriod === null)) {
        die("Prix de location et période requis.");
    }
    if ($status === 'sale' && $salePrice === null) {
        die("Prix de vente requis.");
    }

    try {
        $pdo->beginTransaction();

        // Vérifier ownership
        $check = $pdo->prepare("SELECT id FROM properties WHERE id = ? AND user_id = ?");
        $check->execute([$id, $userId]);
        if (!$check->fetch()) {
            $pdo->rollBack();
            die("Accès refusé.");
        }

        // Update properties
        $stmt = $pdo->prepare("
            UPDATE properties SET
                property_type = ?,
                location = ?,
                status = ?,
                rent_price = ?,
                rent_period = ?,
                sale_price = ?,
                surface = ?,
                rooms = ?,
                bathrooms = ?,
                shower = ?,
                floor = ?,
                furnished = ?,
                availability = ?,
                description = ?
            WHERE id = ? AND user_id = ?
        ");

        $stmt->execute([
            $propertyType,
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
            $description,
            $id,
            $userId
        ]);

        // Amenities: reset then insert
        $pdo->prepare("DELETE FROM property_amenities WHERE property_id = ?")->execute([$id]);

        if (!empty($_POST['amenities']) && is_array($_POST['amenities'])) {
            $stmtA = $pdo->prepare("INSERT INTO property_amenities (property_id, amenity_name) VALUES (?, ?)");
            foreach ($_POST['amenities'] as $amenity) {
                $stmtA->execute([$id, $amenity]);
            }
        }

        // Photos: si nouvelles photos => upload + insert
        if (!empty($_FILES['photos'])) {
            $savedPhotos = uploadPhotos($_FILES['photos']);

            if (!empty($savedPhotos)) {
                // Option: mettre la première nouvelle photo comme main
                // (tu peux aussi garder l’ancienne main, au choix)
                // Ici: on met is_main=0 partout, puis la 1ère nouvelle en main
                $pdo->prepare("UPDATE property_photos SET is_main = 0 WHERE property_id = ?")->execute([$id]);

                $stmtP = $pdo->prepare("INSERT INTO property_photos (property_id, photo_path, is_main) VALUES (?, ?, ?)");
                foreach ($savedPhotos as $index => $fileName) {
                    $isMain = ($index === 0) ? 1 : 0;
                    $stmtP->execute([$id, $fileName, $isMain]);
                }
            }
        }

        $pdo->commit();

        // Redirection => recharge les nouvelles valeurs depuis la DB
        header("Location: modifier_property.php?id=" . $id . "&success=1");
        exit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        die("Erreur de modification: " . $e->getMessage());
    }
}

// CHARGER les données pour affichage (GET ou après redirect)
[$property, $photos, $amenities] = loadProperty($pdo, $id, $userId);

// Définir image principale
$mainImage = !empty($photos)
    ? '../uploads/' . $photos[0]['photo_path']
    : 'https://via.placeholder.com/600x400?text=Pas+d+image';
?>
<!doctype html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Safi - Modifier Propriété</title>

    <link rel="stylesheet" href="style.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <main class="container">
        <div class="card">
            <h1 class="page-title">Modifier cette propriété</h1>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <strong>  ✅ Succès !</strong> Propriété modifiée ! Redirection en cours...
                </div>
                <script>
                    setTimeout(function() {
                        window.location.href = "../affiche_property/index.php#Proprietes";
                    }, 1000); // 2 secondes
                </script>
            <?php endif; ?>

            <form action="modifier_property.php?id=<?= $id ?>" method="post" enctype="multipart/form-data">
                <section class="form-section">
                    <h2 class="section-title">Détails de la propriété</h2>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Type de propriété <span class="required">*</span></label>
                            <select name="propertyType" required>
                                <option value="">-- Choisir --</option>
                                <option value="villa" <?= $property['property_type'] === 'villa' ? 'selected' : '' ?>>Villa</option>
                                <option value="appartement" <?= $property['property_type'] === 'appartement' ? 'selected' : '' ?>>Appartement</option>
                                <option value="riad" <?= $property['property_type'] === 'riad' ? 'selected' : '' ?>>Riad</option>
                                <option value="studio" <?= $property['property_type'] === 'studio' ? 'selected' : '' ?>>Studio</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Lieu <span class="required">*</span></label>
                            <select name="location" required>
                                <option value="">-- Choisir une localisation --</option>

                                <option value="azib_derai" <?= $property['location'] == 'azib_derai' ? 'selected' : '' ?>>Azib Derai</option>
                                <option value="achbar" <?= $property['location'] == 'achbar' ? 'selected' : '' ?>>Achbar</option>
                                <option value="bled_eljed" <?= $property['location'] == 'bled_eljed' ? 'selected' : '' ?>>Bled Eljed</option>
                                <option value="bahia" <?= $property['location'] == 'bahia' ? 'selected' : '' ?>>Bahia</option>
                                <option value="biar" <?= $property['location'] == 'biar' ? 'selected' : '' ?>>Biar</option>
                                <option value="biyada" <?= $property['location'] == 'biyada' ? 'selected' : '' ?>>Biyada</option>
                                <option value="chenguite" <?= $property['location'] == 'chenguite' ? 'selected' : '' ?>>Chenguite</option>
                                <option value="darb_lfarrane" <?= $property['location'] == 'darb_lfarrane' ? 'selected' : '' ?>>Darb Lfarrane</option>
                                <option value="darb_moulay_hassan" <?= $property['location'] == 'darb_moulay_hassan' ? 'selected' : '' ?>>Darb Moulay Hassan</option>
                                <option value="hay_anas" <?= $property['location'] == 'hay_anas' ? 'selected' : '' ?>>Hay Anas</option>
                                <option value="driba_lamziwka" <?= $property['location'] == 'driba_lamziwka' ? 'selected' : '' ?>>Driba Lamziwka</option>
                                <option value="hay_el_bouwab" <?= $property['location'] == 'hay_el_bouwab' ? 'selected' : '' ?>>Hay El Bouwab</option>
                                <option value="hay_el_majd" <?= $property['location'] == 'hay_el_majd' ? 'selected' : '' ?>>Hay El Majd</option>
                                <option value="hay_essaada" <?= $property['location'] == 'hay_essaada' ? 'selected' : '' ?>>Hay Essaâda</option>
                                <option value="hay_oued_el_bacha" <?= $property['location'] == 'hay_oued_el_bacha' ? 'selected' : '' ?>>Hay Oued El Bacha</option>
                                <option value="hrayat_albayde" <?= $property['location'] == 'hrayat_albayde' ? 'selected' : '' ?>>Hrayat Albayde</option>
                                <option value="el_matar_cite_aviation" <?= $property['location'] == 'el_matar_cite_aviation' ? 'selected' : '' ?>>El Matar (Cité Aviation)</option>
                                <option value="essaada" <?= $property['location'] == 'essaada' ? 'selected' : '' ?>>Essaada</option>
                                <option value="el_massira_boukalli" <?= $property['location'] == 'el_massira_boukalli' ? 'selected' : '' ?>>El Massira Boukalli</option>
                                <option value="ijennane" <?= $property['location'] == 'ijennane' ? 'selected' : '' ?>>Ijennane</option>
                                <option value="jawhara" <?= $property['location'] == 'jawhara' ? 'selected' : '' ?>>Jawhara</option>
                                <option value="jerifat" <?= $property['location'] == 'jerifat' ? 'selected' : '' ?>>Jerifat</option>
                                <option value="jnane_el_mestari" <?= $property['location'] == 'jnane_el_mestari' ? 'selected' : '' ?>>Jnane El Mestari</option>
                                <option value="jnane_chkouri" <?= $property['location'] == 'jnane_chkouri' ? 'selected' : '' ?>>Jnane Chkouri</option>
                                <option value="jnane_colonne_1_2" <?= $property['location'] == 'jnane_colonne_1_2' ? 'selected' : '' ?>>Jnane Colonne 1 et 2</option>
                                <option value="jnane_illane" <?= $property['location'] == 'jnane_illane' ? 'selected' : '' ?>>Jnane Illane</option>
                                <option value="jnane_zitoune" <?= $property['location'] == 'jnane_zitoune' ? 'selected' : '' ?>>Jnane Zitoune (Tajziate)</option>
                                <option value="kawki" <?= $property['location'] == 'kawki' ? 'selected' : '' ?>>Kawki</option>
                                <option value="koudia_al_baida" <?= $property['location'] == 'koudia_al_baida' ? 'selected' : '' ?>>Koudia Al Baida</option>
                                <option value="korse" <?= $property['location'] == 'korse' ? 'selected' : '' ?>>Korse</option>
                                <option value="lala_hnia_hamria" <?= $property['location'] == 'lala_hnia_hamria' ? 'selected' : '' ?>>Lala Hnia Hamria</option>
                                <option value="mdina_kdima" <?= $property['location'] == 'mdina_kdima' ? 'selected' : '' ?>>M'dina K'dima</option>
                                <option value="miftah_el_kheir" <?= $property['location'] == 'miftah_el_kheir' ? 'selected' : '' ?>>Miftah El Kheir</option>
                                <option value="mouna" <?= $property['location'] == 'mouna' ? 'selected' : '' ?>>Mouna</option>
                                <option value="ourida_1_2" <?= $property['location'] == 'ourida_1_2' ? 'selected' : '' ?>>Ourida 1 et 2</option>
                                <option value="plateau" <?= $property['location'] == 'plateau' ? 'selected' : '' ?>>Plateau</option>
                                <option value="rhat_a_rih" <?= $property['location'] == 'rhat_a_rih' ? 'selected' : '' ?>>Rhat A Rih</option>
                                <option value="saaida_1_2" <?= $property['location'] == 'saaida_1_2' ? 'selected' : '' ?>>Saâida 1 et 2</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Statut <span class="required">*</span></label>
                            <select name="status" id="status" required>
                                <option value="">-- Choisir un statut --</option>
                                <option value="rent" <?= $property['status'] === 'rent' ? 'selected' : '' ?>>À Louer</option>
                                <option value="sale" <?= $property['status'] === 'sale' ? 'selected' : '' ?>>À Vendre</option>
                            </select>
                        </div>

                        <div class="form-group" id="rentPriceGroup" style="<?= $property['status'] === 'rent' ? 'display:block' : 'display:none;' ?>">
                            <label>Prix de location <span class="required">*</span></label>
                            <input type="number" name="rentPrice" placeholder="ex: 2500" value="<?= htmlspecialchars($property['rent_price'] ?? '') ?>" />
                            <select name="rent_period">
                                <option value="month" <?= ($property['rent_period'] ?? '') === 'month' ? 'selected' : '' ?>>Par mois</option>
                                <option value="day" <?= ($property['rent_period'] ?? '') === 'day' ? 'selected' : '' ?>>Par jour</option>
                            </select>
                        </div>

                        <div class="form-group" id="salePriceGroup" style="<?= $property['status'] === 'sale' ? 'display:block' : 'display:none;' ?>">
                            <label>Prix de vente <span class="required">*</span></label>
                            <input type="number" name="salePrice" placeholder="ex: 750000" value="<?= htmlspecialchars($property['sale_price'] ?? '') ?>" />
                        </div>

                        <div class="form-group">
                            <label>Surface (m²)</label>
                            <input type="number" name="surface" value="<?= htmlspecialchars($property['surface'] ?? '') ?>" />
                        </div>

                        <div class="form-group">
                            <label>Nombre de chambres <span class="required">*</span></label>
                            <input type="number" name="rooms" value="<?= htmlspecialchars($property['rooms'] ?? '') ?>" />
                        </div>

                        <div class="form-group">
                            <label>Nombre de toilette <span class="required">*</span></label>
                            <input type="number" name="bathrooms" value="<?= htmlspecialchars($property['bathrooms'] ?? '') ?>" />
                        </div>

                        <div class="form-group">
                            <label>Nombre de douche <span class="required">*</span></label>
                            <input type="number" name="shower" value="<?= htmlspecialchars($property['shower'] ?? '') ?>" />
                        </div>

                        <div class="form-group">
                            <label>Étage <span class="required">*</span></label>
                            <input type="number" name="floor" value="<?= htmlspecialchars($property['floor'] ?? '') ?>" />
                        </div>

                        <div class="form-group">
                            <label>Meublé ?</label>
                            <select name="furnished" required>
                                <option value="">-- Meublé ? --</option>
                                <option value="yes" <?= $property['furnished'] === 'yes' ? 'selected' : '' ?>>Oui</option>
                                <option value="no" <?= $property['furnished'] === 'no' ? 'selected' : '' ?>>Non</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="availability">
                                Disponibilité <span class="required">*</span>
                            </label>

                            <input type="date" id="availability" name="availability"
                                value="<?= htmlspecialchars($property['availability'] ?? '') ?>" required />
                        </div>
                    </div>

                    <div class="form-group full-width">
                        <label>Description</label>
                        <textarea rows="5" name="description"><?= htmlspecialchars($property['description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label>Photos</label>
                        <div class="photo-upload-area">
                            <div class="upload-icon">📷</div>
                            <p>Glissez et déposez les photos ici</p>
                            <p class="sub-text">ou cliquez pour parcourir</p>
                            <input type="file" name="photos[]" multiple hidden>
                            <small>1 ere photo a enregistrer considerer comme photo principale qui sera afficher dans la page principale du site !!</small>
                        </div>
                    </div>

                    <?php if (!empty($photos)): ?>
                        <div class="mt-3">
                            <p><strong>Photos actuelles :</strong></p>

                            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                                <?php foreach ($photos as $p): ?>
                                    <div style="position:relative; width:120px; height:90px; border-radius:10px; overflow:hidden; border:1px solid #ddd;">

                                        <!-- Image -->
                                        <img
                                            src="../uploads/<?= htmlspecialchars($p['photo_path']) ?>"
                                            style="width:100%; height:100%; object-fit:cover;">

                                        <!-- Bouton X (delete) -->
                                        <a href="delete_photo.php?property_id=<?= (int)$id ?>&photo_id=<?= (int)$p['id'] ?>"
                                            onclick="return confirm('Supprimer cette photo ?');"
                                            style="position:absolute; top:6px; right:6px;
                                                    width:26px; height:26px; border-radius:50%;
                                                    background:rgba(0, 0, 0, 0.65); color:#fff; font-weight:700;
                                                    display:flex; align-items:center; justify-content:center;font-size: 20px;
                                                    padding-bottom:6px ;
                                                    text-decoration:none; cursor:pointer;">
                                            ×
                                        </a>

                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="form-group full-width">
                        <label>Équipements</label>
                        <div class="amenities-grid">
                            <?php
                            $allAmenities = ["Piscine", "Jardin", "Vue sur la mer", "WiFi", "Parking", "Climatisation", "Ascenseur", "Balcon"];
                            foreach ($allAmenities as $a):
                                $checked = in_array($a, $amenities, true) ? 'checked' : '';
                            ?>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="amenities[]" value="<?= htmlspecialchars($a) ?>" <?= $checked ?> />
                                    <?= htmlspecialchars($a) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                </section>

                <div class="form-footer">
                    <button type="submit" class="submit-btn" name="modifier">
                        Modifier la propriété
                    </button>
                </div>
            </form>
        </div>
    </main>

    <!-- <script>
        // Petit JS pour afficher/cacher les champs rent/sale
        document.addEventListener('DOMContentLoaded', function() {
            const status = document.getElementById('status');
            const rentGroup = document.getElementById('rentPriceGroup');
            const saleGroup = document.getElementById('salePriceGroup');

            function toggle() {
                if (status.value === 'rent') {
                    rentGroup.style.display = 'block';
                    saleGroup.style.display = 'none';
                } else if (status.value === 'sale') {
                    rentGroup.style.display = 'none';
                    saleGroup.style.display = 'block';
                } else {
                    rentGroup.style.display = 'none';
                    saleGroup.style.display = 'none';
                }
            }

            status.addEventListener('change', toggle);
            toggle();
        });
    </script> -->
    <script src="script.js"></script>

</body>

</html>