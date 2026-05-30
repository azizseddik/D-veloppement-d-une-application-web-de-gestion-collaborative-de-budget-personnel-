<?php
$host = "localhost";
$user = "root";
$password = ""; // mettez votre mot de passe s'il y en a un
$database = "workshop";
$port = 3308;

$conn = new mysqli($host, $user, $password, $database, $port);

if ($conn->connect_error) {
    die("Erreur connexion : " . $conn->connect_error);
}

$conn->set_charset("utf8");
?>