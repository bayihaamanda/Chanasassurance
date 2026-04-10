<?php
session_start();
if(!isset($_SESSION['user'])) { header("Location: login.php"); exit(); }
include("config/database.php");
include("config/layout.php");

$success = $error = '';

// Ajout client
if(isset($_POST['add_client'])) {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $tel = trim($_POST['telephone']);
    $age = intval($_POST['age']);
    $sexe = $_POST['sexe'];
    $ville = trim($_POST['ville']);
    $profession = trim($_POST['profession']);
    $adresse = trim($_POST['adresse']);
    $statut = $_POST['statut'];

    $stmt = $conn->prepare("INSERT INTO clients(nom, prenom, email, telephone, age, sexe, ville, profession, adresse, statut) VALUES(?,?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("ssssisssss", $nom, $prenom, $email, $tel, $age, $sexe, $ville, $profession, $adresse, $statut);
    if($stmt->execute()) {
        $success = "Client ajouté avec succès !";
    } else {
        $error = "Erreur lors de l'ajout du client.";
    }
}

// Suppression
if(isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM clients WHERE id=$id");
    $success = "Client supprimé.";
}

// Recherche
$search = trim($_GET['search'] ?? '');
$filtre_statut = $_GET['statut'] ?? '';
$where = "WHERE 1=1";
if($search) $where .= " AND (nom LIKE '%".sanitize($conn,$search)."%' OR prenom LIKE '%".sanitize($conn,$search)."%' OR email LIKE '%".sanitize($conn,$search)."%')";
if($filtre_statut) $where .= " AND statut='".sanitize($conn,$filtre_statut)."'";

$clients = $conn->query("SELECT * FROM clients $where ORDER BY date_inscription DESC");
$total = $clients->num_rows;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clients — Chanas Assurance</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php renderSidebar('clients'); ?>
<div class="main-wrapper">
    <div class="topbar">
        <div class="topbar-left">
            <h1>Gestion des Clients</h1>
            <div class="breadcrumb">Dashboard / Clients</div>
        </div>
        <div class="topbar-right">
            <button class="btn btn-primary" onclick="openModal('modal-add')">
                ➕ Nouveau Client
            </button>
        </div>
    </div>

    <div class="page-content">
        <?php if($success): ?><div class="alert alert-success">✅ <?= $success ?></div><?php endif; ?>
        <?php if($error): ?><div class="alert alert-danger">❌ <?= $error ?></div><?php endif; ?>

        <!-- Filtres -->
        <div class="filters-row">
            <div class="search-bar">
                <span class="search-icon">🔍</span>
                <form method="GET">
                    <input type="text" name="search" placeholder="Rechercher un client..." value="<?= htmlspecialchars($search) ?>">
                </form>
            </div>
            <form method="GET" style="display:flex;gap:8px;align-items:center">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                <select name="statut" class="form-control" style="width:auto" onchange="this.form.submit()">
                    <option value="">Tous les statuts</option>
                    <option value="actif" <?= $filtre_statut=='actif'?'selected':'' ?>>Actif</option>
                    <option value="inactif" <?= $filtre_statut=='inactif'?'selected':'' ?>>Inactif</option>
                    <option value="suspendu" <?= $filtre_statut=='suspendu'?'selected':'' ?>>Suspendu</option>
                </select>
            </form>
            <span class="text-muted" style="margin-left:auto;font-size:13px"><?= $total ?> client(s) trouvé(s)</span>
        </div>

        <!-- Table -->
        <div class="card">
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Client</th>
                            <th>Contact</th>
                            <th>Ville</th>
                            <th>Profession</th>
                            <th>Âge</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if($total == 0): ?>
                    <tr><td colspan="8">
                        <div class="empty-state">
                            <div class="empty-icon">👥</div>
                            <h3>Aucun client trouvé</h3>
                            <p>Ajoutez votre premier client en cliquant sur "Nouveau Client"</p>
                        </div>
                    </td></tr>
                    <?php else: while($c = $clients->fetch_assoc()): ?>
                    <tr>
                        <td><span style="color:#9CA3AF;font-size:12px">#<?= $c['id'] ?></span></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px">
                                <div style="width:36px;height:36px;background:linear-gradient(135deg,#1B3A6B,#2d5aa8);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:13px;flex-shrink:0">
                                    <?= strtoupper(substr($c['prenom']??$c['nom'],0,1)) ?>
                                </div>
                                <div>
                                    <div style="font-weight:600"><?= htmlspecialchars(($c['prenom']??'').' '.$c['nom']) ?></div>
                                    <div style="font-size:11px;color:#9CA3AF"><?= $c['sexe']=='M'?'♂ Homme':'♀ Femme' ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div><?= htmlspecialchars($c['email'] ?? '-') ?></div>
                            <div style="font-size:11px;color:#6B7280"><?= htmlspecialchars($c['telephone'] ?? '-') ?></div>
                        </td>
                        <td><?= htmlspecialchars($c['ville'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($c['profession'] ?? '-') ?></td>
                        <td><?= $c['age'] ? $c['age'].' ans' : '-' ?></td>
                        <td>
                            <span class="badge badge-<?= $c['statut']=='actif'?'success':($c['statut']=='inactif'?'gray':'danger') ?>">
                                <?= ucfirst($c['statut']) ?>
                            </span>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px">
                                <a href="?delete=<?= $c['id'] ?>&search=<?= urlencode($search) ?>"
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Supprimer ce client ?')">🗑️</a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ajout Client -->
<div class="modal-overlay" id="modal-add">
    <div class="modal">
        <div class="modal-header">
            <h3>➕ Nouveau Client</h3>
            <button class="modal-close" onclick="closeModal('modal-add')">✕</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Prénom *</label>
                        <input type="text" name="prenom" class="form-control" placeholder="Prénom" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="nom" class="form-control" placeholder="Nom de famille" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="exemple@email.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Téléphone</label>
                        <input type="text" name="telephone" class="form-control" placeholder="+237 6XX XXX XXX">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Âge</label>
                        <input type="number" name="age" class="form-control" min="18" max="100" placeholder="Ex: 35">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sexe</label>
                        <select name="sexe" class="form-control">
                            <option value="M">♂ Homme</option>
                            <option value="F">♀ Femme</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ville</label>
                        <input type="text" name="ville" class="form-control" placeholder="Ex: Douala">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Profession</label>
                        <input type="text" name="profession" class="form-control" placeholder="Ex: Ingénieur">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Adresse</label>
                    <textarea name="adresse" class="form-control" rows="2" placeholder="Adresse complète"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Statut</label>
                    <select name="statut" class="form-control">
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-add')">Annuler</button>
                <button type="submit" name="add_client" class="btn btn-primary">✅ Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script src="js/script.js"></script>
</body>
</html>
