<?php
session_start();
require_once '../connexion/database.php';

// Vérifier connexion
if (empty($_SESSION['user'])) {
    header("Location: ../connexion/sing_in.php");
    exit();
}

// Vérifier l'id en GET
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID invalide.");
}


$id = (int) $_GET['id'];
$userId = (int) $_SESSION['user']['id'];
$userRole = $_SESSION['user']['role'] ?? 'user';

try {
    $pdo->beginTransaction();

    // Vérifier que la propriété appartient à l'utilisateur (sauf si admin)
    if ($userRole === 'admin') {
        $stmt = $pdo->prepare("SELECT id FROM properties WHERE id = ?");
        $stmt->execute([$id]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM properties WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
    }
    
    $property = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$property) {
        $pdo->rollBack();
        die("Vous n'avez pas le droit de supprimer cette propriété.");
    }

    // Récupérer photos pour supprimer fichiers
    $stmtPhotos = $pdo->prepare("SELECT photo_path FROM property_photos WHERE property_id = ?");
    $stmtPhotos->execute([$id]);
    $photos = $stmtPhotos->fetchAll(PDO::FETCH_COLUMN);

    // Supprimer en base
    $pdo->prepare("DELETE FROM property_photos WHERE property_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM property_amenities WHERE property_id = ?")->execute([$id]);
    
    if ($userRole === 'admin') {
        $pdo->prepare("DELETE FROM properties WHERE id = ?")->execute([$id]);
    } else {
        $pdo->prepare("DELETE FROM properties WHERE id = ? AND user_id = ?")->execute([$id, $userId]);
    }

    // Supprimer les fichiers du dossier uploads
    foreach ($photos as $p) {
        $filePath = __DIR__ . "/../uploads/" . $p;
        if (is_file($filePath)) {
            unlink($filePath);
        }
    }

    $pdo->commit();

    // Redirection intelligente selon la page d'origine
    if (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'admin.php') !== false) {
        header("Location: ../admin/admin.php?toast=property_deleted");
    } else {
        header("Location: index.php?deleted=1");
    }
    exit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    die("Erreur suppression : " . $e->getMessage());
}