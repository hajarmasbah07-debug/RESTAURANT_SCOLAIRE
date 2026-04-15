<?php
// config.php - Configuration de la base de données
session_start();

// Paramètres de connexion à la base de données
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_NAME', 'restaurant_ecole');

// Connexion à la base de données
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Fonction pour afficher les messages flash
function setFlashMessage($message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'];
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        return ['message' => $message, 'type' => $type];
    }
    return null;
}

// Fonction pour vérifier si l'utilisateur est connecté
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Fonction pour vérifier si l'utilisateur est chef
function isChef() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'chef';
}

// Fonction pour vérifier si l'utilisateur est élève
function isEleve() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'eleve';
}

// Fonction pour vérifier si l'utilisateur est parent
function isParent() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'parent';
}

// Fonction pour vérifier si l'utilisateur est admin
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

// Fonction pour obtenir les enfants d'un parent
function getParentChildren($pdo, $parent_id) {
    $stmt = $pdo->prepare("SELECT * FROM eleves WHERE parent_id = ? ORDER BY nom, prenom");
    $stmt->execute([$parent_id]);
    return $stmt->fetchAll();
}

// Fonction pour vérifier si un ID élève existe
function eleveExists($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM eleves WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}
function displayLogo() {
    // Déterminer le chemin relatif en fonction du répertoire courant
    $current_file = $_SERVER['SCRIPT_NAME'] ?? '';
    if (strpos($current_file, '/admin/') !== false) {
        $logo_path = '../../images/logo.jpg';
        $home_path = '../admin_dashboard.php';
    } else {
        $logo_path = '../images/logo.jpg';
        $home_path = 'index.php';
    }
    
    echo '<a href="' . $home_path . '" class="logo" style="display: flex; align-items: center;">';
    echo '<img src="' . $logo_path . '" alt="Restaurant Ensakh" style="height: 90px; width: 190px;">';
    echo '</a>';
}
function redirect($url) {
    header("Location: $url");
    exit(); // Toujours terminer l'exécution après une redirection
}
?>