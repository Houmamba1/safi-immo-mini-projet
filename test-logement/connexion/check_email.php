<?php
// check_email.php
require_once "database.php"; 

if (isset($_POST['email'])) {
    $email = trim($_POST['email']);
    
    // On prépare la requête
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    
    // Si fetch() renvoie quelque chose, c'est que l'email est trouvé
    if ($stmt->fetch()) {
        echo "exists"; 
    } else {
        echo "available";
    }
}
?>