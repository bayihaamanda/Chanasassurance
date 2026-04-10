<?php
session_start();
if (!isset($_SESSION['user'])) { header("Location: ../index.php"); exit(); }
include('../config/database.php');
$page_title = "Paiements";
$success = $error = '';

if (isset($_POST['add'])) {
    $contrat_id = intval($_POST['contrat_id']);
    $montant    = floatval($_POST['montant']);
    $date_p     = $_POST['date_paiement'];
    $mode       = $_POST['mode_paiement'];
    $ref        = trim($_POST['reference']);

    $stmt = $conn->prepare("INSERT INTO paiements (contrat_id,montant,date_paiement,mode_paiement,reference) VALUES (?,?,?,?,?)");
    $stmt->bind_param("idsss", $contrat_id, $montant, $date_p, $mode, $ref);
    if ($stmt->execute()) {
        $success = "Paiement enregistré avec succès !";
    } else {
        $error = "Erreur lors de l'enregistrement.";
    }
}

$paiements = $conn->query("
    SELECT p.*, c.numero_contrat, cl.nom as client_nom
    FROM paiements p
    LEFT JOIN contrats c ON p.contrat_id = c.id
    LEFT JOIN clients cl ON c.client_id = cl.id
    ORDER BY p.created_at DESC
");

$total_paye = $conn->query("SELECT SUM(montant) as s FROM paiements WHERE statut='payé'")->fetch_assoc()['s'] ?? 0;

$contrats_list = $conn->query("SELECT c.id, c.numero_contrat, cl.nom, c.montant_prime FROM contrats c LEFT JOIN clients cl ON c.client_id=cl.id WHERE c.statut='actif'");

include('../includes/header.php');
?>

<div class="page-header">
    <div class="page-title">Paiements<span>Suivi des primes et encaissements</span></div>
    <button class="btn btn-primary" onclick="openModal('modal-paiement')">
        <i class="fas fa-plus"></i> Enregistrer paiement
    </button>
</div>

<?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div><?php endif; ?>

<div class="stats-grid" style="grid-template-columns: repeat(3, 1fr)">
    <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-coins"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($total_paye, 0, ',', ' ') ?></div>
            <div class="stat-label">Total encaissé (FCFA)</div>
        </div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon"><i class="fas fa-receipt"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $conn->query("SELECT COUNT(*) as c FROM paiements")->fetch_assoc()['c'] ?></div>
            <div class="stat-label">Transactions</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($conn->query("SELECT SUM(montant) as s FROM paiements WHERE MONTH(date_paiement)=MONTH(CURDATE())")->fetch_assoc()['s'] ?? 0, 0, ',', ' ') ?></div>
            <div class="stat-label">Ce mois (FCFA)</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><div class="card-title"><i class="fas fa-credit-card"></i> Historique des paiements</div></div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>Date</th><th>Contrat</th><th>Client</th><th>Montant</th><th>Mode</th><th>Référence</th><th>Statut</th></tr>
            </thead>
            <tbody>
                <?php $count = 0; while ($p = $paiements->fetch_assoc()): $count++; ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($p['date_paiement'])) ?></td>
                    <td><span style="font-family:monospace; font-size:12px"><?= htmlspecialchars($p['numero_contrat']) ?></span></td>
                    <td><?= htmlspecialchars($p['client_nom']) ?></td>
                    <td style="font-weight:700; color:var(--success)"><?= number_format($p['montant'], 0, ',', ' ') ?> F</td>
                    <td><span style="background:var(--gray-100); padding:2px 8px; border-radius:12px; font-size:12px"><?= ucfirst($p['mode_paiement']) ?></span></td>
                    <td class="text-muted"><?= htmlspecialchars($p['reference'] ?: '-') ?></td>
                    <td><span class="status-badge status-<?= $p['statut'] ?>"><?= ucfirst($p['statut']) ?></span></td>
                </tr>
                <?php endwhile; ?>
                <?php if ($count === 0): ?>
                <tr><td colspan="7" style="text-align:center; padding:40px; color:var(--gray-400);">Aucun paiement enregistré</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="modal-paiement">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title"><i class="fas fa-credit-card" style="color:var(--success)"></i> Enregistrer un paiement</div>
            <button class="modal-close" onclick="closeModal('modal-paiement')">✕</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group" style="grid-column:1/-1">
                        <label>Contrat *</label>
                        <select name="contrat_id" required onchange="setPrimeP(this)">
                            <option value="">-- Sélectionner le contrat --</option>
                            <?php while ($ct = $contrats_list->fetch_assoc()): ?>
                            <option value="<?= $ct['id'] ?>" data-prime="<?= $ct['montant_prime'] ?>">
                                <?= htmlspecialchars($ct['numero_contrat'].' - '.$ct['nom']) ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Montant (FCFA) *</label>
                        <input type="number" name="montant" id="montant_p" step="1000" placeholder="0" required>
                    </div>
                    <div class="form-group">
                        <label>Date de paiement *</label>
                        <input type="date" name="date_paiement" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Mode de paiement</label>
                        <select name="mode_paiement">
                            <option value="especes">Espèces</option>
                            <option value="mobile_money">Mobile Money</option>
                            <option value="virement">Virement bancaire</option>
                            <option value="cheque">Chèque</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Référence</label>
                        <input type="text" name="reference" placeholder="N° reçu, transaction...">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-paiement')">Annuler</button>
                <button type="submit" name="add" class="btn btn-success"><i class="fas fa-save"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>
<script>
function setPrimeP(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (opt.dataset.prime) document.getElementById('montant_p').value = opt.dataset.prime;
}
</script>
<?php include('../includes/footer.php'); ?>
