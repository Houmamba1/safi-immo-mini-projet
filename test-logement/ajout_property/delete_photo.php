<?php
require_once '../connexion/database.php';
session_start();

if (!isset($_SESSION['user'])) {
    header('Location: ../connexion/sing_in.php');
    exit();
}

$userId = (int) $_SESSION['user']['id'];

$propertyId = isset($_GET['property_id']) ? (int) $_GET['property_id'] : 0;
$photoId    = isset($_GET['photo_id']) ? (int) $_GET['photo_id'] : 0;

if ($propertyId <= 0 || $photoId <= 0) {
    die("Paramètres invalides.");
}

try {
    $pdo->beginTransaction();

    // 1) Récupérer la photo + vérifier ownership via properties.user_id
    $stmt = $pdo->prepare("
        SELECT pp.id, pp.photo_path, pp.is_main
        FROM property_photos pp
        JOIN properties p ON p.id = pp.property_id
        WHERE pp.id = ? AND pp.property_id = ? AND p.user_id = ?
        LIMIT 1
    ");
    $stmt->execute([$photoId, $propertyId, $userId]);
    $photo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$photo) {
        $pdo->rollBack();
        die("Photo introuvable ou accès refusé.");
    }

    $wasMain   = (int)$photo['is_main'] === 1;
    $photoPath = $photo['photo_path'];

    // 2) Supprimer la photo en DB
    $del = $pdo->prepare("DELETE FROM property_photos WHERE id = ? AND property_id = ?");
    $del->execute([$photoId, $propertyId]);

    // 3) Si c’était la photo principale => choisir une autre comme principale
    if ($wasMain) {
        $stmtNewMain = $pdo->prepare("
            SELECT id FROM property_photos
            WHERE property_id = ?
            ORDER BY id DESC
            LIMIT 1
        ");
        $stmtNewMain->execute([$propertyId]);
        $newMainId = $stmtNewMain->fetchColumn();

        if ($newMainId) {
            $pdo->prepare("UPDATE property_photos SET is_main = 0 WHERE property_id = ?")->execute([$propertyId]);
            $pdo->prepare("UPDATE property_photos SET is_main = 1 WHERE id = ?")->execute([(int)$newMainId]);
        }
        // Si aucune photo restante => pas de main, c’est OK
    }

    $pdo->commit();

    // 4) Supprimer le fichier après commit (sécurité)
    $file = __DIR__ . '/../uploads/' . $photoPath;
    if (is_file($file)) {
        @unlink($file);
    }

    header("Location: modifier_property.php?id=" . $propertyId . "&photo_deleted=1");
    exit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    die("Erreur suppression photo : " . $e->getMessage());
}