<?php
session_start();
if (!isset($_SESSION['user'])) { header("Location: ../index.php"); exit(); }
include('../config/database.php');
$page_title = "Clients";

$success = $error = '';

// AJOUTER
if (isset($_POST['add'])) {
    $nom    = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email  = trim($_POST['email']);
    $tel    = trim($_POST['telephone']);
    $age    = intval($_POST['age']);
    $sexe   = $_POST['sexe'];
    $ville  = trim($_POST['ville']);
    $profession = trim($_POST['profession']);
    $adresse = trim($_POST['adresse']);
    $code   = genererNumero($conn, 'CLI', 'clients', 'code_client');
    $uid    = $_SESSION['user_id'] ?? 1;

    $stmt = $conn->prepare("INSERT INTO clients (code_client,nom,prenom,email,telephone,age,sexe,ville,profession,adresse,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("ssssssisssi", $code, $nom, $prenom, $email, $tel, $age, $sexe, $ville, $profession, $adresse, $uid);
    if ($stmt->execute()) {
        $success = "Client <strong>$nom $prenom</strong> ajouté avec succès ! (Code: $code)";
        logActivite($conn, $uid, 'Ajout client', "$nom $prenom");
    } else {
        $error = "Erreur lors de l'ajout du client.";
    }
}

// SUPPRIMER
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM clients WHERE id=$id");
    $success = "Client supprimé avec succès.";
}

// Filtres
$search = trim($_POST['search'] ?? $_GET['search'] ?? '');
$filtre_statut = $_GET['statut'] ?? '';
$where = "WHERE 1=1";
if ($search) $where .= " AND (nom LIKE '%$search%' OR prenom LIKE '%$search%' OR email LIKE '%$search%' OR telephone LIKE '%$search%' OR code_client LIKE '%$search%')";
if ($filtre_statut) $where .= " AND statut='$filtre_statut'";

$clients = $conn->query("SELECT * FROM clients $where ORDER BY created_at DESC");

include('../includes/header.php');
?>

<div class="page-header">
    <div class="page-title">Gestion des Clients<span>Tous vos assurés en un seul endroit</span></div>
    <button class="btn btn-primary" onclick="openModal('modal-add')">
        <i class="fas fa-user-plus"></i> Nouveau client
    </button>
</div>

<?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-danger"><i class="fas fa-times-circle"></i> <?= $error ?></div><?php endif; ?>

<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-users"></i> Liste des clients</div>
        <div class="flex gap-8">
            <form method="GET" class="flex gap-8">
                <div class="search-bar">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Rechercher..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <select name="statut" onchange="this.form.submit()" style="padding:8px 12px; border:1.5px solid var(--gray-200); border-radius:6px; font-size:13px;">
                    <option value="">Tous</option>
                    <option value="actif" <?= $filtre_statut=='actif'?'selected':'' ?>>Actifs</option>
                    <option value="inactif" <?= $filtre_statut=='inactif'?'selected':'' ?>>Inactifs</option>
                    <option value="suspendu" <?= $filtre_statut=='suspendu'?'selected':'' ?>>Suspendus</option>
                </select>
                <button type="submit" class="btn btn-outline btn-sm"><i class="fas fa-filter"></i></button>
            </form>
        </div>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Code</th><th>Nom complet</th><th>Contact</th><th>Âge</th>
                    <th>Ville</th><th>Profession</th><th>Statut</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $count = 0;
                while ($c = $clients->fetch_assoc()):
                    $count++;
                ?>
                <tr>
                    <td><span style="font-family:monospace; font-size:11px; background:var(--gray-100); padding:2px 6px; border-radius:4px;"><?= htmlspecialchars($c['code_client']) ?></span></td>
                    <td>
                        <div style="font-weight:600"><?= htmlspecialchars($c['nom']) ?> <?= htmlspecialchars($c['prenom'] ?? '') ?></div>
                        <div class="text-sm text-muted"><?= $c['sexe'] == 'M' ? '♂ Homme' : ($c['sexe'] == 'F' ? '♀ Femme' : '') ?></div>
                    </td>
                    <td>
                        <div><?= htmlspecialchars($c['telephone'] ?? '-') ?></div>
                        <div class="text-sm text-muted"><?= htmlspecialchars($c['email'] ?? '-') ?></div>
                    </td>
                    <td><?= $c['age'] ? $c['age'].' ans' : '-' ?></td>
                    <td><?= htmlspecialchars($c['ville'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($c['profession'] ?? '-') ?></td>
                    <td><span class="status-badge status-<?= $c['statut'] ?>"><?= ucfirst($c['statut']) ?></span></td>
                    <td>
                        <div class="flex gap-8">
                            <a href="contrats.php?client_id=<?= $c['id'] ?>" class="btn btn-sm btn-outline" title="Voir contrats">
                                <i class="fas fa-file-contract"></i>
                            </a>
                            <a href="?delete=<?= $c['id'] ?>" class="btn btn-sm btn-danger"
                               onclick="return confirm('Supprimer ce client ?')" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($count === 0): ?>
                <tr><td colspan="8" style="text-align:center; padding:40px; color:var(--gray-400);">
                    <i class="fas fa-users" style="font-size:32px; display:block; margin-bottom:8px;"></i>
                    Aucun client trouvé
                </td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL AJOUT CLIENT -->
<div class="modal-overlay <?= isset($_GET['action']) && $_GET['action']=='new'?'show':'' ?>" id="modal-add">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title"><i class="fas fa-user-plus" style="color:var(--primary)"></i> Nouveau client</div>
            <button class="modal-close" onclick="closeModal('modal-add')">✕</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nom *</label>
                        <input type="text" name="nom" placeholder="Nom de famille" required>
                    </div>
                    <div class="form-group">
                        <label>Prénom</label>
                        <input type="text" name="prenom" placeholder="Prénom">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" placeholder="email@exemple.com">
                    </div>
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="text" name="telephone" placeholder="+235 60 00 00 00">
                    </div>
                    <div class="form-group">
                        <label>Âge</label>
                        <input type="number" name="age" min="0" max="120" placeholder="Ex: 35">
                    </div>
                    <div class="form-group">
                        <label>Sexe</label>
                        <select name="sexe">
                            <option value="M">Masculin</option>
                            <option value="F">Féminin</option>
                            <option value="Autre">Autre</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Ville</label>
                        <input type="text" name="ville" placeholder="Ex: N'Djamena">
                    </div>
                    <div class="form-group">
                        <label>Profession</label>
                        <input type="text" name="profession" placeholder="Ex: Commerçant">
                    </div>
                    <div class="form-group" style="grid-column: 1/-1">
                        <label>Adresse</label>
                        <textarea name="adresse" placeholder="Adresse complète..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-add')">Annuler</button>
                <button type="submit" name="add" class="btn btn-primary">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>

<?php include('../includes/footer.php'); ?>
