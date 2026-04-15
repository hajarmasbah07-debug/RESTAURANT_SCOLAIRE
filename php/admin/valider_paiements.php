<?php
require '../config.php';

// Vérifier que l'utilisateur est connecté et est un admin
if (!isAdmin()) {
    redirect('connexion.php');
}

// ============ GÉNÉRATION DE FACTURES ============
$message_generation = null;
$type_message_generation = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generer_factures'])) {
    $mois = $_POST['mois'] ?? date('Y-m', strtotime('first day of last month'));
    $date_debut = $mois . '-01';
    
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as nb 
            FROM factures 
            WHERE DATE_FORMAT(date_facture, '%Y-%m') = DATE_FORMAT(?, '%Y-%m')
        ");
        $stmt->execute([$date_debut]);
        $factures_existantes = $stmt->fetch()['nb'];
        
        if ($factures_existantes > 0) {
            $message_generation = "Les factures pour ce mois existent déjà !";
            $type_message_generation = "error";
        } else {
            $stmt = $pdo->query("SELECT id FROM parents");
            $parents = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $factures_creees = 0;
            
            foreach ($parents as $parent_id) {
                $stmt = $pdo->prepare("SELECT id FROM eleves WHERE parent_id = ?");
                $stmt->execute([$parent_id]);
                $enfants = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                if (empty($enfants)) continue;
                
                $placeholders = implode(',', array_fill(0, count($enfants), '?'));
                $stmt = $pdo->prepare("
                    SELECT COALESCE(SUM(montant_total), 0) as montant_total
                    FROM commandes 
                    WHERE user_id IN ($placeholders)
                    AND DATE_FORMAT(date_commande, '%Y-%m') = ?
                ");
                
                $params = array_merge($enfants, [$mois]);
                $stmt->execute($params);
                $montant_total = $stmt->fetch()['montant_total'];
                
                if ($montant_total > 0) {
                    $stmt = $pdo->prepare("
                        INSERT INTO factures (parent_id, montant_total, date_facture, statut)
                        VALUES (?, ?, ?, 'en attente')
                    ");
                    
                    if ($stmt->execute([$parent_id, $montant_total, $date_debut])) {
                        $factures_creees++;
                    }
                }
            }
            
            $message_generation = "$factures_creees facture(s) générée(s) avec succès pour " . date('F Y', strtotime($date_debut));
            $type_message_generation = "success";
        }
    } catch (Exception $e) {
        $message_generation = "Erreur: " . $e->getMessage();
        $type_message_generation = "error";
    }
}

// Récupérer les mois disponibles pour génération
$stmt = $pdo->query("SELECT DISTINCT DATE_FORMAT(date_commande, '%Y-%m') as mois FROM commandes ORDER BY mois DESC");
$mois_disponibles = $stmt->fetchAll(PDO::FETCH_COLUMN);

