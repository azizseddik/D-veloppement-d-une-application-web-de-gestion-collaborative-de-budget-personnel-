
<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$nbBudgets = $conn->query("
    SELECT COUNT(DISTINCT b.id) as total
    FROM budgets b
    LEFT JOIN budget_members bm ON bm.budget_id = b.id
    WHERE b.created_by = $user_id OR bm.user_id = $user_id
")->fetch_assoc()['total'] ?? 0;

$nbTransactions = $conn->query("
    SELECT COUNT(*) as total
    FROM transactions
    WHERE user_id = $user_id
")->fetch_assoc()['total'] ?? 0;

$revenus = $conn->query("
    SELECT COALESCE(SUM(amount),0) total
    FROM transactions
    WHERE user_id = $user_id
    AND type='income'
")->fetch_assoc()['total'] ?? 0;

$depenses = $conn->query("
    SELECT COALESCE(SUM(amount),0) total
    FROM transactions
    WHERE user_id = $user_id
    AND type='expense'
")->fetch_assoc()['total'] ?? 0;

$solde = $revenus - $depenses;
$prenom = $_SESSION['user']['prenom'] ?? 'Utilisateur';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Utilisateur</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>

body{
    background:#f4f6f9;
    font-family:Arial, sans-serif;
}

/* NAVBAR */

.navbar{
    background:#333 !important;
}

.navbar-brand{
    font-weight:700;
    color:#ff9800 !important;
}

.nav-link{
    color:rgba(255,255,255,.85) !important;
    transition:.3s;
}

.nav-link:hover{
    color:#ff9800 !important;
}

.nav-link.active{
    color:#ff9800 !important;
}

/* HEADER */

.welcome-box{
    background:white;
    border-radius:15px;
    padding:25px;
    margin-top:25px;
    box-shadow:0 2px 10px rgba(0,0,0,.08);
}

/* CARDS */

.stats-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px;
    margin-top:25px;
}

.stat-card{
    background:white;
    border-radius:15px;
    padding:25px;
    text-align:center;
    box-shadow:0 2px 10px rgba(0,0,0,.08);
    transition:.3s;
}

.stat-card:hover{
    transform:translateY(-5px);
}

.stat-card i{
    font-size:2rem;
    color:#ff9800;
    margin-bottom:10px;
}

.stat-card h3{
    font-weight:bold;
    margin-bottom:8px;
}

/* ACTIONS */

.quick-actions{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px;
    margin-top:30px;
}

.action-card{
    background:#1f2937;
    color:white;
    text-decoration:none;
    padding:25px;
    border-radius:15px;
    text-align:center;
    transition:.3s;
}

.action-card:hover{
    background:#ff9800;
    color:white;
}

.action-card i{
    font-size:2rem;
    margin-bottom:12px;
    display:block;
}

.footer{
    text-align:center;
    margin-top:40px;
    padding:20px;
    color:#666;
}

</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark">

    <div class="container">

        <a class="navbar-brand" href="dashboard.php">
            <i class="fas fa-wallet me-2"></i>BudgetApp
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#nav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="nav">

            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <a class="nav-link active" href="dashboard.php">
                        <i class="fas fa-home me-1"></i>Tableau de bord
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="profile_user.php">
                        <i class="fas fa-user me-1"></i>Profil
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="budgets.php">
                        <i class="fas fa-chart-pie me-1"></i>Budgets
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="categories.php">
                        <i class="fas fa-tags me-1"></i>Catégories
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="transactions.php">
                        <i class="fas fa-exchange-alt me-1"></i>Transactions
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt me-1"></i>Déconnexion
                    </a>
                </li>

            </ul>

        </div>

    </div>

</nav>

<div class="container">

    <div class="welcome-box">
        <h2>Bonjour <?= htmlspecialchars($prenom) ?> 👋</h2>
        <p class="text-muted mb-0">
            Bienvenue dans votre espace personnel de gestion budgétaire.
        </p>
    </div>

    <div class="stats-grid">

        <div class="stat-card">
            <i class="fas fa-chart-pie"></i>
            <h3><?= $nbBudgets ?></h3>
            <p>Mes budgets</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-exchange-alt"></i>
            <h3><?= $nbTransactions ?></h3>
            <p>Mes transactions</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-arrow-down"></i>
            <h3><?= number_format($revenus,2) ?> DT</h3>
            <p>Revenus</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-arrow-up"></i>
            <h3><?= number_format($depenses,2) ?> DT</h3>
            <p>Dépenses</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-wallet"></i>
            <h3><?= number_format($solde,2) ?> DT</h3>
            <p>Solde actuel</p>
        </div>

    </div>

    <div class="quick-actions">

        <a href="budgets.php" class="action-card">
            <i class="fas fa-chart-pie"></i>
            Mes budgets
        </a>

        <a href="transactions.php" class="action-card">
            <i class="fas fa-exchange-alt"></i>
            Transactions
        </a>

        <a href="categories.php" class="action-card">
            <i class="fas fa-tags"></i>
            Catégories
        </a>

        <a href="profile_user.php" class="action-card">
            <i class="fas fa-user"></i>
            Mon profil
        </a>

    </div>

    <div class="footer">
        © 2026 BudgetApp - Gestion Budgétaire Collaborative
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
```
