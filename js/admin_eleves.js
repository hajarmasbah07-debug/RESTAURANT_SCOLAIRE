        // Initialiser la fermeture automatique des popups
        initAutoClosePopup(3000);

        // Initialiser la fermeture des modaux au click sur le backdrop
        initModalBackdropClose();

        function showAddModal() {
            document.getElementById('modalTitle').textContent = 'Inscrire un Élève';
            document.getElementById('formAction').value = 'ajouter';
            document.getElementById('eleveDbId').value = '';
            document.getElementById('eleveIdInput').value = '';
            document.getElementById('nomInput').value = '';
            document.getElementById('prenomInput').value = '';
            document.getElementById('classeInput').value = '';
            document.getElementById('parentIdInput').value = '';
            document.getElementById('allergieInput').value = '';

            showModal('eleveModal');
        }

        function editEleve(eleve) {
            document.getElementById('modalTitle').textContent = 'Modifier l\'Élève';
            document.getElementById('formAction').value = 'modifier';
            document.getElementById('eleveDbId').value = eleve.id;
            document.getElementById('eleveIdInput').value = eleve.id;
            document.getElementById('nomInput').value = eleve.nom;
            document.getElementById('prenomInput').value = eleve.prenom;
            document.getElementById('classeInput').value = eleve.classe || '';
            document.getElementById('parentIdInput').value = eleve.parent_id || '';
            document.getElementById('allergieInput').value = eleve.allergie || '';
            showModal('eleveModal');
        }

        function deleteEleve(id, name) {
            confirmDelete(id, name, 'Attention: Voulez-vous vraiment supprimer l\'élève "' + name + '" ? Cette action est irréversible et supprimera tout son historique de commandes.');
        }
