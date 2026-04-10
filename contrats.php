
<?php
session_start();
if(!isset($_SESSION['user'])) { header("Location: login.php"); exit(); }
include("config/database.php");
include("config/layout.php");

$success = $error = '';

if(isset($_POST['add_contrat'])) {
    $client_id = intval($_POST['client_id']);
    $type_id = intval($_POST['type_assurance_id']);
    $montant = floatval($_POST['montant_prime']);
    $couverture = floatval($_POST['montant_couverture']);
    $debut = $_POST['date_debut'];
    $fin = $_POST['date_fin'];
    $mode = $_POST['mode_paiement'];
    $statut = $_POST['statut'];
    $num = 'CHA-' . date('Y') . '-' . str_pad(rand(1,9999),4,'0',STR_PAD_LEFT);

    $stmt = $conn->prepare("INSERT INTO contrats(numero_contrat, client_id, type_assurance_id, montant_prime, montant_couverture, date_debut, date_fin, mode_paiement, statut) VALUES(?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("siiddsss", $num, $client_id, $type_id, $montant, $couverture, $debut, $fin, $mode, $statut);
    if($stmt->execute()) $success = "Contrat $num créé avec succès !";
    else $error = "Erreur lors de la création du contrat.";
}

if(isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM contrats WHERE id=$id");
    $success = "Contrat supprimé.";
}

$search = trim($_GET['search'] ?? '');
$filtre = $_GET['statut'] ?? '';
$where = "WHERE 1=1";
if($search) $where .= " AND (c.numero_contrat LIKE '%".sanitize($conn,$search)."%' OR cl.nom LIKE '%".sanitize($conn,$search)."%' OR cl.prenom LIKE '%".sanitize($conn,$search)."%')";
if($filtre) $where .= " AND c.statut='".sanitize($conn,$filtre)."'";

$contrats = $conn->query("
    SELECT c.*, cl.nom, cl.prenom, t.libelle as type_libelle
    FROM contrats c
    JOIN clients cl ON c.client_id = cl.id
    JOIN types_assurance t ON c.type_assurance_id = t.id
    $where
    ORDER BY c.date_contrat DESC
");
$total = $contrats->num_rows;

$clients_list = $conn->query("SELECT id, nom, prenom FROM clients WHERE statut='actif' ORDER BY nom");
$types_list = $conn->query("SELECT * FROM types_assurance WHERE actif=1");

function formatMontant($n) { return number_format($n, 0, ',', ' ') . ' FCFA'; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contrats — Chanas Assurance</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php renderSidebar('contrats'); ?>
<div class="main-wrapper">
    <div class="topbar">
        <div class="topbar-left">
            <h1>Gestion des Contrats</h1>
            <div class="breadcrumb">Dashboard / Contrats</div>
        </div>
        <div class="topbar-right">
            <button class="btn btn-primary" onclick="openModal('modal-contrat')">📋 Nouveau Contrat</button>
        </div>
    </div>
    <div class="page-content">
        <?php if($success): ?><div class="alert alert-success">✅ <?= $success ?></div><?php endif; ?>
        <?php if($error): ?><div class="alert alert-danger">❌ <?= $error ?></div><?php endif; ?>

        <div class="filters-row">
            <div class="search-bar">
                <span class="search-icon">🔍</span>
                <form method="GET"><input type="text" name="search" placeholder="Rechercher..." value="<?= htmlspecialchars($search) ?>"></form>
            </div>
            <form method="GET" style="display:flex;gap:8px;align-items:center">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                <select name="statut" class="form-control" style="width:auto" onchange="this.form.submit()">
                    <option value="">Tous les statuts</option>
                    <option value="actif" <?= $filtre=='actif'?'selected':'' ?>>Actif</option>
                    <option value="expiré" <?= $filtre=='expiré'?'selected':'' ?>>Expiré</option>
                    <option value="résilié" <?= $filtre=='résilié'?'selected':'' ?>>Résilié</option>
                    <option value="en_attente" <?= $filtre=='en_attente'?'selected':'' ?>>En attente</option>
                </select>
            </form>
            <span class="text-muted" style="margin-left:auto;font-size:13px"><?= $total ?> contrat(s)</span>
        </div>

        <div class="card">
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>N° Contrat</th>
                            <th>Client</th>
                            <th>Type d'Assurance</th>
                            <th>Prime</th>
                            <th>Couverture</th>
                            <th>Période</th>
                            <th>Mode</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if($total==0): ?>
                    <tr><td colspan="9"><div class="empty-state"><div class="empty-icon">📋</div><h3>Aucun contrat</h3></div></td></tr>
                    <?php else: while($c = $contrats->fetch_assoc()): ?>
                    <tr>
                        <td><code style="font-size:11px;background:#F3F4F6;padding:2px 6px;border-radius:4px"><?= htmlspecialchars($c['numero_contrat']) ?></code></td>
                        <td><strong><?= htmlspecialchars(($c['prenom']??'').' '.$c['nom']) ?></strong></td>
                        <td><?= htmlspecialchars($c['type_libelle']) ?></td>
                        <td style="font-weight:700;color:#1B3A6B"><?= formatMontant($c['montant_prime']) ?></td>
                        <td style="color:#6B7280"><?= $c['montant_couverture'] ? formatMontant($c['montant_couverture']) : '-' ?></td>
                        <td style="font-size:12px">
                            <?= date('d/m/Y', strtotime($c['date_debut'])) ?><br>
                            <span style="color:#9CA3AF">→ <?= date('d/m/Y', strtotime($c['date_fin'])) ?></span>
                        </td>
                        <td><span style="font-size:12px"><?= ucfirst($c['mode_paiement']) ?></span></td>
                        <td>
                            <span class="badge badge-<?= $c['statut']=='actif'?'success':($c['statut']=='expiré'?'warning':($c['statut']=='résilié'?'danger':'info')) ?>">
                                <?= ucfirst($c['statut']) ?>
                            </span>
                        </td>
                        <td>
                            <a href="?delete=<?= $c['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer ce contrat ?')">🗑️</a>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Contrat -->
<div class="modal-overlay" id="modal-contrat">
    <div class="modal">
        <div class="modal-header">
            <h3>📋 Nouveau Contrat</h3>
            <button class="modal-close" onclick="closeModal('modal-contrat')">✕</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Client *</label>
                        <select name="client_id" class="form-control" required>
                            <option value="">-- Sélectionner --</option>
                            <?php while($cl = $clients_list->fetch_assoc()): ?>
                            <option value="<?= $cl['id'] ?>"><?= htmlspecialchars(($cl['prenom']??'').' '.$cl['nom']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type d'Assurance *</label>
                        <select name="type_assurance_id" class="form-control" required>
                            <option value="">-- Sélectionner --</option>
                            <?php while($t = $types_list->fetch_assoc()): ?>
                            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['libelle']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Montant Prime (FCFA) *</label>
                        <input type="number" name="montant_prime" class="form-control" step="1000" min="0" placeholder="Ex: 150000" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Montant Couverture (FCFA)</label>
                        <input type="number" name="montant_couverture" class="form-control" step="10000" min="0" placeholder="Ex: 5000000">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date Début *</label>
                        <input type="date" name="date_debut" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date Fin *</label>
                        <input type="date" name="date_fin" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mode de Paiement</label>
                        <select name="mode_paiement" class="form-control">
                            <option value="annuel">Annuel</option>
                            <option value="semestriel">Semestriel</option>
                            <option value="trimestriel">Trimestriel</option>
                            <option value="mensuel">Mensuel</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Statut</label>
                        <select name="statut" class="form-control">
                            <option value="en_attente">En attente</option>
                            <option value="actif">Actif</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-contrat')">Annuler</button>
                <button type="submit" name="add_contrat" class="btn btn-primary">✅ Créer le Contrat</button>
            </div>
        </form>
    </div>
</div>
<script src="js/script.js"></script>
</body>
</html>
