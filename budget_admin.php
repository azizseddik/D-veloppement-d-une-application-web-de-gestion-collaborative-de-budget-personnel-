<?php 
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id  = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'user';
$is_admin = ($user_role === 'admin');

$error = '';
$success = '';

/* ─────────────────────────────────────────────
   AJOUT BUDGET
───────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {

    $name         = trim($_POST['name'] ?? '');
    $type         = $_POST['type'] ?? 'individual';
    $period       = $_POST['period'] ?? 'monthly';
    $amount_limit = floatval($_POST['amount_limit'] ?? 0);
    $start_date   = $_POST['start_date'] ?? date('Y-m-01');
    $end_date     = $_POST['end_date'] ?? date('Y-m-t');

    if (empty($name) || $amount_limit <= 0) {
        $error = "Le nom et le plafond sont obligatoires.";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO budgets (name, type, period, amount_limit, start_date, end_date, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param("sssdssi", $name, $type, $period, $amount_limit, $start_date, $end_date, $user_id);

        if ($stmt->execute()) {
            $new_budget_id = $conn->insert_id;

            $conn->query(
                "INSERT INTO budget_members (budget_id, user_id, role)
                 VALUES ($new_budget_id, $user_id, 'owner')"
            );

            $success = "Budget créé avec succès.";
        } else {
            $error = $conn->error;
        }
    }
}

/* ─────────────────────────────────────────────
   AJOUT MEMBRE
───────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_member') {

    $budget_id    = intval($_POST['budget_id'] ?? 0);
    $member_email = trim($_POST['member_email'] ?? '');

    $res = $conn->query("SELECT id FROM users WHERE email = '" . $conn->real_escape_string($member_email) . "'");

    if ($res->num_rows === 0) {
        $error = "Utilisateur introuvable.";
    } else {
        $member = $res->fetch_assoc();

        $stmt = $conn->prepare(
            "INSERT IGNORE INTO budget_members (budget_id, user_id, role)
             VALUES (?, ?, 'member')"
        );

        $stmt->bind_param("ii", $budget_id, $member['id']);
        $stmt->execute();

        $success = "Membre ajouté.";
    }
}

/* ─────────────────────────────────────────────
   SUPPRESSION
───────────────────────────────────────────── */
if (isset($_GET['delete'])) {

    $del_id = intval($_GET['delete']);

    $conn->query(
        "DELETE FROM budgets 
         WHERE id = $del_id 
         AND created_by = $user_id"
    );

    header("Location: budgets.php?success=1");
    exit;
}

/* ─────────────────────────────────────────────
   STATISTIQUES ADMIN
───────────────────────────────────────────── */
$stats = null;

