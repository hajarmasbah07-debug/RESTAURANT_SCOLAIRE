<?php
require_once 'config.php';

$plat_id = intval($_GET['id'] ?? 0);

if (!$plat_id) {
    redirect('index.php');
}

// Récupérer les infos du plat
$stmt = $pdo->prepare("
    SELECT p.*, c.nom as chef_nom,
           (SELECT AVG(note) FROM avis WHERE plat_id = p.id) as note_moyenne,
           (SELECT COUNT(*) FROM avis WHERE plat_id = p.id) as nb_avis
    FROM plats p
    LEFT JOIN chefs c ON p.chef_id = c.id
    WHERE p.id = ?
");
$stmt->execute([$plat_id]);
$plat = $stmt->fetch();

if (!$plat) {
    redirect('index.php');
}

// Récupérer tous les avis
$stmt = $pdo->prepare("
    SELECT a.*, e.nom, e.prenom
    FROM avis a
    LEFT JOIN eleves e ON a.user_id = e.id
    WHERE a.plat_id = ?
    ORDER BY a.date_avis DESC
");
$stmt->execute([$plat_id]);
$avis_list = $stmt->fetchAll();

// Traiter l'ajout d'un avis
$message_avis = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_avis'])) {
    $note = intval($_POST['note'] ?? 0);
    $commentaire = trim($_POST['commentaire'] ?? '');
    $mot_de_passe_input = trim($_POST['mot_de_passe'] ?? '');
    
    // Vérifier que le mot de passe élève est fourni
    if (empty($mot_de_passe_input)) {
        $message_avis = 'Erreur: Veuillez entrer votre mot de passe';
    } else if ($note < 1 || $note > 5) {
        $message_avis = 'Erreur: Veuillez sélectionner une évaluation';
    } else {
        // Vérifier que le mot de passe élève existe
        $stmt_check = $pdo->prepare("SELECT id FROM eleves WHERE mot_de_passe = ?");
        $stmt_check->execute([$mot_de_passe_input]);
        $eleve_existe = $stmt_check->fetch();
        
        if (!$eleve_existe) {
            $message_avis = 'Erreur: Mot de passe incorrect';
        } else {
            // Vérifier si un avis existe déjà pour cet élève/plat
            $stmt_check_avis = $pdo->prepare("
                SELECT id FROM avis 
                WHERE user_id = ? AND plat_id = ?
            ");
            $stmt_check_avis->execute([$eleve_existe['id'], $plat_id]);
            $avis_existant = $stmt_check_avis->fetch();
            
            if ($avis_existant) {
                // Mettre à jour l'avis existant
                $stmt = $pdo->prepare("
                    UPDATE avis 
                    SET note = ?, commentaire = ?, date_avis = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$note, $commentaire, $avis_existant['id']]);
                $message_avis = 'Votre avis a été mis à jour ! ';
            } else {
                // Insérer un nouvel avis
                $stmt = $pdo->prepare("
                    INSERT INTO avis (user_id, plat_id, note, commentaire, date_avis)
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$eleve_existe['id'], $plat_id, $note, $commentaire]);
                $message_avis = 'Merci pour votre avis ! ';
            }
            
            // Rafraîchir les données
            $stmt = $pdo->prepare("
                SELECT AVG(note) as note_moyenne, COUNT(*) as nb_avis
                FROM avis WHERE plat_id = ?
            ");
            $stmt->execute([$plat_id]);
            $stats = $stmt->fetch();
            $plat['note_moyenne'] = $stats['note_moyenne'];
            $plat['nb_avis'] = $stats['nb_avis'];
            
            // Rafraîchir les avis
            $stmt = $pdo->prepare("
                SELECT a.*, e.nom, e.prenom
                FROM avis a
                LEFT JOIN eleves e ON a.user_id = e.id
                WHERE a.plat_id = ?
                ORDER BY a.date_avis DESC
            ");
            $stmt->execute([$plat_id]);
            $avis_list = $stmt->fetchAll();
        }
    }
}

$prix_final = $plat['prix'] - ($plat['prix'] * $plat['remise'] / 100);
$note_moyenne = round($plat['note_moyenne'] ?? 0);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($plat['nom']) ?> - Restaurant Scolaire</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/detail_plat.css">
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
                        <a href="panier.php">Mon Panier</a>
                        <a href="profil.php">Mon Profil</a>
                    <?php endif; ?>
                    <a href="deconnexion.php" class="btn">Déconnexion</a>
                <?php else: ?>
                    <a href="connexion.php" class="btn">Connexion</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <!-- Detail Section -->
    <div class="detail-hero">
        <div class="detail-image">
            <img src="../images/<?= htmlspecialchars($plat['image']) ?>" alt="<?= htmlspecialchars($plat['nom']) ?>">
            <?php if ($plat['remise'] > 0): ?>
                <span class="detail-badge">-<?= $plat['remise'] ?>%</span>
            <?php endif; ?>
        </div>

        <div class="detail-info">
            <span class="detail-type"><?= strtoupper($plat['type_plat']) ?></span>
            <h1 class="detail-title"><?= htmlspecialchars($plat['nom']) ?></h1>

            <div class="detail-rating">
                <span class="stars">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <?= $i < $note_moyenne ? '⭐' : '☆' ?>
                    <?php endfor; ?>
                </span>
                <span class="count">
                    <?php if ($plat['nb_avis'] > 0): ?>
                        <?= round($plat['note_moyenne'], 1) ?> (<?= $plat['nb_avis'] ?> avis)
                    <?php else: ?>
                        Pas encore d'avis
                    <?php endif; ?>
                </span>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin: 1.5rem 0;">
                <div class="detail-price">
                    <?php if ($plat['remise'] > 0): ?>
                        <span style="text-decoration: line-through; color: #999; font-size: 20px;"><?= number_format($plat['prix'], 2, ',', ' ') ?>DH</span><br>
                        <?= number_format($prix_final, 2, ',', ' ') ?>DH
                    <?php else: ?>
                        <?= number_format($plat['prix'], 2, ',', ' ') ?>DH
                    <?php endif; ?>
                </div>

                <div class="detail-stock <?= $plat['stock'] > 0 ? '' : 'unavailable' ?>">
                    <?php if ($plat['stock'] > 0): ?>
                        Stock disponible : <span id="stock-detail-<?= $plat['id'] ?>"><?= $plat['stock'] ?></span> portion<?= $plat['stock'] > 1 ? 's' : '' ?>
                    <?php else: ?>
                        Rupture de stock
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="detail-ingredients">
                <h3>  Ingrédients</h3>
                <p><?= nl2br(htmlspecialchars($plat['ingredients'] ?? 'Non spécifiés')) ?></p>
            </div>

            <div class="detail">
                <strong>  Description :</strong><br>
                <?= htmlspecialchars($plat['description'] ?? 'Aucune description disponible') ?>
            </div>

            <?php if (!empty($plat['allergies'])): ?>
                <div class="detail">
                    <strong >  Contient des allergènes :</strong><br>
                    <span style="color: #54524c; font-size: 14px;"><?= htmlspecialchars($plat['allergies']) ?></span>
                </div>
            <?php endif; ?>

            <div class="detail-actions">
                <button class="detail-actions button btn-back" onclick="window.history.back()"> Retour</button>
                <?php if ($plat['stock'] > 0): ?>
                    <button class="detail-actions button btn-commander" onclick="ajouterAuPanier(<?= $plat['id'] ?>)">   Commander</button>
                <?php else: ?>
                    <button class="detail-actions button btn-commander" disabled>Indisponible</button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Reviews Section -->
    <div class="reviews-section">
        <div class="reviews-header">
            <h2> Avis & Évaluations</h2>
        </div>

        <?php if ($message_avis): ?>
            <div class="message-success <?= strpos($message_avis, 'Erreur') !== false ? 'error' : '' ?>">
                <?= $message_avis ?>
            </div>
        <?php endif; ?>

        <!-- Review Form -->
        <form method="POST" class="review-form">
            <h3>Donnez votre avis</h3>

            <div class="form-group">
                <label for="mot_de_passe">Votre mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" placeholder="Entrez votre mot de passe" required>
            </div>

            <div class="form-group">
                <label>Votre évaluation</label>
                <div class="rating-input">
                    <div class="star-rating">
                        <input type="radio" id="star5" name="note" value="5" required/><label for="star5" title="Excellent">5 étoiles</label>
                        <input type="radio" id="star4" name="note" value="4" /><label for="star4" title="Très bien">4 étoiles</label>
                        <input type="radio" id="star3" name="note" value="3" /><label for="star3" title="Bien">3 étoiles</label>
                        <input type="radio" id="star2" name="note" value="2" /><label for="star2" title="Moyen">2 étoiles</label>
                        <input type="radio" id="star1" name="note" value="1" /><label for="star1" title="Mauvais">1 étoile</label>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="commentaire">Votre avis (optionnel)</label>
                <textarea id="commentaire" name="commentaire" placeholder="Partagez votre expérience avec ce plat..."></textarea>
            </div>

            <button type="submit" name="ajouter_avis" class="form-submit">Soumettre votre avis</button>
        </form>

        <!-- Reviews List -->
        <div class="reviews-list">
            <?php if (!empty($avis_list)): ?>
                <?php foreach ($avis_list as $avis): ?>
                    <div class="review-card">
                        <div class="review-header">
                            <div class="review-author">
                                <?= htmlspecialchars($avis['nom'] ?? 'Anonyme') ?> <?= htmlspecialchars($avis['prenom'] ?? '') ?>
                            </div>
                            <div class="review-date">
                                <?= date('d/m/Y', strtotime($avis['date_avis'])) ?>
                            </div>
                        </div>
                        <div class="review-rating">
                            <?php for ($i = 0; $i < 5; $i++): ?>
                                <?= $i < $avis['note'] ? '⭐' : '☆' ?>
                            <?php endfor; ?>
                        </div>
                        <?php if ($avis['commentaire']): ?>
                            <div class="review-comment">
                                <?= htmlspecialchars($avis['commentaire']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-reviews">
                    <p> Aucun avis pour le moment. Soyez le premier à donner votre avis !</p>
                </div>
            <?php endif; ?>
        </div>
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

    <script src="../js/detail_plat.js"></script>
</body>
</html>
