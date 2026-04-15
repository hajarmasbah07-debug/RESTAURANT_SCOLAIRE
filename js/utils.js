/**
 * Fichier utilitaire - Fonctions communes à tous les fichiers JavaScript
 */

/**
 * Ferme les notifications popup et les overlays
 */
function closePopup() {
    const popup = document.getElementById('popupNotification');
    const overlay = document.getElementById('popupOverlay');
    if (popup) popup.remove();
    if (overlay) overlay.remove();
}

/**
 * Affiche une popup de notification
 * @param {string} message - Message à afficher
 * @param {string} type - Type de message (success, error)
 * @param {number} autoClose - Delay avant fermeture auto (ms), 0 = pas de fermeture auto
 */
function showPopup(message, type = 'info', autoClose = 1500) {
    const existingPopup = document.getElementById('popupNotification');
    const existingOverlay = document.getElementById('popupOverlay');
    if (existingPopup) existingPopup.remove();
    if (existingOverlay) existingOverlay.remove();

    const overlay = document.createElement('div');
    overlay.className = 'popup-overlay';
    overlay.id = 'popupOverlay';
    document.body.appendChild(overlay);

    const popup = document.createElement('div');
    popup.className = 'popup-notification ' + type;
    popup.id = 'popupNotification';
    popup.innerHTML = '<button class="close-btn" onclick="closePopup()">&times;</button><p>' + message + '</p>';
    document.body.appendChild(popup);

    if (autoClose > 0) {
        setTimeout(closePopup, autoClose);
    }
}

/**
 * Initialise la fermeture automatique des popups après le chargement
 * @param {number} delay - Délai en millisecondes (défaut: 3000ms)
 */
function initAutoClosePopup(delay = 500) {
    // Vérifier si le popup existe déjà au chargement
    const popup = document.getElementById('popupNotification');
    if (popup) {
        // Si le popup existe déjà, fermer directement après le délai
        setTimeout(closePopup, delay);
    } else {
        // Sinon attendre le DOMContentLoaded
        window.addEventListener('DOMContentLoaded', function() {
            const popup = document.getElementById('popupNotification');
            if (popup) setTimeout(closePopup, delay);
        });
    }
}

/**
 * Ferme les modaux en cliquant sur le backdrop
 */
function initModalBackdropClose() {
    window.onclick = function(event) {
        if (event.target.className === 'modal' || event.target.classList.contains('modal')) {
            event.target.style.display = "none";
        }
    }
}

/**
 * Affiche/Masque un modal
 * @param {string} modalId - ID du modal à afficher
 */
function showModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'block';
    }
}

/**
 * Cache un modal
 * @param {string} modalId - ID du modal à cacher
 */
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
    }
}

/**
 * Affiche une popup de confirmation pour supprimer
 * @param {number} id - ID de l'élément à supprimer
 * @param {string} name - Nom de l'élément affiché
 * @param {string} message - Message de confirmation personnalisé
 * @param {string} formId - ID du formulaire à soumettre
 */
function confirmDelete(id, name, message, formId = 'deleteForm') {
    if (confirm(message)) {
        document.getElementById('deleteId').value = id;
        document.getElementById(formId).submit();
    }
}

/**
 * Affiche le modal d'ajout (Parents/Élèves)
 */
function showAddModal() {
    document.getElementById('modalTitle').textContent = document.getElementById('formAction').value === 'ajouter' ? 
        'Ajouter un Parent' : 'Inscrire un Élève';
    document.getElementById('formAction').value = 'ajouter';
    document.getElementById('parentId') && (document.getElementById('parentId').value = '');
    document.getElementById('eleveDbId') && (document.getElementById('eleveDbId').value = '');
    
    // Réinitialiser les champs
    const inputs = document.querySelectorAll('input[type="text"], input[type="email"], select, textarea');
    inputs.forEach(input => input.value = '');
    
    // Afficher champs de mot de passe pour ajout
    const passwordDiv = document.getElementById('passwordDiv');
    if (passwordDiv) {
        passwordDiv.style.display = 'block';
        const mdpInput = document.getElementById('mdpInput');
        if (mdpInput) mdpInput.required = true;
    }
    
    showModal(document.getElementById('parentModal') ? 'parentModal' : 'eleveModal');
}

/**
 * Édite un parent
 */
function editParent(parent) {
    document.getElementById('modalTitle').textContent = 'Modifier un Parent';
    document.getElementById('formAction').value = 'modifier';
    document.getElementById('parentId').value = parent.id;
    document.getElementById('nomInput').value = parent.nom;
    document.getElementById('prenomInput').value = parent.prenom;
    document.getElementById('emailInput').value = parent.email;
    document.getElementById('telephoneInput').value = parent.telephone || '';
    
    const passwordDiv = document.getElementById('passwordDiv');
    if (passwordDiv) passwordDiv.style.display = 'none';
    const mdpInput = document.getElementById('mdpInput');
    if (mdpInput) mdpInput.required = false;
    
    showModal('parentModal');
}

/**
 * Édite un élève
 */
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

/**
 * Supprime un parent
 */
function deleteParent(id, name) {
    confirmDelete(id, name, 'Attention: Voulez-vous vraiment supprimer le parent "' + name + '" ? Cette action est irréversible.');
}

/**
 * Supprime un élève
 */
function deleteEleve(id, name) {
    confirmDelete(id, name, 'Attention: Voulez-vous vraiment supprimer l\'élève "' + name + '" ? Cette action est irréversible et supprimera tout son historique de commandes.');
}

/**
 * Modal de réinitialisation du mot de passe (Parents)
 */
function showResetPassword(id, name) {
    document.getElementById('resetParentId').value = id;
    document.getElementById('resetParentName').textContent = 'Parent: ' + name;
    showModal('resetPasswordModal');
}

function closeResetModal() {
    closeModal('resetPasswordModal');
}

/**
 * Modal pour le mot de passe (Panier)
 */
function openPasswordModal() {
    const modal = document.getElementById('passwordModal');
    if (modal) modal.style.display = 'flex';
}

function closePasswordModal() {
    const modal = document.getElementById('passwordModal');
    if (modal) modal.style.display = 'none';
}

/**
 * Modal pour rejeter un paiement
 */
function openRejectModal(factureId) {
    document.getElementById('rejectFactureId').value = factureId;
    const modal = document.getElementById('rejectModal');
    if (modal) modal.style.display = 'flex';
}

function closeRejectModal() {
    const modal = document.getElementById('rejectModal');
    if (modal) {
        modal.style.display = 'none';
        const form = document.getElementById('rejectForm');
        if (form) form.reset();
    }
}
