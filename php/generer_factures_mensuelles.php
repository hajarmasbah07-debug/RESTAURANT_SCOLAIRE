<?php
require_once 'config.php';

// Vérifier que l'utilisateur est admin ou que c'est un appel CLI
if (!isAdmin() && php_sapi_name() !== 'cli') {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

try {
    // Date de début et fin du mois dernier
    $date_debut = date('Y-m-01', strtotime('first day of last month'));
    $date_fin = date('Y-m-t', strtotime('first day of last month'));
    
    // Vérifier s'il existe déjà une facture pour ce mois
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as nb 
        FROM factures 
        WHERE DATE_FORMAT(date_facture, '%Y-%m') = DATE_FORMAT(?, '%Y-%m')
    ");
    $stmt->execute([$date_debut]);
    $factures_existantes = $stmt->fetch()['nb'];
    
    if ($factures_existantes > 0) {
        echo json_encode(['success' => false, 'message' => 'Les factures pour ce mois existent déjà']);
        exit;
    }
    
    // Récupérer tous les parents
    $stmt = $pdo->query("SELECT id FROM parents");
    $parents = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $factures_creees = 0;
    $details = [];
    
    foreach ($parents as $parent_id) {
        // Récupérer les enfants du parent
        $stmt = $pdo->prepare("SELECT id FROM eleves WHERE parent_id = ?");
        $stmt->execute([$parent_id]);
        $enfants = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($enfants)) {
            continue; // Pas d'enfants, pas de facture
        }
        
        // Calculer le total des achats de ce mois pour tous les enfants
        $placeholders = implode(',', array_fill(0, count($enfants), '?'));
        
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(montant_total), 0) as montant_total, COUNT(*) as nb_commandes
            FROM commandes 
            WHERE user_id IN ($placeholders)
            AND DATE_FORMAT(date_commande, '%Y-%m') = DATE_FORMAT(?, '%Y-%m')
        ");
        
        $params = array_merge($enfants, [$date_debut]);
        $stmt->execute($params);
        $result = $stmt->fetch();
        
        $montant_total = $result['montant_total'];
        $nb_commandes = $result['nb_commandes'];
        
        if ($montant_total > 0) {
            // Créer la facture
            $stmt = $pdo->prepare("
                INSERT INTO factures (parent_id, montant_total, date_facture, statut)
                VALUES (?, ?, ?, 'en attente')
            ");
            
            if ($stmt->execute([$parent_id, $montant_total, $date_debut])) {
                $factures_creees++;
                $details[] = [
                    'parent_id' => $parent_id,
                    'montant' => $montant_total,
                    'commandes' => $nb_commandes
                ];
            }
        }
    }
    
    $response = [
        'success' => true,
        'message' => "$factures_creees facture(s) créée(s) pour le mois de " . date('F Y', strtotime($date_debut)),
        'factures_creees' => $factures_creees,
        'details' => $details,
        'mois' => date('Y-m', strtotime($date_debut))
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>
