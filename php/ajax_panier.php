<?php
require_once 'config.php';

header('Content-Type: application/json');

// Empêcher les parents, admins et chefs d'ajouter au panier
if (isLoggedIn() && (isChef() || isParent() || isAdmin())) {
    echo json_encode(['success' => false, 'message' => 'Accès refusé. Les élèves seulement peuvent commander.']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $action = $data['action'] ?? '';
    $plat_id = intval($data['plat_id'] ?? 0);

    // Initialiser panier session si nécessaire
    if (!isset($_SESSION['panier'])) {
        $_SESSION['panier'] = [];
    }

    if ($action === 'ajouter' && $plat_id > 0) {
        // Vérifier si le plat existe et a du stock
        $stmt = $pdo->prepare("SELECT * FROM plats WHERE id = ?");
        $stmt->execute([$plat_id]);
        $plat = $stmt->fetch();
        
        if (!$plat) {
            echo json_encode(['success' => false, 'message' => 'Plat introuvable']);
            exit;
        }
        
        if ($plat['stock'] <= 0) {
            echo json_encode(['success' => false, 'message' => 'Ce plat n\'est plus disponible']);
            exit;
        }
        
        // Ajouter/Incrémenter dans session
        if (isset($_SESSION['panier'][$plat_id])) {
            $_SESSION['panier'][$plat_id]['quantite']++;
        } else {
            $prix_final = $plat['prix'] - ($plat['prix'] * $plat['remise'] / 100);
            $_SESSION['panier'][$plat_id] = [
                'nom' => $plat['nom'],
                'prix' => $plat['prix'],
                'remise' => $plat['remise'],
                'quantite' => 1,
                'prix_final' => $prix_final
            ];
        }
        
        // Calculer le stock disponible (stock BD - quantité en panier)
        $quantite_panier = $_SESSION['panier'][$plat_id]['quantite'];
        $stock_disponible = $plat['stock'] - $quantite_panier;
        
        echo json_encode([
            'success' => true, 
            'message' => "\"" . $plat['nom'] . "\" ajouté au panier",
            'new_stock' => $stock_disponible
        ]);
        
    } elseif ($action === 'retirer' && $plat_id > 0) {
        // Cas 1: Utilisateur CONNECTÉ (élève) - Modifier commandes table
        if (isEleve()) {
            $user_id = $_SESSION['user_id'];
            
            // Vérifier si la commande existe
            $stmt = $pdo->prepare("SELECT quantite, montant_total FROM commandes WHERE user_id = ? AND plat_id = ? AND facture_id IS NULL");
            $stmt->execute([$user_id, $plat_id]);
            $cmd = $stmt->fetch();
            
            if (!$cmd) {
                echo json_encode(['success' => false, 'message' => 'Plat non trouvé dans le panier']);
                exit;
            }
            
            $nouvelle_quantite = $cmd['quantite'] - 1;
            
            // Récupérer le nom du plat
            $stmt = $pdo->prepare("SELECT nom FROM plats WHERE id = ?");
            $stmt->execute([$plat_id]);
            $plat_info = $stmt->fetch();
            $nom_plat = $plat_info['nom'];
            
            if ($nouvelle_quantite <= 0) {
                // Supprimer complètement si quantité <= 0
                $stmt = $pdo->prepare("DELETE FROM commandes WHERE user_id = ? AND plat_id = ? AND facture_id IS NULL");
                $stmt->execute([$user_id, $plat_id]);
            } else {
                // Décrémenter la quantité
                $nouveau_montant = ($cmd['montant_total'] / $cmd['quantite']) * $nouvelle_quantite;
                $stmt = $pdo->prepare("UPDATE commandes SET quantite = ?, montant_total = ? WHERE user_id = ? AND plat_id = ? AND facture_id IS NULL");
                $stmt->execute([$nouvelle_quantite, $nouveau_montant, $user_id, $plat_id]);
            }
            
            // Recalculer total
            $stmt = $pdo->prepare("SELECT SUM(montant_total) as total FROM commandes WHERE user_id = ? AND facture_id IS NULL");
            $stmt->execute([$user_id]);
            $result = $stmt->fetch();
            $total = $result['total'] ?? 0;
            
            // Compter items
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM commandes WHERE user_id = ? AND facture_id IS NULL");
            $stmt->execute([$user_id]);
            $count_result = $stmt->fetch();
            $cart_count = $count_result['count'];
            
            // Récupérer prix_final et stock du plat
            $stmt = $pdo->prepare("SELECT prix, remise, stock FROM plats WHERE id = ?");
            $stmt->execute([$plat_id]);
            $plat_data = $stmt->fetch();
            $prix_final = $plat_data ? ($plat_data['prix'] - ($plat_data['prix'] * $plat_data['remise'] / 100)) : 0;
            $item_total = $prix_final * $nouvelle_quantite;
            
            // Calculer stock disponible (stock BD - quantité en DB)
            $stock_disponible = $plat_data['stock'] - $nouvelle_quantite;
            
            echo json_encode([
                'success' => true,
                'message' => "\"" . $nom_plat . "\" - Quantité mise à jour",
                'new_total' => $total,
                'new_quantity' => $nouvelle_quantite,
                'prix_final' => $prix_final,
                'item_total' => $item_total,
                'new_stock' => $stock_disponible,
                'cart_count' => $cart_count
            ]);
            
        } else {
            // Cas 2: Utilisateur NON CONNECTÉ - Modifier $_SESSION['panier']
            if (!isset($_SESSION['panier'][$plat_id])) {
                echo json_encode(['success' => false, 'message' => 'Plat non trouvé dans le panier']);
                exit;
            }
            
            $nom_plat = $_SESSION['panier'][$plat_id]['nom'];
            $prix_final = $_SESSION['panier'][$plat_id]['prix_final'];
            $nouvelle_quantite = $_SESSION['panier'][$plat_id]['quantite'] - 1;
            
            if ($nouvelle_quantite <= 0) {
                // Supprimer complètement si quantité <= 0
                unset($_SESSION['panier'][$plat_id]);
            } else {
                // Décrémenter la quantité
                $_SESSION['panier'][$plat_id]['quantite'] = $nouvelle_quantite;
            }
            
            // Recalculer total
            $total = 0;
            foreach ($_SESSION['panier'] as $item) {
                $total += $item['prix_final'] * $item['quantite'];
            }
            
            $item_total = $prix_final * $nouvelle_quantite;
            
            // Récupérer le stock BD du plat
            $stmt = $pdo->prepare("SELECT stock FROM plats WHERE id = ?");
            $stmt->execute([$plat_id]);
            $plat_stock = $stmt->fetch();
            $stock_disponible = $plat_stock['stock'] - $nouvelle_quantite;
            
            echo json_encode([
                'success' => true,
                'message' => "\"" . $nom_plat . "\" - Quantité mise à jour",
                'new_total' => $total,
                'new_quantity' => $nouvelle_quantite,
                'prix_final' => $prix_final,
                'item_total' => $item_total,
                'new_stock' => $stock_disponible,
                'cart_count' => count($_SESSION['panier'])
            ]);
        }
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Action invalide']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Erreur serveur: ' . $e->getMessage()
    ]);
}
?>
