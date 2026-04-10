<?php
session_start();
if (!isset($_SESSION['user'])) { header("Location: ../index.php"); exit(); }
include('../config/database.php');
$page_title = "Contrats";

$success = $error = '';

// AJOUTER
if (isset($_POST['add'])) {
    $client_id  = intval($_POST['client_id']);
    $type_id    = intval($_POST['type_assurance_id']);
    $montant    = floatval($_POST['montant_prime']);
    $couverture = floatval($_POST['montant_couverture']);
    $date_deb   = $_POST['date_debut'];
    $date_fin   = $_POST['date_fin'];
    $periodi    = $_POST['periodicite'];
    $notes      = trim($_POST['notes']);
    $num        = genererNumero($conn, 'CTR', 'contrats', 'numero_contrat');
    $uid        = $_SESSION['user_id'] ?? 1;

    $stmt = $conn->prepare("INSERT INTO contrats (numero_contrat,client_id,type_assurance_id,montant_prime,montant_couverture,date_debut,date_fin,periodicite,notes,agent_id) VALUES (?,?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("siiddssssi", $num, $client_id, $type_id, $montant, $couverture, $date_deb, $date_fin, $periodi, $notes, $uid);
    if ($stmt->execute()) {
        $success = "Contrat <strong>$num</strong> créé avec succès !";
        logActivite($conn, $uid, 'Création contrat', $num);
    } else {
        $error = "Erreur lors de la création du contrat.";
    }
}

// SUPPRIMER
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM contrats WHERE id=$id");
    $success = "Contrat supprimé.";
}

// Chargement
$clients_list = $conn->query("SELECT id, nom, prenom, code_client FROM clients WHERE statut='actif' ORDER BY nom");
$types_list   = $conn->query("SELECT * FROM types_assurance WHERE actif=1 ORDER BY nom");

$filter_client = intval($_GET['client_id'] ?? 0);
$filter_statut = $_GET['statut'] ?? '';
$where = "WHERE 1=1";
if ($filter_client) $where .= " AND c.client_id=$filter_client";
if ($filter_statut) $where .= " AND c.statut='$filter_statut'";

