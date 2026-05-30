<?php

// Démarrer la session pour pouvoir la manipuler
session_start();

// Détruire toutes les variables de session (déconnexion de l'utilisateur)
session_destroy();

// Rediriger l'utilisateur vers la page de connexion (index.php)
header("Location: index.php");

// Arrêter l'exécution du script après la redirection
exit;

?>