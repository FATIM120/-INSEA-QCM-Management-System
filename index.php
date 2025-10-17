<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include language configuration
include_once 'config/languages.php';

// Handle language change before any output
if (isset($_GET['lang']) && !empty($_GET['lang'])) {
    setLanguage($_GET['lang']);
    $redirect_url = strtok($_SERVER['REQUEST_URI'], '?');
    header("Location: $redirect_url");
    exit();
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        header("Location: admin/dashboard.php");
        exit();
    } else {
        header("Location: student/dashboard.php");
        exit();
    }
}

// Include header after all redirects
include_once 'includes/header.php';
?>

<!-- Style CSS ajouté directement dans le fichier index -->
<style>
.background2 {
    background: url('/projet_web/assets/image/background2.jpg') no-repeat center center;
    background-size: cover;
    min-height: 100vh;
    padding: 40px;
}
</style>

<!-- Ajout de la classe background2 -->

<div class="background2">
    <div class="card">
        <h1><?php echo __('welcome_message'); ?></h1>
        <p><?php echo __('welcome_description'); ?></p>
        
        <h2><?php echo __('login'); ?> / <?php echo __('register'); ?></h2>
        <p><?php echo __('dont_have_account'); ?></p>
        
        <div style="margin: 20px 0;">
            <a href="auth/login.php" class="btn"><?php echo __('sign_in'); ?></a>
            <a href="auth/register.php" class="btn btn-success"><?php echo __('sign_up'); ?></a>
        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>