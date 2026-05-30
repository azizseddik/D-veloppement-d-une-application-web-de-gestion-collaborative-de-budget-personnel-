<?php
session_start();
require_once "config.php";

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Récupérer l'id de l'utilisateur à modifier (ici, l'utilisateur modifie seulement son propre profil)
$id = $_SESSION['user_id'];

// Initialiser les variables
$username = $first_name = $last_name = $email = $job_title = "";
$error = $success = "";

// Récupérer les informations actuelles
$stmt = $conn->prepare("SELECT username, first_name, last_name, email, job_title FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die("Utilisateur introuvable.");
}
$user = $result->fetch_assoc();
$username = $user['username'];
$first_name = $user['first_name'];
$last_name = $user['last_name'];
$email = $user['email'];
$job_title = $user['job_title'];

// Si le formulaire est soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $job_title = trim($_POST['job_title']);

    // Vérifier si l'email est déjà utilisé par un autre utilisateur
    $stmt_check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt_check->bind_param("si", $email, $id);
    $stmt_check->execute();
    $stmt_check->store_result();

    if ($stmt_check->num_rows > 0) {
        $error = "Cet email est déjà utilisé.";
    } else {
        // Mettre à jour le profil
        $stmt_update = $conn->prepare("UPDATE users SET username=?, first_name=?, last_name=?, email=?, job_title=? WHERE id=?");
        $stmt_update->bind_param("sssssi", $username, $first_name, $last_name, $email, $job_title, $id);
        if ($stmt_update->execute()) {
            $success = "Profil mis à jour avec succès.";
            $_SESSION['username'] = $username; // mettre à jour le nom dans la session
        } else {
            $error = "Erreur lors de la mise à jour du profil.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier mon profil</title>
    <link rel="stylesheet" href="profile_user1.css"> 
    <style>
        /* NAVBAR */
    .navbar{
            background:#1f2937;
            padding:1rem 2rem;
            display:flex;
            justify-content:space-between;
            align-items:center;
            flex-wrap:wrap;
        }

        .logo{
            color:#ff9800;
            font-size:1.5rem;
            font-weight:bold;
        }

        .nav-links{
            display:flex;
            gap:1.2rem;
            flex-wrap:wrap;
        }

        .nav-links a{
            color:white;
            text-decoration:none;
            display:flex;
            align-items:center;
            gap:.5rem;
            transition:.3s;
            font-size:.95rem;
        }

        .nav-links a:hover{
            color:#ff9800;
        }

/* MENU */


    </style>
</head>
<body>
     <nav class="navbar" aria-label="Navigation principale">
        <div class="nav-links">
               <div class="logo">
        <i class="fas fa-wallet"></i> BudgetApp
    </div>
            <a href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i>
                Tableau de bord
            </a>

            <a href="profile_user.php">
                <i class="fas fa-user"></i>
                Mon profil
            </a>

            <a href="budgets.php">
                <i class="fas fa-chart-pie"></i>
                Budgets
            </a>

            <a href="categories.php">
                <i class="fas fa-tags"></i>
                Catégories
            </a>

            <a href="Transactions.php">
                <i class="fas fa-exchange-alt"></i>
                Transactions
            </a>

            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i>
                Déconnexion
            </a>

        </div>
    </nav>
<div class="container">
  
    <h1><i class="fas fa-user-edit"></i> Modifier mon profil</h1>

    <?php if ($error) { echo "<div class='error'>$error</div>"; } ?>
    <?php if ($success) { echo "<div class='success'>$success</div>"; } ?>

    <form action="" method="POST">
        <label>Nom d'utilisateur :</label>
        <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" required>

        <label>Prénom :</label>
        <input type="text" name="first_name" value="<?php echo htmlspecialchars($first_name); ?>">

        <label>Nom :</label>
        <input type="text" name="last_name" value="<?php echo htmlspecialchars($last_name); ?>">

        <label>Email :</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>

        <label>Poste :</label>
        <input type="text" name="job_title" value="<?php echo htmlspecialchars($job_title); ?>">

        <button type="submit">Mettre à jour</button>
    </form>

    <p><a href="dashboard.php"><i class="fas fa-arrow-left"></i> Retour à mon profil</a></p>
</div>
</body>
</html>