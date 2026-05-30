<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id  = $_SESSION['user_id'];
$error    = '';
$success  = '';

// ── AJOUT BUDGET ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $name         = trim($_POST['name']         ?? '');
    $type         = $_POST['type']              ?? 'individual';
    $period       = $_POST['period']            ?? 'monthly';
    $amount_limit = floatval($_POST['amount_limit'] ?? 0);
    $start_date   = $_POST['start_date']        ?? date('Y-m-01');
    $end_date     = $_POST['end_date']          ?? date('Y-m-t');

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
            // Ajouter le créateur comme owner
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

// ── AJOUT MEMBRE ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_member') {
    $budget_id    = intval($_POST['budget_id'] ?? 0);
    $member_email = trim($_POST['member_email'] ?? '');

    $res = $conn->query("SELECT id FROM users WHERE email = '" . $conn->real_escape_string($member_email) . "'");
    if ($res->num_rows === 0) {
        $error = "Utilisateur introuvable avec cet email.";
    } else {
        $member = $res->fetch_assoc();
        $stmt   = $conn->prepare(
            "INSERT IGNORE INTO budget_members (budget_id, user_id, role) VALUES (?, ?, 'member')"
        );
        $stmt->bind_param("ii", $budget_id, $member['id']);
        $stmt->execute() ? $success = "Membre ajouté." : $error = $conn->error;
    }
}

// ── SUPPRESSION BUDGET ────────────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    $conn->query("DELETE FROM budgets WHERE id = $del_id AND created_by = $user_id");
    header("Location: budgets.php?success=supprime");
    exit;
}

if (isset($_GET['success'])) $success = "Budget supprimé.";

// ── LISTE DES BUDGETS ─────────────────────────────────────────────────────────
$budgets_raw = $conn->query(
    "SELECT DISTINCT b.*,
        u.username AS owner_name,
        (SELECT SUM(amount) FROM transactions t
         WHERE t.budget_id = b.id AND t.type = 'expense') AS spent
     FROM budgets b
     JOIN users u ON u.id = b.created_by
     LEFT JOIN budget_members bm ON bm.budget_id = b.id
     WHERE b.created_by = $user_id OR bm.user_id = $user_id
     ORDER BY b.created_at DESC"
)->fetch_all(MYSQLI_ASSOC);

// ── LISTE DES UTILISATEURS pour inviter ───────────────────────────────────────
$all_users = $conn->query(
    "SELECT id, username, email FROM users WHERE id != $user_id ORDER BY username"
)->fetch_all(MYSQLI_ASSOC);

