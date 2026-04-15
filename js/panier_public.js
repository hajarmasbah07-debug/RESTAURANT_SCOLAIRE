

        function retirerDuPanier(platId, nomPlat) {
            if (!confirm(`Voulez-vous retirer 1 unité de "${nomPlat}" du panier ?`)) {
                return;
            }

            fetch('ajax_panier.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({action: 'retirer', plat_id: platId})
            })
            .then(res => res.json())
            .then(data => {
                console.log('Réponse AJAX:', data);
                if (data.success) {
                    const cartItem = document.getElementById('cart-item-' + platId);
                    
                    if (data.new_quantity === 0 || data.new_quantity === undefined) {
                        // Supprimer l'item avec animation
                        if (cartItem) {
                            cartItem.style.transition = 'opacity 0.3s ease';
                            cartItem.style.opacity = '0';
                            cartItem.style.maxHeight = '100px';
                            cartItem.style.overflow = 'hidden';
                            
                            setTimeout(() => {
                                cartItem.remove();
                                // Vérifier si le panier est vide
                                const allItems = document.querySelectorAll('.cart-item');
                                if (allItems.length === 0) {
                                    location.reload();
                                }
                            }, 300);
                        }
                    } else {
                        // Mettre à jour la quantité et le prix immédiatement
                        const qtyElement = document.getElementById('qty-' + platId);
                        const priceElement = document.getElementById('price-' + platId);
                        
                        console.log('Mise à jour des éléments:', {qtyElement, priceElement, new_quantity: data.new_quantity});
                        
                        if (qtyElement) {
                            qtyElement.textContent = data.new_quantity;
                            console.log('Quantité mise à jour:', data.new_quantity);
                        }
                        if (priceElement) {
                            priceElement.textContent = data.item_total.toFixed(2) + 'DH';
                            console.log('Prix totalisé mis à jour:', data.item_total.toFixed(2));
                        }
                    }
                    
                    // Toujours mettre à jour le total du panier
                    const totalElement = document.getElementById('cartTotal');
                    if (totalElement && data.new_total !== undefined) {
                        totalElement.textContent = data.new_total.toFixed(2) + 'DH';
                        console.log('Total du panier mis à jour:', data.new_total.toFixed(2));
                    }
                    
                    showPopup(data.message, 'success');
                } else {
                    showPopup(data.message, 'error');
                }
            })
            .catch(err => {
                console.error('Erreur AJAX:', err);
                showPopup('Une erreur est survenue', 'error');
            });
        }

        function modifierQuantite(platId, action) {
            let quantiteActuelle = document.getElementById('qty-' + platId);
            if (!quantiteActuelle) return;
            
            const currentQty = parseInt(quantiteActuelle.textContent);
            if (action === 'ajouter') {
                // Implémenter l'ajout si nécessaire
                console.log('Ajouter 1 au plat', platId);
            } else if (action === 'retirer' && currentQty > 1) {
                retirerDuPanier(platId, '');
            } else if (action === 'retirer' && currentQty === 1) {
                retirerDuPanier(platId, '');
            }
        }


