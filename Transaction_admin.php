<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'user';

if ($user_role !== 'admin') {
    header('Location: transactions.php');
    exit;
}

$error = '';
$success = '';

/* ───────────────────────────────
   STATISTIQUES GLOBALES ADMIN
─────────────────────────────── */
$stats = $conn->query("
    SELECT
        SUM(CASE WHEN type='income' THEN amount ELSE 0 END) AS total_income,
        SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) AS total_expense,
        COUNT(*) AS total_transactions
    FROM transactions
")->fetch_assoc();

$total_income  = $stats['total_income'] ?? 0;
$total_expense = $stats['total_expense'] ?? 0;
$balance       = $total_income - $total_expense;
$total_trx     = $stats['total_transactions'] ?? 0;

/* ───────────────────────────────
   LISTE TOUTES TRANSACTIONS
─────────────────────────────── */
$filter_type = $_GET['type'] ?? '';
$filter_user = $_GET['user'] ?? 0;

$where = "WHERE 1=1";

if ($filter_type) {
    $where .= " AND t.type = '" . $conn->real_escape_string($filter_type) . "'";
}

if ($filter_user) {
    $where .= " AND t.user_id = " . intval($filter_user);
}

$transactions = $conn->query("
    SELECT t.*, 
           u.username,
           c.name AS cat_name,
           c.icon AS cat_icon,
           b.name AS budget_name
    FROM transactions t
    LEFT JOIN users u ON u.id = t.user_id
    LEFT JOIN categories c ON c.id = t.category_id
    LEFT JOIN budgets b ON b.id = t.budget_id
    $where
    ORDER BY t.date DESC
")->fetch_all(MYSQLI_ASSOC);

/* ───────────────────────────────
   USERS LIST (FILTER)
─────────────────────────────── */
$users = $conn->query("
    SELECT id, username FROM users ORDER BY username
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Admin Transactions</title>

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
    color:white;
    padding:15px;
    border-radius:10px;
    margin-bottom:20px;
}

.stat-box {
    padding:15px;
    border-radius:10px;
    color:white;
}
/* ─────────────────────────────
   NAVBAR ADMIN - BudgetApp
───────────────────────────── */

.navbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #1f1f1f;
    padding: 14px 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    position: sticky;
    top: 0;
    z-index: 1000;
}

/* LOGO */
.logo {
    font-size: 20px;
    font-weight: bold;
    color: #ff9800;
    display: flex;
    align-items: center;
    gap: 8px;
}

.logo i {
    font-size: 22px;
    color: #ff9800;
}

/* LINKS CONTAINER */
.nav-links {
    display: flex;
    gap: 18px;
    align-items: center;
}

/* LINKS */
.nav-links a {
    color: #ffffff;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    padding: 8px 12px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all 0.25s ease-in-out;
}

/* ICONS */
.nav-links a i {
    font-size: 14px;
}

/* HOVER EFFECT */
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
@media (max-width: 900px) {
    .navbar {
        flex-direction: column;
        align-items: flex-start;
    }

    .nav-links {
        flex-wrap: wrap;
        margin-top: 10px;
        gap: 10px;
    }

    .nav-links a {
        font-size: 13px;
        padding: 6px 10px;
    }
}
.bg-income { background:#28a745; }
.bg-expense { background:#dc3545; }
.bg-balance { background:#0d6efd; }

.btn-filter {
    background:#ff9800;
    color:white;
    font-weight:600;
}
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
<div class="container py-4">

<!-- HEADER -->
<div class="admin-header">
    <h4><i class="fas fa-shield-alt"></i> Admin - Supervision Transactions</h4>
    <p class="mb-0">Vue globale du système</p>
</div>

<!-- STATS -->
<div class="row mb-4">

<div class="col-md-4">
<div class="stat-box bg-income">
    <h6>Revenus</h6>
    <h3><?= number_format($total_income,2) ?> DT</h3>
</div>
</div>

<div class="col-md-4">
<div class="stat-box bg-expense">
    <h6>Dépenses</h6>
    <h3><?= number_format($total_expense,2) ?> DT</h3>
</div>
</div>

<div class="col-md-4">
<div class="stat-box bg-balance">
    <h6>Solde global</h6>
    <h3><?= number_format($balance,2) ?> DT</h3>
</div>
</div>

</div>

<!-- FILTERS -->
<div class="card p-3 mb-3">

<form method="GET" class="row g-2">

<div class="col-md-4">
<select name="type" class="form-control">
    <option value="">Tous types</option>
    <option value="income">Revenus</option>
    <option value="expense">Dépenses</option>
</select>
</div>

<div class="col-md-4">
<select name="user" class="form-control">
    <option value="">Tous utilisateurs</option>
    <?php foreach ($users as $u): ?>
        <option value="<?= $u['id'] ?>">
            <?= $u['username'] ?>
        </option>
    <?php endforeach; ?>
</select>
</div>

<div class="col-md-4">
<button class="btn btn-filter w-100">
    Filtrer
</button>
</div>

</form>

</div>

<!-- TABLE -->
<div class="card p-3">

<table class="table table-hover">

<thead>
<tr>
<th>Date</th>
<th>User</th>
<th>Type</th>
<th>Catégorie</th>
<th>Budget</th>
<th>Description</th>
<th>Montant</th>
</tr>
</thead>

<tbody>

<?php foreach ($transactions as $t): ?>

<tr>
<td><?= date('d/m/Y', strtotime($t['date'])) ?></td>

<td><?= htmlspecialchars($t['username']) ?></td>

<td>
<?= $t['type'] ?>
</td>

<td>
<?= $t['cat_name'] ?? '—' ?>
</td>

<td>
<?= $t['budget_name'] ?? '—' ?>
</td>

<td>
<?= htmlspecialchars($t['description']) ?>
</td>

<td class="fw-bold <?= $t['type']=='income'?'text-success':'text-danger' ?>">
<?= number_format($t['amount'],2) ?> DT
</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>

</body>
</html>