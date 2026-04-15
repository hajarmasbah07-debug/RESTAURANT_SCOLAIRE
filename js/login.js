// 
// LOGIN PAGE - JAVASCRIPT
// 



// Auto-fermeture de la popup après 5 secondes
document.addEventListener('DOMContentLoaded', function () {
    const popup = document.getElementById('popupNotification');
    if (popup) {
        setTimeout(closePopup, 500);
    }
});

// Basculer la visibilité du mot de passe
function togglePassword() {
    const passwordInput = document.getElementById('mot_de_passe');
    const eyeIcon = document.getElementById('eyeIcon');

    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        eyeIcon.innerHTML = `
            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
            <line x1="1" y1="1" x2="23" y2="23"></line>
        `;
    } else {
        passwordInput.type = 'password';
        eyeIcon.innerHTML = `
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
            <circle cx="12" cy="12" r="3"></circle>
        `;
    }
}

// Remplir automatiquement les identifiants de test
function fillCredentials(email, password) {
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('mot_de_passe');

    // Animation de remplissage
    emailInput.value = '';
    passwordInput.value = '';

    let emailIndex = 0;
    let passwordIndex = 0;

    const emailInterval = setInterval(() => {
        if (emailIndex < email.length) {
            emailInput.value += email[emailIndex];
            emailIndex++;
        } else {
            clearInterval(emailInterval);
        }
    }, 50);

    setTimeout(() => {
        const passwordInterval = setInterval(() => {
            if (passwordIndex < password.length) {
                passwordInput.value += password[passwordIndex];
                passwordIndex++;
            } else {
                clearInterval(passwordInterval);
                // Focus sur le bouton de connexion
                document.querySelector('.btn-submit').focus();
            }
        }, 50);
    }, email.length * 50 + 100);

    // Effet visuel sur le champ
    emailInput.focus();
    emailInput.style.borderColor = '#6366f1';
    emailInput.style.boxShadow = '0 0 0 4px rgba(99, 102, 241, 0.1)';

    setTimeout(() => {
        passwordInput.focus();
        passwordInput.style.borderColor = '#6366f1';
        passwordInput.style.boxShadow = '0 0 0 4px rgba(99, 102, 241, 0.1)';
    }, email.length * 50 + 100);
}

// Validation du formulaire
document.addEventListener('DOMContentLoaded', function () {
    const loginForm = document.getElementById('loginForm');

    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('mot_de_passe').value;

            // Validation basique
            if (!email || !password) {
                e.preventDefault();
                showNotification('Veuillez remplir tous les champs', 'error');
                return false;
            }

            // Validation format email
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                showNotification('Format d\'email invalide', 'error');
                return false;
            }

            // Afficher un loader sur le bouton
            const submitBtn = loginForm.querySelector('.btn-submit');
            submitBtn.innerHTML = `
                <svg class="spinner" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
                    <path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"></path>
                </svg>
                <span>Connexion en cours...</span>
            `;
            submitBtn.disabled = true;
        });
    }
});

// Afficher une notification personnalisée (pour validation JS)
function showNotification(message, type = 'info') {
    // Créer l'overlay
    const overlay = document.createElement('div');
    overlay.className = 'popup-overlay';
    overlay.id = 'popupOverlay';
    overlay.onclick = closePopup;

    // Créer la notification
    const notification = document.createElement('div');
    notification.className = `popup-notification ${type}`;
    notification.id = 'popupNotification';

    // Icône selon le type
    let icon = '';
    if (type === 'success') {
        icon = `
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
        `;
    } else if (type === 'error') {
        icon = `
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="15" y1="9" x2="9" y2="15"></line>
                <line x1="9" y1="9" x2="15" y2="15"></line>
            </svg>
        `;
    } else {
        icon = `
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
        `;
    }

    notification.innerHTML = `
        <button class="close-btn" onclick="closePopup()">&times;</button>
        <div class="popup-icon">${icon}</div>
        <p>${message}</p>
    `;

    document.body.appendChild(overlay);
    document.body.appendChild(notification);

    // Auto-fermeture après 5 secondes
    setTimeout(closePopup, 5000);
}

// Animation CSS pour JS
const style = document.createElement('style');
style.textContent = `
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    .spinner { animation: spin 1s linear infinite; }
    @keyframes fadeOut { from { opacity: 1; } to { opacity: 0; } }
    @keyframes slideOutUp {
        from { opacity: 1; transform: translate(-50%, -50%); }
        to { opacity: 0; transform: translate(-50%, -70%); }
    }
`;
document.head.appendChild(style);

// Effet parallax léger sur la sidebar
if (window.innerWidth > 992) {
    document.addEventListener('mousemove', function (e) {
        const sidebar = document.querySelector('.auth-sidebar-content');
        if (sidebar) {
            const xAxis = (window.innerWidth / 2 - e.pageX) / 50;
            const yAxis = (window.innerHeight / 2 - e.pageY) / 50;
            sidebar.style.transform = `translate(${xAxis}px, ${yAxis}px)`;
        }
    });
}
