<?php
session_start();
require_once "config.php";

/* Vérifier connexion */
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$id = $_SESSION['user_id'];
$error = "";
$success = "";

/* Mise à jour du profil */
if ($_SERVER['REQUEST_METHOD'] == "POST") {

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $job_title = trim($_POST['job_title']);
    $password = $_POST['password'];

    if (empty($username) || empty($email)) {
        $error = "Username et Email sont obligatoires.";
    } else {

        if (!empty($password)) {

            $stmt = $conn->prepare("UPDATE users SET username=?, email=?, job_title=?, password=? WHERE id=?");
            $stmt->bind_param("ssssi", $username, $email, $job_title, $password, $id);

        } else {

            $stmt = $conn->prepare("UPDATE users SET username=?, email=?, job_title=? WHERE id=?");
            $stmt->bind_param("sssi", $username, $email, $job_title, $id);

        }

        if ($stmt->execute()) {
            $success = "Profil mis à jour avec succès.";
            $_SESSION['username'] = $username;
        } else {
            $error = "Erreur lors de la modification.";
        }
    }
}

/* Récupérer les données utilisateur */
$stmt = $conn->prepare("SELECT username,email,job_title,role,created_at FROM users WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="fr">
<head>

<meta charset="UTF-8">
<title>Mon Profil</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<style>
    /* Réinitialisation et base (identique au tableau_bord.css) */
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
        background-color: #f4f6f9;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    /* Barre de navigation (strictement identique au tableau de bord) */
    .navbar {
        background: #333;
        padding: 1rem 2rem;
        display: flex;
        justify-content: flex-end;
        align-items: center;
    }

    .nav-links a {
        color: white;
        margin-left: 1.5rem;
        text-decoration: none;
        font-size: 1rem;
        transition: color 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .nav-links a:hover,
    .nav-links a:focus {
        color: #ff9800;
        outline: none;
    }

    .nav-links i {
        font-size: 1.1rem;
    }

    /* Conteneur principal de la page de profil */
    .profile-page {
        max-width: 600px;
        margin: 2rem auto;
        padding: 0 1.5rem;
        flex: 1;
        width: 100%;
    }

    /* Carte de profil (remplace la classe .container du HTML) */
    .container {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        padding: 2rem;
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .container:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
    }

    /* En-tête du profil */
    h2 {
        text-align: center;
        margin-bottom: 2rem;
        font-size: 2rem;
        font-weight: 600;
        color: #333;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
    }

    h2 i {
        color: #ff9800;
        font-size: 2rem;
    }

    /* Séparation sous le titre (optionnel, comme dans le dashboard) */
    h2::after {
        content: '';
        display: block;
        width: 60px;
        height: 3px;
        background: #ff9800;
        margin: 0.5rem auto 0;
        border-radius: 2px;
    }

    /* Étiquettes des champs */
    label {
        font-weight: 600;
        color: #333;
        display: block;
        margin-top: 1rem;
        margin-bottom: 0.25rem;
    }

    /* Champs de saisie */
    input {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        font-size: 1rem;
        font-family: inherit;
        transition: all 0.2s;
        background: white;
        color: #333;
    }

    input:focus {
        outline: none;
        border-color: #ff9800;
        box-shadow: 0 0 0 4px rgba(255, 152, 0, 0.15);
    }

    input::placeholder {
        color: #94a3b8;
    }

    /* Bouton d'enregistrement (style orange comme les icônes du dashboard) */
    button {
        width: 100%;
        padding: 0.875rem;
        background: #ff9800;
        color: white;
        border: none;
        border-radius: 12px;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        margin-top: 1.5rem;
    }

    button i {
        font-size: 1.2rem;
    }

    button:hover {
        background: #e68900;
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
    }

    button:active {
        transform: translateY(0);
    }

    /* Messages de notification */
    .success, .error {
        padding: 0.75rem 1rem;
        border-radius: 10px;
        margin-bottom: 1.5rem;
        font-weight: 500;
        text-align: center;
        animation: slideDown 0.3s ease;
    }

    .success {
        background: #d4edda;
        color: #155724;
        border-left: 4px solid #28a745;
    }

    .error {
        background: #f8d7da;
        color: #721c24;
        border-left: 4px solid #dc3545;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-15px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Informations complémentaires (rôle, date) */
    .container p {
        margin: 0.75rem 0;
        color: #666;
        font-size: 1rem;
    }

    .container p b {
        color: #333;
        font-weight: 600;
    }

    /* Ligne de séparation */
    hr {
        border: none;
        border-top: 1px solid #e2e8f0;
        margin: 1.5rem 0;
    }

    /* Lien de retour (stylisé comme le bouton de retour du dashboard) */
    .back {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: white;
        color: #ff9800;
        text-decoration: none;
        padding: 0.75rem 1.5rem;
        border-radius: 12px;
        font-weight: 600;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        transition: all 0.2s;
        border: 1px solid #e2e8f0;
        margin-top: 1rem;
    }

    .back i {
        font-size: 1rem;
        transition: transform 0.2s;
    }

    .back:hover {
        background: #ff9800;
        color: white;
        transform: translateX(-5px);
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
    }

    .back:hover i {
        transform: translateX(-3px);
    }

    /* Pied de page (optionnel, pour rester cohérent) */
    .profile-footer {
        text-align: center;
        margin-top: 3rem;
        padding: 1rem 0;
        border-top: 1px solid #ddd;
        color: #777;
    }

    /* Adaptations responsives */
    @media (max-width: 768px) {
        .navbar {
            justify-content: center;
            padding: 1rem;
        }
        .nav-links a {
            margin: 0 0.75rem;
        }
        h2 {
            font-size: 1.6rem;
        }
    }

    @media (max-width: 480px) {
        .profile-page {
            padding: 0 1rem;
        }
        .container {
            padding: 1.5rem;
        }
        button {
            font-size: 1rem;
        }
    }
    
        /* ─────────────────────────────
   LOGO BudgetApp
───────────────────────────── */

.logo {
    display: flex;
    align-items: center;
    gap: 8px;

    font-size: 20px;
    font-weight: 700;

    color: #ff9800;
    letter-spacing: 0.5px;

    cursor: pointer;
    transition: 0.3s ease;
}

/* ICON */
.logo i {
    font-size: 22px;
    color: #ff9800;
}

/* HOVER EFFECT */

</style>

</head>

<body>
<nav class="navbar">

    <div class="logo">
        <i class="fas fa-wallet"></i> BudgetApp
    </div>

    <div class="nav-links">

        <a href="tableau_bord.php">
            <i class="fas fa-home"></i>
            Tableau de bord
        </a>

        <a href="admin.php">
            <i class="fas fa-users-cog"></i>
            Administration
        </a>

        <a href="profile.php">
            <i class="fas fa-user"></i>
            Profil
        </a>

        <a href="budget_admin.php">
            <i class="fas fa-chart-pie"></i>
            Budgets
        </a>

        <a href="categorie_admin.php">
            <i class="fas fa-tags"></i>
            Catégories
        </a>

        <a href="transaction_admin.php">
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

<h2><i class="fa fa-user"></i> Mon Profil</h2>

<?php if($error){ ?>
<div class="error"><?php echo $error; ?></div>
<?php } ?>

<?php if($success){ ?>
<div class="success"><?php echo $success; ?></div>
<?php } ?>

<form method="POST">

<label>Nom d'utilisateur</label>
<input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>">

<label>Email</label>
<input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>">

<label>Poste</label>
<input type="text" name="job_title" value="<?php echo htmlspecialchars($user['job_title']); ?>">

<label>Nouveau mot de passe</label>
<input type="password" name="password" placeholder="laisser vide pour ne pas changer">

<button type="submit">
<i class="fa fa-save"></i> Enregistrer
</button>

</form>

<hr>

<p><b>Rôle :</b> <?php echo $user['role']; ?></p>
<p><b>Compte créé :</b> <?php echo $user['created_at']; ?></p>

<a class="back" href="tableau_bord.php">
<i class="fa fa-arrow-left"></i> Retour au Dashboard
</a>

</div>
<footer>
    <p>&copy; 2026 BudgetApp - Tous droits réservés.</p>
</footer>
</body>
</html>