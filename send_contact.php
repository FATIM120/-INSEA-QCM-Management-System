<?php
session_start(); // Démarrer la session pour la vérification CSRF
include_once __DIR__ . '/includes/header.php';
include_once __DIR__ . '/config/database.php';

// Initialiser les variables
$errors = [];
$success = false;

// Vérifier si le formulaire a été soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification CSRF token
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = __('security_csrf_error');
    } else {
        // Nettoyer et valider les entrées
        $name = isset($_POST['name']) ? htmlspecialchars(trim($_POST['name'])) : '';
        $email = isset($_POST['email']) ? htmlspecialchars(trim($_POST['email'])) : '';
        $message = isset($_POST['message']) ? htmlspecialchars(trim($_POST['message'])) : '';

        // Validation
        if (empty($name) || strlen($name) < 2) {
            $errors[] = __('contact_invalid_name');
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = __('contact_invalid_email');
        }
        if (empty($message) || strlen($message) < 10) {
            $errors[] = __('contact_invalid_message');
        }

        // Si pas d'erreurs, stocker dans la base de données
        if (empty($errors)) {
            try {
                $database = new Database();
                $db = $database->getConnection();

                $query = "INSERT INTO contact_messages (name, email, message, created_at) 
                          VALUES (:name, :email, :message, NOW())";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':message', $message);

                if ($stmt->execute()) {
                    $success = true;
                    // Régénérer le token CSRF après une soumission réussie
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                } else {
                    $errors[] = __('contact_error');
                }
            } catch (PDOException $e) {
                $errors[] = __('contact_error') . ': ' . $e->getMessage();
            }
        }
    }
}
?>

<div class="container">
    <h1><?php echo __('contact_title'); ?></h1>
    <section class="contact-result">
        <?php if ($success): ?>
            <div class="success-message">
                <p><?php echo __('contact_success'); ?></p>
            </div>
            <p><a href="/projet_web/index.php"><?php echo __('back_to_home'); ?></a></p>
        <?php elseif (!empty($errors)): ?>
            <div class="error-message">
                <p><?php echo __('contact_error'); ?></p>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <p><a href="/projet_web/contact.php"><?php echo __('back_to_contact'); ?></a></p>
        <?php else: ?>
            <div class="error-message">
                <p><?php echo __('contact_error_generic'); ?></p>
            </div>
            <p><a href="/projet_web/contact.php"><?php echo __('back_to_contact'); ?></a></p>
        <?php endif; ?>
    </section>
</div>

<link rel="stylesheet" href="/projet_web/assets/css/main.css">
<style>
    .contact-result {
        max-width: 800px;
        margin: 0 auto;
        padding: 20px;
        line-height: 1.6;
        text-align: center;
    }

    .contact-result h1 {
        font-size: 28px;
        color: #2c3e50;
        margin-bottom: 20px;
    }

    .success-message {
        font-size: 18px;
        color: #27ae60;
        margin-bottom: 20px;
        padding: 15px;
        background-color: #e8f8e9;
        border-radius: 4px;
    }

    .error-message {
        font-size: 16px;
        color: #c0392b;
        margin-bottom: 20px;
        padding: 15px;
        background-color: #fdecea;
        border-radius: 4px;
    }

    .error-message ul {
        list-style-type: disc;
        padding-left: 20px;
        text-align: left;
        margin: 10px 0;
    }

    .error-message li {
        margin-bottom: 5px;
    }

    .contact-result a {
        color: #3498db;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.3s ease;
        display: inline-block;
        padding: 10px 15px;
        background-color: #f2f2f2;
        border-radius: 4px;
    }

    .contact-result a:hover {
        color: #2980b9;
        background-color: #e9e9e9;
    }

    [dir="rtl"] .contact-result {
        text-align: right;
    }

    [dir="rtl"] .error-message ul {
        padding-left: 0;
        padding-right: 20px;
    }

    @media (max-width: 600px) {
        .contact-result {
            padding: 15px;
        }

        .contact-result h1 {
            font-size: 24px;
        }

        .success-message,
        .error-message {
            font-size: 16px;
            padding: 10px;
        }
    }
</style>

<?php include_once __DIR__ . '/includes/footer.php'; ?>