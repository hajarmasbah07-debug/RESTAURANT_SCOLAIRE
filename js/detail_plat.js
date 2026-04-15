function ajouterAuPanier(platId) {
            fetch('ajax_panier.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({action: 'ajouter', plat_id: platId})
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Mettre à jour le stock affiché
                    const stockElement = document.getElementById('stock-detail-' + platId);
                    if (stockElement) {
                        stockElement.textContent = data.new_stock;
                    }
                    
                    showPopup(data.message, 'success');
                } else if (data.requireID) {
                    window.location.href = 'panier_public.php';
                } else {
                    showPopup(data.message, 'error');
                }
            })
            .catch(() => showPopup('Erreur lors de l\'ajout', 'error'));
        }

        // Améliorer l'interaction des étoiles
        document.querySelectorAll('.rating-input label').forEach(label => {
            label.addEventListener('click', function() {
                const input = this.previousElementSibling;
                if (input && input.type === 'radio') {
                    input.checked = true;
                }
            });
        });

        // Valider le formulaire d'avis
        const reviewForm = document.querySelector('.review-form');
        if (reviewForm) {
            reviewForm.addEventListener('submit', function(e) {
                const elevId = document.getElementById('id').value.trim();
                const noteChecked = document.querySelector('input[name="note"]:checked');
                
                if (!elevId) {
                    e.preventDefault();
                    alert('  Veuillez entrer votre ID élève');
                    return false;
                }
                
                if (!noteChecked) {
                    e.preventDefault();
                    alert('  Veuillez sélectionner une évaluation (cliquez sur les étoiles)');
                    return false;
                }
            });
        }
