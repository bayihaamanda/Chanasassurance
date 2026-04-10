<?php
session_start();
include("config/database.php");

if(isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
if(isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = md5($_POST['password']);
    $stmt = $conn->prepare("SELECT * FROM utilisateurs WHERE username=? AND password=? AND actif=1");
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();
    if($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $_SESSION['user'] = $user['nom'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['user_id'] = $user['id'];
        // Update last login
        $conn->query("UPDATE utilisateurs SET derniere_connexion=NOW() WHERE id=".$user['id']);
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Identifiants incorrects. Veuillez réessayer.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — Chanas Assurance</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-brand">
            <div class="brand-icon">🛡️</div>
            <h1>CHANAS ASSURANCE</h1>
            <p>Système de gestion des assurances</p>
        </div>

        <?php if($error): ?>
        <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="login-form">
            <div class="form-group">
                <label class="form-label">Nom d'utilisateur</label>
                <input type="text" name="username" class="form-control"
                    placeholder="Entrez votre identifiant" required
                    value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Mot de passe</label>
                <input type="password" name="password" class="form-control"
                    placeholder="Entrez votre mot de passe" required>
            </div>
            <button type="submit" name="login" class="login-btn">
                🔐 Se connecter
            </button>
        </form>

        <p style="text-align:center;margin-top:20px;font-size:12px;color:#9CA3AF;">
             <strong></strong> <strong></strong>
        </p>
    </div>
</body>
</html>
