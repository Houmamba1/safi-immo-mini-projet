<?php
$host = "localhost";
$dbname = "gestion_immobilier";
$user = "root";
$password = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $user,
        $password
    );
} catch (PDOException $e) {
    echo "Erreur de connexion : " . $e->getMessage();
}
?>