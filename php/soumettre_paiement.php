<?php
require 'config.php';

// Vérifier que l'utilisateur est connecté et est un parent
if (!isParent()) {
    redirect('connexion.php');
}

$parent_id = $_SESSION['user_id'];
$message_flash = getFlashMessage();

// Déterminer la facture du mois en cours
$date_actuelle = new DateTime();
$mois_actuel = $date_actuelle->format('Y-m');
$annee_actuelle = $date_actuelle->format('Y');
$mois_en_cours = $date_actuelle->format('m');

// Récupérer la facture du mois courant
$stmt = $pdo->prepare("
    SELECT * FROM factures 
    WHERE parent_id = ? 
    AND DATE_FORMAT(date_facture, '%Y-%m') = ?
    ORDER BY date_facture DESC
    LIMIT 1
");
$stmt->execute([$parent_id, $mois_actuel]);
$facture = $stmt->fetch();

// Récupérer les infos du parent
$stmt = $pdo->prepare("SELECT nom, prenom FROM parents WHERE id = ?");
$stmt->execute([$parent_id]);
$parent = $stmt->fetch();

// Traiter la soumission du formulaire
$erreur = null;
$succes = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification de la facture
    if (!$facture) {
        $erreur = "Aucune facture trouvée pour ce mois.";
    } elseif ($facture['statut'] !== 'en attente') {
        $erreur = "Cette facture ne peut pas être modifiée (statut: " . $facture['statut'] . ").";
    } elseif (!isset($_FILES['preuve_paiement']) || $_FILES['preuve_paiement']['error'] !== UPLOAD_ERR_OK) {
        $erreur = "Veuillez sélectionner un fichier valide.";
    } else {
        $fichier = $_FILES['preuve_paiement'];
        
        // Validation du type de fichier
        $types_acceptes = ['image/jpeg', 'image/png', 'application/pdf'];
        $type_mime = mime_content_type($fichier['tmp_name']);
        
        if (!in_array($type_mime, $types_acceptes)) {
            $erreur = "Type de fichier non accepté. Autorisés : JPG, PNG, PDF.";
        } elseif ($fichier['size'] > 2097152) { // 2MB en bytes
            $erreur = "Le fichier dépasse la taille maximale de 2MB.";
        } else {
            // Créer le dossier s'il n'existe pas
            $dossier_uploads = dirname(__FILE__) . '/../uploads/preuves';
            if (!is_dir($dossier_uploads)) {
                mkdir($dossier_uploads, 0755, true);
            }
            
            // Générer un nom de fichier unique
            $extension = pathinfo($fichier['name'], PATHINFO_EXTENSION);
            $timestamp = time();
            $nom_fichier = "preuve_facture_" . $parent_id . "_" . $timestamp . "." . $extension;
            $chemin_fichier = $dossier_uploads . '/' . $nom_fichier;
            
            // Déplacer le fichier
            if (move_uploaded_file($fichier['tmp_name'], $chemin_fichier)) {
                // Générer la référence de virement
                $ref_virement = "CANT-" . $mois_actuel . "-" . $parent_id;
                
                // Mettre à jour la facture dans la base de données
                $stmt = $pdo->prepare("
                    UPDATE factures 
                    SET statut = 'en_verification', 
                        ref_virement = ?, 
                        preuve_url = ?
                    WHERE id = ?
                ");
                
                $chemin_relatives = 'uploads/preuves/' . $nom_fichier;
                
                if ($stmt->execute([$ref_virement, $chemin_relatives, $facture['id']])) {
                    $succes = "Paiement soumis avec succès ! Votre facture est en attente de vérification.";
                    
                    // Rafraîchir les données de la facture
                    $stmt = $pdo->prepare("SELECT * FROM factures WHERE id = ?");
                    $stmt->execute([$facture['id']]);
                    $facture = $stmt->fetch();
                } else {
                    // Supprimer le fichier uploadé en cas d'erreur
                    unlink($chemin_fichier);
                    $erreur = "Erreur lors de la mise à jour de la facture.";
                }
            } else {
                $erreur = "Erreur lors de l'upload du fichier.";
            }
        }
    }
}

// Fonction pour obtenir la classe CSS du badge de statut
function get_badge_class($statut) {
    switch ($statut) {
        case 'en attente':
            return 'badge-rouge';
        case 'en_verification':
            return 'badge-orange';
        case 'payée':
            return 'badge-vert';
        case 'annulée':
            return 'badge-gris';
        default:
            return 'badge-gris';
    }
}

// Fonction pour afficher le label du statut
function get_label_statut($statut) {
    switch ($statut) {
        case 'en attente':
            return 'En attente';
        case 'en_verification':
            return 'En vérification';
        case 'payée':
            return 'Payée';
        case 'annulée':
            return 'Annulée';
        default:
            return $statut;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title style="color: white;">Soumettre un paiement - Restaurant Scolaire</title>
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
                <a href="parent_dashboard.php" class="nav-link">
                    <span>Dashboard</span>
                </a>
                <a href="soumettre_paiement.php" class="nav-link active">
                    <span>Paiements</span>
                </a>
                <div class="header-right">
                    <a href="deconnexion.php" class="btn btn-logout">
                        Déconnexion
                    </a>
                </div>
            </nav>
        </div>
    </div>

    <?php if ($message_flash): ?>
        <div class="popup-overlay" id="popupOverlay"></div>
        <div class="popup-notification <?= $message_flash['type'] ?>" id="popupNotification">
            <button class="close-btn" onclick="closePopup()">&times;</button>
            <p><?= htmlspecialchars($message_flash['message']) ?></p>
        </div>
    <?php endif; ?>

    <?php if ($succes): ?>
        <div class="popup-overlay" id="popupOverlay"></div>
        <div class="popup-notification success" id="popupNotification">
            <button class="close-btn" onclick="closePopup()">&times;</button>
            <p> <?= htmlspecialchars($succes) ?></p>
        </div>
    <?php endif; ?>

    <?php if ($erreur): ?>
        <div class="popup-overlay" id="popupOverlay"></div>
        <div class="popup-notification error" id="popupNotification">
            <button class="close-btn" onclick="closePopup()">&times;</button>
            <p> <?= htmlspecialchars($erreur) ?></p>
        </div>
    <?php endif; ?>

    <div style="max-width: 900px; margin: 40px auto; padding: 0 20px;">
        <div class="hero-header">
            <h1>Soumettre un paiement</h1>
            <p>Bienvenue <?= htmlspecialchars($parent['prenom'] ?? '') ?> <?= htmlspecialchars($parent['nom'] ?? '') ?></p>
        </div>

        <?php if ($facture): ?>
            <!-- Facture du mois -->
            <div class="white-card">
                <h2 class="header-section">Facture pour <?= date('F Y', strtotime($facture['date_facture'])) ?></h2>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 15px;">
                    <div class="stat-box">
                        <div class="stat-box-label">Montant Total</div>
                        <div class="stat-box-value">
                            <?= number_format($facture['montant_total'], 2, ',', ' ') ?> DH
                        </div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-box-label">Statut</div>
                        <div style="margin-top: 8px;">
                            <span class="badge <?php 
                                if ($facture['statut'] === 'en attente') echo 'badge-primary';
                                elseif ($facture['statut'] === 'en_verification') echo 'badge-primary';
                                elseif ($facture['statut'] === 'payée') echo 'badge-primary';
                                else echo 'badge-neutral';
                            ?>">
                                <?php 
                                    if ($facture['statut'] === 'en attente') echo ' En attente';
                                    elseif ($facture['statut'] === 'en_verification') echo ' En vérification';
                                    elseif ($facture['statut'] === 'payée') echo ' Payée';
                                    else echo '●' . ucfirst($facture['statut']);
                                ?>
                            </span>
                        </div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-box-label">Date</div>
                        <div style="font-size: 16px; font-weight: 600; color: var(--text-dark); margin-top: 8px;">
                            <?= date('d/m/Y', strtotime($facture['date_facture'])) ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Coordonnées bancaires -->
            <div class="white-card">
                <h2 class="header-section" style="margin-bottom: 20px;">Coordonnées bancaires</h2>
                <p style="color: #666; margin-bottom: 20px; font-size: 14px;">Effectuez votre virement en utilisant ces informations :</p>

                <div class="transfer-info">
                    <div class="transfer-info-row">
                        <span class="transfer-info-label">Banque :</span>
                        <span>CIH (Crédit Immobilier et Hôtelier)</span>
                    </div>
                    <div class="transfer-info-row">
                        <span class="transfer-info-label">Titulaire :</span>
                        <span>Cantine ENSA</span>
                    </div>
                    <div class="transfer-info-row">
                        <span class="transfer-info-label">RIB :</span>
                        <span>XXXXXXXXXXXXXXXXXX</span>
                    </div>
                    <div style="padding-top: 10px; border-top: 1px solid #ddd; margin-top: 10px; font-weight: 600; color: #6366f1;">
                        Référence : CANT-<?= htmlspecialchars($mois_actuel) ?>-<?= htmlspecialchars($parent_id) ?>
                    </div>
                </div>
            </div>

            <!-- Formulaire de soumission -->
            <?php if ($facture['statut'] === 'en attente'): ?>
                <div class="white-card">
                    <h2 class="header-section" style="margin-bottom: 20px;">Confirmer votre paiement</h2>
                    <p style="color: #666; margin-bottom: 25px; font-size: 14px;">Après virement, uploadez la preuve de paiement ci-dessous.</p>

                    <form method="POST" enctype="multipart/form-data">
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-weight: 600; color: var(--text-dark); margin-bottom: 10px; font-size: 14px;">Référence de virement</label>
                            <input type="text" value="CANT-<?= htmlspecialchars($mois_actuel) ?>-<?= htmlspecialchars($parent_id) ?>" readonly 
                                   style="width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 10px; background: #f8faff; font-family: 'Courier New', monospace; font-weight: 600;">
                            <small style="display: block; color: #999; font-size: 12px; margin-top: 8px;">Cette référence doit être mentionnée en libellé du virement</small>
                        </div>

                        <div style="margin-bottom: 25px;">
                            <label style="display: block; font-weight: 600; color: var(--text-dark); margin-bottom: 10px; font-size: 14px;">Preuve de paiement *</label>
                            <input type="file" name="preuve_paiement" accept=".jpg,.jpeg,.png,.pdf" required
                                   style="width: 100%; padding: 12px 15px; border: 2px dashed #ddd; border-radius: 10px; background: #f8faff; cursor: pointer;">
                            <small style="display: block; color: #999; font-size: 12px; margin-top: 8px;">JPG, PNG, PDF • Taille max: 2 MB</small>
                        </div>

                        <div style="display: flex; gap: 15px;">
                            <button type="submit" class="btn btnPrimary" style="flex: 1; border-radius: 12px; padding: 12px 25px; font-weight: 600;">
                                Soumettre le paiement
                            </button>
                            <a href="parent_dashboard.php" class="btn" style="flex: 1; background: #f0f2f5; color: #555; border-radius: 12px; padding: 12px 25px; text-align: center; text-decoration: none; font-weight: 600;">
                                Annuler
                            </a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div style="background: #f8faff; border-radius: 20px; padding: 30px; text-align: center; margin-bottom: 25px; border: 1px solid #ddd;">
                    <p style="color: #666; margin: 0;">
                        <?php 
                            if ($facture['statut'] === 'en_verification') echo ' Votre paiement est en cours de vérification.';
                            elseif ($facture['statut'] === 'payée') echo ' Votre paiement a été validé.';
                            else echo '● Cette facture ne peut pas être modifiée (' . $facture['statut'] . ').';
                        ?>
                    </p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div style="background: #fff; border-radius: 20px; padding: 60px 30px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.08); border: 1px solid #f0f0f0;">
                <div style="font-size: 48px; margin-bottom: 20px;">📄</div>
                <h2 style="color: #999; font-size: 20px; margin: 0 0 10px 0;">Aucune facture trouvée</h2>
                <p style="color: #999; margin: 0 0 20px 0;">Il n'y a pas de facture pour le mois en cours.</p>
                <a href="parent_dashboard.php" class="btn btnPrimary" style="display: inline-block; border-radius: 12px; padding: 10px 25px; text-decoration: none;">
                    Retourner au tableau de bord
                </a>
            </div>
        <?php endif; ?>
    </div>

    <div class="footerContainer">
        <div class="footer">
            <p>&copy; 2025 Restaurant Scolaire. Tous droits réservés.</p>
        </div>
    </div>

    <script src="../js/utils.js"></script>
    <script>
        if (document.getElementById('popupNotification')) {
            initAutoClosePopup(3000);
        }
    </script>
</body>
</html>
