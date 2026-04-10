<?php
session_start();
if(!isset($_SESSION['user'])) { header("Location: login.php"); exit(); }
include("config/database.php");
include("config/layout.php");
$success = $error = '';

if(isset($_POST['add_paiement'])) {
    $contrat_id = intval($_POST['contrat_id']);
    $montant = floatval($_POST['montant']);
    $date_p = $_POST['date_paiement'];
    $mode = $_POST['mode_paiement'];
    $ref = trim($_POST['reference']);
    $stmt = $conn->prepare("INSERT INTO paiements(contrat_id, montant, date_paiement, mode_paiement, reference, statut) VALUES(?,?,?,?,?,'payé')");
    $stmt->bind_param("idsss", $contrat_id, $montant, $date_p, $mode, $ref);
    if($stmt->execute()) $success = "Paiement enregistré avec succès !";
    else $error = "Erreur lors de l'enregistrement.";
}

$paiements = $conn->query("
    SELECT p.*, c.numero_contrat, cl.nom, cl.prenom
    FROM paiements p
    JOIN contrats c ON p.contrat_id = c.id
    JOIN clients cl ON c.client_id = cl.id
    ORDER BY p.date_paiement DESC
");
$contrats_list = $conn->query("SELECT c.id, c.numero_contrat, cl.nom, cl.prenom FROM contrats c JOIN clients cl ON c.client_id=cl.id WHERE c.statut='actif'");
function formatMontant($n) { return number_format($n, 0, ',', ' ') . ' FCFA'; }
$r = $conn->query("SELECT COALESCE(SUM(montant),0) as t FROM paiements WHERE statut='payé'");
$total_paie = $r->fetch_assoc()['t'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Paiements — Chanas Assurance</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php renderSidebar('paiements'); ?>
<div class="main-wrapper">
    <div class="topbar">
        <div class="topbar-left">
            <h1>Gestion des Paiements</h1>
            <div class="breadcrumb">Dashboard / Paiements</div>
        </div>
        <div class="topbar-right">
            <button class="btn btn-primary" onclick="openModal('modal-paiement')">💳 Enregistrer Paiement</button>
        </div>
    </div>
    <div class="page-content">
        <?php if($success): ?><div class="alert alert-success">✅ <?= $success ?></div><?php endif; ?>
        <?php if($error): ?><div class="alert alert-danger">❌ <?= $error ?></div><?php endif; ?>

        <div class="stats-grid" style="margin-bottom:20px">
            <div class="stat-card green">
                <div class="stat-icon green">💰</div>
                <div class="stat-info">
                    <div class="stat-value"><?= number_format($total_paie/1000,0) ?>K</div>
                    <div class="stat-label">Total Encaissé (FCFA)</div>
                </div>
            </div>
            <div class="stat-card blue">
                <div class="stat-icon blue">📊</div>
                <div class="stat-info">
                    <div class="stat-value"><?= $paiements->num_rows ?></div>
                    <div class="stat-label">Transactions</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr><th>Contrat</th><th>Client</th><th>Montant</th><th>Date</th><th>Mode</th><th>Référence</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                    <?php if($paiements->num_rows==0): ?>
                    <tr><td colspan="7"><div class="empty-state"><div class="empty-icon">💳</div><h3>Aucun paiement enregistré</h3></div></td></tr>
                    <?php else: while($p = $paiements->fetch_assoc()): ?>
                    <tr>
                        <td><code style="font-size:11px;background:#F3F4F6;padding:2px 6px;border-radius:4px"><?= htmlspecialchars($p['numero_contrat']) ?></code></td>
                        <td><strong><?= htmlspecialchars(($p['prenom']??'').' '.$p['nom']) ?></strong></td>
                        <td style="font-weight:700;color:#10B981"><?= formatMontant($p['montant']) ?></td>
                        <td><?= date('d/m/Y', strtotime($p['date_paiement'])) ?></td>
                        <td><?= ucfirst(str_replace('_',' ',$p['mode_paiement'])) ?></td>
                        <td style="font-size:12px;color:#6B7280"><?= htmlspecialchars($p['reference']??'-') ?></td>
                        <td><span class="badge badge-<?= $p['statut']=='payé'?'success':($p['statut']=='en_attente'?'warning':'danger') ?>"><?= ucfirst($p['statut']) ?></span></td>
                    </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="modal-paiement">
    <div class="modal">
        <div class="modal-header">
            <h3>💳 Enregistrer un Paiement</h3>
            <button class="modal-close" onclick="closeModal('modal-paiement')">✕</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Contrat *</label>
                    <select name="contrat_id" class="form-control" required>
                        <option value="">-- Sélectionner --</option>
                        <?php while($c = $contrats_list->fetch_assoc()): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['numero_contrat'].' — '.($c['prenom']??'').' '.$c['nom']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Montant (FCFA) *</label>
                        <input type="number" name="montant" class="form-control" step="500" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date du Paiement *</label>
                        <input type="date" name="date_paiement" class="form-control" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mode de Paiement</label>
                        <select name="mode_paiement" class="form-control">
                            <option value="espèces">Espèces</option>
                            <option value="mobile_money">Mobile Money</option>
                            <option value="virement">Virement</option>
                            <option value="chèque">Chèque</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Référence</label>
                        <input type="text" name="reference" class="form-control" placeholder="Ex: VIR-2024-005">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-paiement')">Annuler</button>
                <button type="submit" name="add_paiement" class="btn btn-success">💳 Enregistrer</button>
            </div>
        </form>
    </div>
</div>
<script src="js/script.js"></script>
</body>
</html>
