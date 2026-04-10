<?php
session_start();
if(!isset($_SESSION['user'])) { header("Location: login.php"); exit(); }
include("config/database.php");
include("config/layout.php");

// Statistiques
$stats = [];
$r = $conn->query("SELECT COUNT(*) as n FROM clients WHERE statut='actif'");
$stats['clients'] = $r->fetch_assoc()['n'];

$r = $conn->query("SELECT COUNT(*) as n FROM contrats WHERE statut='actif'");
$stats['contrats'] = $r->fetch_assoc()['n'];

$r = $conn->query("SELECT COUNT(*) as n FROM sinistres WHERE statut IN ('déclaré','en_cours')");
$stats['sinistres'] = $r->fetch_assoc()['n'];

$r = $conn->query("SELECT COALESCE(SUM(montant_prime),0) as total FROM contrats WHERE statut='actif'");
$stats['primes'] = $r->fetch_assoc()['total'];

$r = $conn->query("SELECT COALESCE(SUM(montant),0) as total FROM paiements WHERE statut='payé'");
$stats['paiements'] = $r->fetch_assoc()['total'];

$r = $conn->query("SELECT COUNT(*) as n FROM contrats WHERE date_fin BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
$stats['expirant'] = $r->fetch_assoc()['n'];

// Derniers clients
$recents = $conn->query("SELECT * FROM clients ORDER BY date_inscription DESC LIMIT 5");

// Contrats récents
$contrats_recents = $conn->query("
    SELECT c.numero_contrat, cl.nom, cl.prenom, t.libelle, c.statut, c.montant_prime
    FROM contrats c
    JOIN clients cl ON c.client_id = cl.id
    JOIN types_assurance t ON c.type_assurance_id = t.id
    ORDER BY c.date_contrat DESC LIMIT 5
");

function formatMontant($n) {
    return number_format($n, 0, ',', ' ') . ' FCFA';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord — Chanas Assurance</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php renderSidebar('dashboard'); ?>
<div class="main-wrapper">
    <div class="topbar">
        <div class="topbar-left">
            <h1>Tableau de Bord</h1>
            <div class="breadcrumb">Accueil / Dashboard</div>
        </div>
        <div class="topbar-right">
            <div class="topbar-date">📅 <?= date('d/m/Y H:i') ?></div>
        </div>
    </div>

    <div class="page-content">
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-icon blue">👥</div>
                <div class="stat-info">
                    <div class="stat-value"><?= $stats['clients'] ?></div>
                    <div class="stat-label">Clients Actifs</div>
                    <div class="stat-change up">↑ +2 ce mois</div>
                </div>
            </div>
            <div class="stat-card amber">
                <div class="stat-icon amber">📋</div>
                <div class="stat-info">
                    <div class="stat-value"><?= $stats['contrats'] ?></div>
                    <div class="stat-label">Contrats Actifs</div>
                    <div class="stat-change up">↑ +1 ce mois</div>
                </div>
            </div>
            <div class="stat-card green">
                <div class="stat-icon green">💰</div>
                <div class="stat-info">
                    <div class="stat-value"><?= number_format($stats['primes']/1000, 0) ?>K</div>
                    <div class="stat-label">Primes Totales (FCFA)</div>
                    <div class="stat-change up">↑ +5% ce mois</div>
                </div>
            </div>
            <div class="stat-card red">
                <div class="stat-icon red">⚠️</div>
                <div class="stat-info">
                    <div class="stat-value"><?= $stats['sinistres'] ?></div>
                    <div class="stat-label">Sinistres Ouverts</div>
                    <div class="stat-change down">↓ -1 cette semaine</div>
                </div>
            </div>
            <div class="stat-card indigo">
                <div class="stat-icon indigo">💳</div>
                <div class="stat-info">
                    <div class="stat-value"><?= number_format($stats['paiements']/1000, 0) ?>K</div>
                    <div class="stat-label">Paiements Reçus (FCFA)</div>
                    <div class="stat-change up">↑ +8% total</div>
                </div>
            </div>
            <div class="stat-card amber">
                <div class="stat-icon amber">⏰</div>
                <div class="stat-info">
                    <div class="stat-value"><?= $stats['expirant'] ?></div>
                    <div class="stat-label">Contrats Expirant (30j)</div>
                    <div class="stat-change">À renouveler</div>
                </div>
            </div>
        </div>

        <div class="grid-2">
            <!-- Derniers clients -->
            <div class="card">
                <div class="card-header">
                    <h3>👥 Derniers Clients</h3>
                    <a href="clients.php" class="btn btn-outline btn-sm">Voir tout</a>
                </div>
                <div class="table-wrapper">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th>Ville</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while($c = $recents->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div style="font-weight:600"><?= htmlspecialchars($c['prenom'].' '.$c['nom']) ?></div>
                                <div style="font-size:11px;color:#9CA3AF"><?= htmlspecialchars($c['email'] ?? '-') ?></div>
                            </td>
                            <td><?= htmlspecialchars($c['ville'] ?? '-') ?></td>
                            <td>
                                <span class="badge badge-<?= $c['statut']=='actif'?'success':($c['statut']=='inactif'?'gray':'danger') ?>">
                                    <?= ucfirst($c['statut']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Contrats récents -->
            <div class="card">
                <div class="card-header">
                    <h3>📋 Contrats Récents</h3>
                    <a href="contrats.php" class="btn btn-outline btn-sm">Voir tout</a>
                </div>
                <div class="table-wrapper">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>N° Contrat</th>
                                <th>Client</th>
                                <th>Prime</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while($c = $contrats_recents->fetch_assoc()): ?>
                        <tr>
                            <td><code style="font-size:11px;background:#F3F4F6;padding:2px 6px;border-radius:4px"><?= htmlspecialchars($c['numero_contrat']) ?></code></td>
                            <td><?= htmlspecialchars($c['prenom'].' '.$c['nom']) ?></td>
                            <td style="font-weight:600;color:#1B3A6B"><?= formatMontant($c['montant_prime']) ?></td>
                            <td>
                                <span class="badge badge-<?= $c['statut']=='actif'?'success':($c['statut']=='expiré'?'warning':'danger') ?>">
                                    <?= ucfirst($c['statut']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Activités récentes -->
        <div class="card" style="margin-top:20px">
            <div class="card-header">
                <h3>🕐 Activités Récentes</h3>
            </div>
            <div class="card-body">
                <div class="activity-item">
                    <div class="activity-dot" style="background:#10B981"></div>
                    <div>
                        <div class="activity-text">Nouveau contrat <strong>CHA-2024-0004</strong> créé pour Fofana Marie</div>
                        <div class="activity-time">Il y a 2 heures</div>
                    </div>
                </div>
                <div class="activity-item">
                    <div class="activity-dot" style="background:#F59E0B"></div>
                    <div>
                        <div class="activity-text">Sinistre <strong>SIN-2024-002</strong> accepté — Remboursement 350 000 FCFA</div>
                        <div class="activity-time">Il y a 5 heures</div>
                    </div>
                </div>
                <div class="activity-item">
                    <div class="activity-dot" style="background:#3B82F6"></div>
                    <div>
                        <div class="activity-text">Paiement reçu de Dupont Jean — 150 000 FCFA par virement</div>
                        <div class="activity-time">Hier, 14h30</div>
                    </div>
                </div>
                <div class="activity-item">
                    <div class="activity-dot" style="background:#EF4444"></div>
                    <div>
                        <div class="activity-text">Sinistre <strong>SIN-2024-001</strong> déclaré — Accident automobile à Douala</div>
                        <div class="activity-time">Il y a 2 jours</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="js/script.js"></script>
</body>
</html>
