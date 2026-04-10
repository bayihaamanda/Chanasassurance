<?php
function renderSidebar($activePage = '') {
    $user = $_SESSION['user'] ?? 'Admin';
    $role = $_SESSION['role'] ?? 'admin';
?>
<div class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">🛡️</div>
        <div class="logo-text">
            <h2>CHANAS</h2>
            <span>Assurance</span>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-title">Principal</div>
        <a href="dashboard.php" class="nav-item <?= $activePage==='dashboard'?'active':'' ?>">
            <span class="nav-icon">📊</span>
            <span class="nav-label">Tableau de bord</span>
        </a>
        <div class="nav-section-title">Gestion</div>
        <a href="clients.php" class="nav-item <?= $activePage==='clients'?'active':'' ?>">
            <span class="nav-icon">👥</span>
            <span class="nav-label">Clients</span>
        </a>
        <a href="contrats.php" class="nav-item <?= $activePage==='contrats'?'active':'' ?>">
            <span class="nav-icon">📋</span>
            <span class="nav-label">Contrats</span>
        </a>
        <a href="sinistres.php" class="nav-item <?= $activePage==='sinistres'?'active':'' ?>">
            <span class="nav-icon">⚠️</span>
            <span class="nav-label">Sinistres</span>
            <span class="nav-badge">2</span>
        </a>
        <a href="paiements.php" class="nav-item <?= $activePage==='paiements'?'active':'' ?>">
            <span class="nav-icon">💳</span>
            <span class="nav-label">Paiements</span>
        </a>
        <div class="nav-section-title">Outils</div>
        <a href="assistant.php" class="nav-item <?= $activePage==='assistant'?'active':'' ?>">
            <span class="nav-icon">🤖</span>
            <span class="nav-label">Assistant Amanda</span>
        </a>
    </nav>
    <div class="sidebar-user">
        <div class="user-avatar"><?= strtoupper(substr($user,0,1)) ?></div>
        <div class="user-info">
            <div class="user-name"><?= htmlspecialchars($user) ?></div>
            <div class="user-role"><?= ucfirst($role) ?></div>
        </div>
        <a href="logout.php" class="btn-logout" title="Déconnexion">🚪</a>
    </div>
</div>
<?php } ?>
