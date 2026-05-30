<?php
// Démarrer la session pour pouvoir utiliser les variables $_SESSION
session_start();
// Inclure le fichier de connexion à la base de données
require_once 'config.php';
// Variable pour afficher les erreurs
$error = '';
// Vérifier si le formulaire a été soumis (méthode POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupérer les données envoyées par le formulaire
    $username = $_POST['username'];
    $password = $_POST['password'];
    // Préparer une requête SQL pour chercher l'utilisateur par username

    $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE username=?");
        // Lier le paramètre username à la requête (s = string)

    $stmt->bind_param("s", $username);
        // Exécuter la requête

    $stmt->execute();
    // Récupérer le résultat de la requête

    $result = $stmt->get_result();
    // Vérifier si l'utilisateur existe dans la base de données

    if ($row = $result->fetch_assoc()) {
         // Vérifier si le mot de passe saisi est égal au mot de passe stocké

        if ($password === $row['password']) {
                    // Enregistrer les informations dans la session

            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $row['role'];
                    // Redirection selon le rôle de l'utilisateur

            if ($row['role'] == 'admin') {
                header("Location: tableau_bord.php");
            } else {
                header("Location: dashboard.php");  // Sinon → aller vers le dashboard utilisateur

            }
            exit;             // Arrêter l'exécution du script après la redirection


        } else {
            $error = "Mot de passe incorrect";            // Message si le mot de passe est incorrect

        }

    } else {
        $error = "Utilisateur introuvable";         // Message si l'utilisateur n'existe pas

    }
}
?>



<?php if($error) echo $error; ?> <!-- Afficher le message d'erreur s'il existe -->

<link rel="stylesheet" href="index1.css">

<!-- Formulaire de connexion -->

<form method="POST">
    <h2>Login</h2>
<input type="text" name="username" placeholder="Username"><br><br>
<input type="password" name="password" placeholder="Password"><br><br>
<button type="submit">Login</button>
</form>