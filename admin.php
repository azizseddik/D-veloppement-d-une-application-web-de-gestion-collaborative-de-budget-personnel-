<?php
session_start();
require_once "config.php";

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}

// Récupération des utilisateurs avec les nouveaux champs
$result = $conn->query("SELECT id, username, first_name, last_name, email, job_title, role, created_at FROM users ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des utilisateurs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="admin1.css">
</head>

<style>/* ─────────────────────────────
   LOGO BudgetApp
───────────────────────────── */
.logo {
    display: flex;
    align-items: center;
    gap: 8px;

    font-size: 18px;
    font-weight: 700;

    color: #ff9800;
    margin-right: 10px;

    cursor: pointer;
    transition: 0.3s ease;
}

.logo i {
    font-size: 20px;
    color: #ff9800;
}

.logo:hover {
    transform: scale(1.05);
    color: #e68900;
}


</style>
<body>
  
 <nav class="navbar" aria-label="Navigation principale">
    <div class="nav-links">
        <div class="logo">
        <i class="fas fa-wallet"></i> BudgetApp
    </div>
        <a href="tableau_bord.php">
            <i class="fas fa-tachometer-alt"></i>
            Tableau de bord
        </a>

        <a href="admin.php">
            <i class="fas fa-users-cog"></i>
            Administration
        </a>

        <a href="profile.php">
            <i class="fas fa-user"></i>
            Mon profil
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
                    <!-- Message de bienvenue avec le username de la session -->

                <h1><i class="fas fa-users-cog" aria-hidden="true"></i> Administration</h1>
                <p>Bienvenue <b><?php echo htmlspecialchars($_SESSION['username']); ?></b></p>
                <?php if(isset($_GET['success'])){ ?>
        <div class="success">Utilisateur ajouté avec succès</div>
        <?php } ?>
        <?php if(isset($_GET['update'])){ ?>
        <!-- Message affiché après ajout d'un utilisateur -->

        <div class="success">Utilisateur modifié avec succès</div>
        <?php } ?>
        
                <h2>Liste des utilisateurs</h2>
                <div class="add-user">
                        <!-- Lien vers la page pour ajouter un utilisateur -->

                    <a href="add_user.php" class="btn-add"><i class="fas fa-plus-circle"></i> Ajouter un utilisateur</a>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Prénom</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Poste</th>
                            <th>Rôle</th>
                            <th>Date création</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()) { ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['first_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['last_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['email'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['job_title'] ?? ''); ?></td>
                            <td><?php echo $row['role']; ?></td>
                            <td><?php echo $row['created_at']; ?></td>
                            <td class="actions">
                                <a href="edit_user.php?id=<?php echo $row['id']; ?>" class="btn-edit" title="Modifier"><i class="fas fa-edit"></i></a>
                                <a href="delete_user.php?id=<?php echo $row['id']; ?>" class="btn-delete" title="Supprimer" onclick="return confirm('Supprimer cet utilisateur ?');"><i class="fas fa-trash-alt"></i></a>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
              <footer>
    <p>&copy; 2026 BudgetApp - Tous droits réservés.</p>
</footer>
            
</body>
</html>