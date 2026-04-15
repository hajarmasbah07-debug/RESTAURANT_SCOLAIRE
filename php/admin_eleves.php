<?php
require_once 'config.php';

if (!isAdmin()) {
    redirect('connexion.php');
}

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'ajouter') {
        $id = trim($_POST['id'] ?? '');
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $classe = trim($_POST['classe'] ?? '');
        $parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
        $allergie = trim($_POST['allergie'] ?? '');
        
        if (empty($id) || empty($nom) || empty($prenom)) {
            setFlashMessage('ID élève, nom et prénom sont obligatoires', 'error');
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO eleves (id, nom, prenom, classe, parent_id, allergie) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$id, $nom, $prenom, $classe, $parent_id, $allergie]);
                setFlashMessage("Élève {$prenom} {$nom} ajouté avec succès", 'success');
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    setFlashMessage('Cet ID élève existe déjà', 'error');
                } else {
                    setFlashMessage('Erreur lors de l\'ajout', 'error');
                }
            }
        }
        redirect('admin_eleves.php');
        
    } elseif ($action === 'modifier') {
        $id = trim($_POST['id'] ?? '');
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $classe = trim($_POST['classe'] ?? '');
        $parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
        $allergie = trim($_POST['allergie'] ?? '');
        
        if (!empty($id) && !empty($nom) && !empty($prenom)) {
            try {
                $stmt = $pdo->prepare("UPDATE eleves SET nom = ?, prenom = ?, classe = ?, parent_id = ?, allergie = ? WHERE id = ?");
                $stmt->execute([$nom, $prenom, $classe, $parent_id, $allergie, $id]);
                setFlashMessage("Élève modifié avec succès", 'success');
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    setFlashMessage('Cet ID élève existe déjà', 'error');
                } else {
                    setFlashMessage('Erreur lors de la modification', 'error');
                }
            }
        }
        redirect('admin_eleves.php');
        
    } elseif ($action === 'supprimer') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM eleves WHERE id = ?");
            $stmt->execute([$id]);
            setFlashMessage("Élève supprimé avec succès", 'success');
        }
        redirect('admin_eleves.php');
    }
}

