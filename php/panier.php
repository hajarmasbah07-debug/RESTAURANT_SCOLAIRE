<?php
require_once 'config.php';

$success = false;
$error = null;

// Traiter la soumission du password pour valider la commande
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'passer_commande') {
    $mot_de_passe = trim($_POST['mot_de_passe'] ?? '');
    
    if (empty($mot_de_passe)) {
        $error = 'Veuillez entrer votre mot de passe';
    } else {
        // Vérifier que le mot de passe élève existe
        $stmt = $pdo->prepare("SELECT id, nom, prenom FROM eleves WHERE mot_de_passe = ?");
        $stmt->execute([$mot_de_passe]);
        $eleve = $stmt->fetch();
        
        if (!$eleve) {
            $error = 'Mot de passe incorrect. Veuillez vérifier votre mot de passe.';
        } else {
            $id_eleve = $eleve['id'];
            
            // Récupérer le panier
            $panier = $_SESSION['panier'] ?? [];
            
            if (empty($panier)) {
                $error = 'Votre panier est vide - Aucune commande à traiter.';
            } else {
                try {
                    $pdo->beginTransaction();
                    
                    // Insérer les items du panier dans commandes
                    $stmt = $pdo->prepare("INSERT INTO commandes (user_id, plat_id, quantite, montant_total) 
                                           VALUES (?, ?, ?, ?)");
                    
                    foreach ($panier as $plat_id => $item) {
                        $item_total = $item['prix_final'] * $item['quantite'];
                        $res = $stmt->execute([$id_eleve, $plat_id, $item['quantite'], $item_total]);
                        
                        if (!$res) {
                            throw new Exception("Erreur lors de l'insertion du plat ID: " . $plat_id);
                        }
                    }
                    
                    $pdo->commit();
                    
                    // Vider la session panier
                    $_SESSION['panier'] = [];
                    
                    // Succès!
                    $success = true;
                    setFlashMessage('Commande validée avec succès ! Merci pour votre commande.', 'success');
                    
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $msg = $e->getMessage();
                    error_log("Erreur commande: " . $msg);
                    
                    if (strpos($msg, 'Duplicate entry') !== false || strpos($msg, 'PRIMARY KEY') !== false) {
                        $error = "Vous avez déjà commandé ce plat. Veuillez augmenter la quantité ou commander un autre plat.";
                    } else {
                        $error = "Erreur lors de la commande. Veuillez réessayer.";
                    }
                }
            }
        }
    }
    
    // Si succès, rediriger
    if ($success) {
        header("Location: index.php");
        exit;
    }
}

// Récupérer le panier depuis la session (élèves anonymes)
$panier = $_SESSION['panier'] ?? [];

$total = 0;
foreach ($panier as $item) {
    $total += $item['prix_final'] * $item['quantite'];
}

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Panier - Restaurant Scolaire</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="headerContainer">
        <div class="header">
            <?php displayLogo(); ?>
            <nav class="headerLinks">
                <a href="index.php" class="nav-link">
                    <span>Accueil</span>
                </a>
                <a href="panier.php" class="nav-link active">
                    <span>Mon Panier</span>
                </a>
                <?php if (isset($_SESSION['user_id'])): ?>
                <div class="header-right">
                    <a href="deconnexion.php" class="btn btn-logout">
                        Déconnexion
                    </a>
                </div>
                <?php else: ?>
                <a href="connexion.php" class="btn">Connexion</a>
                <?php endif; ?>
            </nav>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="popup-overlay" id="popupOverlay"></div>
        <div class="popup-notification error">
            <button class="close-btn" onclick="closePopup()">&times;</button>
            <p><?= htmlspecialchars($error) ?></p>
        </div>
    <?php endif; ?>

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
                <p class="welcome">Votre Panier</p>
                <h1 class="slogan">Finalisez votre commande</h1>
                <p class="description">   Vérifiez vos plats avant de commander</p>
            </div>
            <div class="imageContainer">
                <img src="../images/cart.jpg" alt="Panier">
            </div>
        </div>
    </div>

    <div style="max-width: 1000px; margin: 40px auto; padding: 0 16px;">
        <?php if (!empty($panier)): ?>
            <div id="cartContainer" style="background: #fff; padding: 30px; border-radius: 16px; box-shadow: 0 6px 20px rgba(0,0,0,0.06);">
                <?php foreach ($panier as $plat_id => $item): ?>
                    <div class="cart-item" id="cart-item-<?= $plat_id ?>" style="display: flex; justify-content: space-between; align-items: center; padding: 20px 0; border-bottom: 1px solid #f0f0f0;">
                        <div style="flex: 1;">
                            <h3 style="margin: 0 0 8px 0; color: var(--text-dark); font-size: 20px;">
                                <?= htmlspecialchars($item['nom']) ?>
                            </h3>
                            <p style="margin: 8px 0 0 0; color: var(--primary); font-size: 14px; font-weight: 600;">
                                <?php if ($item['remise'] > 0): ?>
                                    <span style="text-decoration: line-through; color: #999;">
                                        <?= number_format($item['prix'], 2) ?>DH
                                    </span>
                                    <?= number_format($item['prix_final'], 2) ?>DH × <span id="qty-<?= $plat_id ?>"><?= $item['quantite'] ?></span>
                                    <span style="color: #ff6b6b;">(-<?= $item['remise'] ?>%)</span>
                                <?php else: ?>
                                    <?= number_format($item['prix'], 2) ?>DH × <span id="qty-<?= $plat_id ?>"><?= $item['quantite'] ?></span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div style="display: flex; align-items: center; gap: 20px;">
                            <p id="price-<?= $plat_id ?>" style="font-size: 24px; font-weight: 700; color: var(--accent); margin: 0;">
                                <?= number_format($item['prix_final'] * $item['quantite'], 2) ?>DH
                            </p>
                            <button onclick="retirerDuPanier(<?= $plat_id ?>, '<?= htmlspecialchars($item['nom']) ?>')" 
                                    style="background: #ef4444; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; transition: all 0.3s ease;"
                                    onmouseover="this.style.background='#dc2626'" 
                                    onmouseout="this.style.background='#ef4444'">
                                 Retirer
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div style="margin-top: 30px; padding-top: 20px; border-top: 2px solid var(--primary);">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <h2 style="color: var(--text-dark); margin: 0;">Total:</h2>
                        <h2 id="cartTotal" style="font-size: 32px; font-weight: 700; color: var(--primary); margin: 0;">
                            <?= number_format($total, 2) ?>DH
                        </h2>
                    </div>
                    <button class="btn" onclick="openPasswordModal()"
                            style="width: 100%; padding: 15px; font-size: 18px; margin-top: 25px; text-transform: uppercase; letter-spacing: 1px;">
                        Passer la commande
                    </button>
                </div>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 80px 20px; background: #fff; border-radius: 16px; box-shadow: 0 6px 20px rgba(0,0,0,0.06);">
                <h2 style="color: #777; font-size: 28px; margin-bottom: 15px;">   Votre panier est vide</h2>
                <p style="color: #999; font-size: 16px; margin-bottom: 30px;">Commencez à ajouter des plats!</p>
                <button class="btn" onclick="window.location.href='index.php'" style="padding: 12px 30px; font-size: 16px;">
                    Voir le menu
                </button>
            </div>
        <?php endif; ?>
    </div>

    <div class="footerContainer">
        <div class="footer">
            <p>&copy; 2025 Restaurant Scolaire. Tous droits réservés.</p>
        </div>
    </div>

    <!-- Modal Mot de Passe -->
    <div id="passwordModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; flex-align: center; justify-content: center; align-items: center;">
        <div style="background: white; padding: 40px; border-radius: 16px; max-width: 400px; width: 90%; box-shadow: 0 10px 40px rgba(0,0,0,0.2); margin: auto;">
            <h2 style="color: var(--text-dark); margin-top: 0; margin-bottom: 20px;">Confirmer votre commande</h2>
            <p style="color: #666; margin-bottom: 20px;">Veuillez entrer votre mot de passe pour valider votre commande.</p>
            
            <form method="POST" style="display: flex; flex-direction: column; gap: 15px;">
                <input type="hidden" name="action" value="passer_commande">
                <input 
                    type="password" 
                    name="mot_de_passe" 
                    placeholder="Entrez votre mot de passe" 
                    required
                    style="padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 16px; font-family: inherit;"
                    autofocus
                >
                <div style="display: flex; gap: 10px;">
                    <button type="button" onclick="closePasswordModal()" 
                            style="flex: 1; padding: 12px; background: #f0f0f0; color: #333; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; transition: all 0.3s ease;"
                            onmouseover="this.style.background='#e0e0e0'"
                            onmouseout="this.style.background='#f0f0f0'">
                        Annuler
                    </button>
                    <button type="submit" 
                            style="flex: 1; padding: 12px; background: #C3E0F4; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; transition: all 0.3s ease;">
                        Valider
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="../js/utils.js"></script>
    <script src="../js/panier.js"></script>
    <script>
        if (document.getElementById('popupNotification')) {
            initAutoClosePopup(3000);
        }
    </script>
</body>
</html>