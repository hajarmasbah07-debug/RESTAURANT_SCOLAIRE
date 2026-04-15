<?php
require_once 'config.php';

$q = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? '';
$resultats = [];
$titre_recherche = '';

if ($q) {
    // Recherche par nom ou description
    $stmt = $pdo->prepare("
        SELECT p.*, c.nom as chef_nom,
               (SELECT AVG(note) FROM avis WHERE plat_id = p.id) as note_moyenne,
               (SELECT COUNT(*) FROM avis WHERE plat_id = p.id) as nb_avis
        FROM plats p
        LEFT JOIN chefs c ON p.chef_id = c.id
        WHERE p.nom LIKE ? OR p.description LIKE ? OR p.ingredients LIKE ?
        ORDER BY p.nom ASC
    ");
    $search_term = "%$q%";
    $stmt->execute([$search_term, $search_term, $search_term]);
    $resultats = $stmt->fetchAll();
    $titre_recherche = "Résultats pour : <strong>" . htmlspecialchars($q) . "</strong>";
} elseif ($type) {
    // Recherche par type
    $stmt = $pdo->prepare("
        SELECT p.*, c.nom as chef_nom,
               (SELECT AVG(note) FROM avis WHERE plat_id = p.id) as note_moyenne,
               (SELECT COUNT(*) FROM avis WHERE plat_id = p.id) as nb_avis
        FROM plats p
        LEFT JOIN chefs c ON p.chef_id = c.id
        WHERE p.type_plat = ?
        ORDER BY p.nom ASC
    ");
    $stmt->execute([$type]);
    $resultats = $stmt->fetchAll();
    $titre_recherche = "Plats : <strong>" . htmlspecialchars(ucfirst($type)) . "</strong>";
}

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultats de Recherche - Restaurant Scolaire</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/recherche.css">
</head>
<body>
    <!-- Header -->
    <header class="headerContainer">
        <nav class="header">
            <?php displayLogo(); ?>
            <div class="headerLinks">
                <a href="index.php" class="nav-link">
                    <span>Accueil</span>
                </a>
                <?php if (isLoggedIn()): ?>
                    <?php if (isChef()): ?>
                        <a href="chef_dashboard.php" class="nav-link">
                            <span>Dashboard Chef</span>
                        </a>
                    <?php else: ?>
                        <a href="panier.php" class="nav-link">
                            <span>Mon Panier</span>
                        </a>
                        <div class="header-right">
                            <div class="user-badge">
                                <span class="user-icon">👤</span>
                                <span class="user-name"><?= htmlspecialchars($_SESSION['user_nom'] ?? 'Élève') ?></span>
                            </div>
                            <a href="deconnexion.php" class="btn btn-logout">
                                Déconnexion
                            </a>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="connexion.php" class="btn">Connexion</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <!-- Flash Message -->
    <?php if ($flash): ?>
        <div class="popup-overlay" id="popupOverlay"></div>
        <div class="popup-notification <?= $flash['type'] ?>" id="popupNotification">
            <button class="close-btn" onclick="closePopup()">&times;</button>
            <p><?= htmlspecialchars($flash['message']) ?></p>
        </div>
    <?php endif; ?>

    <!-- Hero Section -->
    <div class="search-hero">
        <h1>Recherche de Plats</h1>
        <p>Trouvez vos plats favoris parmi notre sélection</p>
    </div>

    <!-- Search Container -->
    <div class="search-container">
        <!-- Search Bar area with better layout -->
        <div style="margin-bottom: 40px; margin-top: -30px; position: relative; z-index: 10;">
            <div class="search-bar-page" style="margin-bottom: 15px; margin-top: 0;">
                <input 
                    type="text" 
                    id="searchInput" 
                    placeholder="Rechercher un plat, ingrédient..."
                    value="<?= htmlspecialchars($q) ?>"
                    onkeypress="if(event.key==='Enter') rechercherPage()"
                >
                <button onclick="rechercherPage()">Rechercher</button>
            </div>
            <a href="index.php" class="back-link"> Retour à l'accueil</a>
        </div>

        <!-- Results -->
        <?php if ($q || $type): ?>
            <div class="results-header">
                <h2><?= $titre_recherche ?></h2>
                <p class="results-count">
                    <?php if (!empty($resultats)): ?>
                        <strong><?= count($resultats) ?></strong> plat<?= count($resultats) > 1 ? 's' : '' ?> trouvé<?= count($resultats) > 1 ? 's' : '' ?>
                    <?php else: ?>
                        Aucun plat trouvé
                    <?php endif; ?>
                </p>
            </div>

            <?php if (!empty($resultats)): ?>
                <div class="results-grid">
                    <?php foreach ($resultats as $plat): 
                        $prix_final = $plat['prix'] - ($plat['prix'] * $plat['remise'] / 100);
                        $note_moyenne = round($plat['note_moyenne'] ?? 0);
                    ?>
                        <div class="result-card" onclick="window.location.href='detail_plat.php?id=<?= $plat['id'] ?>'">
                            <div class="result-card-image">
                                <img src="../images/<?= htmlspecialchars($plat['image']) ?>" alt="<?= htmlspecialchars($plat['nom']) ?>">
                                <?php if ($plat['remise'] > 0): ?>
                                    <span class="result-badge">-<?= $plat['remise'] ?>%</span>
                                <?php endif; ?>
                            </div>
                            <div class="result-card-content">
                                <p class="result-type"><?= strtoupper($plat['type_plat']) ?></p>
                                <h3 class="result-title"><?= htmlspecialchars($plat['nom']) ?></h3>
                                <p class="result-desc"><?= htmlspecialchars($plat['description'] ?? 'Aucune description') ?></p>
                                
                                <div class="result-rating">
                                    <?php for ($i = 0; $i < 5; $i++): ?>
                                        <?= $i < $note_moyenne ? '⭐' : '☆' ?>
                                    <?php endfor; ?>
                                    <?php if ($plat['nb_avis'] > 0): ?>
                                        <span style="color: #777; font-size: 12px;"> (<?= $plat['nb_avis'] ?>)</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="result-footer">
                                    <span class="result-price">
                                        <?php if ($plat['remise'] > 0): ?>
                                            <?= number_format($prix_final, 2, ',', ' ') ?>DH
                                        <?php else: ?>
                                            <?= number_format($plat['prix'], 2, ',', ' ') ?>DH
                                        <?php endif; ?>
                                    </span>
                                    <span class="result-stock <?= $plat['stock'] > 0 ? 'available' : 'unavailable' ?>">
                                        <?= $plat['stock'] > 0 ? 'Stock: ' . $plat['stock'] : 'Rupture' ?>
                                    </span>
                                </div>
                                
                                <?php if (!empty($plat['allergies'])): ?>
                                    <div style="background: #F5F5F5; padding: 8px 10px; border-radius: 8px; margin: 10px 0; font-size: 12px; color: #666; font-weight: 600;">
                                          Contient: <?= htmlspecialchars($plat['allergies']) ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($plat['stock'] > 0): ?>
                                    <button class="result-cmd-btn" onclick="event.stopPropagation(); ajouterAuPanier(<?= $plat['id'] ?>)">Commander</button>
                                <?php else: ?>
                                    <button class="result-cmd-btn" disabled>Indisponible</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-results">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <h3>Aucun plat trouvé</h3>
                    <p>Essayez une autre recherche ou explorez nos catégories.</p>
                    <a href="index.php" class="back-link" style="margin-top: 20px;"> Retour à l'accueil</a>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="no-results">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <h3>Commencez votre recherche</h3>
                <p>Entrez le nom d'un plat ou un ingrédient ci-dessus.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="footerContainer">
        <div class="footer">
            <p>&copy; 2025 Restaurant Scolaire. Tous droits réservés.</p>
            <div class="footerLinks">
                <a href="#">Politique de confidentialité</a> |
                <a href="#">Conditions</a> |
                <a href="#">Contact</a>
            </div>
        </div>
    </footer>

    <script src="../js/utils.js"></script>
    <script src="../js/recherche.js"></script>
    <script>
        if (document.getElementById('popupNotification')) {
            initAutoClosePopup(3000);
        }
    </script>
</body>
</html>