// Récupérer tous les élèves avec info parent
$stmt = $pdo->query("SELECT e.*, 
                     CONCAT(p.prenom, ' ', p.nom) as parent_nom,
                     (SELECT COUNT(*) FROM commandes WHERE user_id = e.id) as nb_commandes
                     FROM eleves e 
                     LEFT JOIN parents p ON e.parent_id = p.id 
                     ORDER BY e.nom, e.prenom");
$eleves = $stmt->fetchAll();

// Récupérer tous les parents pour le dropdown
$stmt = $pdo->query("SELECT id, nom, prenom FROM parents ORDER BY nom, prenom");
$parents = $stmt->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Élèves - Administration</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin_eleves.css">
</head>
<body>
    <div class="headerContainer">
        <div class="header">
            <?php displayLogo(); ?>
            <div class="headerLinks">
                <a href="admin_dashboard.php">Dashboard</a>
                <a href="admin_parents.php">Parents</a>
                <a href="admin_eleves.php" class="active">Élèves</a>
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
                <h1 class="page-title">Gestion des Élèves</h1>
                <p style="margin: 5px 0 0 0; color: #777;"><?= count($eleves) ?> élèves inscrits</p>
            </div>
            <button class="btn btnPrimary" onclick="showAddModal()" style="border-radius: 15px; padding: 12px 25px; background: linear-gradient(135deg, #E8E8E8, #D5D5D5); border: none;">
                + Nouvel Élève
            </button>
        </div>

        <!-- Liste des élèves -->
        <div class="data-table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID Élève</th>
                        <th>Identité</th>
                        <th>Classe</th>
                        <th>Allergie</th>
                        <th>Parent Responsable</th>
                        <th style="text-align: center;">Commandes</th>
                        <th style="text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($eleves)): ?>
                        <tr>
                            <td colspan="6" style="padding: 60px; text-align: center; color: #999;">
                                Aucun élève dans la base de données.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($eleves as $eleve): ?>
                            <tr>
                                <td style="font-weight: 800; color: #b4b4b4; letter-spacing: 1px;">
                                    <?= htmlspecialchars($eleve['id']) ?>
                                </td>
                                <td>
                                    <div style="font-weight: 700; font-size: 16px;"><?= htmlspecialchars($eleve['nom']) ?> <?= htmlspecialchars($eleve['prenom']) ?></div>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?= htmlspecialchars($eleve['classe'] ?: 'N/A') ?></span>
                                </td>
                                <td>
                                    <?php if ($eleve['allergie']): ?>
                                        <div style="background: #F5F5F5; color: #666; padding: 8px 12px; border-radius: 10px; font-size: 13px; font-weight: 600;">
                                              <?= htmlspecialchars($eleve['allergie']) ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #ccc; font-style: italic;">Aucune</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($eleve['parent_nom']): ?>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <span style="font-size: 18px;"> </span>
                                            <div>
                                                <div style="font-weight: 600; font-size: 14px;"><?= htmlspecialchars($eleve['parent_nom']) ?></div>
                                                <div style="font-size: 11px; color: #999;">Parent lié</div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #ccc; font-style: italic;">Aucun parent lié</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <div style="font-size: 18px; font-weight: 800;"><?= $eleve['nb_commandes'] ?></div>
                                    <div style="font-size: 10px; color: #999; text-transform: uppercase;">Total</div>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: flex; justify-content: center; gap: 10px;">
                                        <button class="action-button btn-edit" title="Modifier" onclick='editEleve(<?= json_encode($eleve) ?>)'>
                                            modifier
                                        </button>
                                        <button class="action-button btn-delete" title="Supprimer" onclick="deleteEleve(<?= $eleve['id'] ?>, '<?= htmlspecialchars($eleve['nom']) ?> <?= htmlspecialchars($eleve['prenom']) ?>')">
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

    <!-- Modal Ajouter/Modifier Élève -->
    <div id="eleveModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Inscrire un Élève</h2>
                <p>Créez la fiche d'un élève pour lui permettre de commander.</p>
            </div>
            <form method="POST" class="modal-form">
                <input type="hidden" name="action" id="formAction" value="ajouter">
                <input type="hidden" name="id" id="eleveDbId">
                
                <div class="formGroup">
                    <label>ID Numérique de l'élève *</label>
                    <input type="text" name="id" id="eleveIdInput" required pattern="[0-9]+" placeholder="Ex: 12345">
                    <small style="color: #999; font-size: 11px; margin-top: 5px; display: block;">Cet ID identifie l'élève dans le système (utilisé pour les commandes).</small>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="formGroup">
                        <label>Nom *</label>
                        <input type="text" name="nom" id="nomInput" required placeholder="Nom de famille">
                    </div>
                    <div class="formGroup">
                        <label>Prénom *</label>
                        <input type="text" name="prenom" id="prenomInput" required placeholder="Prénom">
                    </div>
                </div>
                
                <div class="formGroup">
                    <label>Classe / Niveau</label>
                    <input type="text" name="classe" id="classeInput" placeholder="Ex: 5ème A, CM2, etc.">
                </div>
                
                <div class="formGroup">
                    <label>Parent Responsable (Liaison)</label>
                    <select name="parent_id" id="parentIdInput">
                        <option value="">-- Choisir un parent --</option>
                        <?php foreach ($parents as $parent): ?>
                            <option value="<?= $parent['id'] ?>">
                                <?= htmlspecialchars($parent['prenom'] . ' ' . $parent['nom']) ?> 
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="border-top: 2px solid #f0f0f0; padding-top: 20px; margin-top: 20px;">
                    <h3 style="margin: 0 0 15px 0; color: var(--text-dark); font-size: 16px;">  Informations Médicales</h3>
                    
                    <div class="formGroup">
                        <label>Allergie alimentaire</label>
                        <input type="text" name="allergie" id="allergieInput" placeholder="Ex: Gluten, Arachides, etc.">
                    </div>
                </div>
                
                <div style="display: flex; gap: 15px; margin-top: 35px;">
                    <button type="button" onclick="closeModal()" class="btn" style="background: #f0f2f5; color: #555; flex: 1; border-radius: 15px;">Annuler</button>
                    <button type="submit" class="btn btnPrimary" style="flex: 2; background: linear-gradient(135deg, #E8E8E8, #D5D5D5); border: none; border-radius: 15px;">Enregistrer l'élève</button>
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
    <script src="../js/admin_eleves.js"></script>
    <script>
        if (document.getElementById('popupNotification')) {
            initAutoClosePopup(3000);
        }
    </script>
</body>
</html>
