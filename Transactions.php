
<?php

session_start();

require_once 'config.php'; // <-- AJOUTER CETTE LIGNE

// Vérifier que l'utilisateur est connecté ET qu'il est admin
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
$user_id = $_SESSION['user_id'];
$error   = '';
$success = '';
 
// ── Récupérer les catégories accessibles à cet utilisateur ──────────────────
$cats = $conn->query(
    "SELECT id, name, icon FROM categories
     WHERE user_id IS NULL OR user_id = $user_id
     ORDER BY is_default DESC, name ASC"
);
$categories = $cats->fetch_all(MYSQLI_ASSOC);
 
// ── Récupérer les budgets de l'utilisateur ───────────────────────────────────
$bud = $conn->query(
    "SELECT DISTINCT b.id, b.name
     FROM budgets b
     LEFT JOIN budget_members bm ON bm.budget_id = b.id
     WHERE b.created_by = $user_id OR bm.user_id = $user_id
     ORDER BY b.name ASC"
);
$budgets = $bud->fetch_all(MYSQLI_ASSOC);
 
// ── AJOUT ─────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $type        = $_POST['type']        ?? 'expense';
    $amount      = floatval($_POST['amount'] ?? 0);
    $date        = $_POST['date']        ?? date('Y-m-d');
    $description = trim($_POST['description'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0) ?: null;
    $budget_id   = intval($_POST['budget_id']   ?? 0) ?: null;
 
    if ($amount <= 0) {
        $error = "Le montant doit être supérieur à 0.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO transactions (user_id, budget_id, category_id, type, amount, date, description)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("iiisdss", $user_id, $budget_id, $category_id, $type, $amount, $date, $description);
        if ($stmt->execute()) {
            $success = "Transaction ajoutée avec succès.";
        } else {
            $error = "Erreur : " . $conn->error;
        }
    }
}
 
// ── SUPPRESSION ───────────────────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    $conn->query("DELETE FROM transactions WHERE id = $del_id AND user_id = $user_id");
    header("Location: transactions.php?success=supprimee");
    exit;
}
 
if (isset($_GET['success'])) $success = "Transaction supprimée.";
 
// ── LISTE DES TRANSACTIONS ────────────────────────────────────────────────────
$filter_type = $_GET['type'] ?? '';
$filter_cat  = intval($_GET['cat'] ?? 0);
$where = "WHERE t.user_id = $user_id";
if ($filter_type) $where .= " AND t.type = '" . $conn->real_escape_string($filter_type) . "'";
if ($filter_cat)  $where .= " AND t.category_id = $filter_cat";
 
$transactions = $conn->query(
    "SELECT t.*, c.name AS cat_name, c.icon AS cat_icon, b.name AS budget_name
     FROM transactions t
     LEFT JOIN categories c ON c.id = t.category_id
     LEFT JOIN budgets    b ON b.id = t.budget_id
     $where
     ORDER BY t.date DESC, t.id DESC"
)->fetch_all(MYSQLI_ASSOC);
 
