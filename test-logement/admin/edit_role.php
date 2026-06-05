<?php
session_start();
require_once '../connexion/database.php';

// Vérification connexion et rôle admin
if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    die("Accès refusé.");
}

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // Empêcher l'admin de changer son propre rôle
    if ($id === $_SESSION['user']['id']) {
        header('Location: admin.php');
        exit;
    }

    try {
        // Vérifier le rôle actuel
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();

        if ($user) {
            // Inverser le rôle
            $newRole = $user['role'] === 'admin' ? 'user' : 'admin';
            
            // Mettre à jour dans la base de données
            $update = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $update->execute([$newRole, $id]);
        }
    } catch (PDOException $e) {
        die("Erreur de base de données : " . $e->getMessage());
    }
}

// Redirection avec un paramètre pour afficher le Toast
header('Location: admin.php?toast=role_updated');
exit;
