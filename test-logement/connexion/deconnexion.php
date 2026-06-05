<?php 
session_start();
session_unset();
session_destroy();
header('location:../affiche_property/index.php');
?>