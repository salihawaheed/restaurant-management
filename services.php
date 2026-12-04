<?php
declare(strict_types=1);

$pageTitle = 'Our Services | Zayvora Multi-Cuisine Restaurant';
require_once __DIR__ . '/includes/header.php';

$servicesList = [
    [
        'title'       => 'Dine-In Service',
        'badge'       => 'Table Hospitality',
        'image'       => 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=900&q=80',
        'description' => 'Enjoy freshly plated Pakistani, Chinese, and Italian dishes in our serene Emerald Courtyard, Ivory Dining Hall, and Champagne Salon.',
        'details'     => [
            'Attentive course-by-course table service',
            'Full 70-item menu & live beverage bar',
            'Served daily from 10:00 AM to 12:00 AM',
        ],
        'cta_label'   => 'Explore Menu',
        'cta_url'     => 'menu.php',
    ],
    [
        'title'       => 'Home Delivery',
        'badge'       => 'Doorstep Dispatch',
        'image'       => 'https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?auto=format&fit=crop&w=900&q=80',
        'description' => 'Hot, tamper-sealed meals delivered directly from our kitchens to your home or office with convenient Cash on Delivery.',
        'details'     => [
            'Insulated thermal packaging for peak freshness',
            'Cash on Delivery across all city zones',
            'Real-time order status tracking',
        ],
        'cta_label'   => 'Order Delivery',
        'cta_url'     => 'order.php',
    ],
    [
        'title'       => 'Online Food Ordering',
        'badge'       => 'Instant Cart',
        'image'       => 'https://images.unsplash.com/photo-1585032226651-759b368d7246?auto=format&fit=crop&w=900&q=80',
        'description' => 'Browse all 7 food categories, filter by dish or keyword, customize quantities in your cart, and place orders in seconds.',
        'details'     => [
            'Transparent pricing in Pakistani Rupees (PKR)',
            'Instant order confirmation code',
            'No account signup required',
        ],
        'cta_label'   => 'Start Online Order',
        'cta_url'     => 'menu.php',
    ],
    [
        'title'       => 'Table Reservation',
        'badge'       => 'Live Availability',
        'image'       => 'https://images.unsplash.com/photo-1559339352-11d035aa65de?auto=format&fit=crop&w=900&q=80',
        'description' => 'Check real-time table availability by date, time, and guest count, select your preferred dining zone, and confirm immediately.',
        'details'     => [
            'Available slots between 10:00 AM & 12:00 AM',
            'Automated conflict and double-booking prevention',
            'Custom notes for anniversaries & seating preferences',
        ],
        'cta_label'   => 'Reserve a Table',
        'cta_url'     => 'reservation.php',
    ],
    [
        'title'       => 'Catering Services',
        'badge'       => 'Events & Banquets',
        'image'       => 'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?auto=format&fit=crop&w=900&q=80',
        'description' => 'Bespoke multi-cuisine catering menus for corporate luncheons, weddings, engagement dinners, and private celebrations.',
        'details'     => [
            'Customizable Pakistani, Chinese & Italian buffets',
            'Live BBQ grill & Kashmiri Chai stations',
            'Dedicated event coordinator & chafing setup',
        ],
        'cta_label'   => 'Inquire for Catering',
        'cta_url'     => 'contact.php',
    ],
    [
        'title'       => 'Family Dining',
        'badge'       => 'Group Comfort',
        'image'       => 'https://images.unsplash.com/photo-1544148103-0773bf10d330?auto=format&fit=crop&w=900&q=80',
        'description' => 'Spacious 6-to-10 guest tables in our Terracotta Pavilion and Champagne Salon designed for multi-generational family gatherings.',
        'details'     => [
            'Generous sharing platters & family combos',
            'Kid-friendly pastas, shakes & desserts',
            'Calm, welcoming emerald-and-ivory ambiance',
        ],
        'cta_label'   => 'Book Family Table',
        'cta_url'     => 'reservation.php',
    ],
];
?>

<section class="page-banner">
    <div class="container">
        <span class="section-eyebrow" style="color: var(--champagne);">Tailored Experiences</span>
        <h1>Our Services</h1>
        <p>
            From intimate candlelit dinners and family feasts to rapid doorstep delivery and bespoke event catering.
        </p>
        <div class="breadcrumb-trail">
            <a href="index.php">Home</a>
            <span>/</span>
            <span>Services</span>
        </div>
    </div>
</section>

<section class="section-padding bg-cream">
    <div class="container">
        <div class="section-header-center">
            <span class="section-eyebrow">Six Ways to Experience Zaytoon &amp; Veranda</span>
            <h2 class="section-heading">Comprehensive Dining &amp; Hospitality Services</h2>
            <p class="section-subtitle">
                Every service is backed by our central kitchen quality standards and seamless online management system.
            </p>
        </div>

        <div class="grid-3">
            <?php foreach ($servicesList as $service): ?>
                <article class="luxury-card reveal-on-scroll">
                    <div class="card-img-box">
                        <img src="<?= e($service['image']) ?>" alt="<?= e($service['title']) ?>" loading="lazy">
                        <span class="card-badge"><?= e($service['badge']) ?></span>
                    </div>
                    <div class="card-body">
                        <h3 class="card-title" style="margin-bottom: 10px;"><?= e($service['title']) ?></h3>
                        <p class="card-desc" style="margin-bottom: 14px;"><?= e($service['description']) ?></p>

                        <ul style="margin: 0 0 18px; padding-left: 18px; color: var(--ink-dark); font-size: 0.87rem;">
                            <?php foreach ($service['details'] as $detail): ?>
                                <li style="margin-bottom: 5px;"><?= e($detail) ?></li>
                            <?php endforeach; ?>
                        </ul>

                        <div class="card-footer-actions" style="margin-top: auto;">
                            <span style="font-size: 0.8rem; color: var(--olive-dark); font-weight: 600;">10:00 AM – 12:00 AM</span>
                            <a href="<?= e($service['cta_url']) ?>" class="btn btn-emerald btn-sm"><?= e($service['cta_label']) ?></a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Bottom Call to Action -->
<section class="section-padding bg-ivory">
    <div class="container">
        <div class="form-panel" style="text-align: center; padding: 44px 28px; background: linear-gradient(135deg, var(--champagne) 0%, var(--ivory) 100%);">
            <span class="section-eyebrow">Plan Ahead</span>
            <h2 class="section-heading">Ready to Dine In or Order Online?</h2>
            <p class="section-subtitle" style="margin-bottom: 24px;">
                Reserve your preferred table in seconds or add dishes from our 70-item multi-cuisine menu to your Cash on Delivery cart.
            </p>
            <div style="display: flex; justify-content: center; gap: 14px; flex-wrap: wrap;">
                <a href="reservation.php" class="btn btn-primary">Reserve a Table Now</a>
                <a href="menu.php" class="btn btn-emerald">Browse Full Menu</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>