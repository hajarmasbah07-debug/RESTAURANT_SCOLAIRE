<?php
require_once 'config.php';

if (!isAdmin()) {
    redirect('connexion.php');
}

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'ajouter') {
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $mot_de_passe = $_POST['mot_de_passe'] ?? '';
        
        if (empty($nom) || empty($prenom) || empty($email) || empty($mot_de_passe)) {
            setFlashMessage('Tous les champs sont obligatoires', 'error');
        } else {
            $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
            try {
                $stmt = $pdo->prepare("INSERT INTO parents (nom, prenom, email, telephone, mot_de_passe) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$nom, $prenom, $email, $telephone, $hash]);
                setFlashMessage("Parent {$prenom} {$nom} ajouté avec succès", 'success');
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    setFlashMessage('Cet email existe déjà', 'error');
                } else {
                    setFlashMessage('Erreur lors de l\'ajout', 'error');
                }
            }
        }
        redirect('admin_parents.php');
        
    } elseif ($action === 'modifier') {
        $id = intval($_POST['id'] ?? 0);
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        
        if ($id > 0 && !empty($nom) && !empty($prenom) && !empty($email)) {
            try {
                $stmt = $pdo->prepare("UPDATE parents SET nom = ?, prenom = ?, email = ?, telephone = ? WHERE id = ?");
                $stmt->execute([$nom, $prenom, $email, $telephone, $id]);
                setFlashMessage("Parent modifié avec succès", 'success');
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    setFlashMessage('Cet email existe déjà', 'error');
                } else {
                    setFlashMessage('Erreur lors de la modification', 'error');
                }
            }
        }
        redirect('admin_parents.php');
        
    } elseif ($action === 'reset_password') {
        $id = intval($_POST['id'] ?? 0);
        $nouveau_mdp = $_POST['nouveau_mdp'] ?? '';
        
        if ($id > 0 && !empty($nouveau_mdp)) {
            $hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE parents SET mot_de_passe = ? WHERE id = ?");
            $stmt->execute([$hash, $id]);
            setFlashMessage("Mot de passe réinitialisé avec succès", 'success');
        }
        redirect('admin_parents.php');
        
    } elseif ($action === 'supprimer') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM parents WHERE id = ?");
            $stmt->execute([$id]);
            setFlashMessage("Parent supprimé avec succès", 'success');
        }
        redirect('admin_parents.php');
    }
}

