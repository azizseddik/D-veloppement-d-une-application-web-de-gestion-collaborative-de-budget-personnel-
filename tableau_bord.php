<?php
session_start();

// Vérifier que l'utilisateur est connecté ET admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

$prenom = $_SESSION['user']['prenom'] ?? 'Admin';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord administrateur</title>

    <!-- Font Awesome -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:Arial, Helvetica, sans-serif;
        }

        body{
            background:#f4f6f9;
            color:#333;
        }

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

        /* HEADER */

        .dashboard-header{
            background:linear-gradient(135deg,#ff9800,#ffb74d);
            color:white;
            padding:3rem 2rem;
            border-radius:0 0 20px 20px;
            box-shadow:0 4px 10px rgba(0,0,0,0.1);
        }

        .dashboard-header h1{
            font-size:2rem;
            margin-bottom:.5rem;
        }

        .dashboard-header p{
            opacity:.95;
        }

        /* CONTAINER */

        .container{
            padding:2rem;
        }

        /* CARDS */

        .stats-grid{
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(250px,1fr));
            gap:1.5rem;
            margin-top:2rem;
        }

        .stat-card{
            background:white;
            border-radius:16px;
            padding:1.5rem;
            display:flex;
            justify-content:space-between;
            align-items:center;
            box-shadow:0 4px 12px rgba(0,0,0,0.08);
            transition:0.3s;
        }

        .stat-card:hover{
            transform:translateY(-5px);
        }

        .stat-info h3{
            margin-bottom:.4rem;
            font-size:1.2rem;
        }

        .stat-info p{
            color:#777;
            font-size:.9rem;
        }

        .stat-info a{
            text-decoration:none;
            color:#333;
        }

        .stat-info a:hover{
            color:#ff9800;
        }

        .stat-icon{
            width:65px;
            height:65px;
            border-radius:50%;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:1.6rem;
            color:white;
        }

        .bg-users{
            background:#0d6efd;
        }

        .bg-profile{
            background:#198754;
        }

        .bg-budget{
            background:#dc3545;
        }

        .bg-transaction{
            background:#6f42c1;
        }

        /* QUICK ACTIONS */

        .quick-actions{
            margin-top:3rem;
        }

        .quick-actions h2{
            margin-bottom:1rem;
        }

        .actions-grid{
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
            gap:1rem;
        }

        .action-btn{
            background:white;
            padding:1rem;
            border-radius:12px;
            text-decoration:none;
            color:#333;
            box-shadow:0 3px 8px rgba(0,0,0,0.08);
            display:flex;
            align-items:center;
            gap:1rem;
            transition:.3s;
            font-weight:bold;
        }

        .action-btn:hover{
            background:#ff9800;
            color:white;
            transform:scale(1.03);
        }

        /* FOOTER */

        footer{
            margin-top:4rem;
            text-align:center;
            padding:1rem;
            background:#1f2937;
            color:white;
        }

        /* RESPONSIVE */

        @media(max-width:768px){

            .navbar{
                flex-direction:column;
                gap:1rem;
            }

            .dashboard-header{
                text-align:center;
            }

        }

    </style>
</head>

<body>

<!-- NAVBAR -->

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

<!-- HEADER -->

<div class="dashboard-header">

    <h1>
        <i class="fas fa-user-shield"></i>
        Bonjour, <?= htmlspecialchars($prenom) ?> !
    </h1>

    <p>
        Bienvenue dans votre espace administrateur.
        Gérez les utilisateurs, budgets et transactions facilement.
    </p>

</div>

<!-- CONTENT -->

<div class="container">

    <!-- STATS -->

    <div class="stats-grid">

        <div class="stat-card">

            <div class="stat-info">
                <a href="admin.php">
                    <h3>Utilisateurs</h3>
                </a>
                <p>Gestion des comptes utilisateurs</p>
            </div>

            <div class="stat-icon bg-users">
                <i class="fas fa-users"></i>
            </div>

        </div>

        <div class="stat-card">

            <div class="stat-info">
                <a href="profile.php">
                    <h3>Mon profil</h3>
                </a>
                <p>Modifier vos informations</p>
            </div>

            <div class="stat-icon bg-profile">
                <i class="fas fa-user"></i>
            </div>

        </div>
        <div class="stat-card">

            <div class="stat-info">
                <a href="categorie_admin.php">
                    <h3>Catégories</h3>
                </a>
                <p>Gestion des catégories</p>
            </div>

            <div class="stat-icon bg-profile">
                <i class="fas fa-tags"></i> 
            </div>

        </div>

        <div class="stat-card">

           <div class="stat-info">
    <a href="budget_admin.php">
        <h3>Budgets</h3>
    </a>
    <p>Gestion des budgets</p>
</div>

            <div class="stat-icon bg-budget">
                <i class="fas fa-chart-pie"></i>
            </div>

        </div>

        <div class="stat-card">

            <div class="stat-info">
                <a href="transaction_admin.php">
                    <h3>Transactions</h3>
                </a>
                <p>Historique financier</p>
            </div>

            <div class="stat-icon bg-transaction">
                <i class="fas fa-exchange-alt"></i>
            </div>

        </div>

    </div>

    <!-- QUICK ACTIONS -->

    <div class="quick-actions">

        <h2>Actions rapides</h2>

        <div class="actions-grid">

            <a href="admin.php" class="action-btn">
                <i class="fas fa-user-plus"></i>
                Ajouter utilisateur
            </a>

            <a href="budget_admin.php" class="action-btn">
                <i class="fas fa-plus-circle"></i>
                Nouveau budget
            </a>

            <a href="categorie_admin.php" class="action-btn">
                <i class="fas fa-tags"></i>
                Ajouter catégorie
            </a>

            <a href="transaction_admin.php" class="action-btn">
                <i class="fas fa-money-bill-wave"></i>
                Nouvelle transaction
            </a>

        </div>

    </div>

</div>

<!-- FOOTER -->

<footer>
    <p>&copy; 2026 BudgetApp - Tous droits réservés.</p>
</footer>

</body>
</html>