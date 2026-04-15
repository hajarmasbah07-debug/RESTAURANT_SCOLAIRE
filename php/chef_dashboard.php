<?php
require_once 'config.php';

if (!isChef()) {
    redirect('index.php');
}

// ========== TRAITEMENT DES FORMULAIRES ==========

// Ajouter un plat
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajouter_plat') {
    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $ingredients = trim($_POST['ingredients'] ?? '');
    $allergies = trim($_POST['allergies'] ?? '');
    $type_plat = $_POST['type_plat'] ?? '';
    $prix = floatval($_POST['prix'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $image = trim($_POST['image'] ?? '') ?: 'default.jpg';

    if (empty($nom) || empty($ingredients) || $prix <= 0 || $stock < 0 || empty($type_plat)) {
        setFlashMessage('Veuillez remplir tous les champs correctement', 'error');
    } else {
        $stmt = $pdo->prepare("INSERT INTO plats (nom, description, ingredients, allergies, type_plat, prix, stock, image, chef_id) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$nom, $description, $ingredients, $allergies, $type_plat, $prix, $stock, $image, $_SESSION['user_id']])) {
            setFlashMessage("Plat '$nom' ajouté avec succès!", 'success');
        } else {
            setFlashMessage('Erreur lors de l\'ajout du plat', 'error');
        }
    }
}

// Modifier un plat
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'modifier_plat') {
    $plat_id = intval($_POST['plat_id'] ?? 0);
    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $ingredients = trim($_POST['ingredients'] ?? '');
    $allergies = trim($_POST['allergies'] ?? '');
    $type_plat = $_POST['type_plat'] ?? '';
    $prix = floatval($_POST['prix'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $image = trim($_POST['image'] ?? '');

    if ($plat_id > 0 && !empty($nom) && !empty($ingredients) && $prix > 0 && $stock >= 0 && !empty($type_plat)) {
        $stmt = $pdo->prepare("UPDATE plats SET nom = ?, description = ?, ingredients = ?, allergies = ?, type_plat = ?, prix = ?, stock = ?, image = ? WHERE id = ?");
        
        if ($stmt->execute([$nom, $description, $ingredients, $allergies, $type_plat, $prix, $stock, $image, $plat_id])) {
            setFlashMessage("Plat '$nom' modifié avec succès!", 'success');
        } else {
            setFlashMessage('Erreur lors de la modification', 'error');
        }
    } else {
        setFlashMessage('Veuillez remplir tous les champs correctement', 'error');
    }
}

// Ajouter une remise
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajouter_remise') {
    $plat_id = intval($_POST['plat_id'] ?? 0);
    $remise = floatval($_POST['remise'] ?? 0);
    
    if ($plat_id > 0 && $remise >= 0 && $remise <= 100) {
        $stmt = $pdo->prepare("UPDATE plats SET remise = ? WHERE id = ?");
        
        if ($stmt->execute([$remise, $plat_id])) {
            $stmt = $pdo->prepare("SELECT nom FROM plats WHERE id = ?");
            $stmt->execute([$plat_id]);
            $plat = $stmt->fetch();
            setFlashMessage("Remise de {$remise}% appliquée au plat '{$plat['nom']}'!", 'success');
        } else {
            setFlashMessage('Erreur lors de l\'ajout de la remise', 'error');
        }
    } else {
        setFlashMessage('La remise doit être entre 0 et 100%', 'error');
    }
}

// Supprimer un plat
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'supprimer_plat') {
    $plat_id = intval($_POST['plat_id'] ?? 0);
    
    if ($plat_id > 0) {
        $stmt = $pdo->prepare("DELETE FROM plats WHERE id = ?");
        if ($stmt->execute([$plat_id])) {
            setFlashMessage("Plat supprimé avec succès!", 'success');
        } else {
            setFlashMessage('Erreur lors de la suppression', 'error');
        }
    }
}

