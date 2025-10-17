<?php
session_start(); // Démarrer la session pour le token CSRF
include_once __DIR__ . '/includes/header.php';

// Générer un token CSRF
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<div class="container">
    <h1><?php echo __('contact_title'); ?></h1>
    <section class="contact-content">
        <div class="contact-intro">
            <p><?php echo __('contact_intro'); ?></p>
        </div>
        <div class="contact-form">
            <h2><?php echo __('contact_form_title'); ?></h2>
            <form action="/projet_web/send_contact.php" method="POST" id="contact-form">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="form-group">
                    <label for="name"><?php echo __('contact_form_name'); ?></label>
                    <input type="text" id="name" name="name" minlength="2" required>
                    <div class="form-error" id="name-error"></div>
                </div>
                <div class="form-group">
                    <label for="email"><?php echo __('contact_form_email'); ?></label>
                    <input type="email" id="email" name="email" required>
                    <div class="form-error" id="email-error"></div>
                </div>
                <div class="form-group">
                    <label for="message"><?php echo __('contact_form_message'); ?></label>
                    <textarea id="message" name="message" rows="5" minlength="10" required></textarea>
                    <div class="form-error" id="message-error"></div>
                </div>
                <button type="submit" id="submit-btn"><?php echo __('contact_form_submit'); ?></button>
            </form>
        </div>
        <div class="contact-details">
            <h2><?php echo __('contact_details'); ?></h2>
            <p><strong><?php echo __('contact_email_label'); ?>:</strong> <?php echo __('contact_email'); ?></p>
            <p><strong><?php echo __('contact_phone_label'); ?>:</strong> <?php echo __('contact_phone'); ?></p>
            <p><strong><?php echo __('contact_address_label'); ?>:</strong> <?php echo __('contact_address'); ?></p>
        </div>
    </section>
</div>

<link rel="stylesheet" href="/projet_web/assets/css/main.css">
<style>
    .contact-content {
        max-width: 800px;
        margin: 0 auto;
        padding: 20px;
        line-height: 1.6;
    }

    .contact-content h1 {
        font-size: 28px;
        color: #2c3e50;
        margin-bottom: 20px;
        text-align: center;
    }

    .contact-content h2 {
        font-size: 22px;
        color: #34495e;
        margin-top: 30px;
        margin-bottom: 10px;
    }

    .contact-content p {
        font-size: 16px;
        color: #555;
        margin-bottom: 15px;
    }

    .contact-intro {
        margin-bottom: 30px;
        text-align: center;
    }

    .contact-form {
        margin: 20px 0;
        background-color: #f9f9f9;
        padding: 20px;
        border-radius: 5px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }

    .form-group {
        margin-bottom: 20px;
        position: relative;
    }

    .form-group label {
        display: block;
        font-size: 16px;
        color: #34495e;
        margin-bottom: 5px;
    }

    .form-group input,
    .form-group textarea {
        width: 100%;
        padding: 10px;
        font-size: 16px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
        transition: border-color 0.3s ease;
    }

    .form-group input:focus,
    .form-group textarea:focus {
        border-color: #3498db;
        outline: none;
    }

    .form-group textarea {
        resize: vertical;
    }

    .form-error {
        color: #c0392b;
        font-size: 14px;
        margin-top: 5px;
        min-height: 20px;
    }

    button[type="submit"] {
        background-color:#1b5e20;
        color: #fff;
        padding: 12px 20px;
        border: none;
        border-radius: 4px;
        font-size: 16px;
        cursor: pointer;
        transition: background-color 0.3s ease;
    }

    button[type="submit"]:hover {
        background-color: #2980b9;
    }

    .contact-details {
        margin-top: 30px;
        padding: 20px;
        background-color: #f9f9f9;
        border-radius: 5px;
    }

    .contact-details p {
        margin-bottom: 10px;
    }

    [dir="rtl"] .contact-content,
    [dir="rtl"] .contact-details {
        text-align: right;
    }

    [dir="rtl"] .form-group label {
        text-align: right;
    }

    @media (max-width: 600px) {
        .contact-content {
            padding: 15px;
        }

        .contact-content h1 {
            font-size: 24px;
        }

        .contact-content h2 {
            font-size: 20px;
        }

        .form-group input,
        .form-group textarea {
            font-size: 14px;
        }

        button[type="submit"] {
            font-size: 14px;
            padding: 10px 15px;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('contact-form');
    const nameInput = document.getElementById('name');
    const emailInput = document.getElementById('email');
    const messageInput = document.getElementById('message');
    const nameError = document.getElementById('name-error');
    const emailError = document.getElementById('email-error');
    const messageError = document.getElementById('message-error');
    
    // Fonction de validation d'email
    function validateEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    // Validation du formulaire côté client
    form.addEventListener('submit', function(e) {
        let isValid = true;
        
        // Validation du nom
        if (nameInput.value.trim().length < 2) {
            nameError.textContent = '<?php echo __('contact_invalid_name_js'); ?>';