$contrats = $conn->query("
    SELECT c.*, cl.nom as client_nom, cl.prenom as client_prenom, ta.nom as type_nom
    FROM contrats c
    LEFT JOIN clients cl ON c.client_id = cl.id
    LEFT JOIN types_assurance ta ON c.type_assurance_id = ta.id
    $where
    ORDER BY c.created_at DESC
");

// Types avec primes pour JS
$types_primes = [];
$tmp = $conn->query("SELECT id, prime_base FROM types_assurance");
while ($t = $tmp->fetch_assoc()) $types_primes[$t['id']] = $t['prime_base'];

include('../includes/header.php');
?>

<div class="page-header">
    <div class="page-title">Gestion des Contrats<span>Gérez tous vos contrats d'assurance</span></div>
    <button class="btn btn-primary" onclick="openModal('modal-contrat')">
        <i class="fas fa-file-signature"></i> Nouveau contrat
    </button>
</div>

<?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-danger"><i class="fas fa-times-circle"></i> <?= $error ?></div><?php endif; ?>

<!-- Filtres rapides -->
<div class="flex gap-8 mb-16">
    <?php foreach ([''=>'Tous','actif'=>'Actifs','expiré'=>'Expirés','résilié'=>'Résiliés','en_attente'=>'En attente'] as $k => $v): ?>
    <a href="?statut=<?= $k ?>" class="btn <?= $filter_statut==$k?'btn-primary':'btn-outline' ?> btn-sm"><?= $v ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-file-contract"></i> Liste des contrats</div>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>N° Contrat</th><th>Client</th><th>Type assurance</th>
                    <th>Prime</th><th>Couverture</th><th>Durée</th><th>Statut</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $count = 0;
                while ($c = $contrats->fetch_assoc()):
                    $count++;
                    $today = new DateTime();
                    $fin = new DateTime($c['date_fin']);
                    $reste = $today->diff($fin);
                    $expire_soon = $today < $fin && $reste->days < 30;
                ?>
                <tr <?= $expire_soon ? "style='background:#fffbeb'" : '' ?>>
                    <td><span style="font-family:monospace; font-weight:700; color:var(--primary); font-size:12px"><?= htmlspecialchars($c['numero_contrat']) ?></span></td>
                    <td style="font-weight:600"><?= htmlspecialchars($c['client_nom'].' '.($c['client_prenom']??'')) ?></td>
                    <td>
                        <span style="background:var(--gray-100); padding:3px 8px; border-radius:12px; font-size:12px;">
                            <?= htmlspecialchars($c['type_nom']) ?>
                        </span>
                    </td>
                    <td style="font-weight:700; color:var(--success)"><?= number_format($c['montant_prime'], 0, ',', ' ') ?> F</td>
                    <td><?= number_format($c['montant_couverture'] ?? 0, 0, ',', ' ') ?> F</td>
                    <td>
                        <div style="font-size:12px"><?= date('d/m/Y', strtotime($c['date_debut'])) ?></div>
                        <div style="font-size:11px; color:var(--gray-400)">→ <?= date('d/m/Y', strtotime($c['date_fin'])) ?></div>
                        <?php if ($expire_soon): ?>
                        <div style="font-size:10px; color:var(--warning); font-weight:700">⚠ Expire dans <?= $reste->days ?> j</div>
                        <?php endif; ?>
                    </td>
                    <td><span class="status-badge status-<?= $c['statut'] ?>"><?= ucfirst($c['statut']) ?></span></td>
                    <td>
                        <a href="?delete=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ce contrat ?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($count === 0): ?>
                <tr><td colspan="8" style="text-align:center; padding:40px; color:var(--gray-400);">
                    <i class="fas fa-file-contract" style="font-size:32px; display:block; margin-bottom:8px;"></i>
                    Aucun contrat trouvé
                </td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL NOUVEAU CONTRAT -->
<div class="modal-overlay <?= isset($_GET['action']) && $_GET['action']=='new'?'show':'' ?>" id="modal-contrat">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title"><i class="fas fa-file-signature" style="color:var(--primary)"></i> Nouveau contrat</div>
            <button class="modal-close" onclick="closeModal('modal-contrat')">✕</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group" style="grid-column:1/-1">
                        <label>Client *</label>
                        <select name="client_id" required>
                            <option value="">-- Sélectionner un client --</option>
                            <?php
                            $clients_list->data_seek(0);
                            while ($cl = $clients_list->fetch_assoc()):
                                $sel = $filter_client == $cl['id'] ? 'selected' : '';
                            ?>
                            <option value="<?= $cl['id'] ?>" <?= $sel ?>>
                                <?= htmlspecialchars($cl['nom'].' '.($cl['prenom']??'').' ('.$cl['code_client'].')') ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label>Type d'assurance *</label>
                        <select name="type_assurance_id" id="type_select" onchange="setPrime(this.value)" required>
                            <option value="">-- Sélectionner un type --</option>
                            <?php
                            $types_list->data_seek(0);
                            while ($t = $types_list->fetch_assoc()):
                            ?>
                            <option value="<?= $t['id'] ?>" data-prime="<?= $t['prime_base'] ?>">
                                <?= htmlspecialchars($t['nom']) ?> (Prime de base: <?= number_format($t['prime_base'],0,',',' ') ?> F)
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Prime (FCFA) *</label>
                        <input type="number" name="montant_prime" id="montant_prime" step="1000" placeholder="0" required>
                    </div>
                    <div class="form-group">
                        <label>Montant couverture (FCFA)</label>
                        <input type="number" name="montant_couverture" step="1000" placeholder="0">
                    </div>
                    <div class="form-group">
                        <label>Date début *</label>
                        <input type="date" name="date_debut" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Date fin *</label>
                        <input type="date" name="date_fin" value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label>Périodicité de paiement</label>
                        <select name="periodicite">
                            <option value="annuel">Annuel</option>
                            <option value="semestriel">Semestriel</option>
                            <option value="trimestriel">Trimestriel</option>
                            <option value="mensuel">Mensuel</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label>Notes</label>
                        <textarea name="notes" placeholder="Observations particulières..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-contrat')">Annuler</button>
                <button type="submit" name="add" class="btn btn-primary">
                    <i class="fas fa-save"></i> Créer le contrat
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function setPrime(typeId) {
    const sel = document.getElementById('type_select');
    const opt = sel.options[sel.selectedIndex];
    if (opt && opt.dataset.prime) {
        document.getElementById('montant_prime').value = opt.dataset.prime;
    }
}
</script>

<?php include('../includes/footer.php'); ?>
