        // Initialiser la fermeture automatique du popup
        initAutoClosePopup(1500);

        function showCategory(category, button) {
            // Masquer tous les contenus de catégories
            const allContents = document.querySelectorAll('.category-content');
            allContents.forEach(content => {
                content.style.display = 'none';
            });

            // Afficher le contenu de la catégorie sélectionnée
            const selectedContent = document.getElementById('category-' + category);
            if (selectedContent) {
                selectedContent.style.display = 'block';
            }

            // Mettre à jour les boutons actifs
            const allButtons = document.querySelectorAll('.category-btn');
            allButtons.forEach(btn => {
                btn.classList.remove('active');
            });

            // Ajouter la classe active au bouton cliqué
            if (button) {
                button.classList.add('active');
            }
        }


