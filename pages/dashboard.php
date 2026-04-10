<?php
session_start();
if (!isset($_SESSION['user'])) { header("Location: ../index.php"); exit(); }
include('../config/database.php');

$page_title = "Tableau de bord";

// Stats
$total_clients = $conn->query("SELECT COUNT(*) as c FROM clients")->fetch_assoc()['c'];
$clients_actifs = $conn->query("SELECT COUNT(*) as c FROM clients WHERE statut='actif'")->fetch_assoc()['c'];
$total_contrats = $conn->query("SELECT COUNT(*) as c FROM contrats")->fetch_assoc()['c'];
$contrats_actifs = $conn->query("SELECT COUNT(*) as c FROM contrats WHERE statut='actif'")->fetch_assoc()['c'];
$total_sinistres = $conn->query("SELECT COUNT(*) as c FROM sinistres")->fetch_assoc()['c'];
$sinistres_ouverts = $conn->query("SELECT COUNT(*) as c FROM sinistres WHERE statut IN ('ouvert','en_cours')")->fetch_assoc()['c'];
$total_primes = $conn->query("SELECT SUM(montant_prime) as s FROM contrats WHERE statut='actif'")->fetch_assoc()['s'] ?? 0;

// Derniers clients
$derniers_clients = $conn->query("SELECT * FROM clients ORDER BY created_at DESC LIMIT 5");

// Derniers contrats
$derniers_contrats = $conn->query("
    SELECT c.*, cl.nom as client_nom, ta.nom as type_nom
    FROM contrats c
    LEFT JOIN clients cl ON c.client_id = cl.id
    LEFT JOIN types_assurance ta ON c.type_assurance_id = ta.id
    ORDER BY c.created_at DESC LIMIT 5
");

// Contrats par type
$types_data = $conn->query("
    SELECT ta.nom, COUNT(c.id) as cnt
    FROM contrats c
    LEFT JOIN types_assurance ta ON c.type_assurance_id = ta.id
    GROUP BY ta.id
");

include('../includes/header.php');
?>

<div class="page-header">
    <div class="page-title">
        Tableau de bord
        <span>Bienvenue, <?= htmlspecialchars($_SESSION['user_nom'] ?? $_SESSION['user']) ?> 👋</span>
    </div>
    <div class="flex gap-8">
        <a href="clients.php" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Nouveau client
        </a>
        <a href="contrats.php" class="btn btn-outline">
            <i class="fas fa-file-plus"></i> Nouveau contrat
        </a>
    </div>
</div>

<!-- STATS -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $total_clients ?></div>
            <div class="stat-label">Clients total</div>
            <div class="stat-change up"><i class="fas fa-arrow-up"></i> <?= $clients_actifs ?> actifs</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-file-contract"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $total_contrats ?></div>
            <div class="stat-label">Contrats total</div>
            <div class="stat-change up"><i class="fas fa-arrow-up"></i> <?= $contrats_actifs ?> actifs</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $total_sinistres ?></div>
            <div class="stat-label">Sinistres déclarés</div>
            <div class="stat-change down"><i class="fas fa-clock"></i> <?= $sinistres_ouverts ?> en cours</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-coins"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($total_primes, 0, ',', ' ') ?></div>
            <div class="stat-label">Primes actives (FCFA)</div>
            <div class="stat-change up"><i class="fas fa-arrow-up"></i> Portefeuille actif</div>
        </div>
    </div>
</div>

<!-- CONTENT GRID -->
<div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-bottom:20px;">

    <!-- Derniers clients -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-users"></i> Derniers clients</div>
            <a href="clients.php" class="btn btn-sm btn-outline">Voir tout</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Ville</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($cl = $derniers_clients->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div style="font-weight:600"><?= htmlspecialchars($cl['nom']) ?> <?= htmlspecialchars($cl['prenom'] ?? '') ?></div>
                            <div class="text-sm text-muted"><?= htmlspecialchars($cl['email'] ?? '-') ?></div>
                        </td>
                        <td><?= htmlspecialchars($cl['ville'] ?? '-') ?></td>
                        <td><span class="status-badge status-<?= $cl['statut'] ?>"><?= ucfirst($cl['statut']) ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Derniers contrats -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-file-contract"></i> Derniers contrats</div>
            <a href="contrats.php" class="btn btn-sm btn-outline">Voir tout</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>N° Contrat</th>
                        <th>Client</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($ct = $derniers_contrats->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div style="font-weight:600; font-size:12px"><?= htmlspecialchars($ct['numero_contrat']) ?></div>
                            <div class="text-sm text-muted"><?= htmlspecialchars($ct['type_nom']) ?></div>
                        </td>
                        <td><?= htmlspecialchars($ct['client_nom']) ?></td>
                        <td><span class="status-badge status-<?= $ct['statut'] ?>"><?= ucfirst($ct['statut']) ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Types assurance + Actions rapides -->
<div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-chart-pie"></i> Contrats par type</div>
        </div>
        <div class="card-body">
            <?php
            $colors = ['#1e40af','#10b981','#f59e0b','#ef4444','#06b6d4','#8b5cf6'];
            $i = 0;
            while ($t = $types_data->fetch_assoc()):
                $pct = $total_contrats > 0 ? round($t['cnt']/$total_contrats*100) : 0;
                $color = $colors[$i % count($colors)]; $i++;
            ?>
            <div style="margin-bottom:12px;">
                <div class="flex justify-between mb-4" style="margin-bottom:4px;">
                    <span style="font-size:13px;"><?= htmlspecialchars($t['nom']) ?></span>
                    <span style="font-size:12px; font-weight:600; color:<?= $color ?>"><?= $t['cnt'] ?> (<?= $pct ?>%)</span>
                </div>
                <div style="background:var(--gray-100); border-radius:4px; height:8px;">
                    <div style="background:<?= $color ?>; width:<?= $pct ?>%; height:100%; border-radius:4px; transition:width 1s;"></div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-bolt"></i> Actions rapides</div>
        </div>
        <div class="card-body">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <a href="clients.php?action=new" class="btn btn-primary" style="justify-content:center; padding:16px; flex-direction:column; gap:6px;">
                    <i class="fas fa-user-plus" style="font-size:20px;"></i>
                    <span>Nouveau client</span>
                </a>
                <a href="contrats.php?action=new" class="btn btn-success" style="justify-content:center; padding:16px; flex-direction:column; gap:6px;">
                    <i class="fas fa-file-signature" style="font-size:20px;"></i>
                    <span>Nouveau contrat</span>
                </a>
                <a href="sinistres.php?action=new" class="btn btn-outline" style="justify-content:center; padding:16px; flex-direction:column; gap:6px; border-color:var(--warning); color:var(--warning);">
                    <i class="fas fa-exclamation-circle" style="font-size:20px;"></i>
                    <span>Déclarer sinistre</span>
                </a>
                <a href="assistant.php" class="btn btn-outline" style="justify-content:center; padding:16px; flex-direction:column; gap:6px; border-color:var(--primary); color:var(--primary);">
                    <i class="fas fa-robot" style="font-size:20px;"></i>
                    <span>Assistant Amanda</span>
                </a>
            </div>
        </div>
    </div>
</div>

<?php include('../includes/footer.php'); ?>
