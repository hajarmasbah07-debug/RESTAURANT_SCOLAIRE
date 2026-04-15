<?php
require_once 'config.php';

if (!isParent()) {
    redirect('connexion.php');
}

// Récupérer les infos du parent
$stmt = $pdo->prepare("SELECT * FROM parents WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$parent = $stmt->fetch();

// Récupérer les enfants du parent
$enfants = getParentChildren($pdo, $_SESSION['user_id']);

// Récupérer les commandes de tous les enfants
$commandes_par_enfant = [];
$total_general = 0;
$current_month = date('Y-m');

foreach ($enfants as $enfant) {
    // Récupérer TOUTES les commandes de cet enfant (avec ou sans facture)
    $stmt = $pdo->prepare("SELECT c.*, p.nom as plat_nom, p.image
                          FROM commandes c
                          JOIN plats p ON c.plat_id = p.id
                          WHERE c.user_id = ?
                          ORDER BY c.date_commande DESC
                          LIMIT 100");
    $stmt->execute([$enfant['id']]);
    $commandes_brutes = $stmt->fetchAll();
    
    // Grouper par date_commande (pour afficher les commandes de la même date ensemble)
    $commandes_groupees = [];
    foreach ($commandes_brutes as $cmd) {
        $date_key = date('Y-m-d H:i', strtotime($cmd['date_commande']));
        if (!isset($commandes_groupees[$date_key])) {
            $commandes_groupees[$date_key] = [
                'date_commande' => $cmd['date_commande'],
                'facture_id' => $cmd['facture_id'],
                'montant_total' => 0,
                'details' => []
            ];
        }
        $commandes_groupees[$date_key]['details'][] = $cmd;
        $commandes_groupees[$date_key]['montant_total'] += $cmd['montant_total'];
    }
    
    // Convertir en tableau indexé
    $commandes = array_values($commandes_groupees);
    
    // Ajouter au total seulement si c'est du mois actuel
    foreach ($commandes as $cmd) {
        if (date('Y-m', strtotime($cmd['date_commande'])) === $current_month) {
            $total_general += $cmd['montant_total'];
        }
    }
    
    $commandes_par_enfant[$enfant['id']] = $commandes;
}

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Parent - Restaurant Scolaire</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/parent_dashboard.css">
</head>
<body>
    <div class="headerContainer">
        <div class="header">
            <?php displayLogo(); ?>
            <nav class="headerLinks">
                <a href="index.php" class="nav-link">
                    <span>Accueil</span>
                </a>
                <a href="parent_dashboard.php" class="nav-link active">
                    <span>Dashboard</span>
                </a>
                <a href="soumettre_paiement.php" class="nav-link">
                    <span> Paiements</span>
                </a>
                <div class="header-right">
                    <a href="deconnexion.php" class="btn btn-logout">
                        Déconnexion
                    </a>
                </div>
            </nav>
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
                <p class="welcome">Bienvenue, <?= htmlspecialchars($parent['prenom']) ?> <?= htmlspecialchars($parent['nom']) ?></p>
                <h1 class="slogan">  Espace Parent</h1>
                <p class="description">Suivez les commandes de vos enfants</p>
            </div>
        </div>
    </div>

    <div style="max-width: 1200px; margin: 40px auto; padding: 0 16px;">
        <!-- Statistiques -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px; margin-bottom: 40px;">
            <div class="stat-card">
                <div style="font-size: 16px; opacity: 0.9; margin-bottom: 10px;">  Nombre d'enfants</div>
                <div style="font-size: 48px; font-weight: 700;"><?= count($enfants) ?></div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #667EEA 0%, #d4d5de 100%);">
                <div style="font-size: 16px; opacity: 0.9; margin-bottom: 10px;">  Total du mois</div>
                <div style="font-size: 48px; font-weight: 700;"><?= number_format($total_general, 2) ?>DH</div>
            </div>
        </div>

        <?php if (empty($enfants)): ?>
            <div class="child-card">
                <div class="empty-state">
                    <div class="empty-state-icon"> </div>
                    <h2 style="color: #666; margin-bottom: 10px;">Aucun enfant lié</h2>
                    <p>Contactez l'administration pour lier vos enfants à votre compte parent.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($enfants as $enfant): ?>
                <div class="child-card">
                    <div class="child-header">
                        <div class="child-avatar">
                            <?= strtoupper(substr($enfant['prenom'], 0, 1)) ?>
                        </div>
                        <div style="flex: 1;">
                            <h2 style="margin: 0; color: var(--text-dark); font-size: 24px;">
                                <?= htmlspecialchars($enfant['prenom']) ?> <?= htmlspecialchars($enfant['nom']) ?>
                            </h2>
                            <p style="margin: 5px 0 0 0; color: #777; font-size: 14px;">
                                ID: <strong><?= htmlspecialchars($enfant['id']) ?></strong>
                                <?php if ($enfant['classe']): ?>
                                    | Classe: <strong><?= htmlspecialchars($enfant['classe']) ?></strong>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>

                    <?php 
                    $commandes_enfant = $commandes_par_enfant[$enfant['id']] ?? [];
                    if (empty($commandes_enfant)): 
                    ?>
                        <div class="empty-state">
                            <div class="empty-state-icon"> </div>
                            <p>Aucune commande pour le moment</p>
                        </div>
                    <?php else: ?>
                        <div class="commandes-container">
                            <?php foreach ($commandes_enfant as $cmd): ?>
                                <div class="commande-item">
                                    <div class="commande-date">
                                         <?= date('d/m/Y à H:i', strtotime($cmd['date_commande'])) ?>
                                    </div>
                                    
                                    <div class="commande-plats">
                                        <?php foreach ($cmd['details'] as $detail): ?>
                                            <div class="plat-card">
                                                <img src="../images/<?= htmlspecialchars($detail['image'] ?? 'default.jpg') ?>" 
                                                     alt="<?= htmlspecialchars($detail['plat_nom']) ?>"
                                                     class="plat-image"
                                                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%2290%22%3E%3Crect fill=%22%23667eea%22 width=%22100%22 height=%2290%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22white%22 font-family=%22Arial%22 font-size=%2220%22%3E %3C/text%3E%3C/svg%3E'">
                                                <div class="plat-info">
                                                    <div class="plat-nom">
                                                        <?= htmlspecialchars($detail['plat_nom']) ?>
                                                    </div>
                                                    <div class="plat-prix">
                                                        <span><?= number_format($detail['montant_total'], 2) ?>DH</span>
                                                        <span class="plat-quantite">×<?= $detail['quantite'] ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <div class="commande-footer">
                                        <div class="commande-total">
                                              Total: <?= number_format($cmd['montant_total'], 2) ?>DH
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="footerContainer">
        <div class="footer">
            <p>&copy; 2025 Restaurant Scolaire. Tous droits réservés.</p>
        </div>
    </div>

    <script src="../js/utils.js"></script>
    <script>
        // Initialiser la fermeture automatique du popup
        if (document.getElementById('popupNotification')) {
            initAutoClosePopup(2000);
        }
    </script>
</html>
