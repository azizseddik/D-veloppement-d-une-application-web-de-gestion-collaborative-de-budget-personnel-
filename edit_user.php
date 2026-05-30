<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}

$id = $_GET['id'] ?? 0;
if (!$id) {
    header("Location: admin.php");
    exit;
}

$error = '';
$success = '';

// Récupération des données actuelles
$stmt = $conn->prepare("SELECT username, first_name, last_name, email, job_title, role FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
if (!$user) {
    header("Location: admin.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $job_title = trim($_POST['job_title'] ?? '');
    $role = $_POST['role'] ?? 'user';
    $new_password = $_POST['new_password'] ?? '';

    // Validation
    if (empty($username) || empty($email)) {
        $error = "Username et Email sont obligatoires.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email invalide.";
    } else {
        // Vérifier si username ou email existe déjà pour un autre utilisateur
        $check = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $check->bind_param("ssi", $username, $email, $id);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $error = "Ce nom d'utilisateur ou cet email est déjà utilisé par un autre compte.";
        } else {
            // Mise à jour
            if (!empty($new_password)) {
                // Avec changement de mot de passe
              
                $stmt = $conn->prepare("UPDATE users SET username=?, first_name=?, last_name=?, email=?, job_title=?, password=?, role=? WHERE id=?");
                $stmt->bind_param("sssssssi", $username, $first_name, $last_name, $email, $job_title, $password, $role, $id);
            } else {
                // Sans changement de mot de passe
                $stmt = $conn->prepare("UPDATE users SET username=?, first_name=?, last_name=?, email=?, job_title=?, role=? WHERE id=?");
                $stmt->bind_param("ssssssi", $username, $first_name, $last_name, $email, $job_title, $role, $id);
            }
            if ($stmt->execute()) {
               header("Location: admin.php?update=1");
                
                // Recharger les données
                $user['username'] = $username;
                $user['first_name'] = $first_name;
                $user['last_name'] = $last_name;
                $user['email'] = $email;
                $user['job_title'] = $job_title;
                $user['role'] = $role;
                exit;
            } else {
                $error = "Erreur : " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Modifier utilisateur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="edit.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-user-edit"></i> Modifier l'utilisateur</h1>
        <p><a href="admin.php"><i class="fas fa-arrow-left"></i> Retour à la liste</a></p>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="post" class="user-form">
            <label>Nom d'utilisateur *</label>
            <input type="text" name="username" required value="<?php echo htmlspecialchars($user['username']); ?>">

            <label>Prénom</label>
            <input type="text" name="first_name" value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>">

            <label>Nom</label>
            <input type="text" name="last_name" value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>">

            <label>Email *</label>
            <input type="email" name="email" required value="<?php echo htmlspecialchars($user['email']); ?>">

            <label>Poste</label>
            <input type="text" name="job_title" value="<?php echo htmlspecialchars($user['job_title'] ?? ''); ?>">

            <label>Nouveau mot de passe (laisser vide pour ne pas changer)</label>
            <input type="password" name="new_password">

            <label>Rôle</label>
            <select name="role">
                <option value="user" <?php echo $user['role'] == 'user' ? 'selected' : ''; ?>>Utilisateur</option>
                <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Administrateur</option>
            </select>

            <button type="submit"><i class="fas fa-save"></i> Mettre à jour</button>
        </form>
    </div>
    <footer>
    <p>&copy; 2026 BudgetApp - Tous droits réservés.</p>
</footer>
</body>
</html>