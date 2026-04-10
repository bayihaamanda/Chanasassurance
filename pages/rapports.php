<?php
session_start();
if (!isset($_SESSION['user'])) { header("Location: ../index.php"); exit(); }
include('../config/database.php');
$page_title = "Rapports";

// Stats globales
$stats = [
    'clients_total'    => $conn->query("SELECT COUNT(*) as c FROM clients")->fetch_assoc()['c'],
    'clients_actifs'   => $conn->query("SELECT COUNT(*) as c FROM clients WHERE statut='actif'")->fetch_assoc()['c'],
    'contrats_total'   => $conn->query("SELECT COUNT(*) as c FROM contrats")->fetch_assoc()['c'],
    'contrats_actifs'  => $conn->query("SELECT COUNT(*) as c FROM contrats WHERE statut='actif'")->fetch_assoc()['c'],
    'contrats_expires' => $conn->query("SELECT COUNT(*) as c FROM contrats WHERE statut='expiré'")->fetch_assoc()['c'],
    'sinistres_total'  => $conn->query("SELECT COUNT(*) as c FROM sinistres")->fetch_assoc()['c'],
    'sinistres_ouverts'=> $conn->query("SELECT COUNT(*) as c FROM sinistres WHERE statut IN ('ouvert','en_cours')")->fetch_assoc()['c'],
    'sinistres_regles' => $conn->query("SELECT COUNT(*) as c FROM sinistres WHERE statut='réglé'")->fetch_assoc()['c'],
    'total_primes'     => $conn->query("SELECT SUM(montant_prime) as s FROM contrats WHERE statut='actif'")->fetch_assoc()['s'] ?? 0,
    'total_paiements'  => $conn->query("SELECT SUM(montant) as s FROM paiements WHERE statut='payé'")->fetch_assoc()['s'] ?? 0,
    'total_sinistres_montant' => $conn->query("SELECT SUM(montant_declare) as s FROM sinistres")->fetch_assoc()['s'] ?? 0,
];