// Récupérer tous les parents avec statut de paiement
$stmt = $pdo->query("SELECT p.*, 
                     COUNT(DISTINCT e.id) as nb_enfants,
                     COUNT(DISTINCT CASE WHEN f.statut = 'payée' THEN f.id END) as factures_payees,
                     COUNT(DISTINCT CASE WHEN f.statut IN ('en attente', 'en_verification') THEN f.id END) as factures_en_attente,
                     COUNT(DISTINCT f.id) as total_factures
                     FROM parents p 
                     LEFT JOIN eleves e ON e.parent_id = p.id 
                     LEFT JOIN factures f ON f.parent_id = p.id
                     GROUP BY p.id 
                     ORDER BY p.nom, p.prenom");
$parents = $stmt->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Parents - Administration</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin_parents.css">
</head>
<body>
    <div class="headerContainer">
        <div class="header">
            <?php displayLogo(); ?>
            <div class="headerLinks">
                <a href="admin_dashboard.php">Dashboard</a>
                <a href="admin_parents.php" class="active">Parents</a>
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

    <div class="admin-container">
        <div class="page-header">
            <div>
                <h1 class="page-title">Gestion des Parents</h1>
                <p style="margin: 5px 0 0 0; color: #777;"><?= count($parents) ?> comptes parents enregistrés</p>
            </div>
            <button class="btn btnPrimary" onclick="showAddModal()" style="border-radius: 15px; padding: 12px 25px;">
                + Nouveau Parent
            </button>
        </div>

        <!-- Liste des parents -->
        <div class="data-table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Identité</th>
                        <th>Coordonnées</th>
                        <th style="text-align: center;">Famille</th>
                        <th style="text-align: center;">Paiements</th>
                        <th style="text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($parents)): ?>
                        <tr>
                            <td colspan="5" style="padding: 60px; text-align: center; color: #999;">
                                <div style="font-size: 50px; margin-bottom: 15px;">🔍</div>
                                Aucun parent trouvé dans la base de données.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($parents as $parent): ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 700; font-size: 16px;"><?= htmlspecialchars($parent['nom']) ?> <?= htmlspecialchars($parent['prenom']) ?></div>
                                    <div style="font-size: 12px; color: #999; margin-top: 4px;">ID: #<?= $parent['id'] ?></div>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 5px;">
                                        <span> </span> <?= htmlspecialchars($parent['email']) ?>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 8px; color: #666; font-size: 14px;">
                                        <span> </span> <?= htmlspecialchars($parent['telephone'] ?: 'Non renseigné') ?>
                                    </div>
                                </td>
                                <td style="text-align: center;">
                                    <span class="badge badge-primary">
                                        <?= $parent['nb_enfants'] ?> enfant<?= $parent['nb_enfants'] > 1 ? 's' : '' ?>
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <?php 
                                        $total_factures = $parent['total_factures'];
                                        $factures_payees = $parent['factures_payees'];
                                        $factures_en_attente = $parent['factures_en_attente'];
                                        
                                        if ($total_factures == 0): 
                                    ?>
                                        <span class="badge badge-neutral" title="Aucune facture">
                                             Aucune facture
                                        </span>
                                    <?php elseif ($factures_en_attente == 0 && $factures_payees > 0): ?>
                                        <span class="badge badge-primary" title="Toutes les factures payées">
                                             <?= $factures_payees ?> payée<?= $factures_payees > 1 ? 's' : '' ?>
                                        </span>
                                    <?php else: ?>
                                        <div style="display: flex; flex-direction: column; gap: 4px; align-items: center;">
                                            <?php if ($factures_payees > 0 || $factures_en_attente > 0): ?>
                                                <span class="badge badge-primary" title="Factures payées et non payee">
                                                     <?= $factures_payees ?> payée<?= $factures_payees > 1 ? 's' : '' ?> et <?= $factures_en_attente ?> en attente
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: flex; justify-content: center; gap: 10px;">
                                        <button class="action-button btn-edit" title="Modifier" onclick='editParent(<?= json_encode($parent) ?>)'>
                                            modifier
                                        </button>
                                        <button class="action-button btn-pwd" title="Mot de passe" onclick="showResetPassword(<?= $parent['id'] ?>, '<?= htmlspecialchars($parent['nom']) ?> <?= htmlspecialchars($parent['prenom']) ?>')">
                                            password
                                        </button>
                                        <button class="action-button btn-delete" title="Supprimer" onclick="deleteParent(<?= $parent['id'] ?>, '<?= htmlspecialchars($parent['nom']) ?> <?= htmlspecialchars($parent['prenom']) ?>')">
                                            supprimer
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Ajouter/Modifier Parent -->
    <div id="parentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Ajouter un Parent</h2>
                <p>Remplissez les informations pour créer ou modifier un compte parent.</p>
            </div>
            <form id="parentForm" method="POST" class="modal-form">
                <input type="hidden" name="action" id="formAction" value="ajouter">
                <input type="hidden" name="id" id="parentId">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="formGroup">
                        <label>Nom *</label>
                        <input type="text" name="nom" id="nomInput" required placeholder="Ex: Dupont">
                    </div>
                    <div class="formGroup">
                        <label>Prénom *</label>
                        <input type="text" name="prenom" id="prenomInput" required placeholder="Ex: Marie">
                    </div>
                </div>
                
                <div class="formGroup">
                    <label>Adresse Email *</label>
                    <input type="email" name="email" id="emailInput" required placeholder="exemple@email.com">
                </div>
                
                <div class="formGroup">
                    <label>Numéro de Téléphone</label>
                    <input type="tel" name="telephone" id="telephoneInput" placeholder="06 .. .. .. ..">
                </div>
                
                <div id="passwordDiv" class="formGroup">
                    <label>Mot de passe *</label>
                    <input type="password" name="mot_de_passe" id="mdpInput" placeholder="Minimum 6 caractères">
                </div>
                
                <div style="display: flex; gap: 15px; margin-top: 35px;">
                    <button type="button" onclick="closeModal()" class="btn" style="background: #f0f2f5; color: #555; flex: 1; border-radius: 15px;">Annuler</button>
                    <button type="submit" class="btn btnPrimary" style="flex: 2; border-radius: 15px;">Enregistrer le profil</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Reset Password -->
    <div id="resetPasswordModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Sécurité du compte</h2>
                <p id="resetParentName">Réinitialisation du mot de passe</p>
            </div>
            <form method="POST" class="modal-form">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="id" id="resetParentId">
                
                <div class="formGroup">
                    <label>Nouveau mot de passe</label>
                    <input type="password" name="nouveau_mdp" required placeholder="Entrez le nouveau mot de passe">
                </div>
                
                <div style="display: flex; gap: 15px; margin-top: 35px;">
                    <button type="button" onclick="closeResetModal()" class="btn" style="background: #f0f2f5; color: #555; flex: 1; border-radius: 15px;">Annuler</button>
                    <button type="submit" class="btn btnPrimary" style="flex: 2; background: #ffc107; color: #000; border-radius: 15px;">Confirmer le changement</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Form pour suppression -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="supprimer">
        <input type="hidden" name="id" id="deleteId">
    </form>

    <div class="footerContainer">
        <div class="footer">
            <p>&copy; 2025 Restaurant Scolaire. Tous droits réservés.</p>
        </div>
    </div>

    <script src="../js/utils.js"></script>
    <script src="../js/admin_parents.js"></script>
    <script>
        if (document.getElementById('popupNotification')) {
            initAutoClosePopup(3000);
        }
    </script>
</body>
</html>
