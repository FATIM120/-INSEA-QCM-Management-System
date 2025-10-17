</div>
<footer>
    <div class="container">
        <p class="copyright"><?php echo __('copyright'); ?></p>
        <div class="footer-links">
            <a href="/projet_web/terms.php"><?php echo __('terms'); ?></a>
            <a href="/projet_web/privacy.php"><?php echo __('privacy'); ?></a>
            <a href="/projet_web/contact.php"><?php echo __('contact'); ?></a>
        </div>
        <div class="footer-social">
            <a href="https://facebook.com" target="_blank" title="Facebook" class="social-link">
                <i class="fab fa-facebook-f social-icon"></i>
            </a>
            <a href="https://twitter.com" target="_blank" title="Twitter" class="social-link">
                <i class="fab fa-twitter social-icon"></i>
            </a>
            <a href="https://linkedin.com" target="_blank" title="LinkedIn" class="social-link">
                <i class="fab fa-linkedin-in social-icon"></i>
            </a>
            <a href="https://instagram.com" target="_blank" title="Instagram" class="social-link">
                <i class="fab fa-instagram social-icon"></i>
            </a>
        </div>
    </div>
</footer>
<!-- FontAwesome CDN for social media icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
<style>
    /* Professional Footer Styling */
    

    footer .container {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }

    footer .copyright {
        margin: 0 0 15px 0;
        opacity: 0.9;
        font-size: 15px;
    }

    footer .footer-links {
        display: flex;
        gap: 25px; /* Space between links */
        margin-bottom: 20px;
    }

    footer .footer-links a {
        color: #ecf0f1;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.3s ease, transform 0.2s ease;
    }

    footer .footer-links a:hover {
        color: #3498db; /* Blue hover effect */
        transform: translateY(-2px); /* Slight lift on hover */
    }

    footer .footer-social {
        display: flex;
        gap: 15px; /* Space between social icons */
    }

    footer .social-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
    }

    footer .social-icon {
        font-size: 24px; /* Icon size */
        color: #ecf0f1; /* Light gray to match text */
        transition: transform 0.3s ease, color 0.3s ease;
    }

    footer .social-icon:hover {
        transform: scale(1.2); /* Slight zoom on hover */
        color: #3498db; /* Blue hover effect */
    }

    /* RTL support for footer */
    [dir="rtl"] .footer-links {
        flex-direction: row-reverse; /* Reverse link order */
    }

    [dir="rtl"] .footer-social {
        flex-direction: row-reverse; /* Reverse social icon order */
    }

    [dir="rtl"] .footer-links a,
    [dir="rtl"] .footer-social a {
        margin: 0 12px; /* Adjust spacing for RTL */
    }

    /* Responsive design */
    @media (max-width: 600px) {
        footer .footer-links {
            flex-direction: column;
            gap: 12px;
            margin-bottom: 15px;
        }

        footer .footer-social {
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }
    }
</style>
</body>
</html>