// Contrats par type
$par_type = $conn->query("
    SELECT ta.nom, ta.code, COUNT(c.id) as nb, SUM(c.montant_prime) as total_prime
    FROM types_assurance ta
    LEFT JOIN contrats c ON ta.id = c.type_assurance_id AND c.statut='actif'
    GROUP BY ta.id ORDER BY nb DESC
");

// Clients par ville
$par_ville = $conn->query("
    SELECT ville, COUNT(*) as nb FROM clients
    WHERE ville IS NOT NULL AND ville != ''
    GROUP BY ville ORDER BY nb DESC LIMIT 6
");

// Évolution mensuelle contrats (6 derniers mois)
$par_mois = $conn->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as mois,
           DATE_FORMAT(created_at, '%b %Y') as mois_label,
           COUNT(*) as nb, SUM(montant_prime) as total
    FROM contrats
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY mois ASC
");

$mois_labels = $mois_nb = $mois_total = [];
while ($m = $par_mois->fetch_assoc()) {
    $mois_labels[] = $m['mois_label'];
    $mois_nb[]     = $m['nb'];
    $mois_total[]  = $m['total'];
}

include('../includes/header.php');
?>

<div class="page-header">
    <div class="page-title">Rapports & Statistiques<span>Vue d'ensemble de votre activité</span></div>
    <button onclick="window.print()" class="btn btn-outline">
        <i class="fas fa-print"></i> Imprimer
    </button>
</div>

<!-- STATS GLOBALES -->
<div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom:24px;">
    <div class="stat-card blue">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['clients_total'] ?></div>
            <div class="stat-label">Clients</div>
            <div class="stat-change up"><?= $stats['clients_actifs'] ?> actifs</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-file-contract"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['contrats_total'] ?></div>
            <div class="stat-label">Contrats</div>
            <div class="stat-change up"><?= $stats['contrats_actifs'] ?> actifs</div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['sinistres_total'] ?></div>
            <div class="stat-label">Sinistres</div>
            <div class="stat-change down"><?= $stats['sinistres_ouverts'] ?> en cours</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-coins"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($stats['total_paiements']/1000, 0, ',', ' ') ?>K</div>
            <div class="stat-label">Encaissé (FCFA)</div>
            <div class="stat-change up">Primes reçues</div>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">

    <!-- Contrats par type -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-chart-bar"></i> Contrats par type d'assurance</div>
        </div>
        <div class="card-body">
            <?php
            $colors = ['#1e40af','#10b981','#f59e0b','#ef4444','#06b6d4','#8b5cf6'];
            $i = 0; $type_data_arr = [];
            while ($t = $par_type->fetch_assoc()):
                $pct = $stats['contrats_actifs'] > 0 ? round($t['nb'] / max($stats['contrats_actifs'], 1) * 100) : 0;
                $color = $colors[$i % count($colors)]; $i++;
                $type_data_arr[] = ['label' => $t['nom'], 'nb' => $t['nb'], 'color' => $color];
            ?>
            <div style="margin-bottom:14px;">
                <div class="flex justify-between" style="margin-bottom:5px; font-size:13px;">
                    <span style="font-weight:600;"><?= htmlspecialchars($t['nom']) ?></span>
                    <span style="color:<?= $color ?>; font-weight:700;"><?= $t['nb'] ?> contrats</span>
                </div>
                <div style="background:var(--gray-100); border-radius:6px; height:10px; overflow:hidden;">
                    <div style="background:<?= $color ?>; width:<?= max($pct,2) ?>%; height:100%; border-radius:6px; transition:width 1.2s ease;"></div>
                </div>
                <div style="font-size:11px; color:var(--gray-400); margin-top:2px;">
                    Prime totale: <?= number_format($t['total_prime'] ?? 0, 0, ',', ' ') ?> FCFA
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- Clients par ville -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-map-marker-alt"></i> Clients par ville</div>
        </div>
        <div class="card-body">
            <?php
            $total_villes = $stats['clients_total'];
            $colors2 = ['#1e40af','#10b981','#f59e0b','#ef4444','#06b6d4','#8b5cf6'];
            $j = 0;
            while ($v = $par_ville->fetch_assoc()):
                $pct = $total_villes > 0 ? round($v['nb'] / $total_villes * 100) : 0;
                $c2  = $colors2[$j % count($colors2)]; $j++;
            ?>
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                <div style="width:36px; height:36px; background:<?= $c2 ?>22; border-radius:8px; display:flex; align-items:center; justify-content:center;">
                    <i class="fas fa-city" style="color:<?= $c2 ?>; font-size:14px;"></i>
                </div>
                <div style="flex:1;">
                    <div class="flex justify-between" style="margin-bottom:3px;">
                        <span style="font-size:13px; font-weight:600;"><?= htmlspecialchars($v['ville']) ?></span>
                        <span style="font-size:12px; color:<?= $c2 ?>; font-weight:700;"><?= $v['nb'] ?> (<?= $pct ?>%)</span>
                    </div>
                    <div style="background:var(--gray-100); border-radius:4px; height:6px;">
                        <div style="background:<?= $c2 ?>; width:<?= max($pct,3) ?>%; height:100%; border-radius:4px;"></div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
            <?php if ($j === 0): ?>
            <p style="color:var(--gray-400); text-align:center; padding:20px;">Aucune donnée disponible</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Tableau récapitulatif financier -->
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-balance-scale"></i> Bilan financier</div>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Indicateur</th>
                    <th>Valeur</th>
                    <th>Détail</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><i class="fas fa-arrow-up" style="color:var(--success)"></i> Total primes actives</td>
                    <td style="font-weight:700; color:var(--success)"><?= number_format($stats['total_primes'], 0, ',', ' ') ?> FCFA</td>
                    <td class="text-muted">Portefeuille de contrats actifs</td>
                </tr>
                <tr>
                    <td><i class="fas fa-coins" style="color:var(--primary)"></i> Total encaissé</td>
                    <td style="font-weight:700; color:var(--primary)"><?= number_format($stats['total_paiements'], 0, ',', ' ') ?> FCFA</td>
                    <td class="text-muted">Paiements reçus</td>
                </tr>
                <tr>
                    <td><i class="fas fa-arrow-down" style="color:var(--danger)"></i> Sinistres déclarés</td>
                    <td style="font-weight:700; color:var(--danger)"><?= number_format($stats['total_sinistres_montant'], 0, ',', ' ') ?> FCFA</td>
                    <td class="text-muted"><?= $stats['sinistres_total'] ?> sinistres dont <?= $stats['sinistres_regles'] ?> réglés</td>
                </tr>
                <tr style="background:var(--gray-50);">
                    <td style="font-weight:700;"><i class="fas fa-calculator" style="color:var(--accent-dark)"></i> Solde estimé</td>
                    <td style="font-weight:800; font-size:16px; color:<?= ($stats['total_paiements'] - $stats['total_sinistres_montant']) >= 0 ? 'var(--success)' : 'var(--danger)' ?>">
                        <?= number_format($stats['total_paiements'] - $stats['total_sinistres_montant'], 0, ',', ' ') ?> FCFA
                    </td>
                    <td class="text-muted">Encaissé - Sinistres</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<style>
@media print {
    .sidebar, .topbar, .page-header .btn, button { display: none !important; }
    .main-wrapper { margin-left: 0 !important; }
    .card { break-inside: avoid; }
}
</style>

<?php include('../includes/footer.php'); ?>
