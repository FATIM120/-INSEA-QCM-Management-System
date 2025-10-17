<?php
// Configuration de la gestion des langues

// Définition des langues disponibles
$available_languages = [
    'fr' => [
        'code' => 'fr',
        'name' => 'Français',
        'flag' => 'france.svg'
    ],
    'en' => [
        'code' => 'en',
        'name' => 'English',
        'flag' => 'united-kingdom.svg'
    ],
    'es' => [
        'code' => 'es',
        'name' => 'Español',
        'flag' => 'spain.svg'
    ],
    'ar' => [
        'code' => 'ar',
        'name' => 'العربية',
        'flag' => 'arabic.svg',
        'rtl' => true // Direction de droite à gauche pour l'arabe
    ]
];

// Définition de la langue par défaut
$default_language = 'fr';

// Fonction pour obtenir la langue actuelle
function getCurrentLanguage() {
    global $default_language, $available_languages;
    
    // Si une langue est définie dans la session
    if (isset($_SESSION['language']) && array_key_exists($_SESSION['language'], $available_languages)) {
        return $_SESSION['language'];
    }
    
    // Si une langue est définie dans un cookie
    if (isset($_COOKIE['language']) && array_key_exists($_COOKIE['language'], $available_languages)) {
        return $_COOKIE['language'];
    }
    
    // Si une langue est définie dans l'URL
    if (isset($_GET['lang']) && array_key_exists($_GET['lang'], $available_languages)) {
        return $_GET['lang'];
    }
    
    // Langue par défaut
    return $default_language;
}

// Fonction pour changer la langue
function setLanguage($lang_code) {
    global $available_languages;
    
    if (array_key_exists($lang_code, $available_languages)) {
        $_SESSION['language'] = $lang_code;
        setcookie('language', $lang_code, time() + (86400 * 30), "/"); // Cookie valide 30 jours
        return true;
    }
    return false;
}

// Initialiser la langue courante
$current_language = getCurrentLanguage();

// Charger les traductions
function loadTranslations($lang_code) {
    $translations = [];
    $file_path = __DIR__ . "/../lang/{$lang_code}.php";
    
    if (file_exists($file_path)) {
        include $file_path;
    } else {
        // Si le fichier de langue n'existe pas, utiliser les traductions par défaut
        include __DIR__ . "/../lang/fr.php";
    }
    
    return $translations;
}

// Fonction pour obtenir une traduction
function __($key, $placeholders = []) {
    global $translations;
    
    if (isset($translations[$key])) {
        $text = $translations[$key];
        
        // Remplacer les placeholders
        if (!empty($placeholders)) {
            foreach ($placeholders as $placeholder => $value) {
                $text = str_replace("{{$placeholder}}", $value, $text);
            }
        }
        
        return $text;
    }
    
    // Si la clé n'existe pas, retourner la clé elle-même
    return $key;
}

// Charger les traductions pour la langue courante
$translations = loadTranslations($current_language);

// Définir la direction du texte (RTL ou LTR)
$text_direction = isset($available_languages[$current_language]['rtl']) && $available_languages[$current_language]['rtl'] ? 'rtl' : 'ltr';