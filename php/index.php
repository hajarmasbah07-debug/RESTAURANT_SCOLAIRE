<?php
require_once 'config.php';

// Récupérer tous les plats
$stmt = $pdo->query("SELECT p.*, c.nom as chef_nom, 
                     (SELECT AVG(note) FROM avis WHERE plat_id = p.id) as note_moyenne,
                     (SELECT COUNT(*) FROM avis WHERE plat_id = p.id) as nb_avis
                     FROM plats p 
                     LEFT JOIN chefs c ON p.chef_id = c.id
                     ORDER BY p.date_ajout DESC");
$plats = $stmt->fetchAll();

// Récupérer les catégories et organiser les plats
$stmt = $pdo->query("SELECT DISTINCT type_plat FROM plats ORDER BY type_plat");
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Organiser les plats par catégorie
$plats_par_categorie = [];
foreach ($plats as $plat) {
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
    <title>Restaurant Scolaire</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/index.css">
</head>
<body>
    <!-- Header -->
    <header class="headerContainer">
        <nav class="header">
            <?php displayLogo(); ?>
            <div class="headerLinks">
                <a href="index.php">Accueil</a>
                <?php if (isLoggedIn()): ?>
                    <?php if (isChef()): ?>
                        <a href="chef_dashboard.php">Dashboard Chef</a>
                    <?php else: ?>
                        <a href="parent_dashboard.php">Dashboard Parent</a>
                    <?php endif; ?>
                    <a href="deconnexion.php" class="btn">Déconnexion</a>
                <?php else: ?>
                    <a href="panier.php" style="position: relative; display: flex; align-items: center; gap: 8px;">
                           Panier
                        <?php
                        // Afficher le compteur depuis la session panier
                        $panier_count = 0;
                        if (isset($_SESSION['panier'])) {
                            foreach ($_SESSION['panier'] as $item) {
                                $panier_count += $item['quantite'];
                            }
                        }
                        if ($panier_count > 0):
                        ?>
                        <span style="background: #ef4444; color: white; border-radius: 50%; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700;">
                            <?= $panier_count ?>
                        </span>
                        <?php endif; ?>
                    </a>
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

    <!-- Landing Section -->
    <section class="landingPageContainer">
        <div class="landingPage">
            <div class="leftSide">
                <p class="welcome">Bienvenue au restaurant de l'école</p>
                <h1 class="slogan">Savourez nos délicieux plats</h1>
                <p class="description"> Une cuisine saine et équilibrée pour tous les élèves</p>
                <div class="searchBar">
                    <input type="text" id="searchInput" placeholder="Rechercher un plat..." aria-label="Recherche de plats">
                    <button class="btn searchBtn" onclick="rechercher()" aria-label="Bouton de recherche">Rechercher</button>
                </div>
            </div>
        </div>
    </section>

    <!-- Section Image Restaurant - Intro -->
    <section class="restaurant-image-section">
        <div class="restaurant-image-section-content">
            <h2>Nos plats populaires</h2>
            <p>Plats du jour</p>
        </div>
    </section>

    <!-- Menu du jour -->
    <section class="trendingContainer" id="trending">
        <div class="trendingGrid">
            <?php 
            $plats_populaires = array_slice($plats, 0, 6);
            foreach ($plats_populaires as $plat): 
                $prix_final = $plat['prix'] - ($plat['prix'] * $plat['remise'] / 100);
                $note_moyenne = round($plat['note_moyenne'] ?? 0);
            ?>
            <div class="card" onclick="window.location.href='detail_plat.php?id=<?= $plat['id'] ?>'" style="cursor: pointer;">
                <div class="cardImg">
                    <img src="../images/<?= htmlspecialchars($plat['image']) ?>" alt="<?= htmlspecialchars($plat['nom']) ?>">
                    <?php if ($plat['remise'] > 0): ?>
                        <span class="badge-remise">-<?= $plat['remise'] ?>%</span>
                    <?php endif; ?>
                </div>
                <div class="cardInfo">
                    <p class="genre"><?= htmlspecialchars($plat['type_plat']) ?></p>
                    <h3><?= htmlspecialchars($plat['nom']) ?></h3>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin: 8px 0;">
                        <p class="price" style="margin: 0;">
                            <?php if ($plat['remise'] > 0): ?>
                                <span style="text-decoration: line-through; color: #999;"><?= number_format($plat['prix'], 2) ?>DH</span>
                                <?= number_format($prix_final, 2) ?>DH
                            <?php else: ?>
                                <?= number_format($plat['prix'], 2) ?>DH
                            <?php endif; ?>
                        </p>
                        <?php if (!empty($plat['allergies'])): ?>
                            <div style="background: #dae2ff; color: white; padding: 6px 10px; border-radius: 8px; font-size: 12px; font-weight: 600; white-space: nowrap;">
                                  <?= htmlspecialchars($plat['allergies']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="stars">
                        <?php for ($i = 0; $i < 5; $i++): ?>
                            <?= $i < $note_moyenne ? '⭐' : '☆' ?>
                        <?php endfor; ?>
                        <?php if ($plat['nb_avis'] > 0): ?>
                            <span style="font-size: 12px; color: #777;">(<?= $plat['nb_avis'] ?>)</span>
                        <?php endif; ?>
                    </div>
                        <?php if ($plat['stock'] > 0): ?>
                        <p style="font-size: 12px; color: yellowgreen;">Disponible: <span id="stock-index-<?= $plat['id'] ?>"><?= $plat['stock'] ?></span></p>
                        <button class="btn buyBtn" onclick="event.stopPropagation(); ajouterAuPanier(<?= $plat['id'] ?>)">Commander</button>
                    <?php else: ?>
                        <p style="font-size: 12px; color: red;">Rupture de stock</p>
                        <button class="btn buyBtn" style="background: #ccc;" disabled>Indisponible</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Section Image Restaurant - Entre Sections -->
    <section class="restaurant-image-section">
        <div class="restaurant-image-section-content">
            <h2>Nos catégories</h2>
            <p>Types de plats</p>
        </div>
    </section>

    <!-- Catégories -->
    <section class="categoryContainer" id="categories">
        <div class="categories-interactive-grid">
            <?php foreach ($categories as $category): ?>
                <button class="category-btn-interactive <?= $first ? 'active' : '' ?>" onclick="showCategoryIndex('<?= str_replace(' ', '-', $category) ?>', this)">

                    <span class="title"><?= ucfirst($category) ?></span>
                    <span class="count"><?= count($plats_par_categorie[$category]) ?> plat<?= count($plats_par_categorie[$category]) > 1 ? '(s)' : '' ?></span>
                </button>
                <?php $first = false; ?>
            <?php endforeach; ?>
        </div>
        
        <!-- Affichage des plats par catégorie -->
        <div class="dishes-display-container">
            <?php foreach ($categories as $category): ?>
                <div id="dishes-<?= str_replace(' ', '-', $category) ?>" class="category-dishes" style="display: <?= $category === 'entrée' ? 'block' : 'none' ?>;">
                    <div class="dishes-grid-interactive">
                        <?php foreach ($plats_par_categorie[$category] as $plat): 
                            $prix_final = $plat['prix'] - ($plat['prix'] * $plat['remise'] / 100);
                            $note_moyenne = round($plat['note_moyenne'] ?? 0);
                        ?>
                            <div class="dish-card-interactive" onclick="window.location.href='detail_plat.php?id=<?= $plat['id'] ?>'">
                                <div class="dish-image">
                                    <img src="../images/<?= htmlspecialchars($plat['image']) ?>" alt="<?= htmlspecialchars($plat['nom']) ?>">
                                    <?php if ($plat['remise'] > 0): ?>
                                        <span class="dish-badge">-<?= $plat['remise'] ?>%</span>
                                    <?php endif; ?>
                                </div>
                                <div class="dish-content">
                                    <p class="dish-type"><?= strtoupper($plat['type_plat']) ?></p>
                                    <h4 class="dish-title"><?= htmlspecialchars($plat['nom']) ?></h4>
                                    <p class="dish-desc"><?= htmlspecialchars($plat['description'] ?? 'Aucune description') ?></p>
                                    
                                    <div class="dish-rating">
                                        <span class="stars">
                                            <?php for ($i = 0; $i < 5; $i++): ?>
                                                <?= $i < $note_moyenne ? '⭐' : '☆' ?>
                                            <?php endfor; ?>
                                        </span>
                                        <?php if ($plat['nb_avis'] > 0): ?>
                                            <span style="color: #777;">(<?= $plat['nb_avis'] ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="dish-price-stock">
                                        <span class="dish-price">
                                            <?php if ($plat['remise'] > 0): ?>
                                                <?= number_format($prix_final, 2, ',', ' ') ?>DH
                                            <?php else: ?>
                                                <?= number_format($plat['prix'], 2, ',', ' ') ?>DH
                                            <?php endif; ?>
                                        </span>
                                        <span class="dish-stock <?= $plat['stock'] > 0 ? 'available' : 'unavailable' ?>">
                                            <?= $plat['stock'] > 0 ? 'Stock: ' . $plat['stock'] : 'Rupture' ?>
                                        </span>
                                    </div>
                                    
                                    <?php if (!empty($plat['allergies'])): ?>
                                        <div style="background: #F5F5F5; padding: 8px 10px; border-radius: 8px; margin: 10px 0; font-size: 12px; color: #666; font-weight: 600;">
                                              Contient: <?= htmlspecialchars($plat['allergies']) ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($plat['stock'] > 0): ?>
                                        <button class="cmd-btn" onclick="event.stopPropagation(); ajouterAuPanier(<?= $plat['id'] ?>)">Commander</button>
                                    <?php else: ?>
                                        <button class="cmd-btn" disabled>Indisponible</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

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
    <script src="../js/index.js"></script>
    <script>
        if (document.getElementById('popupNotification')) {
            initAutoClosePopup(3000);
        }
    </script>
</body>
</html>