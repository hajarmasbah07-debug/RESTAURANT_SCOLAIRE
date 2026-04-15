function showCategoryIndex(category, button) {
            // Masquer tous les contenus de catégories
            const allDishes = document.querySelectorAll('.category-dishes');
            allDishes.forEach(dish => {
                dish.style.display = 'none';
            });

            // Afficher le contenu de la catégorie sélectionnée
            const selectedDishes = document.getElementById('dishes-' + category);
            if (selectedDishes) {
                selectedDishes.style.display = 'block';
            }

            // Mettre à jour les boutons actifs
            const allButtons = document.querySelectorAll('.category-btn-interactive');
            allButtons.forEach(btn => {
                btn.classList.remove('active');
            });

            // Ajouter la classe active au bouton cliqué
            if (button) {
                button.classList.add('active');
            }
        }

        window.addEventListener('DOMContentLoaded', function() {
            const popup = document.getElementById('popupNotification');
            if (popup) {
                setTimeout(closePopup, 500);
            }
        });

        function rechercher() {
            const terme = document.getElementById('searchInput').value;
            if (terme.trim()) {
                window.location.href = 'recherche.php?q=' + encodeURIComponent(terme);
            }
        }

        document.getElementById('searchInput')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') rechercher();
        });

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
                    const stockElement = document.getElementById('stock-index-' + platId);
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