// Récupérer tous les plats
$stmt = $pdo->query("SELECT p.*, 
                     (SELECT AVG(note) FROM avis WHERE plat_id = p.id) as note_moyenne,
                     (SELECT COUNT(*) FROM avis WHERE plat_id = p.id) as nb_avis,
                     c.nom as chef_nom
                     FROM plats p 
                     LEFT JOIN chefs c ON p.chef_id = c.id
                     ORDER BY p.date_ajout DESC");
$plats = $stmt->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Chef - Restaurant Scolaire</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .modal { 
            display: none; 
            position: fixed; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%; 
            background: rgba(0,0,0,0.7); 
            z-index: 99999 !important; 
            align-items: center; 
            justify-content: center;
            padding: 20px;
            overflow-y: auto;
        }
        .modal.active { 
            display: flex !important; 
        }
        .modal-content { 
            background: #fff; 
            border-radius: 16px; 
            padding: 40px; 
            max-width: 600px; 
            width: 100%; 
            max-height: 85vh; 
            overflow-y: auto; 
            box-shadow: 0 20px 60px rgba(0,0,0,0.45);
            margin: auto;
            animation: slideDown 0.3s ease-out;
        }
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .modal-header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 25px;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
        }
        .modal-header h2 { 
            margin: 0; 
            font-size: 24px; 
            color: #333;
            font-weight: 600;
        }
        .modal-close { 
            background: none;
            font-size: 28px; 
            cursor: pointer; 
            color: #999;
            padding: 0;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s ease;
        }
        .form-group { 
            margin-bottom: 20px; 
        }
        .form-group label { 
            display: block; 
            font-weight: 600; 
            margin-bottom: 8px; 
            color: #333; 
            font-size: 14px;
        }
        .form-group input, 
        .form-group textarea, 
        .form-group select { 
            width: 100%; 
            padding: 12px 14px; 
            border: 1px solid #ddd; 
            border-radius: 8px; 
            font-size: 14px; 
            font-family: inherit;
            box-sizing: border-box;
            transition: all 0.3s ease;
        }
        .form-group textarea { 
            resize: vertical; 
            min-height: 80px; 
        }
        .form-group input:focus, 
        .form-group textarea:focus, 
        .form-group select:focus { 
            outline: none; 
            border-color: #C3E0F4; 
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.15);
        }
        .modal-buttons { 
            display: flex; 
            gap: 12px; 
            justify-content: flex-end; 
            margin-top: 30px;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
        .modal-buttons button { 
            padding: 11px 24px; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer; 
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .btn-primary { 
            background: #C3E0F4; 
            color: white;
        }
        .btn-secondary { 
            background: #e0e0e0; 
            color: #333;
        }
        .btn-secondary:hover { 
            background: #d0d0d0;
        }
    </style>
</head>
<body>
    <div class="headerContainer">
        <div class="header">
            <?php displayLogo(); ?>
            <nav class="headerLinks">
                <a href="index.php" class="nav-link">
                    <span>Accueil</span>
                </a>
                <a href="chef_dashboard.php" class="nav-link active">
                    <span>Dashboard</span>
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
                <h1 class="slogan">Dashboard Chef</h1>
                <p class="description">Gérez vos plats et votre menu</p>
            </div>
        </div>
    </div>

    <div style="max-width: 1300px; margin: 40px auto; padding: 0 16px;">
        <?php
        // Récupérer les plats en rupture de stock et stock faible
        $stmt_rupture = $pdo->query("SELECT * FROM plats WHERE stock = 0 ORDER BY nom");
        $plats_rupture = $stmt_rupture->fetchAll();
        
        $stmt_faible = $pdo->query("SELECT * FROM plats WHERE stock > 0 AND stock <= 5 ORDER BY stock ASC, nom");
        $plats_faible = $stmt_faible->fetchAll();
        
        $has_stock_issues = !empty($plats_rupture) || !empty($plats_faible);
        ?>
        
        <?php if ($has_stock_issues): ?>
        <!-- Section Alertes de Stock -->
        <div style=" padding: 20px; margin-bottom: 40px;">
                <h2 style="text-align: center; margin-bottom: 30px; color: #000000; font-size: 28px; font-weight: 700;">Alertes de Stock</h2>
            
            <table style="width: 100%; background: white; border-collapse: collapse; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
                <thead>
                    <tr style="background: #C3E0F4; color: white;">
                        <th style="padding: 12px 15px; text-align: left; font-weight: 600; font-size: 14px;">Plat</th>
                        <th style="padding: 12px 15px; text-align: left; font-weight: 600; font-size: 14px;">Type</th>
                        <th style="padding: 12px 15px; text-align: center; font-weight: 600; font-size: 14px;">Alerte</th>
                        <th style="padding: 12px 15px; text-align: center; font-weight: 600; font-size: 14px;">Stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $all_alerts = [];
                    foreach ($plats_rupture as $p) { $p['alerte_type'] = 'rupture'; $all_alerts[] = $p; }
                    foreach ($plats_faible as $p) { $p['alerte_type'] = 'faible'; $all_alerts[] = $p; }
                    foreach ($all_alerts as $plat): 
                    ?>
                    <tr style="border-bottom: 1px solid #E0E0E0;">
                        <td style="padding: 12px 15px; color: #1e293b; font-weight: 600;"><?= htmlspecialchars($plat['nom']) ?></td>
                        <td style="padding: 12px 15px; color: #666; font-size: 14px;"><?= htmlspecialchars($plat['type_plat']) ?></td>
                        <td style="padding: 12px 15px; text-align: center;">
                            <?php if ($plat['alerte_type'] === 'rupture'): ?>
                            <span style="background: #E0E0E0; padding: 4px 12px; border-radius: 6px; font-size: 12px; font-weight: 600;">Rupture</span>
                            <?php else: ?>
                            <span style="background: #E0E0E0; padding: 4px 12px; border-radius: 6px; font-size: 12px; font-weight: 600;">Stock Faible</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 12px 15px; text-align: center; color: #1e293b; font-weight: 600;">
                            <?php if ($plat['alerte_type'] === 'rupture'): ?>
                            <span style="color: #e0e0e0e3;">0</span>
                            <?php else: ?>
                            <span style="color: #e0e0e0c3;"><?= $plat['stock'] ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <!-- Pas de problème de stock -->
        <div style="background: #e8f5e9; border-left: 5px solid #4caf50; border-radius: 12px; padding: 20px; margin-bottom: 40px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div>
                    <h3 style="margin: 0; color: #2e7d32; font-size: 18px;">Aucun problème de stock</h3>
                    <p style="margin: 5px 0 0 0; color: #558b2f; font-size: 14px;">Tous vos plats sont disponibles en quantité suffisante.</p>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <div style="text-align: center; margin-bottom: 30px;">
            <button onclick="openAddPlatModal()" class="btn" style="padding: 12px 30px; font-size: 16px; ">
                 Ajouter un nouveau plat
            </button>
        </div>

        <h2 style="text-align: center; margin-bottom: 30px; color: #000000; font-size: 28px; font-weight: 700;">Liste des Plats</h2>

        <div style="overflow-x: auto;">
            <table class="admin-table" style="width: 100%; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.08);">
                <thead style="background: #C3E0F4; color: #ffffff;">
                    <tr>
                        <th style="padding: 15px; text-align: left;">ID</th>
                        <th style="padding: 15px; text-align: left;">Nom</th>
                        <th style="padding: 15px; text-align: left;">Type</th>
                        <th style="padding: 15px; text-align: left;">Prix</th>
                        <th style="padding: 15px; text-align: left;">Remise</th>
                        <th style="padding: 15px; text-align: left;">Prix Final</th>
                        <th style="padding: 15px; text-align: left;">Stock</th>
                        <th style="padding: 15px; text-align: left;">Note</th>
                        <th style="padding: 15px; text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($plats as $plat): 
                        $prix_final = $plat['prix'] - ($plat['prix'] * $plat['remise'] / 100);
                        $note_moyenne = round($plat['note_moyenne'] ?? 0, 1);
                    ?>
                    <tr style="border-bottom: 1px solid #eee;">
                        <td style="padding: 12px;"><?= $plat['id'] ?></td>
                        <td style="padding: 12px; font-weight: 600;"><?= htmlspecialchars($plat['nom']) ?></td>
                        <td style="padding: 12px;">
                            <span style="background: #e3f2fd; padding: 4px 10px; border-radius: 12px; font-size: 12px;">
                                <?= htmlspecialchars($plat['type_plat']) ?>
                            </span>
                        </td>
                        <td style="padding: 12px; color: var(--accent); font-weight: 600;">
                            <?= number_format($plat['prix'], 2) ?>DH
                        </td>
                        <td style="padding: 12px;">
                            <?php if ($plat['remise'] > 0): ?>
                                <span style="color: #ff6b6b; font-weight: 600;"><?= $plat['remise'] ?>%</span>
                            <?php else: ?>
                                <span style="color: #666;">0%</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 12px; color: var(--primary); font-weight: 600;">
                            <?= number_format($prix_final, 2) ?>DH
                        </td>
                        <td style="padding: 12px;">
                            <?php if ($plat['stock'] > 0): ?>
                                <span style="color: yellowgreen; font-weight: 600;"><?= $plat['stock'] ?></span>
                            <?php else: ?>
                                <span style="color: red; font-weight: 600;">0</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 12px;">
                            <?php if ($plat['nb_avis'] > 0): ?>
                                 <?= $note_moyenne ?> (<?= $plat['nb_avis'] ?>)
                            <?php else: ?>
                                <span style="color: #999;">Aucun avis</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 12px; text-align: center;">
                            <div style="display: flex; flex-direction: column; gap: 4px; align-items: center;">
                                <button onclick="openModifyPlatModal(<?= htmlspecialchars(json_encode($plat)) ?>)" 
                                        style="background: yellowgreen; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 13px; width: 140px;">
                                     Modifier
                                </button>
                                <button onclick="openRemiseModal(<?= $plat['id'] ?>, '<?= htmlspecialchars($plat['nom']) ?>', <?= $plat['remise'] ?>)" 
                                        style="background: #C3E0F4; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 13px; width: 140px;">
                                      Remise
                                </button>
                                <button onclick="if(confirm('Supprimer ce plat?')) submitDeletePlat(<?= $plat['id'] ?>)" 
                                        style="background: #faffd8; color: #000; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 13px; width: 140px;">
                                     Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Section Allergies -->
        <div style="margin-top: 60px;">
            <h2 style="text-align: center; margin-bottom: 30px; color: #000000; font-size: 24px; font-weight: 700;">  Allergies à l'école</h2>
            
            <?php
                // Récupérer les élèves avec allergies
                $stmt = $pdo->query("SELECT DISTINCT allergie, COUNT(*) as nb_eleves
                                     FROM eleves 
                                     WHERE allergie IS NOT NULL AND allergie != ''
                                     GROUP BY allergie
                                     ORDER BY nb_eleves DESC");
                $allergies = $stmt->fetchAll();
            ?>

            <?php if (!empty($allergies)): ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
                    <?php foreach ($allergies as $allergie): ?>
                        <div style="background: #E3F2FD; padding: 20px; border-radius: 12px;">
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                <h3 style="margin: 0; color: #ffffff; font-size: 18px;font-weight: 700 ;text-shadow: 1px 1px 2px #000000;"><?= htmlspecialchars($allergie['allergie']) ?></h3>
                            </div>
                            <div style="color: #ffffff; font-size: 14px;text-shadow: 1px 1px 2px #000000;">
                                <strong><?= $allergie['nb_eleves'] ?></strong> élève<?= $allergie['nb_eleves'] > 1 ? 's' : '' ?> concerné<?= $allergie['nb_eleves'] > 1 ? 's' : '' ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; background: #f8f9fa; border-radius: 12px; color: #999;">
                    <span style="font-size: 40px; display: block; margin-bottom: 10px;"> </span>
                    Aucune allergie signalée à l'école
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="footerContainer">
        <div class="footer">
            <p>&copy; 2025 Restaurant Scolaire. Tous droits réservés.</p>
        </div>
    </div>

    <!-- MODALE AJOUTER PLAT -->
    <div id="addPlatModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Ajouter un Nouveau Plat</h2>
                <button class="modal-close" onclick="closeAddPlatModal()">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="ajouter_plat">
                
                <div class="form-group">
                    <label>Nom du Plat *</label>
                    <input type="text" name="nom" required placeholder="Entrez le nom du plat">
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" placeholder="Description du plat"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Ingrédients *</label>
                    <textarea name="ingredients" required placeholder="Ingrédients séparés par des virgules"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Allergies</label>
                    <textarea name="allergies" placeholder="Ex: Gluten, Arachides, Lait"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Type de Plat *</label>
                    <select name="type_plat" required>
                        <option value="">-- Sélectionner --</option>
                        <option value="entrée">Entrée</option>
                        <option value="plat principal">Plat Principal</option>
                        <option value="dessert">Dessert</option>
                        <option value="boisson">Boisson</option>
                    </select>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label>Prix (DH) *</label>
                        <input type="number" name="prix" required placeholder="0.00" step="0.01" min="0">
                    </div>
                    <div class="form-group">
                        <label>Stock *</label>
                        <input type="number" name="stock" required placeholder="0" min="0">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Image</label>
                    <input type="text" name="image" placeholder="default.jpg">
                </div>
                
                <div class="modal-buttons">
                    <button type="button" class="btn-secondary" onclick="closeAddPlatModal()">Annuler</button>
                    <button type="submit" class="btn-primary">Ajouter le Plat</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODALE MODIFIER PLAT -->
    <div id="modifyPlatModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Modifier le Plat</h2>
                <button class="modal-close" onclick="closeModifyPlatModal()">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="modifier_plat">
                <input type="hidden" id="modifyPlatId" name="plat_id" value="">
                
                <div class="form-group">
                    <label>Nom du Plat *</label>
                    <input type="text" id="modifyNom" name="nom" required placeholder="Entrez le nom du plat">
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea id="modifyDescription" name="description" placeholder="Description du plat"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Ingrédients *</label>
                    <textarea id="modifyIngredients" name="ingredients" required placeholder="Ingrédients séparés par des virgules"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Allergies</label>
                    <textarea id="modifyAllergies" name="allergies" placeholder="Ex: Gluten, Arachides, Lait"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Type de Plat *</label>
                    <select id="modifyType" name="type_plat" required>
                        <option value="">-- Sélectionner --</option>
                        <option value="entrée">Entrée</option>
                        <option value="plat principal">Plat Principal</option>
                        <option value="dessert">Dessert</option>
                        <option value="boisson">Boisson</option>
                    </select>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label>Prix (DH) *</label>
                        <input type="number" id="modifyPrix" name="prix" required placeholder="0.00" step="0.01" min="0">
                    </div>
                    <div class="form-group">
                        <label>Stock *</label>
                        <input type="number" id="modifyStock" name="stock" required placeholder="0" min="0">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Image</label>
                    <input type="text" id="modifyImage" name="image" placeholder="default.jpg">
                </div>
                
                <div class="modal-buttons">
                    <button type="button" class="btn-secondary" onclick="closeModifyPlatModal()">Annuler</button>
                    <button type="submit" class="btn-primary">Modifier le Plat</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODALE REMISE -->
    <div id="remiseModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="remiseTitle">Ajouter une Remise</h2>
                <button class="modal-close" onclick="closeRemiseModal()">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="ajouter_remise">
                <input type="hidden" id="remisePlatId" name="plat_id" value="">
                
                <div class="form-group">
                    <label>Remise (%): *</label>
                    <input type="number" id="remiseValue" name="remise" required placeholder="0" step="0.1" min="0" max="100">
                </div>
                <div class="modal-buttons">
                    <button type="button" class="btn-secondary" onclick="closeRemiseModal()">Annuler</button>
                    <button type="submit" class="btn-primary">Appliquer la Remise</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddPlatModal() {
            document.getElementById('addPlatModal').classList.add('active');
        }
        
        function closeAddPlatModal() {
            document.getElementById('addPlatModal').classList.remove('active');
        }
        
        function openModifyPlatModal(plat) {
            document.getElementById('modifyPlatId').value = plat.id;
            document.getElementById('modifyNom').value = plat.nom;
            document.getElementById('modifyDescription').value = plat.description || '';
            document.getElementById('modifyIngredients').value = plat.ingredients;
            document.getElementById('modifyAllergies').value = plat.allergies || '';
            document.getElementById('modifyType').value = plat.type_plat;
            document.getElementById('modifyPrix').value = plat.prix;
            document.getElementById('modifyStock').value = plat.stock;
            document.getElementById('modifyImage').value = plat.image;
            document.getElementById('modifyPlatModal').classList.add('active');
        }
        
        function closeModifyPlatModal() {
            document.getElementById('modifyPlatModal').classList.remove('active');
        }
        
        function openRemiseModal(platId, platNom, currentRemise) {
            document.getElementById('remisePlatId').value = platId;
            document.getElementById('remiseTitle').textContent = `Remise - ${platNom}`;
            document.getElementById('remiseValue').value = currentRemise;
            document.getElementById('remiseModal').classList.add('active');
        }
        
        function closeRemiseModal() {
            document.getElementById('remiseModal').classList.remove('active');
        }
        
        function submitDeletePlat(platId) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type="hidden" name="action" value="supprimer_plat"><input type="hidden" name="plat_id" value="' + platId + '">';
            document.body.appendChild(form);
            form.submit();
        }
        
        // Fermer la modale en cliquant en dehors
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });
    </script>

    <script src="../js/utils.js"></script>
    <script src="../js/chef_dashboard.js"></script>
    <script>
        if (document.getElementById('popupNotification')) {
            initAutoClosePopup(3000);
        }
    </script>
</body>
</html>