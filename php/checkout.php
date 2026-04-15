<?php
require_once 'config.php';

if (!isEleve()) {
    setFlashMessage('Veuillez vous connecter en tant qu\'élève pour commander.', 'error');
    redirect('connexion.php');
}

$user_id = $_SESSION['user_id'];

// Récupérer les commandes en attente de l'élève
$stmt = $pdo->prepare("SELECT p.*, c.quantite, c.user_id, c.plat_id
                       FROM commandes c
                       JOIN plats p ON c.plat_id = p.id
                       WHERE c.user_id = ? AND c.facture_id IS NULL");
$stmt->execute([$user_id]);
$panier = $stmt->fetchAll();

if (empty($panier)) {
    setFlashMessage('Votre panier est vide', 'error');
    redirect('panier.php');
}

// Calculer le montant total
$montant_total = 0;
foreach ($panier as $item) {
    $prix_final = $item['prix'] - ($item['prix'] * $item['remise'] / 100);
    $montant_total += $prix_final * $item['quantite'];
}

try {
    $pdo->beginTransaction();
    
    // Créer la facture
    $stmt = $pdo->prepare("INSERT INTO factures (parent_id, montant_total) 
                           SELECT DISTINCT el.parent_id, ? FROM eleves el WHERE el.id = ?");
    $stmt->execute([$montant_total, $user_id]);
    $facture_id = $pdo->lastInsertId();
    
    // Mettre à jour les commandes pour les lier à la facture
    $stmt = $pdo->prepare("UPDATE commandes SET facture_id = ? WHERE user_id = ? AND facture_id IS NULL");
    $stmt->execute([$facture_id, $user_id]);
    
    $pdo->commit();
    
    setFlashMessage("Commande passée avec succès! Total: " . number_format($montant_total, 2) . "DH", 'success');
    redirect('index.php');
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Checkout error: " . $e->getMessage());
    setFlashMessage('Erreur lors de la commande: ' . $e->getMessage(), 'error');
    redirect('panier.php');
}
?>
