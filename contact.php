<?php
declare(strict_types=1);

$pageTitle = 'Contact Us | Zayvora Multi-Cuisine Restaurant' restaurant management system;
require_once __DIR__ . '/includes/header.php';

$successMessage = '';
$errorMessages = [];

$formData = [
    'customer_name' => '',
    'email'         => '',
    'phone'         => '',
    'subject'       => '',
    'message'       => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['customer_name'] = trim((string) ($_POST['customer_name'] ?? ''));
    $formData['email']         = trim((string) ($_POST['email'] ?? ''));
    $formData['phone']         = trim((string) ($_POST['phone'] ?? ''));
    $formData['subject']       = trim((string) ($_POST['subject'] ?? ''));
    $formData['message']       = trim((string) ($_POST['message'] ?? ''));

    if ($formData['customer_name'] === '' || mb_strlen($formData['customer_name']) < 2) {
        $errorMessages[] = 'Please enter your full name (at least 2 characters).';
    }
    if ($formData['email'] === '' || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errorMessages[] = 'Please provide a valid email address.';
    }
    if ($formData['phone'] === '' || mb_strlen($formData['phone']) < 7) {
        $errorMessages[] = 'Please enter a valid contact phone number.';
    }
    if ($formData['subject'] === '' || mb_strlen($formData['subject']) < 3) {
        $errorMessages[] = 'Please enter a subject for your message.';
    }
    if ($formData['message'] === '' || mb_strlen($formData['message']) < 10) {
        $errorMessages[] = 'Please enter your message (at least 10 characters).';
    }

    if (empty($errorMessages)) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO contact_messages (customer_name, email, phone, subject, message)
                 VALUES (:customer_name, :email, :phone, :subject, :message)'
            );
            $stmt->execute([
                ':customer_name' => $formData['customer_name'],
                ':email'         => $formData['email'],
                ':phone'         => $formData['phone'],
                ':subject'       => $formData['subject'],
                ':message'       => $formData['message'],
            ]);

            $successMessage = 'Thank you, ' . $formData['customer_name'] . '! Your message has been received and saved. Our concierge team will respond shortly.';
            $formData = [
                'customer_name' => '',
                'email'         => '',
                'phone'         => '',
                'subject'       => '',
                'message'       => '',
            ];
        } catch (PDOException $e) {
            error_log('Contact Form Error: ' . $e->getMessage());
            $errorMessages[] = 'Unable to submit your message right now. Please try again shortly.';
        }
    }
}
?>

<section class="page-banner">
    <div class="container">
        <span class="section-eyebrow" style="color: var(--champagne);">Hospitality Concierge</span>
        <h1>Contact Us</h1>
        <p>
            Have a question about private dining, catering events, menu allergens, or online delivery? We are here to assist you every day from 10:00 AM to 12:00 AM.
        </p>
        <div class="breadcrumb-trail">
            <a href="index.php">Home</a>
            <span>/</span>
            <span>Contact Us</span>
        </div>
    </div>
</section>

<section class="section-padding bg-ivory">
    <div class="container">
        <div class="grid-2" style="align-items: start;">
            <!-- Contact Form -->
            <div class="form-panel">
                <span class="section-eyebrow">Direct Inquiry</span>
                <h2 style="font-size: 2rem; margin-bottom: 8px;">Send Us a Message</h2>
                <p style="color: var(--ink-muted); font-size: 0.92rem; margin-bottom: 22px;">
                    Complete the form below and our guest relations desk will get back to you promptly.
                </p>

                <?php if ($successMessage !== ''): ?>
                    <div class="alert alert-success" role="alert">
                        <?= e($successMessage) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errorMessages)): ?>
                    <div class="alert alert-error" role="alert">
                        <strong>Please correct the following:</strong>
                        <ul style="margin: 6px 0 0 18px; padding: 0;">
                            <?php foreach ($errorMessages as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="contact.php" data-validate="true" novalidate>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="customer_name">Customer Name *</label>
                            <input
                                type="text"
                                id="customer_name"
                                name="customer_name"
                                class="form-control"
                                placeholder="e.g., Zainab Farooq"
                                value="<?= e($formData['customer_name']) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control"
                                placeholder="e.g., zainab@example.com"
                                value="<?= e($formData['email']) ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="phone">Phone Number *</label>
                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                class="form-control"
                                placeholder="e.g., +92 300 1234567"
                                value="<?= e($formData['phone']) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="subject">Subject *</label>
                            <input
                                type="text"
                                id="subject"
                                name="subject"
                                class="form-control"
                                placeholder="e.g., Catering Inquiry / Table Event"
                                value="<?= e($formData['subject']) ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="message">Message *</label>
                        <textarea
                            id="message"
                            name="message"
                            class="form-control"
                            placeholder="Write your inquiry, dietary request, or feedback here..."
                            required
                        ><?= e($formData['message']) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Send Message</button>
                </form>
            </div>

            <!-- Restaurant Details + Google Map -->
            <div style="display: flex; flex-direction: column; gap: 24px;">
                <div class="form-panel">
                    <span class="section-eyebrow">Visit Our Restaurant</span>
                    <h3 style="font-size: 1.8rem; margin-bottom: 14px;">Restaurant Contact Details</h3>

                    <div style="display: grid; gap: 14px; font-size: 0.94rem;">
                        <div style="padding: 12px 16px; background: var(--cream); border-radius: var(--radius-sm); border: 1px solid var(--border-soft);">
                            <strong style="color: var(--emerald-deep); display: block; margin-bottom: 3px;">Restaurant Address</strong>
                            <span style="color: var(--ink-muted);">42 Margalla Veranda Boulevard, F-7 Markaz, Islamabad, Pakistan</span>
                        </div>

                        <div style="padding: 12px 16px; background: var(--cream); border-radius: var(--radius-sm); border: 1px solid var(--border-soft);">
                            <strong style="color: var(--emerald-deep); display: block; margin-bottom: 3px;">Phone Numbers</strong>
                            <span style="color: var(--ink-muted);">Main Desk: +92 (51) 555-0194 &nbsp;|&nbsp; Delivery: +92 (300) 555-0198</span>
                        </div>

                        <div style="padding: 12px 16px; background: var(--cream); border-radius: var(--radius-sm); border: 1px solid var(--border-soft);">
                            <strong style="color: var(--emerald-deep); display: block; margin-bottom: 3px;">Email Address</strong>
                            <span style="color: var(--ink-muted);">concierge@zaytoonveranda.pk &nbsp;|&nbsp; events@zaytoonveranda.pk</span>
                        </div>

                        <div style="padding: 12px 16px; background: var(--cream); border-radius: var(--radius-sm); border: 1px solid var(--border-soft);">
                            <strong style="color: var(--emerald-deep); display: block; margin-bottom: 3px;">Opening Hours</strong>
                            <span style="color: var(--ink-muted);">Monday – Sunday: 10:00 AM – 12:00 AM (Midnight)</span>
                        </div>
                    </div>
                </div>

                <!-- Google Maps Section -->
                <div class="form-panel" style="padding: 18px;">
                    <h4 style="font-size: 1.35rem; margin-bottom: 12px;">Find Us on Google Maps</h4>
                    <div style="border-radius: var(--radius-sm); overflow: hidden; border: 1px solid var(--border-soft); height: 280px;">
                        <iframe
                            title="Zaytoon and Veranda Location Map"
                            src="https://www.google.com/maps?q=F-7+Markaz+Islamabad+Pakistan&output=embed"
                            width="100%"
                            height="100%"
                            style="border:0;"
                            allowfullscreen=""
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                        ></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>