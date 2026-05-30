<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$is_admin = ($_SESSION['role'] ?? '') === 'admin';
$error   = '';
$success = '';

// ── AJOUT ─────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $name = trim($_POST['name'] ?? '');
    $icon = trim($_POST['icon'] ?? 'fa-tag');
    if (empty($name)) {
        $error = "Le nom de la catégorie est obligatoire.";
    } else {
        $owner = $is_admin ? null : $user_id;
        $stmt  = $conn->prepare("INSERT INTO categories (name, icon, user_id, is_default) VALUES (?, ?, ?, ?)");
        $def   = $is_admin ? 1 : 0;
        $stmt->bind_param("ssii", $name, $icon, $owner, $def);
        $stmt->execute() ? $success = "Catégorie ajoutée." : $error = $conn->error;
    }
}

// ── SUPPRESSION ───────────────────────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    // L'admin peut tout supprimer ; l'utilisateur seulement ses propres catégories
    if ($is_admin) {
        $conn->query("DELETE FROM categories WHERE id = $del_id AND is_default = 0");
    } else {
        $conn->query("DELETE FROM categories WHERE id = $del_id AND user_id = $user_id");
    }
    header("Location: categories.php?success=supprimee");
    exit;
}

if (isset($_GET['success'])) $success = "Catégorie supprimée.";

// ── LISTE ─────────────────────────────────────────────────────────────────────
$categories = $conn->query(
    "SELECT c.*, u.username AS owner_name
     FROM categories c
     LEFT JOIN users u ON u.id = c.user_id
     WHERE c.user_id IS NULL OR c.user_id = $user_id
        " . ($is_admin ? " OR c.user_id IS NOT NULL" : "") . "
     ORDER BY c.is_default DESC, c.name ASC"
)->fetch_all(MYSQLI_ASSOC);

// Icônes disponibles pour le sélecteur
$icons = [
    'fa-utensils'       => 'Alimentation',
    'fa-car'            => 'Transport',
    'fa-home'           => 'Logement',
    'fa-heartbeat'      => 'Santé',
    'fa-gamepad'        => 'Loisirs',
    'fa-graduation-cap' => 'Études',
    'fa-briefcase'      => 'Travail',
    'fa-shopping-cart'  => 'Shopping',
    'fa-plane'          => 'Voyage',
    'fa-tshirt'         => 'Vêtements',
    'fa-bolt'           => 'Énergie',
    'fa-wifi'           => 'Abonnements',
    'fa-gift'           => 'Cadeaux',
    'fa-tag'            => 'Autres',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catégories</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f8f9fa; }
        .navbar-brand { font-weight: 700; color: #ff9800 !important; }
        .nav-link { color: rgba(255,255,255,.85) !important; }
        .nav-link:hover { color: #ff9800 !important; }
        .card { border: none; box-shadow: 0 2px 8px rgba(0,0,0,.08); border-radius: 12px; }
        .cat-icon { width: 42px; height: 42px; border-radius: 10px;
                    display: flex; align-items: center; justify-content: center;
                    background: #fff3cd; color: #ff9800; font-size: 1.1rem; }
        .badge-default  { background: #e2e3e5; color: #41464b; font-size: .7rem; }
        .badge-personal { background: #cfe2ff; color: #084298; font-size: .7rem; }
        .icon-preview { width: 36px; height: 36px; border-radius: 8px;
                        display: flex; align-items: center; justify-content: center;
                        background: #fff3cd; color: #ff9800; font-size: 1rem; }
        .btn-add { background: #ff9800; border: none; color: #fff; border-radius: 10px; font-weight: 600; }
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
   
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-wallet me-2"></i>BudgetApp</a>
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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0"><i class="fas fa-tags me-2 text-warning"></i>Gestion des catégories</h4>
    </div>

    <?php if ($error):   ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <div class="row g-4">

        <!-- FORMULAIRE AJOUT -->
        <div class="col-lg-4">
            <div class="card p-4">
                <h5 class="fw-bold mb-3">
                    <i class="fas fa-plus-circle me-2 text-warning"></i>
                    <?= $is_admin ? 'Nouvelle catégorie par défaut' : 'Ma catégorie personnalisée' ?>
                </h5>
                <form method="POST">
                    <input type="hidden" name="action" value="add">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nom *</label>
                        <input type="text" name="name" class="form-control" required placeholder="Ex : Abonnements">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Icône</label>
                        <select name="icon" class="form-select" id="icon-select" onchange="updatePreview(this.value)">
                            <?php foreach ($icons as $cls => $label): ?>
                                <option value="<?= $cls ?>"><?= $label ?> (<?= $cls ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <div class="mt-2 d-flex align-items-center gap-2">
                            <div class="icon-preview" id="icon-preview">
                                <i class="fas fa-tag"></i>
                            </div>
                            <span class="text-muted small">Aperçu</span>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-add w-100">
                        <i class="fas fa-save me-2"></i>Enregistrer
                    </button>
                </form>
            </div>
        </div>

        <!-- LISTE DES CATÉGORIES -->
        <div class="col-lg-8">
            <div class="card p-4">
                <h5 class="fw-bold mb-3"><i class="fas fa-list me-2 text-warning"></i>Liste des catégories</h5>

                <?php if (empty($categories)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-tags fa-3x mb-3 d-block"></i>
                        Aucune catégorie disponible.
                    </div>
                <?php else: ?>
                <div class="row g-2">
                    <?php foreach ($categories as $cat): ?>
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center justify-content-between p-3 rounded-3 border bg-white">
                            <div class="d-flex align-items-center gap-3">
                                <div class="cat-icon">
                                    <i class="fas <?= htmlspecialchars($cat['icon']) ?>"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold"><?= htmlspecialchars($cat['name']) ?></div>
                                    <div class="mt-1">
                                        <?php if ($cat['is_default']): ?>
                                            <span class="badge badge-default">Par défaut</span>
                                        <?php else: ?>
                                            <span class="badge badge-personal">
                                                <?= $cat['owner_name'] ? htmlspecialchars($cat['owner_name']) : 'Personnalisée' ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <!-- Bouton supprimer : admin peut supprimer les non-défaut, user ses propres -->
                            <?php
                            $can_delete = ($is_admin && !$cat['is_default'])
                                       || (!$is_admin && $cat['user_id'] == $user_id);
                            ?>
                            <?php if ($can_delete): ?>
                            <a href="categories.php?delete=<?= $cat['id'] ?>"
                               class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('Supprimer cette catégorie ?')">
                                <i class="fas fa-trash"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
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
<script>
function updatePreview(iconClass) {
    const preview = document.getElementById('icon-preview');
    preview.innerHTML = '<i class="fas ' + iconClass + '"></i>';
}
</script>
</body>
</html>