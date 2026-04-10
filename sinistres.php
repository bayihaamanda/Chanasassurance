<?php
session_start();
if(!isset($_SESSION['user'])) { header("Location: login.php"); exit(); }
include("config/database.php");
include("config/layout.php");
$success = $error = '';

if(isset($_POST['add_sinistre'])) {
    $contrat_id = intval($_POST['contrat_id']);
    $client_id = intval($_POST['client_id']);
    $date_sin = $_POST['date_sinistre'];
    $type_sin = trim($_POST['type_sinistre']);
    $desc = trim($_POST['description']);
    $montant = floatval($_POST['montant_reclame']);
    $num = 'SIN-'.date('Y').'-'.str_pad(rand(1,9999),3,'0',STR_PAD_LEFT);
    $stmt = $conn->prepare("INSERT INTO sinistres(numero_sinistre, contrat_id, client_id, date_sinistre, type_sinistre, description, montant_reclame) VALUES(?,?,?,?,?,?,?)");
    $stmt->bind_param("siisssd", $num, $contrat_id, $client_id, $date_sin, $type_sin, $desc, $montant);
    if($stmt->execute()) $success = "Sinistre $num déclaré avec succès !";
    else $error = "Erreur lors de la déclaration.";
}

if(isset($_GET['delete'])) {
    $conn->query("DELETE FROM sinistres WHERE id=".intval($_GET['delete']));
    $success = "Sinistre supprimé.";
}

$sinistres = $conn->query("
    SELECT s.*, cl.nom, cl.prenom, c.numero_contrat
    FROM sinistres s
    JOIN clients cl ON s.client_id = cl.id
    JOIN contrats c ON s.contrat_id = c.id
    ORDER BY s.date_declaration DESC
");
$contrats_list = $conn->query("SELECT c.id, c.numero_contrat, cl.nom, cl.prenom, cl.id as cid FROM contrats c JOIN clients cl ON c.client_id=cl.id WHERE c.statut='actif'");
function formatMontant($n) { return number_format($n, 0, ',', ' ') . ' FCFA'; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Sinistres — Chanas Assurance</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php renderSidebar('sinistres'); ?>
<div class="main-wrapper">
    <div class="topbar">
        <div class="topbar-left">
            <h1>Gestion des Sinistres</h1>
            <div class="breadcrumb">Dashboard / Sinistres</div>
        </div>
        <div class="topbar-right">
            <button class="btn btn-primary" onclick="openModal('modal-sinistre')">⚠️ Déclarer Sinistre</button>
        </div>
    </div>
    <div class="page-content">
        <?php if($success): ?><div class="alert alert-success">✅ <?= $success ?></div><?php endif; ?>
        <?php if($error): ?><div class="alert alert-danger">❌ <?= $error ?></div><?php endif; ?>

        <div class="card">
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr><th>N° Sinistre</th><th>Client</th><th>Contrat</th><th>Type</th><th>Date</th><th>Montant Réclamé</th><th>Statut</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php if($sinistres->num_rows==0): ?>
                    <tr><td colspan="8"><div class="empty-state"><div class="empty-icon">⚠️</div><h3>Aucun sinistre déclaré</h3></div></td></tr>
                    <?php else: while($s = $sinistres->fetch_assoc()): ?>
                    <tr>
                        <td><code style="font-size:11px;background:#FEF3C7;padding:2px 6px;border-radius:4px;color:#92400E"><?= htmlspecialchars($s['numero_sinistre']) ?></code></td>
                        <td><strong><?= htmlspecialchars(($s['prenom']??'').' '.$s['nom']) ?></strong></td>
                        <td><code style="font-size:11px;background:#F3F4F6;padding:2px 6px;border-radius:4px"><?= htmlspecialchars($s['numero_contrat']) ?></code></td>
                        <td><?= htmlspecialchars($s['type_sinistre']??'-') ?></td>
                        <td><?= date('d/m/Y', strtotime($s['date_sinistre'])) ?></td>
                        <td style="font-weight:700;color:#EF4444"><?= $s['montant_reclame'] ? formatMontant($s['montant_reclame']) : '-' ?></td>
                        <td>
                            <span class="badge badge-<?= $s['statut']=='accepté'?'success':($s['statut']=='rejeté'?'danger':($s['statut']=='clôturé'?'gray':'warning')) ?>">
                                <?= ucfirst($s['statut']) ?>
                            </span>
                        </td>
                        <td><a href="?delete=<?= $s['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer ?')">🗑️</a></td>
                    </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="modal-sinistre">
    <div class="modal">
        <div class="modal-header">
            <h3>⚠️ Déclarer un Sinistre</h3>
            <button class="modal-close" onclick="closeModal('modal-sinistre')">✕</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Contrat concerné *</label>
                    <select name="contrat_id" class="form-control" required id="sel-contrat" onchange="fillClient(this)">
                        <option value="">-- Sélectionner le contrat --</option>
                        <?php while($c = $contrats_list->fetch_assoc()): ?>
                        <option value="<?= $c['id'] ?>" data-client="<?= $c['cid'] ?>"><?= htmlspecialchars($c['numero_contrat'].' — '.($c['prenom']??'').' '.$c['nom']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <input type="hidden" name="client_id" id="client-id" value="0">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Date du Sinistre *</label>
                        <input type="date" name="date_sinistre" class="form-control" required max="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type de Sinistre *</label>
                        <input type="text" name="type_sinistre" class="form-control" placeholder="Ex: Accident auto, Incendie..." required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Montant Réclamé (FCFA)</label>
                        <input type="number" name="montant_reclame" class="form-control" step="1000" min="0">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Décrivez les circonstances du sinistre..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-sinistre')">Annuler</button>
                <button type="submit" name="add_sinistre" class="btn btn-primary">⚠️ Déclarer</button>
            </div>
        </form>
    </div>
</div>
<script src="js/script.js"></script>
<script>
function fillClient(sel) {
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('client-id').value = opt.dataset.client || 0;
}
</script>
</body>
</html>
