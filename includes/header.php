<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration
include_once __DIR__ . '/../config/database.php';

// Include language configuration
include_once __DIR__ . '/../config/languages.php';

// Handle language change before any output
if (isset($_GET['lang']) && !empty($_GET['lang'])) {
    if (setLanguage($_GET['lang'])) {
        $redirect_url = strtok($_SERVER['REQUEST_URI'], '?');
        header("Location: $redirect_url");
        exit();
    }
}

// Create a database connection
$database = new Database();
$db = $database->getConnection();

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to check if user is admin
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Function to check if user is student
function isStudent() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'student';
}

// Redirect if not authorized
function redirectIfNotAuthorized($requiredRole = null) {
    if (!isLoggedIn()) {
        header("Location: /projet_web/auth/login.php");
        exit();
    }
    
    if ($requiredRole && $_SESSION['user_role'] !== $requiredRole) {
        if ($_SESSION['user_role'] === 'admin') {
            header("Location: /projet_web/admin/dashboard.php");
        } else {
            header("Location: /projet_web/student/dashboard.php");
        }
        exit();
    }
}

// Get student photo and name from session if logged in as student
$user_photo = null;
$user_fullname = '';
if (isLoggedIn() && isStudent()) {
    $user_photo = isset($_SESSION['photo_etud']) ? $_SESSION['photo_etud'] : null;
    $user_fullname = isset($_SESSION['prenom']) && isset($_SESSION['nom']) 
        ? $_SESSION['prenom'] . ' ' . $_SESSION['nom'] 
        : '';
}
?>
<!DOCTYPE html>
<html lang="<?php echo $current_language; ?>" dir="<?php echo $text_direction; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('site_title'); ?></title>
    <link rel="stylesheet" href="/projet_web/assets/css/style.css">
    <style>
        /* Styles pour les éléments multilingues */
        .lang-selector {
            display: flex;
            align-items: center;
            margin-left: 15px;
        }
        
        .lang-selector .flag-icon {
            margin-right: 5px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            cursor: pointer;
            object-fit: cover;
        }
        
        .lang-selector .active {
            border: 2px solid #ffcc00;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            margin-left: 10px;
        }
        
        .user-photo {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 8px;
        }
        
        .user-name {
            font-size: 14px;
            color: #fff;
            max-width: 150px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* RTL support */
        [dir="rtl"] .lang-selector .flag-icon {
            margin-right: 0;
            margin-left: 5px;
        }
        
        [dir="rtl"] .user-photo {
            margin-right: 0;
            margin-left: 8px;
        }

        .logo img {
            width: 40px;
            height: 40px;
            margin-right: 12px;
            border-radius: 8px; /* Slightly rounded corners for a professional look */
            border: 1px solid #dcdcdc; /* Subtle silver border */
            background: linear-gradient(145deg, #ffffff, #e6e6e6); /* Light gradient background */
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15); /* Soft shadow for depth */
            object-fit: contain; /* Preserve logo proportions */
            transition: all 0.3s ease; /* Smooth transition for hover */
        }

        .logo img:hover {
            transform: translateY(-2px); /* Slight lift on hover */
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2); /* Enhanced shadow on hover */
            border-color: #007bff; /* Blue border on hover for professionalism */
        }

        /* Ensure user info appears next to flags */
        .nav-links {
            display: flex;
            align-items: center;
        }

        /* Styling for INSEA and Plateforme Educative */
        .logo {
            display: flex;
            align-items: center;
        }

        .logo-text {
            text-align: center; /* Center the text */
        }

        .logo-title {
            margin: 0;
            font-family: 'Arial', sans-serif;
            color: #fff;
            line-height: 1.2;
        }

        .logo-title.main {
            font-size: 24px;
            font-weight: bold;
            text-transform: uppercase;
            display: inline-block; /* Ensure centering works */
        }

        .logo-title.subtitle {
            font-size: 14px;
            font-weight: normal;
            opacity: 0.8;
            display: block; /* Stack below INSEA */
        }
    </style>
</head>
<body>
    <header>
        <div class="navbar">
            <div class="lang-selector">
                <div class="logo">
                    <img src="/projet_web/assets/image/logo.png" alt="logo">
                    <?php foreach ($available_languages as $lang): ?>
                        <a href="?lang=<?php echo $lang['code']; ?>" title="<?php echo $lang['name']; ?>">
                            <img src="/projet_web/assets/img/flags/<?php echo $lang['flag']; ?>" 
                                 alt="<?php echo $lang['name']; ?>" 
                                 class="flag-icon <?php echo ($current_language == $lang['code']) ? 'active' : ''; ?>">
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="logo">
                <div class="logo-text">
                    <p class="logo-title main">INSEA</p>
                    <p class="logo-title subtitle">Plateforme Éducative</p>
                </div>
            </div>
            <ul class="nav-links">
                <?php if (!isLoggedIn()): ?>
                    <li><a href="/projet_web/index.php"><?php echo __('home'); ?></a></li>
                    <li><a href="/projet_web/auth/login.php"><?php echo __('login'); ?></a></li>
                    <li><a href="/projet_web/auth/register.php"><?php echo __('register'); ?></a></li>
                <?php elseif (isAdmin()): ?>
                    <li><a href="/projet_web/admin/dashboard.php"><?php echo __('dashboard'); ?></a></li>
                    <li><a href="/projet_web/admin/students.php"><?php echo __('manage_students'); ?></a></li>
                    <li><a href="/projet_web/admin/qcm.php"><?php echo __('manage_qcm'); ?></a></li>
                    <li><a href="/projet_web/admin/view_results.php"><?php echo __('qcm_results'); ?></a></li>
                    <li><a href="/projet_web/admin_messages.php"><?php echo __('admin_messges'); ?></a></li>
                    <li><a href="/projet_web/auth/logout.php"><?php echo __('logout'); ?></a></li>
                    
                <?php elseif (isStudent()): ?>
                    <li><a href="/projet_web/student/dashboard.php"><?php echo __('dashboard'); ?></a></li>
                    <li><a href="/projet_web/student/view_results.php"><?php echo __('qcm_results'); ?></a></li>
                    <li><a href="/projet_web/auth/logout.php"><?php echo __('logout'); ?></a></li>
                <?php endif; ?>
                
                <!-- Sélecteur de langue -->
                <li>
                    <!-- Informations utilisateur (photo et nom) si connecté en tant qu'étudiant -->
                    <?php if (isLoggedIn() && isStudent() && !empty($user_fullname)): ?>
                        <span class="user-info">
                            <?php if (!empty($user_photo)): ?>
                                <img src="/projet_web/uploads/<?php echo htmlspecialchars($user_photo); ?>" alt="Photo de profil" class="user-photo">
                            <?php else: ?>
                                <img src="/projet_web/assets/image/default-avatar.png" alt="Photo par défaut" class="user-photo">
                            <?php endif; ?>
                            <span class="user-name"><?php echo htmlspecialchars($user_fullname); ?></span>
                        </span>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </header>
    <div class="container">