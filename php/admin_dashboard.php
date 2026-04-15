<?php
require_once 'config.php';

if (!isAdmin()) {
    redirect('connexion.php');
}

// Statistiques
$stmt = $pdo->query("SELECT COUNT(*) as nb FROM parents");
$nb_parents = $stmt->fetch()['nb'];

$stmt = $pdo->query("SELECT COUNT(*) as nb FROM eleves");
$nb_eleves = $stmt->fetch()['nb'];

$stmt = $pdo->query("SELECT COUNT(*) as nb FROM commandes");
$nb_commandes = $stmt->fetch()['nb'];

$stmt = $pdo->query("SELECT COUNT(*) as nb FROM plats");
$nb_plats = $stmt->fetch()['nb'];

// Plats les plus populaires (Les plus étoilés et achetés)
$stmt = $pdo->query("
    SELECT 
        p.id,
        p.nom,
        p.prix,
        COALESCE(COUNT(c.plat_id), 0) as nb_ventes,
        COALESCE(SUM(c.quantite), 0) as quantite_totale,
        COALESCE(SUM(c.montant_total), 0) as montant_total,
        COALESCE(ROUND(AVG(a.note), 1), 0) as note_moyenne,
        COALESCE(COUNT(DISTINCT a.id), 0) as nb_avis
    FROM plats p
    LEFT JOIN commandes c ON p.id = c.plat_id
    LEFT JOIN avis a ON p.id = a.plat_id
    GROUP BY p.id, p.nom, p.prix
    ORDER BY note_moyenne DESC, nb_ventes DESC
    LIMIT 7
");

$plats_populaires = $stmt->fetchAll();

// Chiffre d'affaires total (factures PAYÉES seulement)
$stmt = $pdo->query("
    SELECT 
        SUM(montant_total) as chiffre_affaires_total,
        COUNT(*) as total_factures,
        AVG(montant_total) as panier_moyen
    FROM factures
    WHERE statut = 'payée'
");
$stats_affaires = $stmt->fetch();

$chiffre_affaires = $stats_affaires['chiffre_affaires_total'] ?? 0;
$total_commandes_validees = $stats_affaires['total_factures'] ?? 0;
$panier_moyen = $stats_affaires['panier_moyen'] ?? 0;

// Total du mois courant (commandes du mois)
$mois_courant = date('Y-m');
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(montant_total), 0) as total_mois
    FROM commandes
    WHERE DATE_FORMAT(date_commande, '%Y-%m') = ?
");
$stmt->execute([$mois_courant]);
$total_mois = $stmt->fetch()['total_mois'] ?? 0;

// Récupérer les catégories et leurs plats
$stmt = $pdo->query("
    SELECT DISTINCT type_plat FROM plats ORDER BY type_plat
");
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Récupérer les plats pour chaque catégorie
$stmt = $pdo->query("
    SELECT id, nom, description, prix, type_plat, stock, image 
    FROM plats 
    ORDER BY type_plat, nom
");
$tous_les_plats = $stmt->fetchAll();

// Organiser les plats par catégorie
$plats_par_categorie = [];
foreach ($tous_les_plats as $plat) {
    $type = $plat['type_plat'];
    if (!isset($plats_par_categorie[$type])) {
        $plats_par_categorie[$type] = [];
    }
    $plats_par_categorie[$type][] = $plat;
}

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - Restaurant Scolaire</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin_dashboard.css">
</head>
<body>
    <div class="headerContainer">
        <div class="header">
            <a href="admin_dashboard.php" class="logo">
                <?php displayLogo(); ?>
            </a>
            <div class="headerLinks">
                <a href="admin_dashboard.php" class="active">Dashboard</a>
                <a href="admin_parents.php">Parents</a>
                <a href="admin_eleves.php">Élèves</a>
                <a href="admin/valider_paiements.php">Paiements</a>
                <a href="deconnexion.php" class="btn">Déconnexion</a>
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
                <p class="welcome">Panel de contrôle</p>
                <h1 class="slogan">Espace Admin</h1>
                <p class="description">Gérez les comptes parents, la base élèves et les services du restaurant.</p>
            </div>
        </div>
    </div>

    <div style="max-width: 1200px; margin: -60px auto 40px; padding: 0 16px; position: relative; z-index: 10;">
        <!-- Statistiques -->
        <div class="admin-stat-container">
            <div class="admin-stat-card">
                <div>
                    <h3 style="margin: 0; font-size: 14px; color: #777; font-weight: 500;">Parents</h3>
                    <p style="margin: 5px 0 0 0; font-size: 32px; font-weight: 800; color: var(--text-dark);"><?= $nb_parents ?></p>
                </div>
            </div>
            <div class="admin-stat-card">
                <div>
                    <h3 style="margin: 0; font-size: 14px; color: #777; font-weight: 500;">Élèves</h3>
                    <p style="margin: 5px 0 0 0; font-size: 32px; font-weight: 800; color: var(--text-dark);"><?= $nb_eleves ?></p>
                </div>
            </div>
            <div class="admin-stat-card">
                <div>
                    <h3 style="margin: 0; font-size: 14px; color: #777; font-weight: 500;">Commandes</h3>
                    <p style="margin: 5px 0 0 0; font-size: 32px; font-weight: 800; color: var(--text-dark);"><?= $nb_commandes ?></p>
                </div>
            </div>
            <div class="admin-stat-card">
                <div>
                    <h3 style="margin: 0; font-size: 14px; color: #777; font-weight: 500;">Plats</h3>
                    <p style="margin: 5px 0 0 0; font-size: 32px; font-weight: 800; color: var(--text-dark);"><?= $nb_plats ?></p>
                </div>
            </div>
        </div>

        <!-- Statistiques Chiffre d'Affaires -->
        <h2 class="section-header">Chiffre d'Affaires</h2>

        <div class="stats-advanced-container">
            <div class="stat-card-advanced">
                <h4>Revenu Total</h4>
                <div class="big-number"><?= number_format($chiffre_affaires, 2, ',', ' ') ?> DH</div>
                <div class="sub-text">Chiffre d'affaires cumulé</div>
            </div>

            <div class="stat-card-advanced">
                <h4>Panier Moyen</h4>
                <div class="big-number"><?= number_format($panier_moyen, 2, ',', ' ') ?> DH</div>
                <div class="sub-text">Montant moyen par commande</div>
            </div>
        </div>

        <!-- Plats les Plus Populaires -->
        <div class="popular-dishes-section">
            <h3 class="section-title">Plats les Plus Populaires</h3>
            
            <?php if (!empty($plats_populaires)): ?>
                <table class="dishes-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;">Rang</th>
                            <th>Nom du Plat</th>
                            <th style="text-align: center;"> Note</th>
                            <th style="text-align: center;">Prix Unitaire</th>
                            <th style="text-align: center;">Nombre de Ventes</th>
                            <th style="text-align: center;">Quantité Vendue</th>
                            <th style="text-align: right;">Montant Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($plats_populaires as $index => $plat): ?>
                            <?php 
                                $rang_classes = ['first', 'second', 'third', 'fourth', 'fifth'];
                                $rang_class = $rang_classes[$index] ?? 'fifth';
                            ?>
                            <tr>
                                <td>
                                    <div class="rank-badge <?= $rang_class ?>">
                                        <?= $index + 1 ?>
                                    </div>
                                </td>
                                <td class="dish-name-cell"><?= htmlspecialchars($plat['nom']) ?></td>                                <td style=\"text-align: center;\">
                                    <span style=\"font-weight: 700; color: #FFB800;\"><?= $plat['note_moyenne'] ?>/5</span>
                                    <span style=\"font-size: 12px; color: #777; display: block;\">(<?= $plat['nb_avis'] ?> avis)</span>
                                </td>                                <td style="text-align: center;"><?= number_format($plat['prix'], 2, ',', ' ') ?> DH</td>
                                <td style="text-align: center;">
                                    <span class="sales-badge"><?= $plat['nb_ventes'] ?> vente<?= $plat['nb_ventes'] > 1 ? 's' : '' ?></span>
                                </td>
                                <td style="text-align: center; font-weight: 600; color: var(--text-dark);">
                                    <?= $plat['quantite_totale'] ?> portion<?= $plat['quantite_totale'] > 1 ? 's' : '' ?>
                                </td>
                                <td style="text-align: right; font-weight: 700; color: yellowgreen; font-size: 15px;">
                                    <?= number_format($plat['montant_total'] ?? 0, 2, ',', ' ') ?> DH
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data-message">
                    <p> Aucune commande enregistrée pour le moment</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="footerContainer">
        <div class="footer">
            <p>&copy; 2025 Restaurant Scolaire. Tous droits réservés.</p>
        </div>
    </div>

    <script src="../js/utils.js"></script>
    <script src="../js/admin_dashboard.js"></script>
    <script>
        if (document.getElementById('popupNotification')) {
            initAutoClosePopup(3000);
        }
    </script>
</body>
</html> 