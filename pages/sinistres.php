<?php
session_start();
if (!isset($_SESSION['user'])) { header("Location: ../index.php"); exit(); }
include('../config/database.php');
$page_title = "Sinistres";
$success = $error = '';

if (isset($_POST['add'])) {
    $contrat_id  = intval($_POST['contrat_id']);
    $client_id   = intval($_POST['client_id']);
    $date_sin    = $_POST['date_sinistre'];
    $desc        = trim($_POST['description']);
    $montant     = floatval($_POST['montant_declare']);
    $num         = genererNumero($conn, 'SIN', 'sinistres', 'numero_sinistre');
    $uid         = $_SESSION['user_id'] ?? 1;

    $stmt = $conn->prepare("INSERT INTO sinistres (numero_sinistre,contrat_id,client_id,date_sinistre,description,montant_declare,agent_id) VALUES (?,?,?,?,?,?,?)");
    $stmt->bind_param("siissdi", $num, $contrat_id, $client_id, $date_sin, $desc, $montant, $uid);
    if ($stmt->execute()) {
        $success = "Sinistre <strong>$num</strong> déclaré avec succès !";
    } else {
        $error = "Erreur lors de la déclaration.";
    }
}

if (isset($_GET['statut_update'])) {
    $id  = intval($_GET['id']);
    $st  = $_GET['statut_update'];
    $conn->query("UPDATE sinistres SET statut='$st' WHERE id=$id");
    $success = "Statut mis à jour.";
}

$sinistres = $conn->query("
    SELECT s.*, cl.nom as client_nom, cl.prenom as client_prenom, c.numero_contrat
    FROM sinistres s
    LEFT JOIN clients cl ON s.client_id = cl.id
    LEFT JOIN contrats c ON s.contrat_id = c.id
    ORDER BY s.created_at DESC
");

$clients_list  = $conn->query("SELECT id, nom, prenom FROM clients WHERE statut='actif' ORDER BY nom");
$contrats_list = $conn->query("SELECT c.id, c.numero_contrat, cl.nom FROM contrats c LEFT JOIN clients cl ON c.client_id=cl.id WHERE c.statut='actif' ORDER BY c.numero_contrat");

include('../includes/header.php');
?>

<div class="page-header">
    <div class="page-title">Sinistres & Réclamations<span>Gérez les déclarations de sinistres</span></div>
    <button class="btn btn-primary" onclick="openModal('modal-sinistre')">
        <i class="fas fa-exclamation-circle"></i> Déclarer un sinistre
    </button>
</div>

<?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-danger"><i class="fas fa-times-circle"></i> <?= $error ?></div><?php endif; ?>

<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-exclamation-triangle"></i> Liste des sinistres</div>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>N° Sinistre</th><th>Client</th><th>Contrat</th><th>Date</th><th>Montant déclaré</th><th>Statut</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php $count = 0; while ($s = $sinistres->fetch_assoc()): $count++; ?>
                <tr>
                    <td><span style="font-family:monospace; font-weight:700; font-size:12px; color:var(--danger)"><?= htmlspecialchars($s['numero_sinistre']) ?></span></td>
                    <td style="font-weight:600"><?= htmlspecialchars($s['client_nom'].' '.($s['client_prenom']??'')) ?></td>
                    <td><span style="font-family:monospace; font-size:12px"><?= htmlspecialchars($s['numero_contrat']) ?></span></td>
                    <td><?= date('d/m/Y', strtotime($s['date_sinistre'])) ?></td>
                    <td style="font-weight:700"><?= number_format($s['montant_declare'] ?? 0, 0, ',', ' ') ?> F</td>
                    <td><span class="status-badge status-<?= str_replace(' ','_',$s['statut']) ?>"><?= ucfirst($s['statut']) ?></span></td>
                    <td>
                        <div class="flex gap-8">
                            <?php if ($s['statut'] == 'ouvert'): ?>
                            <a href="?statut_update=en_cours&id=<?= $s['id'] ?>" class="btn btn-sm btn-outline" title="Mettre en cours">
                                <i class="fas fa-play"></i>
                            </a>
                            <?php elseif ($s['statut'] == 'en_cours'): ?>
                            <a href="?statut_update=réglé&id=<?= $s['id'] ?>" class="btn btn-sm btn-success" title="Marquer réglé">
                                <i class="fas fa-check"></i>
                            </a>
                            <a href="?statut_update=rejeté&id=<?= $s['id'] ?>" class="btn btn-sm btn-danger" title="Rejeter">
                                <i class="fas fa-times"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($count === 0): ?>
                <tr><td colspan="7" style="text-align:center; padding:40px; color:var(--gray-400);">
                    <i class="fas fa-check-circle" style="font-size:32px; display:block; margin-bottom:8px; color:var(--success)"></i>
                    Aucun sinistre enregistré
                </td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL -->
<div class="modal-overlay" id="modal-sinistre">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title"><i class="fas fa-exclamation-circle" style="color:var(--danger)"></i> Déclarer un sinistre</div>
            <button class="modal-close" onclick="closeModal('modal-sinistre')">✕</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Client *</label>
                        <select name="client_id" required>
                            <option value="">-- Client --</option>
                            <?php while ($cl = $clients_list->fetch_assoc()): ?>
                            <option value="<?= $cl['id'] ?>"><?= htmlspecialchars($cl['nom'].' '.($cl['prenom']??'')) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Contrat *</label>
                        <select name="contrat_id" required>
                            <option value="">-- Contrat --</option>
                            <?php while ($ct = $contrats_list->fetch_assoc()): ?>
                            <option value="<?= $ct['id'] ?>"><?= htmlspecialchars($ct['numero_contrat'].' - '.$ct['nom']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date du sinistre *</label>
                        <input type="date" name="date_sinistre" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Montant déclaré (FCFA)</label>
                        <input type="number" name="montant_declare" step="1000" placeholder="0">
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label>Description *</label>
                        <textarea name="description" placeholder="Décrivez le sinistre en détail..." required></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-sinistre')">Annuler</button>
                <button type="submit" name="add" class="btn btn-danger"><i class="fas fa-save"></i> Déclarer</button>
            </div>
        </form>
    </div>
</div>

<?php include('../includes/footer.php'); ?>