// Statut alerte
function budget_status($spent, $limit) {
    if ($limit <= 0) return ['ok', 'Maîtrisé'];
    $pct = ($spent / $limit) * 100;
    if ($pct >= 100) return ['danger', 'Dépassé'];
    if ($pct >= 80)  return ['warning', 'Proche limite'];
    return ['success', 'Maîtrisé'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes budgets</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f8f9fa; }
        .navbar-brand { font-weight: 700; color: #ff9800 !important; }
        .nav-link { color: rgba(255,255,255,.85) !important; }
        .nav-link:hover { color: #ff9800 !important; }
        .card { border: none; box-shadow: 0 2px 8px rgba(0,0,0,.08); border-radius: 12px; }
        .budget-card { border-radius: 14px; border: 1px solid #e9ecef; transition: transform .2s; }
        .budget-card:hover { transform: translateY(-3px); box-shadow: 0 6px 16px rgba(0,0,0,.1); }
        .btn-add { background: #ff9800; border: none; color: #fff; border-radius: 10px; font-weight: 600; }
        .btn-add:hover { background: #e68900; color: #fff; }
        .progress { height: 10px; border-radius: 6px; }
        .badge-individual { background: #e2e3e5; color: #41464b; }
        .badge-shared     { background: #cfe2ff; color: #084298; }
    
    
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

<div class="container py-4">

    <?php if ($error):   ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <div class="row g-4">

        <!-- FORMULAIRE CRÉER BUDGET -->
        <div class="col-lg-4">
            <div class="card p-4">
                <h5 class="fw-bold mb-3"><i class="fas fa-plus-circle me-2 text-warning"></i>Nouveau budget</h5>
                <form method="POST">
                    <input type="hidden" name="action" value="add">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nom *</label>
                        <input type="text" name="name" class="form-control" required placeholder="Ex : Budget juillet">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Type</label>
                        <select name="type" class="form-select" id="budget-type" onchange="toggleShared(this.value)">
                            <option value="individual">Individuel</option>
                            <option value="shared">Partagé</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Période</label>
                        <select name="period" class="form-select" onchange="setPeriodDates(this.value)">
                            <option value="monthly">Mensuelle</option>
                            <option value="weekly">Hebdomadaire</option>
                            <option value="custom">Personnalisée</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Date début *</label>
                        <input type="date" name="start_date" id="start_date" class="form-control"
                               value="<?= date('Y-m-01') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Date fin *</label>
                        <input type="date" name="end_date" id="end_date" class="form-control"
                               value="<?= date('Y-m-t') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Plafond global (DT) *</label>
                        <input type="number" name="amount_limit" class="form-control"
                               step="0.01" min="1" required placeholder="0.00">
                    </div>

                    <button type="submit" class="btn btn-add w-100">
                        <i class="fas fa-save me-2"></i>Créer le budget
                    </button>
                </form>
            </div>
        </div>

        <!-- LISTE DES BUDGETS -->
        <div class="col-lg-8">
            <h5 class="fw-bold mb-3"><i class="fas fa-wallet me-2 text-warning"></i>Mes budgets</h5>

            <?php if (empty($budgets_raw)): ?>
                <div class="card p-5 text-center text-muted">
                    <i class="fas fa-chart-pie fa-3x mb-3 d-block"></i>
                    Aucun budget créé. Commencez par en créer un !
                </div>
            <?php else: ?>
            <div class="row g-3">
            <?php foreach ($budgets_raw as $b):
                $spent  = floatval($b['spent'] ?? 0);
                $limit  = floatval($b['amount_limit']);
                $pct    = $limit > 0 ? min(100, round(($spent / $limit) * 100)) : 0;
                $remaining = max(0, $limit - $spent);
                [$status_color, $status_label] = budget_status($spent, $limit);

                // Récupérer les membres
                $members = $conn->query(
                    "SELECT u.username, bm.role FROM budget_members bm
                     JOIN users u ON u.id = bm.user_id
                     WHERE bm.budget_id = {$b['id']}"
                )->fetch_all(MYSQLI_ASSOC);
            ?>
            <div class="col-12">
                <div class="budget-card card p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h6 class="fw-bold mb-1"><?= htmlspecialchars($b['name']) ?></h6>
                            <div class="d-flex gap-2 flex-wrap">
                                <span class="badge badge-<?= $b['type'] === 'shared' ? 'shared' : 'individual' ?> small">
                                    <i class="fas <?= $b['type']==='shared'?'fa-users':'fa-user' ?> me-1"></i>
                                    <?= $b['type']==='shared' ? 'Partagé' : 'Individuel' ?>
                                </span>
                                <span class="badge bg-light text-muted small">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?= date('d/m/Y', strtotime($b['start_date'])) ?>
                                    →
                                    <?= date('d/m/Y', strtotime($b['end_date'])) ?>
                                </span>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <!-- Bouton ajouter membre (budgets partagés uniquement) -->
                            <?php if ($b['type'] === 'shared' && $b['created_by'] == $user_id): ?>
                            <button class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#addMemberModal"
                                    data-budget-id="<?= $b['id'] ?>"
                                    data-budget-name="<?= htmlspecialchars($b['name']) ?>">
                                <i class="fas fa-user-plus"></i>
                            </button>
                            <?php endif; ?>
                            <!-- Supprimer (owner seulement) -->
                            <?php if ($b['created_by'] == $user_id): ?>
                            <a href="budgets.php?delete=<?= $b['id'] ?>"
                               class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('Supprimer ce budget ?')">
                                <i class="fas fa-trash"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Barre de progression -->
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Dépensé : <strong><?= number_format($spent, 2) ?> DT</strong></span>
                            <span>Plafond : <strong><?= number_format($limit, 2) ?> DT</strong></span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar bg-<?= $status_color ?>"
                                 role="progressbar"
                                 style="width: <?= $pct ?>%"
                                 aria-valuenow="<?= $pct ?>"
                                 aria-valuemin="0" aria-valuemax="100">
                            </div>
                        </div>
                        <div class="d-flex justify-content-between mt-1">
                            <small class="text-<?= $status_color ?>">
                                <i class="fas fa-circle me-1"></i><?= $status_label ?>
                                (<?= $pct ?>%)
                            </small>
                            <small class="text-muted">
                                Restant : <?= number_format($remaining, 2) ?> DT
                            </small>
                        </div>
                    </div>

                    <!-- Alerte dépassement -->
                    <?php if ($pct >= 100): ?>
                    <div class="alert alert-danger py-2 mb-2 small">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        Budget dépassé de <?= number_format($spent - $limit, 2) ?> DT !
                    </div>
                    <?php elseif ($pct >= 80): ?>
                    <div class="alert alert-warning py-2 mb-2 small">
                        <i class="fas fa-exclamation-circle me-1"></i>
                        Attention : 80% du budget consommé.
                    </div>
                    <?php endif; ?>

                    <!-- Membres -->
                    <?php if (!empty($members)): ?>
                    <div class="mt-2 small text-muted">
                        <i class="fas fa-users me-1"></i>
                        Membres :
                        <?php foreach ($members as $m): ?>
                            <span class="badge bg-light text-dark me-1">
                                <?= htmlspecialchars($m['username']) ?>
                                <?= $m['role']==='owner' ? '<i class="fas fa-crown text-warning ms-1"></i>' : '' ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- MODAL AJOUTER MEMBRE -->
<div class="modal fade" id="addMemberModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-user-plus me-2 text-warning"></i>
                    Ajouter un membre à <span id="modal-budget-name"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_member">
                    <input type="hidden" name="budget_id" id="modal-budget-id">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email de l'utilisateur</label>
                        <input type="email" name="member_email" class="form-control"
                               required placeholder="email@exemple.com">
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Ou choisir depuis la liste</label>
                        <select class="form-select" onchange="document.querySelector('[name=member_email]').value=this.value">
                            <option value="">-- Sélectionner --</option>
                            <?php foreach ($all_users as $u): ?>
                                <option value="<?= htmlspecialchars($u['email']) ?>">
                                    <?= htmlspecialchars($u['username']) ?> — <?= htmlspecialchars($u['email']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-add">
                        <i class="fas fa-user-plus me-1"></i>Ajouter
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Pré-remplir le modal
document.getElementById('addMemberModal').addEventListener('show.bs.modal', function(e) {
    var btn = e.relatedTarget;
    document.getElementById('modal-budget-id').value   = btn.dataset.budgetId;
    document.getElementById('modal-budget-name').textContent = btn.dataset.budgetName;
});

// Dates automatiques selon la période
function setPeriodDates(period) {
    const today = new Date();
    let s = document.getElementById('start_date');
    let e = document.getElementById('end_date');
    if (period === 'monthly') {
        s.value = today.toISOString().slice(0,8) + '01';
        const last = new Date(today.getFullYear(), today.getMonth()+1, 0);
        e.value = last.toISOString().slice(0,10);
    } else if (period === 'weekly') {
        const day = today.getDay() || 7;
        const mon = new Date(today); mon.setDate(today.getDate()-day+1);
        const sun = new Date(mon); sun.setDate(mon.getDate()+6);
        s.value = mon.toISOString().slice(0,10);
        e.value = sun.toISOString().slice(0,10);
    }
}
</script>
<footer>
    <p>&copy; 2026 BudgetApp - Tous droits réservés.</p>
</footer>
</body>
</html>