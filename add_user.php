<?php
session_start();
require_once "config.php";
// Vérifier si l'utilisateur est connecté et s'il est administrateur
// !isset($_SESSION['user_id']) → vérifie si l'utilisateur n'est pas connecté
// $_SESSION['role'] != 'admin' → vérifie si l'utilisateur n'est pas admin
// Si une des conditions est vraie, on redirige vers la page de connexion

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';
/*
Vérifier si le formulaire a été soumis
$_SERVER['REQUEST_METHOD'] === 'POST'
signifie que l'utilisateur a cliqué sur le bouton envoyer
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $job_title = trim($_POST['job_title'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'user';

    // Validation
    if (empty($username) || empty($password) || empty($email)) {
        $error = "Les champs Username, Email et Mot de passe sont obligatoires.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email invalide.";
    } else {
        // Vérifier si l'username ou l'email existe déjà
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $error = "Ce nom d'utilisateur ou cet email est déjà utilisé.";
        } else {

            // Insertion
            $stmt = $conn->prepare("INSERT INTO users (username, first_name, last_name, email, job_title, password, role, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("sssssss", $username, $first_name, $last_name, $email, $job_title, $password, $role);
           if ($stmt->execute()) {
                header("Location: admin.php?success=1");
                exit;
            }
            else 
            {
                $error = "Erreur lors de l'ajout : " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Ajouter un utilisateur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="add.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-user-plus"></i> Ajouter un utilisateur</h1>
        <p><a href="admin.php"><i class="fas fa-arrow-left"></i> Retour à la liste</a></p>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="post" class="user-form">
            <label>Nom d'utilisateur *</label>
            <input type="text" name="username" required value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">

            <label>Prénom</label>
            <input type="text" name="first_name" value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">

            <label>Nom</label>
            <input type="text" name="last_name" value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">

            <label>Email *</label>
            <input type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">

            <label>Poste</label>
            <input type="text" name="job_title" value="<?php echo htmlspecialchars($_POST['job_title'] ?? ''); ?>">

            <label>Mot de passe *</label>
            <input type="password" name="password" required>

            <label>Rôle</label>
            <select name="role">
                <option value="user">Utilisateur</option>
                <option value="admin">Administrateur</option>
            </select>

            <button type="submit"><i class="fas fa-save"></i> Enregistrer</button>
        </form>
    </div>
</body>
</html>