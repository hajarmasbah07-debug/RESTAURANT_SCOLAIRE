        // Initialiser la fermeture automatique des popups
        initAutoClosePopup(3000);

        // Initialiser la fermeture des modaux au click sur le backdrop
        initModalBackdropClose();

        function showAddModal() {
            document.getElementById('modalTitle').textContent = 'Ajouter un Parent';
            document.getElementById('formAction').value = 'ajouter';
            document.getElementById('parentId').value = '';
            document.getElementById('nomInput').value = '';
            document.getElementById('prenomInput').value = '';
            document.getElementById('emailInput').value = '';
            document.getElementById('telephoneInput').value = '';
            document.getElementById('mdpInput').value = '';
            document.getElementById('mdpInput').required = true;
            document.getElementById('passwordDiv').style.display = 'block';
            showModal('parentModal');
        }

        function editParent(parent) {
            document.getElementById('modalTitle').textContent = 'Modifier un Parent';
            document.getElementById('formAction').value = 'modifier';
            document.getElementById('parentId').value = parent.id;
            document.getElementById('nomInput').value = parent.nom;
            document.getElementById('prenomInput').value = parent.prenom;
            document.getElementById('emailInput').value = parent.email;
            document.getElementById('telephoneInput').value = parent.telephone || '';
            document.getElementById('passwordDiv').style.display = 'none';
            document.getElementById('mdpInput').required = false;
            showModal('parentModal');
        }

        function showResetPassword(id, name) {
            document.getElementById('resetParentId').value = id;
            document.getElementById('resetParentName').textContent = 'Parent: ' + name;
            showModal('resetPasswordModal');
        }

        function closeResetModal() {
            closeModal('resetPasswordModal');
        }

        function deleteParent(id, name) {
            confirmDelete(id, name, ' Attention: Voulez-vous vraiment supprimer le parent "' + name + '" ? Cette action est irréversible.');
        }
