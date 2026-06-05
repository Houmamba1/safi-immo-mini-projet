<?php
session_start();
require_once '../connexion/database.php';

// Vérification connexion et rôle admin
if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    die("Accès refusé.");
}

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // Empêcher l'admin de se supprimer lui-même
    if ($id === $_SESSION['user']['id']) {
        header('Location: admin.php?toast=error_self_delete');
        exit;
    }

    try {
        // Supprimer l'utilisateur
        // Si la base de données est configurée avec ON DELETE CASCADE sur la clé étrangère user_id,
        // les propriétés et les photos associées seront supprimées automatiquement.
        
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        
    } catch (PDOException $e) {
        die("Erreur de base de données : " . $e->getMessage());
    }
}

// Redirection avec un paramètre pour afficher le Toast
header('Location: admin.php?toast=user_deleted');
exit;