if ($is_admin) {
    $stats = $conn->query("
        SELECT 
            COUNT(*) AS total_budgets,
            SUM(amount_limit) AS total_limit,
            (SELECT SUM(amount) FROM transactions WHERE type='expense') AS total_spent
        FROM budgets
    ")->fetch_assoc();
}

/* ─────────────────────────────────────────────
   LISTE BUDGETS
───────────────────────────────────────────── */
if ($is_admin) {

    $budgets_raw = $conn->query(
        "SELECT DISTINCT b.*,
            u.username AS owner_name,
            (SELECT SUM(amount) FROM transactions t
             WHERE t.budget_id = b.id AND t.type='expense') AS spent
         FROM budgets b
         JOIN users u ON u.id = b.created_by
         LEFT JOIN budget_members bm ON bm.budget_id = b.id
         ORDER BY b.created_at DESC"
    )->fetch_all(MYSQLI_ASSOC);

} else {

    $budgets_raw = $conn->query(
        "SELECT DISTINCT b.*,
            u.username AS owner_name,
            (SELECT SUM(amount) FROM transactions t
             WHERE t.budget_id = b.id AND t.type='expense') AS spent
         FROM budgets b
         JOIN users u ON u.id = b.created_by
         LEFT JOIN budget_members bm ON bm.budget_id = b.id
         WHERE b.created_by = $user_id OR bm.user_id = $user_id
         ORDER BY b.created_at DESC"
    )->fetch_all(MYSQLI_ASSOC);
}

/* ─────────────────────────────────────────────
   USERS LIST
───────────────────────────────────────────── */
$all_users = $conn->query(
    "SELECT id, username, email FROM users WHERE id != $user_id"
)->fetch_all(MYSQLI_ASSOC);

function budget_status($spent, $limit) {
    if ($limit <= 0) return ['success', 'OK'];
    $pct = ($spent / $limit) * 100;
    if ($pct >= 100) return ['danger', 'Dépassé'];
    if ($pct >= 80) return ['warning', 'Attention'];
    return ['success', 'OK'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Budgets</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
body { background:#f4f6f9; }

.card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.btn-add {
    background:#ff9800;
    color:white;
    font-weight:600;
}

.btn-add:hover { background:#e68900; }

.progress { height: 10px; }

.navbar-brand { font-weight:700; color:#ff9800 !important; }
.navbar{
    background:linear-gradient(90deg,#2c3e50,#34495e);
    padding:15px 40px;
    display:flex;
    justify-content:flex-end;
    align-items:center;
    box-shadow:0 3px 8px rgba(0,0,0,0.1);
}

.nav-links a{
    color:#fff;
    margin-left:20px;
    text-decoration:none;
    font-size:15px;
    display:flex;
    align-items:center;
    gap:6px;
    padding:6px 12px;
    border-radius:6px;
    transition:0.3s;
}

.nav-links a:hover{
    background:#ff9800;
    color:white;
}

/* ===== Container ===== */
.container{
    max-width:1200px;
    margin:30px auto;
    padding:30px;
    background:white;
    border-radius:12px;
    box-shadow:0 6px 15px rgba(0,0,0,0.08);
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
.admin-box {
    background: #fff;
    border-left: 5px solid #ff9800;
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 10px;
}
</style>
</head>

<body>

<!-- NAV -->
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

<?php if ($error): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<!-- ADMIN DASHBOARD -->
<?php if ($is_admin): ?>
<div class="admin-box">
    <h5><i class="fas fa-shield-alt"></i> Admin Dashboard</h5>
    <div class="row text-center">

        <div class="col-md-4">
            <h6>Total budgets</h6>
            <h3><?= $stats['total_budgets'] ?? 0 ?></h3>
        </div>

        <div class="col-md-4">
            <h6>Plafond total</h6>
            <h3><?= number_format($stats['total_limit'] ?? 0, 2) ?> DT</h3>
        </div>

        <div class="col-md-4">
            <h6>Dépenses</h6>
            <h3><?= number_format($stats['total_spent'] ?? 0, 2) ?> DT</h3>
        </div>

    </div>
</div>
<?php endif; ?>

<div class="row">

<!-- FORM -->
<div class="col-md-4">
<div class="card p-3">
<h5>Créer budget</h5>

<form method="POST">
<input type="hidden" name="action" value="add">

<input class="form-control mb-2" name="name" placeholder="Nom" required>

<select class="form-control mb-2" name="type">
<option value="individual">Individuel</option>
<option value="shared">Partagé</option>
</select>

<input type="number" class="form-control mb-2" name="amount_limit" placeholder="Plafond">

<input type="date" class="form-control mb-2" name="start_date">
<input type="date" class="form-control mb-2" name="end_date">

<button class="btn btn-add w-100">Créer</button>
</form>

</div>
</div>

<!-- LIST -->
<div class="col-md-8">

<?php foreach ($budgets_raw as $b):

$spent = $b['spent'] ?? 0;
$limit = $b['amount_limit'];
$pct = $limit ? min(100, ($spent/$limit)*100) : 0;

[$color,$label] = budget_status($spent,$limit);
?>

<div class="card p-3 mb-3">

<h5><?= $b['name'] ?></h5>
<p><?= $b['type'] ?> | Owner: <?= $b['owner_name'] ?></p>

<div class="progress mb-2">
<div class="progress-bar bg-<?= $color ?>" style="width:<?= $pct ?>%"></div>
</div>

<small>
<?= $spent ?> / <?= $limit ?> DT (<?= $label ?>)
</small>

</div>

<?php endforeach; ?>

</div>

</div>
</div>

</body>
</html>