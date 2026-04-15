<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $mot_de_passe = $_POST['mot_de_passe'];

    // Vérifier si l'email existe déjà dans eleves
    $stmt = $pdo->prepare("SELECT id FROM eleves WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        setFlashMessage('Cet email est déjà utilisé', 'error');
    } else {
        // Créer le compte élève
        $mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
        // On sépare le nom complet si possible ou on le met dans 'nom' et 'prenom' vides pour l'instant
        $parts = explode(' ', $nom, 2);
        $p_nom = $parts[0];
        $p_prenom = isset($parts[1]) ? $parts[1] : '';

        $stmt = $pdo->prepare("INSERT INTO eleves (nom, prenom, email, mot_de_passe) VALUES (?, ?, ?, ?)");
        
        if ($stmt->execute([$p_nom, $p_prenom, $email, $mot_de_passe_hash])) {
            setFlashMessage('Inscription réussie ! Vous pouvez maintenant vous connecter.', 'success');
            redirect('connexion.php');
        } else {
            setFlashMessage('Erreur lors de l\'inscription', 'error');
        }
    }
}

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Restaurant Scolaire</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="headerContainer">
        <div class="header">
            <a href="index.php" class="logo">
                <?php displayLogo(); ?>
            </a>
            <div class="headerLinks">
                <a href="index.php">Accueil</a>
                <a href="connexion.php">Connexion</a>
            </div>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="popup-overlay" id="popupOverlay"></div>
        <div class="popup-notification <?= $flash['type'] ?>" id="popupNotification">
            <button class="close-btn" onclick="closePopup()">&times;</button>
            <p><?= htmlspecialchars($flash['message']) ?></p>
        </div>
    <?php endif; ?>

    <div class="landingPageContainer">
        <div class="landingPage">
            <div class="leftSide">
                <h1 class="slogan">Créer un compte</h1>
                <p class="description">Rejoignez notre restaurant scolaire</p>
            </div>
            <div class="imageContainer">
                <img src="../images/signup.jpg" alt="Inscription">
            </div>
        </div>
    </div>

    <div class="formContainer">
        <form method="POST" action="inscription.php">
            <h2>Inscription Élève</h2>
            <input type="text" name="nom" placeholder="Votre nom complet" required>
            <input type="email" name="email" placeholder="Votre email" required>
            <input type="password" name="mot_de_passe" placeholder="Mot de passe" minlength="6" required>
            <button type="submit" class="btn">S'inscrire</button>
            <p style="text-align: center; margin-top: 12px;">
                Déjà inscrit? <a href="connexion.php" style="color: var(--primary); font-weight: 600;">Se connecter</a>
            </p>
        </form>
    </div>

    <div class="footerContainer">
        <div class="footer">
            <p>&copy; 2025 Restaurant Scolaire. Tous droits réservés.</p>
        </div>
    </div>

    <script src="../js/inscription.js"></script>
</body>
</html>