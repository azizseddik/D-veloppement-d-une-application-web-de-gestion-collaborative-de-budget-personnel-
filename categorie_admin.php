<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'user';

if ($user_role !== 'admin') {
    header("Location: categories.php");
    exit;
}

$error = '';
$success = '';

/* ─────────────────────────────
   STATISTIQUES GLOBALES
───────────────────────────── */
$stats = $conn->query("
    SELECT 
        COUNT(*) AS total_categories,
        SUM(CASE WHEN user_id IS NULL THEN 1 ELSE 0 END) AS global_categories,
        SUM(CASE WHEN user_id IS NOT NULL THEN 1 ELSE 0 END) AS personal_categories
    FROM categories
")->fetch_assoc();

/* ─────────────────────────────
   SUPPRESSION ADMIN
───────────────────────────── */
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    // admin peut tout supprimer sauf logique système si besoin
    $conn->query("DELETE FROM categories WHERE id = $id");

    header("Location: categorie_admin.php?success=1");
    exit;
}

if (isset($_GET['success'])) {
    $success = "Catégorie supprimée.";
}

/* ─────────────────────────────
   LISTE TOTALE
───────────────────────────── */
$categories = $conn->query("
    SELECT c.*, u.username AS owner_name
    FROM categories c
    LEFT JOIN users u ON u.id = c.user_id
    ORDER BY c.is_default DESC, c.name ASC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Admin - Catégories</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
body { background:#f4f6f9; }

.card {
    border:none;
    border-radius:12px;
    box-shadow:0 2px 10px rgba(0,0,0,0.08);
}

.admin-header {
    background:#333;
    color:#fff;
    padding:15px;
    border-radius:10px;
    margin-bottom:20px;
}

.stat-box {
    padding:15px;
    border-radius:10px;
    color:#fff;
}
/* ─────────────────────────────
   NAVBAR BudgetApp
───────────────────────────── */

.navbar {
    background: #1f1f1f;
    padding: 12px 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    position: sticky;
    top: 0;
    z-index: 1000;
}

/* CONTAINER LINKS */
.nav-links {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
}

/* LOGO */
.logo {
    font-size: 18px;
    font-weight: 700;
    color: #ff9800;
    display: flex;
    align-items: center;
    gap: 8px;
    margin-right: 10px;
}

.logo i {
    font-size: 20px;
    color: #ff9800;
}

/* LINKS */
.nav-links a {
    color: #ffffff;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;

    display: flex;
    align-items: center;
    gap: 6px;

    padding: 8px 12px;
    border-radius: 8px;

    transition: 0.25s ease;
}

/* ICONS */
.nav-links a i {
    font-size: 14px;
}

/* HOVER */
.nav-links a:hover {
    background: #ff9800;
    color: #fff;
    transform: translateY(-2px);
}

/* ACTIVE LINK (optionnel) */
.nav-links a.active {
    background: #ff9800;
    color: #fff;
}

/* RESPONSIVE */
@media (max-width: 768px) {

    .nav-links {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }

    .navbar {
        padding: 10px 15px;
    }

    .nav-links a {
        width: 100%;
    }
}
.bg1 { background:#ff9800; }
.bg2 { background:#0d6efd; }
.bg3 { background:#28a745; }

.cat-icon {
    width:40px;
    height:40px;
    border-radius:10px;
    background:#fff3cd;
    color:#ff9800;
    display:flex;
    align-items:center;
    justify-content:center;
}
</style>
</head>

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

            <a href="Transaction_admin.php">
                <i class="fas fa-exchange-alt"></i>
                Transactions
            </a>

            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i>
                Déconnexion
            </a>

        </div>
</nav>
<div class="container py-4">

<!-- HEADER -->
<div class="admin-header">
    <h4><i class="fas fa-shield-alt"></i> Admin - Supervision Catégories</h4>
    <p class="mb-0">Vue globale du système</p>
</div>

<!-- STATS -->
<div class="row mb-4">

<div class="col-md-4">
<div class="stat-box bg1">
    <h6>Total catégories</h6>
    <h3><?= $stats['total_categories'] ?? 0 ?></h3>
</div>
</div>

<div class="col-md-4">
<div class="stat-box bg2">
    <h6>Globales</h6>
    <h3><?= $stats['global_categories'] ?? 0 ?></h3>
</div>
</div>

<div class="col-md-4">
<div class="stat-box bg3">
    <h6>Personnelles</h6>
    <h3><?= $stats['personal_categories'] ?? 0 ?></h3>
</div>
</div>

</div>

<?php if ($error): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<!-- LISTE -->
<div class="card p-3">

<h5 class="mb-3"><i class="fas fa-list"></i> Toutes les catégories</h5>

<div class="row g-2">

<?php foreach ($categories as $cat): ?>

<div class="col-md-6">

<div class="d-flex justify-content-between align-items-center p-3 border rounded bg-white">

<div class="d-flex align-items-center gap-3">

<div class="cat-icon">
<i class="fas <?= $cat['icon'] ?>"></i>
</div>

<div>
<div class="fw-bold"><?= htmlspecialchars($cat['name']) ?></div>
<small class="text-muted">
<?= $cat['user_id'] ? $cat['owner_name'] : 'Système' ?>
</small>
</div>

</div>

<a href="categorie_admin.php?delete=<?= $cat['id'] ?>"
   class="btn btn-sm btn-outline-danger"
   onclick="return confirm('Supprimer ?')">
   <i class="fas fa-trash"></i>
</a>

</div>

</div>

<?php endforeach; ?>

</div>

</div>

</div>

</body>
</html>