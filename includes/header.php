<?php
// includes/header.php
$current_page = basename($_SERVER['PHP_SELF']);
$user_name = $_SESSION['user_nom'] ?? $_SESSION['user'] ?? 'Utilisateur';
$user_role = $_SESSION['user_role'] ?? 'agent';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chanas Assurance - <?= htmlspecialchars($page_title ?? 'Dashboard') ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <i class="fas fa-shield-alt logo-icon"></i>
            <div class="logo-text">
                <span class="logo-name">CHANAS</span>
                <span class="logo-sub">Assurance</span>
            </div>
        </div>
        <button class="sidebar-toggle" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="user-info">
        <div class="user-avatar">
            <i class="fas fa-user-circle"></i>
        </div>
        <div class="user-details">
            <span class="user-name"><?= htmlspecialchars($user_name) ?></span>
            <span class="user-role"><?= ucfirst($user_role) ?></span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">
            <span class="nav-section-title">PRINCIPAL</span>
            <a href="dashboard.php" class="nav-item <?= $current_page=='dashboard.php'?'active':'' ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>Tableau de bord</span>
            </a>
        </div>
        <div class="nav-section">
            <span class="nav-section-title">GESTION</span>
            <a href="clients.php" class="nav-item <?= $current_page=='clients.php'?'active':'' ?>">
                <i class="fas fa-users"></i>
                <span>Clients</span>
                <?php
                global $conn;
                $r = $conn->query("SELECT COUNT(*) as c FROM clients WHERE statut='actif'");
                $cnt = $r ? $r->fetch_assoc()['c'] : 0;
                echo "<span class='badge'>$cnt</span>";
                ?>
            </a>
            <a href="contrats.php" class="nav-item <?= $current_page=='contrats.php'?'active':'' ?>">
                <i class="fas fa-file-contract"></i>
                <span>Contrats</span>
            </a>
            <a href="sinistres.php" class="nav-item <?= $current_page=='sinistres.php'?'active':'' ?>">
                <i class="fas fa-exclamation-triangle"></i>
                <span>Sinistres</span>
            </a>
            <a href="paiements.php" class="nav-item <?= $current_page=='paiements.php'?'active':'' ?>">
                <i class="fas fa-credit-card"></i>
                <span>Paiements</span>
            </a>
        </div>
        <div class="nav-section">
            <span class="nav-section-title">OUTILS</span>
            <a href="assistant.php" class="nav-item <?= $current_page=='assistant.php'?'active':'' ?>">
                <i class="fas fa-robot"></i>
                <span>Assistant IA Amanda</span>
                <span class="badge badge-ai">IA</span>
            </a>
            <a href="rapports.php" class="nav-item <?= $current_page=='rapports.php'?'active':'' ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Rapports</span>
            </a>
        </div>
        <div class="nav-section nav-bottom">
            <a href="logout.php" class="nav-item nav-logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </nav>
</div>

<!-- MAIN CONTENT -->
<div class="main-wrapper" id="main-wrapper">
    <!-- TOP BAR -->
    <div class="topbar">
        <div class="topbar-left">
            <button class="topbar-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="breadcrumb">
                <i class="fas fa-home"></i>
                <span> / <?= htmlspecialchars($page_title ?? 'Dashboard') ?></span>
            </div>
        </div>
        <div class="topbar-right">
            <div class="topbar-date">
                <i class="fas fa-calendar-alt"></i>
                <span><?= date('d/m/Y') ?></span>
            </div>
            <div class="topbar-user">
                <i class="fas fa-user-circle"></i>
                <span><?= htmlspecialchars($user_name) ?></span>
            </div>
        </div>
    </div>

    <div class="page-content">
