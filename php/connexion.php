<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $mot_de_passe = $_POST['mot_de_passe'];
    
    // 1. Essayer connexion ADMIN uniquement
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
    
    if ($admin && $mot_de_passe === $admin['mot_de_passe']) {
        $_SESSION['user_id'] = $admin['id'];
        $_SESSION['user_nom'] = $admin['nom'];
        $_SESSION['user_type'] = 'admin';
        setFlashMessage("Bienvenue Administrateur " . $admin['nom'] . " !", 'success');
        redirect('admin_dashboard.php');
        exit();
    }
    
    // 2. Essayer connexion PARENT
    $stmt = $pdo->prepare("SELECT * FROM parents WHERE email = ?");
    $stmt->execute([$email]);
    $parent = $stmt->fetch();
    
    if ($parent && $mot_de_passe === $parent['mot_de_passe']) {
        $_SESSION['user_id'] = $parent['id'];
        $_SESSION['user_nom'] = $parent['prenom'] . ' ' . $parent['nom'];
        $_SESSION['user_type'] = 'parent';
        setFlashMessage("Bienvenue " . $parent['prenom'] . " !", 'success');
        redirect('parent_dashboard.php');
        exit(); // Sécurité supplémentaire
    }
    
    // 3. Essayer connexion CHEF
    $stmt = $pdo->prepare("SELECT * FROM chefs WHERE email = ?");
    $stmt->execute([$email]);
    $chef = $stmt->fetch();
    
    if ($chef && $mot_de_passe === $chef['mot_de_passe']) {
        $_SESSION['user_id'] = $chef['id'];
        $_SESSION['user_nom'] = $chef['nom'];
        if (!empty($chef['prenom'])) {
            $_SESSION['user_nom'] = $chef['prenom'] . ' ' . $chef['nom'];
        }
        $_SESSION['user_type'] = 'chef';
        setFlashMessage("Bienvenue Chef " . $chef['nom'] . " !", 'success');
        redirect('chef_dashboard.php');
        exit();
    }
    
    // Si aucune connexion réussie
    setFlashMessage('Identifiants incorrects', 'error');
}

// 3. Connexion ÉLÈVE désactivée temporairement
// Note: La table eleves n'a pas de colonne email dans votre base actuelle
// Les parents peuvent commander pour leurs enfants via leur espace parent

$flash = getFlashMessage();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Gestion Cantine</title>
    <link rel="stylesheet" href="../css/login.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Header with Logo -->
    <div class="headerContainer">
        <div class="header">
            <?php displayLogo(); ?>
        </div>
    </div>

    <!-- Notification Flash -->
    <?php if ($flash): ?>
    <div class="popup-overlay" id="popupOverlay" onclick="closePopup()"></div>
    <div class="popup-notification <?= htmlspecialchars($flash['type']) ?>" id="popupNotification">
        <button class="close-btn" onclick="closePopup()">&times;</button>
        <div class="popup-icon">
            <?php if ($flash['type'] === 'success'): ?>
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            <?php elseif ($flash['type'] === 'error'): ?>
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="15" y1="9" x2="9" y2="15"></line>
                    <line x1="9" y1="9" x2="15" y2="15"></line>
                </svg>
            <?php else: ?>
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
            <?php endif; ?>
        </div>
        <p><?= htmlspecialchars($flash['message']) ?></p>
    </div>
    <?php endif; ?>

    <div class="auth-page">
        <!-- Formulaire Principal -->
        <div class="auth-main">
            <div class="auth-card">
                <div class="auth-header">
                    <h1>Connexion</h1>
                    <p>Connectez-vous à votre compte pour continuer</p>
                </div>

                <form method="POST" action="" class="auth-form" id="loginForm">
                    <div class="form-group">
                        <label for="email">Adresse Email</label>
                        <div class="input-with-icon">
                            <svg class="input-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                            </svg>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                placeholder="votre.email@exemple.com"
                                required
                                autocomplete="email"
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="mot_de_passe">Mot de passe</label>
                        <div class="input-with-icon">
                            <svg class="input-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                            <input 
                                type="password" 
                                id="mot_de_passe" 
                                name="mot_de_passe" 
                                placeholder="••••••••"
                                required
                                autocomplete="current-password"
                            >
                            <button type="button" class="toggle-password" onclick="togglePassword()">
                                <svg id="eyeIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div style="margin-bottom: 20px;">
                        <a class="back-link" href="javascript:goBack()" style="text-decoration: none;">Retour</a>
                    </div>

                    <button type="submit" class="btn-submit">
                        <span>Se connecter</span>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="../js/login.js"></script>
</body>
<script src="js/utils.js"></script>
<script>
function goBack() {
    window.history.back();
}
if (document.getElementById('popupNotification')) {
    initAutoClosePopup(3000);
}
</script>
</html>