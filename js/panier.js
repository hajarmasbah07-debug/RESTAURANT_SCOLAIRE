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
                if (data.success) {
                    const cartItem = document.getElementById('cart-item-' + platId);
                    
                    if (data.new_quantity === 0) {
                        // Masquer l'item avec animation
                        if (cartItem) {
                            cartItem.style.transition = 'opacity 0.3s ease';
                            cartItem.style.opacity = '0';
                            cartItem.style.maxHeight = '100px';
                            cartItem.style.overflow = 'hidden';
                            
                            setTimeout(() => {
                                cartItem.style.display = 'none';
                            }, 300);
                        }
                    } else {
                        // Mettre à jour la quantité et le prix immédiatement
                        const qtyElement = document.getElementById('qty-' + platId);
                        const priceElement = document.getElementById('price-' + platId);
                        
                        if (qtyElement) {
                            qtyElement.textContent = data.new_quantity;
                        }
                        if (priceElement) {
                            priceElement.textContent = data.item_total.toFixed(2) + 'DH';
                        }
                    }
                    
                    // Toujours mettre à jour le total du panier
                    const totalElement = document.getElementById('cartTotal');
                    if (totalElement && data.new_total !== undefined) {
                        totalElement.textContent = data.new_total.toFixed(2) + 'DH';
                    }
                    
                    showPopup(data.message, 'success');
                } else {
                    showPopup(data.message, 'error');
                }
            })
            .catch(() => showPopup('Une erreur est survenue', 'error'));
        }


