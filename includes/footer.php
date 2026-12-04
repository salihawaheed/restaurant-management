<?php
declare(strict_types=1);

$isAdminAreaFooter = str_contains(str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? ''), '/admin/');
$footerBasePath = $isAdminAreaFooter ? '../' : '';
?>
    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <div class="footer-brand-name">Zaytoon &amp; Veranda</div>
                    <p style="color: var(--champagne); font-size: 0.92rem; margin: 0 0 14px;">
                        An inviting multi-cuisine dining destination uniting traditional Pakistani kitchens, wok-fired Chinese classics, handmade Italian favorites, artisan coffee, tea, and desserts.
                    </p>
                    <p style="color: var(--champagne); font-size: 0.86rem; margin: 0;">
                        <strong>Hours:</strong> Daily, 10:00 AM – 12:00 AM (Midnight)
                    </p>
                </div>

                <div class="footer-col">
                    <h4>Explore</h4>
                    <ul class="footer-links">
                        <li><a href="<?= e($footerBasePath) ?>index.php">Home</a></li>
                        <li><a href="<?= e($footerBasePath) ?>menu.php">Full Menu (70 Dishes)</a></li>
                        <li><a href="<?= e($footerBasePath) ?>order.php">Online Food Delivery</a></li>
                        <li><a href="<?= e($footerBasePath) ?>reservation.php">Table Reservations</a></li>
                        <li><a href="<?= e($footerBasePath) ?>services.php">Dining Services</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Information</h4>
                    <ul class="footer-links">
                        <li><a href="<?= e($footerBasePath) ?>about.php">About Us</a></li>
                        <li><a href="<?= e($footerBasePath) ?>contact.php">Contact Us</a></li>
                        <li><a href="<?= e($footerBasePath) ?>privacy.php">Privacy Policy</a></li>
                        <li><a href="<?= e($footerBasePath) ?>terms.php">Terms &amp; Conditions</a></li>
                        <li><a href="<?= e($footerBasePath) ?>admin/dashboard.php">Admin Dashboard</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Visit &amp; Contact</h4>
                    <p style="font-size: 0.9rem; margin: 0 0 8px;">42 Margalla Veranda Boulevard, F-7 Markaz, Islamabad</p>
                    <p style="font-size: 0.9rem; margin: 0 0 8px;">Phone: +92 (51) 555-0194</p>
                    <p style="font-size: 0.9rem; margin: 0 0 14px;">Email: concierge@zaytoonveranda.pk</p>
                    <a href="<?= e($footerBasePath) ?>reservation.php" class="btn btn-primary btn-sm">Reserve a Table</a>
                </div>
            </div>

            <div class="footer-bottom">
                <span>&copy; <?= date('Y') ?> Zaytoon &amp; Veranda Restaurant Management System. All rights reserved.</span>
                <span>Open 10:00 AM – 12:00 AM Daily • Cash on Delivery Available</span>
            </div>
        </div>
    </footer>

    <script src="<?= e($footerBasePath) ?>assets/js/script.js"></script>
</body>
</html>