// ── TOTAUX ────────────────────────────────────────────────────────────────────
$totals = $conn->query(
    "SELECT
        SUM(CASE WHEN type='income'  THEN amount ELSE 0 END) AS total_income,
        SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) AS total_expense
     FROM transactions WHERE user_id = $user_id"
)->fetch_assoc();
$total_income  = $totals['total_income']  ?? 0;
$total_expense = $totals['total_expense'] ?? 0;
$balance       = $total_income - $total_expense;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes transactions</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f8f9fa; }
        .navbar-brand { font-weight: 700; color: #ff9800 !important; }
        .nav-link { color: rgba(255,255,255,.85) !important; }
        .nav-link:hover { color: #ff9800 !important; }
        .card { border: none; box-shadow: 0 2px 8px rgba(0,0,0,.08); border-radius: 12px; }
        .stat-card { border-radius: 14px; padding: 1.2rem 1.5rem; color: #fff; }
        .stat-income  { background: #28a745; }
        .stat-expense { background: #dc3545; }
        .stat-balance { background: #0d6efd; }
        .badge-income  { background: #d4edda; color: #155724; }
        .badge-expense { background: #f8d7da; color: #721c24; }
        .table th { font-size: .8rem; text-transform: uppercase; letter-spacing: .05em; color: #6c757d; }
        .btn-add { background: #ff9800; border: none; color: #fff; border-radius: 10px; padding: .6rem 1.4rem; font-weight: 600; }
        .btn-add:hover { background: #e68900; color: #fff; }
        
        .logo{
            color:#ff9800;
            font-size:1.5rem;
            font-weight:bold;
        }
    </style>
</head>
<body>
 
<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark" style="background:#333;">
   
        <a class="navbar-brand" href="tableau_bord.php"><i class="fas fa-wallet me-2"></i>BudgetApp</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
            <span class="navbar-toggler-icon"></span>
        </button>
       <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-home me-1"></i>Tableau de bord</a></li>
                <li class="nav-item"><a class="nav-link" href="profile_user.php"><i class="fas fa-user me-1"></i>Profil</a></li>
                
                <li class="nav-item"><a class="nav-link active" href="budgets.php"><i class="fas fa-chart-pie me-1"></i>Budgets</a></li>
                <li class="nav-item"><a class="nav-link" href="categories.php"><i class="fas fa-tags me-1"></i>Catégories</a></li>
                <li class="nav-item"><a class="nav-link" href="transactions.php"><i class="fas fa-exchange-alt me-1"></i>Transactions</a></li>
                <li class="nav-item"><a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a></li>
            </ul>
        </div>
    </div>
</nav>
    </div>
</nav>
 
<div class="container py-4">
 
    <?php if ($error):   ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
 
    <!-- STATS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="stat-card stat-income">
                <div class="small mb-1"><i class="fas fa-arrow-down me-1"></i>Total revenus</div>
                <div class="fs-4 fw-bold"><?= number_format($total_income, 2) ?> DT</div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="stat-card stat-expense">
                <div class="small mb-1"><i class="fas fa-arrow-up me-1"></i>Total dépenses</div>
                <div class="fs-4 fw-bold"><?= number_format($total_expense, 2) ?> DT</div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="stat-card stat-balance">
                <div class="small mb-1"><i class="fas fa-balance-scale me-1"></i>Solde</div>
                <div class="fs-4 fw-bold"><?= number_format($balance, 2) ?> DT</div>
            </div>
        </div>
    </div>
 
    <div class="row g-4">
 
        <!-- FORMULAIRE AJOUT -->
        <div class="col-lg-4">
            <div class="card p-4">
                <h5 class="fw-bold mb-3"><i class="fas fa-plus-circle me-2 text-warning"></i>Nouvelle transaction</h5>
                <form method="POST">
                    <input type="hidden" name="action" value="add">
 
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Type</label>
                        <div class="btn-group w-100">
                            <input type="radio" class="btn-check" name="type" id="t_expense" value="expense" checked>
                            <label class="btn btn-outline-danger" for="t_expense"><i class="fas fa-arrow-up me-1"></i>Dépense</label>
                            <input type="radio" class="btn-check" name="type" id="t_income" value="income">
                            <label class="btn btn-outline-success" for="t_income"><i class="fas fa-arrow-down me-1"></i>Revenu</label>
                        </div>
                    </div>
 
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Montant (DT) *</label>
                        <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required placeholder="0.00">
                    </div>
 
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Date *</label>
                        <input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
 
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Catégorie</label>
                        <select name="category_id" class="form-select">
                            <option value="">-- Aucune --</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>">
                                    <?= htmlspecialchars($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
 
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Budget associé</label>
                        <select name="budget_id" class="form-select">
                            <option value="">-- Aucun --</option>
                            <?php foreach ($budgets as $b): ?>
                                <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
 
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <input type="text" name="description" class="form-control" placeholder="Ex : courses semaine...">
                    </div>
 
                    <button type="submit" class="btn btn-add w-100">
                        <i class="fas fa-save me-2"></i>Enregistrer
                    </button>
                </form>
            </div>
        </div>
 
        <!-- LISTE DES TRANSACTIONS -->
        <div class="col-lg-8">
            <div class="card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h5 class="fw-bold mb-0"><i class="fas fa-list me-2 text-warning"></i>Historique</h5>
                    <!-- Filtres -->
                    <form method="GET" class="d-flex gap-2 flex-wrap">
                        <select name="type" class="form-select form-select-sm" style="width:130px" onchange="this.form.submit()">
                            <option value="">Tous types</option>
                            <option value="expense" <?= $filter_type==='expense'?'selected':'' ?>>Dépenses</option>
                            <option value="income"  <?= $filter_type==='income' ?'selected':'' ?>>Revenus</option>
                        </select>
                        <select name="cat" class="form-select form-select-sm" style="width:150px" onchange="this.form.submit()">
                            <option value="">Toutes catégories</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $filter_cat==$c['id']?'selected':'' ?>>
                                    <?= htmlspecialchars($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
 
                <?php if (empty($transactions)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                        Aucune transaction trouvée.
                    </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Catégorie</th>
                                <th>Description</th>
                                <th>Montant</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td class="text-muted small"><?= date('d/m/Y', strtotime($t['date'])) ?></td>
                                <td>
                                    <?php if ($t['type'] === 'income'): ?>
                                        <span class="badge badge-income px-2 py-1">
                                            <i class="fas fa-arrow-down me-1"></i>Revenu
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-expense px-2 py-1">
                                            <i class="fas fa-arrow-up me-1"></i>Dépense
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($t['cat_name']): ?>
                                        <i class="fas <?= $t['cat_icon'] ?> me-1 text-muted"></i>
                                        <?= htmlspecialchars($t['cat_name']) ?>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small"><?= htmlspecialchars($t['description'] ?: '—') ?></td>
                                <td class="fw-bold <?= $t['type']==='income'?'text-success':'text-danger' ?>">
                                    <?= $t['type']==='income'?'+':'-' ?><?= number_format($t['amount'], 2) ?> DT
                                </td>
                                <td>
                                    <a href="edit_transaction.php?id=<?= $t['id'] ?>"
                                       class="btn btn-sm btn-outline-secondary me-1"
                                       title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="transactions.php?delete=<?= $t['id'] ?>"
                                       class="btn btn-sm btn-outline-danger"
                                       title="Supprimer"
                                       onclick="return confirm('Supprimer cette transaction ?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
 
    </div>
</div>
 <footer>
    <p>&copy; 2026 BudgetApp - Tous droits réservés.</p>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>