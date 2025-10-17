<?php
include_once __DIR__ . '/includes/header.php';
?>
<div class="container">
    <h1><?php echo __('terms_title'); ?></h1>
    <section class="terms-content">
        <h2><?php echo __('terms_intro'); ?></h2>
        <p><?php echo __('terms_intro'); ?></p>
        <h2><?php echo __('terms_responsibilities'); ?></h2>
        <p><?php echo __('terms_responsibilities_text'); ?></p>
        <h2><?php echo __('terms_liability'); ?></h2>
        <p><?php echo __('terms_liability_text'); ?></p>
    </section>
</div>
<style>
    .terms-content {
        max-width: 800px;
        margin: 0 auto;
        padding: 20px;
        line-height: 1.6;
    }

    .terms-content h1 {
        font-size: 28px;
        color: #2c3e50;
        margin-bottom: 20px;
        text-align: center;
    }

    .terms-content h2 {
        font-size: 22px;
        color: #34495e;
        margin-top: 30px;
        margin-bottom: 10px;
    }

    .terms-content p {
        font-size: 16px;
        color: #555;
        margin-bottom: 15px;
    }

    [dir="rtl"] .terms-content {
        text-align: right;
    }

    @media (max-width: 600px) {
        .terms-content {
            padding: 15px;
        }

        .terms-content h1 {
            font-size: 24px;
        }

        .terms-content h2 {
            font-size: 20px;
        }
    }
</style>
<?php include_once __DIR__ . '/includes/footer.php'; ?>