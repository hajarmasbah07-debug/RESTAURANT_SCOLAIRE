<?php
require '../config.php';

// Vérifier que l'utilisateur est connecté et est un admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../connexion.php');
    exit;
}

// Traiter les actions (Valider ou Rejeter)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    $facture_id = $_POST['facture_id'] ?? null;
    
    if (!$facture_id) {
        die("ID facture manquant");
    }
    
    if ($action === 'valider') {
        // Valider le paiement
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
        // Rejeter le paiement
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
    
    header('Location: valider_paiements.php');
    exit;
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

// Compter les paiements en attente
$nombre_en_attente = count($factures_en_attente);

// Message flash
$message_flash = getFlashMessage();

// Fonction pour afficher le statut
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
    <title>Valider les paiements</title>
    <link rel="stylesheet" href="../../css/valider_paiements.css">
</head>
<body>
    <div class="container">
        <a href="../admin_dashboard.php" class="link-back"> Dashboard Admin</a>
        
        <div class="header">
            <h1> Valider les paiements</h1>
            <div class="header-meta">
                <div class="meta-item">
                    <div class="label">Système</div>
                    <div class="value">Cantine ENSA</div>
                </div>
                <div class="meta-item">
                    <div class="label">En attente</div>
                    <div class="value"><?php echo $nombre_en_attente; ?></div>
                </div>
            </div>
        </div>
        
        <div class="counter">
            <div class="counter-value"><?php echo $nombre_en_attente; ?></div>
            <div class="counter-label">paiement<?php echo $nombre_en_attente > 1 ? 's' : ''; ?> en attente de validation</div>
        </div>
        
        <?php if ($message_flash): ?>
            <div class="message <?php echo $message_flash['type']; ?>">
                <?php echo htmlspecialchars($message_flash['message']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (count($factures_en_attente) > 0): ?>
            <div class="card">
                <div class="card-header">
                    <h3>Liste des paiements à vérifier</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Parent</th>
                                    <th>Montant</th>
                                    <th>Référence</th>
                                    <th>Preuve</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($factures_en_attente as $facture): ?>
                                    <tr>
                                        <td>
                                            <div class="parent-info">
                                                <div class="parent-name">
                                                    <?php echo htmlspecialchars($facture['prenom'] . ' ' . $facture['nom']); ?>
                                                </div>
                                                <div class="parent-email">
                                                    <?php echo htmlspecialchars($facture['email']); ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="montant">
                                                <?php echo number_format($facture['montant_total'], 2, ',', ' '); ?> €
                                            </div>
                                        </td>
                                        <td>
                                            <div class="ref-virement">
                                                <?php echo htmlspecialchars($facture['ref_virement'] ?? 'N/A'); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($facture['preuve_url']): ?>
                                                <a href="../../<?php echo htmlspecialchars($facture['preuve_url']); ?>" 
                                                   target="_blank" 
                                                   class="btn btn-info" 
                                                   style="text-decoration: none; text-align: center; display: inline-block;">
                                                    Voir
                                                </a>
                                            <?php else: ?>
                                                <span style="color: #999; font-size: 12px;">Pas de preuve</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo date('d/m/Y H:i', strtotime($facture['date_facture'])); ?>
                                        </td>
                                        <td>
                                            <div class="actions">
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="valider">
                                                    <input type="hidden" name="facture_id" value="<?php echo $facture['id']; ?>">
                                                    <button type="submit" class="btn btn-success" onclick="return confirm('Êtes-vous sûr de valider ce paiement ?')">
                                                        Valider
                                                    </button>
                                                </form>
                                                
                                                <button type="button" 
                                                        class="btn btn-danger"
                                                        onclick="openRejectModal(<?php echo $facture['id']; ?>)">
                                                    Rejeter
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="empty-state">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <h3>Aucun paiement en attente</h3>
                    <p>Tous les paiements ont été traités.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Modal pour rejeter un paiement -->
    <div class="modal" id="rejectModal">
        <div class="modal-content">
            <div class="modal-header">Rejeter ce paiement</div>
            
            <form method="POST" id="rejectForm">
                <input type="hidden" name="action" value="rejeter">
                <input type="hidden" name="facture_id" id="rejectFactureId">
                
                <div class="modal-body">
                    <div style="margin-bottom: 15px; color: #666; font-size: 14px;">
                        Veuillez indiquer la raison du rejet (ce message sera visible par le parent) :
                    </div>
                    <textarea 
                        name="commentaire_admin" 
                        placeholder="Ex: La preuve de paiement n'est pas lisible, veuillez renvoyer un document plus clair..."
                        required
                    ></textarea>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-cancel" onclick="closeRejectModal()">
                        Annuler
                    </button>
                    <button type="submit" class="btn btn-danger">
                        Rejeter
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/utils.js"></script>
</body>
</html>
