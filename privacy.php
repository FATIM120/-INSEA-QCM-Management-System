<?php
include_once __DIR__ . '/includes/header.php';
?>
<div class="container">
    <h1><?php echo __('privacy_title'); ?></h1>
    <section class="privacy-content">
        <h2><?php echo __('privacy_intro'); ?></h2>
        <p><?php echo __('privacy_intro'); ?></p>
        <h2><?php echo __('privacy_data'); ?></h2>
        <p><?php echo __('privacy_data_text'); ?></p>
        <h2><?php echo __('privacy_rights'); ?></h2>
        <p><?php echo __('privacy_rights_text'); ?></p>
    </section>
</div>
<style>
    .privacy-content {
        max-width: 800px;
        margin: 0 auto;
        padding: 20px;
        line-height: 1.6;
    }

    .privacy-content h1 {
        font-size: 28px;
        color: #2c3e50;
        margin-bottom: 20px;
        text-align: center;
    }

    .privacy-content h2 {
        font-size: 22px;
        color: #34495e;
        margin-top: 30px;
        margin-bottom: 10px;
    }

    .privacy-content p {
        font-size: 16px;
        color: #555;
        margin-bottom: 15px;
    }

    [dir="rtl"] .privacy-content {
        text-align: right;
    }

    @media (max-width: 600px) {
        .privacy-content {
            padding: 15px;
        }

        .privacy-content h1 {
            font-size: 24px;
        }

        .privacy-content h2 {
            font-size: 20px;
        }
    }
</style>
<?php include_once __DIR__ . '/includes/footer.php'; ?>