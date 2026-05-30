<?php

// password_hash() sert à chiffrer (hasher) un mot de passe
// Ici on génère un hash sécurisé pour le mot de passe "admin"
// PASSWORD_DEFAULT utilise l’algorithme de sécurité recommandé par PHP
// "\n" ajoute un retour à la ligne dans l'affichage
echo password_hash('admin', PASSWORD_DEFAULT) . "\n";

// Génère aussi un hash sécurisé pour le mot de passe "user"
// Chaque exécution du script crée un hash différent même pour le même mot de passe
// car PHP utilise un "salt" automatique pour renforcer la sécurité
echo password_hash('user', PASSWORD_DEFAULT) . "\n";

?>