// ============ VALIDATION PAIEMENTS ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['action']) && ($_POST['action'] === 'valider' || $_POST['action'] === 'rejeter'))) {
    $action = $_POST['action'] ?? null;
    $facture_id = $_POST['facture_id'] ?? null;
    
    if (!$facture_id) {
        die("ID facture manquant");
    }
    
    if ($action === 'valider') {
        $stmt = $pdo->prepare("
            UPDATE factures 
            SET statut = 'payée', 
                date_paiement = NOW()
            WHERE id = ?
        ");
        
        if ($stmt->execute([$facture_id])) {
            setFlashMessage("Paiement validé avec succès.", "success");
        } else {
            setFlashMessage("Erreur lors de la validation du paiement.", "error");
        }
    } 
    elseif ($action === 'rejeter') {
        $commentaire = $_POST['commentaire_admin'] ?? '';
        
        if (empty($commentaire)) {
            setFlashMessage("Le commentaire est obligatoire pour rejeter un paiement.", "error");
        } else {
            $stmt = $pdo->prepare("
                UPDATE factures 
                SET statut = 'en attente', 
                    commentaire_admin = ?
                WHERE id = ?
            ");
            
            if ($stmt->execute([$commentaire, $facture_id])) {
                setFlashMessage("Paiement rejeté. Le parent a été notifié.", "success");
            } else {
                setFlashMessage("Erreur lors du rejet du paiement.", "error");
            }
        }
    }
    
    redirect('valider_paiements.php');
}

// Récupérer toutes les factures en attente de vérification
$stmt = $pdo->prepare("
    SELECT f.*, p.nom, p.prenom, p.email 
    FROM factures f
    JOIN parents p ON f.parent_id = p.id
    WHERE f.statut = 'en_verification'
    ORDER BY f.date_facture ASC
");
$stmt->execute();
$factures_en_attente = $stmt->fetchAll();

$nombre_en_attente = count($factures_en_attente);

$stmt = $pdo->query("SELECT COUNT(*) as nb FROM factures WHERE statut = 'payée'");
$nombre_payes = $stmt->fetch()['nb'] ?? 0;

$message_flash = getFlashMessage();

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
    <title>Valider les Paiements - Administration</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/admin_parents.css">
</head>
<body>
    <div class="headerContainer">
        <div class="header">
            <?php displayLogo(); ?>
            <div class="headerLinks">
                <a href="../admin_dashboard.php">Dashboard</a>
                <a href="../admin_parents.php">Parents</a>
                <a href="../admin_eleves.php">Élèves</a>
                <a href="valider_paiements.php" class="active">Paiements</a>
                <a href="../deconnexion.php" class="btn">Déconnexion</a>
            </div>
        </div>
    </div>

    <?php if ($message_flash): ?>
        <div class="popup-overlay" id="popupOverlay"></div>
        <div class="popup-notification <?= $message_flash['type'] ?>" id="popupNotification">
            <button class="close-btn" onclick="closePopup()">&times;</button>
            <p><?= htmlspecialchars($message_flash['message']) ?></p>
        </div>
    <?php endif; ?>

    <?php if ($message_generation): ?>
        <div class="popup-overlay" id="popupOverlay"></div>
        <div class="popup-notification <?= $type_message_generation ?>" id="popupNotification">
            <button class="close-btn" onclick="closePopup()">&times;</button>
            <p><?php 
                if ($type_message_generation === 'success') echo ' ';
                else echo '✗ ';
                echo htmlspecialchars($message_generation); 
            ?></p>
        </div>
    <?php endif; ?>

    <div class="admin-container">
        <div class="page-header">
            <div>
                <h1 style="margin: 0; color: var(--text-dark); font-size: 28px;">Gestion des Factures et Paiements</h1>
                <p style="margin: 5px 0 0 0; color: #777;">Générez les factures et validez les paiements</p>
            </div>
        </div>

        <!-- TAB BUTTONS -->
        <div style="display: flex; gap: 10px; margin-bottom: 30px; border-bottom: 2px solid #f0f0f0;">
            <button onclick="switchTab('validation')" id="tabBtn_validation" class="tab-button active" style="padding: 15px 25px; background: none; border: none; border-bottom: 3px solid #6366f1; color: #6366f1; font-weight: 600; cursor: pointer; font-size: 14px;">
                 Valider les Paiements
            </button>
            <button onclick="switchTab('generation')" id="tabBtn_generation" class="tab-button" style="padding: 15px 25px; background: none; border: none; border-bottom: 3px solid transparent; color: #999; font-weight: 600; cursor: pointer; font-size: 14px;">
                Générer les Factures
            </button>
        </div>

        <!-- TAB 1: VALIDATION PAIEMENTS -->
        <div id="tab_validation" class="tab-content active">
            <h2 style="margin: 40px 0 30px 0; color: var(--text-dark); font-weight: 700; display: flex; align-items: center; gap: 10px;">
                <span style="width: 8px; height: 30px; background: linear-gradient(135deg, #F0F0F0, #E0E0E0); border-radius: 4px; display: inline-block;"></span>
                Statistiques des Paiements
            </h2>

            <div class="admin-stat-container" style="margin-bottom: 30px;">
                <div class="admin-stat-card">
                    <div>
                        <h3 style="margin: 0; font-size: 14px; color: #777; font-weight: 500;">En attente de validation</h3>
                        <p style="margin: 5px 0 0 0; font-size: 32px; font-weight: 800; color: #c5d0fa;"><?= $nombre_en_attente ?></p>
                    </div>
                    <div style="font-size: 12px; color: #999; margin-top: 8px;">Preuves reçues</div>
                </div>
                <div class="admin-stat-card">
                    <div>
                        <h3 style="margin: 0; font-size: 14px; color: #777; font-weight: 500;">Paiements validés</h3>
                        <p style="margin: 5px 0 0 0; font-size: 32px; font-weight: 800; color: #c5d0fa;"><?= $nombre_payes ?></p>
                    </div>
                    <div style="font-size: 12px; color: #999; margin-top: 8px;">Confirmés</div>
                </div>
            </div>

        <?php if (count($factures_en_attente) > 0): ?>

            <!-- Liste des paiements -->
            <div class="data-table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Parent</th>
                            <th style="text-align: center;">Montant</th>
                            <th>Référence</th>
                            <th style="text-align: center;">Preuve</th>
                            <th>Date</th>
                            <th style="text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($factures_en_attente as $facture): ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 700; font-size: 16px;"><?= htmlspecialchars($facture['prenom'] . ' ' . $facture['nom']) ?></div>
                                    <div style="font-size: 12px; color: #999; margin-top: 4px;"><?= htmlspecialchars($facture['email']) ?></div>
                                </td>
                                <td style="text-align: center;">
                                    <div style="font-size: 18px; font-weight: 700; color: #16a34a;">
                                        <?= number_format($facture['montant_total'], 2, ',', ' ') ?> DH
                                    </div>
                                </td>
                                <td>
                                    <div style="background: #f8faff; padding: 8px 12px; border-radius: 8px; font-family: 'Courier New', monospace; font-size: 12px; font-weight: 600; border-left: 3px solid #6366f1;">
                                        <?= htmlspecialchars($facture['ref_virement'] ?? 'N/A') ?>
                                    </div>
                                </td>
                                <td style="text-align: center;">
                                    <?php if ($facture['preuve_url']): ?>
                                        <a href="../../<?= htmlspecialchars($facture['preuve_url']) ?>" target="_blank" class="action-button btn-edit" style="text-decoration: none;">
                                            Voir
                                        </a>
                                    <?php else: ?>
                                        <span style="color: #999; font-size: 12px;">Pas de preuve</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= date('d/m/Y H:i', strtotime($facture['date_facture'])) ?>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: flex; justify-content: center; gap: 8px;">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="valider">
                                            <input type="hidden" name="facture_id" value="<?= $facture['id'] ?>">
                                            <button type="submit" class="action-button" style="background: #16a34a; color: white; padding: 8px 14px; font-size: 12px; font-weight: 600; border: none; border-radius: 8px; cursor: pointer;" onclick="return confirm('Valider ce paiement ?')">
                                                 Valider
                                            </button>
                                        </form>
                                        <button type="button" class="action-button btn-delete" style="padding: 8px 14px; font-size: 12px;" onclick="openRejectModal(<?= $facture['id'] ?>)">
                                             Rejeter
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div style="background: #fff; border-radius: 24px; padding: 80px 40px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid #f0f0f0;">
                <div style="font-size: 64px; margin-bottom: 20px;"></div>
                <h2 style="color: #666; font-size: 24px; margin: 0 0 10px 0;">Aucun paiement en attente</h2>
                <p style="color: #999; margin: 0;">Tous les paiements ont été traités avec succès.</p>
            </div>
        <?php endif; ?>
        </div>

        <!-- TAB 2: GÉNÉRATION FACTURES -->
        <div id="tab_generation" class="tab-content" style="display: none;">
            <h2 style="margin: 40px 0 30px 0; color: var(--text-dark); font-weight: 700; display: flex; align-items: center; gap: 10px;">
                <span style="width: 8px; height: 30px; background: linear-gradient(135deg, #F0F0F0, #E0E0E0); border-radius: 4px; display: inline-block;"></span>
                Générer les Factures Mensuelles
            </h2>

            <div style="background: #fff; border-radius: 20px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); border: 1px solid #f0f0f0;">
                <h3 style="margin: 0 0 20px 0; color: var(--text-dark); font-size: 16px; font-weight: 700;">Configuration de génération</h3>

                <form method="POST">
                    <div style="margin-bottom: 25px;">
                        <label style="display: block; font-weight: 600; color: var(--text-dark); margin-bottom: 10px; font-size: 14px;">
                            Sélectionnez le mois *
                        </label>
                        <select name="mois" required style="width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 10px; font-size: 14px;">
                            <option value="">-- Choisir un mois --</option>
                            <?php 
                            $mois_courant = date('Y-m', strtotime('first day of last month'));
                            foreach ($mois_disponibles as $mois): 
                            ?>
                                <option value="<?= $mois ?>" <?= $mois === $mois_courant ? 'selected' : '' ?>>
                                    <?= date('F Y', strtotime($mois . '-01')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small style="display: block; color: #999; font-size: 12px; margin-top: 8px;">Les factures seront créées pour tous les parents ayant des enfants avec des commandes ce mois-ci</small>
                    </div>
                     <div style="display: flex; gap: 15px;">
                        <button type="submit" name="generer_factures" class="btn btnPrimary" style="flex: 1; border-radius: 12px; padding: 12px 25px; font-weight: 600;">
                            Générer les Factures
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de rejet -->
    <div id="rejectModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); backdrop-filter: blur(5px); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 30px; padding: 45px; max-width: 500px; width: 90%; box-shadow: 0 25px 80px rgba(0,0,0,0.2);">
            <h2 style="margin: 0 0 10px 0; color: var(--text-dark);">Rejeter ce paiement</h2>
            <p style="margin: 0 0 25px 0; color: #777; font-size: 15px;">Veuillez indiquer la raison du rejet</p>

            <form method="POST" id="rejectForm">
                <input type="hidden" name="action" value="rejeter">
                <input type="hidden" name="facture_id" id="rejectFactureId">

                <textarea name="commentaire_admin" placeholder="Ex: La preuve n'est pas lisible, veuillez renvoyer..." 
                          style="width: 100%; min-height: 120px; padding: 12px 15px; border: 1px solid #ddd; border-radius: 12px; font-family: inherit; font-size: 14px; resize: vertical;" required></textarea>

                <div style="display: flex; gap: 15px; margin-top: 25px;">
                    <button type="button" onclick="closeRejectModal()" class="btn" style="background: #f0f2f5; color: #555; flex: 1; border-radius: 12px; border: none;">
                        Annuler
                    </button>
                    <button type="submit" class="btn btnPrimary" style="flex: 1; border-radius: 12px; background: #ef4444; border: none;">
                        Rejeter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="footerContainer">
        <div class="footer">
            <p>&copy; 2025 Restaurant Scolaire. Tous droits réservés.</p>
        </div>
    </div>

    <script src="../../js/utils.js"></script>
    <script>
        initAutoClosePopup(3000);

        // TAB SWITCHING
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.style.display = 'none';
            });

            // Remove active class from buttons
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.classList.remove('active');
                btn.style.borderBottomColor = 'transparent';
                btn.style.color = '#999';
            });

            // Show selected tab
            document.getElementById('tab_' + tabName).style.display = 'block';

            // Activate button
            document.getElementById('tabBtn_' + tabName).classList.add('active');
            document.getElementById('tabBtn_' + tabName).style.borderBottomColor = '#6366f1';
            document.getElementById('tabBtn_' + tabName).style.color = '#6366f1';
        }


    </script>
</body>
</html>
