<?php
declare(strict_types=1);

$pageTitle = 'Privacy Policy | Zayvora Multi-Cuisine Restaurant,restaurant management project';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <span class="section-eyebrow" style="color: var(--champagne);">Guest Trust &amp; Transparency</span>
        <h1>Privacy Policy</h1>
        <p>
            How Zaytoon &amp; Veranda collects, protects, and respects your personal information when you dine with us, reserve a table, or order food online.
        </p>
        <div class="breadcrumb-trail">
            <a href="index.php">Home</a>
            <span>/</span>
            <span>Privacy Policy</span>
        </div>
    </div>
</section>

<section class="section-padding bg-ivory">
    <div class="container" style="max-width: 960px;">
        <div class="form-panel" style="padding: 40px;">
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; padding-bottom: 18px; margin-bottom: 28px; border-bottom: 1px solid var(--border-soft);">
                <span class="section-eyebrow" style="margin: 0;">Official Policy Document</span>
                <span style="font-size: 0.85rem; color: var(--ink-muted);">Effective Date: January 1, <?= date('Y') ?></span>
            </div>

            <!-- 1. Introduction -->
            <article style="margin-bottom: 28px;">
                <h2 style="font-size: 1.75rem; margin-bottom: 10px;">1. Introduction</h2>
                <p style="color: var(--ink-muted); margin: 0;">
                    At <strong>Zaytoon &amp; Veranda</strong>, we value the privacy and trust of every guest who visits our restaurant, browses our multi-cuisine menu, reserves a dining table, or places an online delivery order. This Privacy Policy explains what information we collect, why we collect it, and how we keep it safe within our restaurant management system.
                </p>
            </article>

            <!-- 2. Information We Collect -->
            <article style="margin-bottom: 28px;">
                <h2 style="font-size: 1.75rem; margin-bottom: 10px;">2. Information We Collect</h2>
                <p style="color: var(--ink-muted); margin-bottom: 10px;">
                    Because our website operates without mandatory account registration or login, we only collect information that you voluntarily provide when using our services:
                </p>
                <ul style="color: var(--ink-muted); padding-left: 20px; margin: 0;">
                    <li style="margin-bottom: 6px;"><strong>Online Food Delivery Orders:</strong> Full name, contact phone number, delivery street address, selected dishes, quantities, and order notes.</li>
                    <li style="margin-bottom: 6px;"><strong>Online Table Reservations:</strong> Guest name, phone number, email address, preferred booking date, booking time (between 10:00 AM and 12:00 AM), party size, selected table, and special dining requests.</li>
                    <li style="margin-bottom: 6px;"><strong>Contact &amp; Catering Inquiries:</strong> Name, email address, phone number, subject, and message content submitted through our Contact Us form.</li>
                </ul>
            </article>

            <!-- 3. How We Use Information -->
            <article style="margin-bottom: 28px;">
                <h2 style="font-size: 1.75rem; margin-bottom: 10px;">3. How We Use Information</h2>
                <p style="color: var(--ink-muted); margin-bottom: 10px;">
                    The personal details you share are used strictly to fulfill your hospitality requests:
                </p>
                <ul style="color: var(--ink-muted); padding-left: 20px; margin: 0;">
                    <li style="margin-bottom: 6px;">Preparing, dispatching, and confirming Cash on Delivery food orders.</li>
                    <li style="margin-bottom: 6px;">Checking real-time table availability, preventing overlapping table bookings, and confirming your dining reservation.</li>
                    <li style="margin-bottom: 6px;">Responding to customer questions, dietary requests, and catering inquiries.</li>
                    <li style="margin-bottom: 6px;">Maintaining internal kitchen, order status, and customer service records.</li>
                </ul>
            </article>

            <!-- 4. Customer Privacy -->
            <article style="margin-bottom: 28px;">
                <h2 style="font-size: 1.75rem; margin-bottom: 10px;">4. Customer Privacy</h2>
                <p style="color: var(--ink-muted); margin: 0;">
                    We never sell, rent, trade, or distribute customer names, phone numbers, email addresses, or home delivery addresses to third-party advertisers or external marketing brokers. Your information is accessed solely by authorized restaurant kitchen, delivery, and hospitality management personnel.
                </p>
            </article>

            <!-- 5. Data Protection -->
            <article style="margin-bottom: 28px;">
                <h2 style="font-size: 1.75rem; margin-bottom: 10px;">5. Data Protection</h2>
                <p style="color: var(--ink-muted); margin: 0;">
                    Our application stores order, reservation, and inquiry records in a structured MySQL relational database using parameterized PDO prepared statements, server-side input validation, and output encoding to safeguard guest data against unauthorized access or tampering.
                </p>
            </article>

            <!-- 6. Cookies -->
            <article style="margin-bottom: 28px;">
                <h2 style="font-size: 1.75rem; margin-bottom: 10px;">6. Cookies &amp; Browser Storage</h2>
                <p style="color: var(--ink-muted); margin: 0;">
                    Our website uses essential PHP session cookies and browser local storage solely to remember the dishes and quantities you place in your shopping cart while navigating between pages. No third-party tracking or behavioral advertising cookies are used.
                </p>
            </article>

            <!-- 7. Contact Information -->
            <article style="padding: 22px; background-color: var(--cream); border-radius: var(--radius-md); border: 1px solid var(--border-soft);">
                <h2 style="font-size: 1.65rem; margin-bottom: 10px;">7. Contact Information</h2>
                <p style="color: var(--ink-muted); margin-bottom: 10px;">
                    If you have any questions regarding this Privacy Policy or wish to request an update to your order or reservation record, please contact our hospitality desk:
                </p>
                <p style="color: var(--ink-dark); font-size: 0.94rem; margin: 0;">
                    <strong>Zaytoon &amp; Veranda</strong><br>
                    42 Margalla Veranda Boulevard, F-7 Markaz, Islamabad<br>
                    Phone: +92 (51) 555-0194 &nbsp;|&nbsp; Email: concierge@zaytoonveranda.pk<br>
                    Operating Hours: Daily, 10:00 AM – 12:00 AM (Midnight)
                </p>
            </article>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>