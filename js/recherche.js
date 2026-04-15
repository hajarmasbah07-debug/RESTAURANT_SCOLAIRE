function rechercherPage() {
            const terme = document.getElementById('searchInput').value;
            if (terme.trim()) {
                window.location.href = 'recherche.php?q=' + encodeURIComponent(terme);
            }
        }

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
                    const stockElements = document.querySelectorAll('[id^="stock-index-"]');
                    stockElements.forEach(el => {
                        if (el.id === 'stock-index-' + platId) {
                            el.textContent = data.new_stock;
                        }
                    });
                    
                    showPopup(data.message, 'success');
                } else if (data.requireID) {
                    window.location.href = 'panier_public.php';
                } else {
                    showPopup(data.message, 'error');
                }
            })
            .catch(() => showPopup('Erreur lors de l\'ajout', 'error'));
        }


