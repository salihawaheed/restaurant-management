<?php
declare(strict_types=1);

$pageTitle = 'Zayvora | Luxury Multi-Cuisine Restaurant & Online Dining';
require_once __DIR__ . '/includes/header.php';

// Fetch categories from MySQL
$categories = getAllCategories($pdo);

// Fetch Popular Dishes (limit 6 for clean 3x2 luxury grid)
$popularStmt = $pdo->query(
    'SELECT m.id, m.name, m.description, m.price_pkr, m.image_url, m.special_badge,
            c.name AS category_name, c.slug AS category_slug
     FROM menu_items m
     INNER JOIN categories c ON m.category_id = c.id
     WHERE m.is_popular = 1 AND m.is_available = 1
     ORDER BY c.display_order ASC, m.id ASC
     LIMIT 6'
);
$popularDishes = $popularStmt->fetchAll();

// Fetch Special Offers (limit 3 featured deals)
$offersStmt = $pdo->query(
    'SELECT m.id, m.name, m.description, m.price_pkr, m.image_url, m.special_badge,
            c.name AS category_name, c.slug AS category_slug
     FROM menu_items m
     INNER JOIN categories c ON m.category_id = c.id
     WHERE m.is_special_offer = 1 AND m.is_available = 1
     ORDER BY m.id ASC
     LIMIT 3'
);
$specialOffers = $offersStmt->fetchAll();
?>

<style>
    /* Home Page Dedicated Luxury Styles (Deep Emerald, Cream, Ivory, Champagne, Soft Olive, Muted Terracotta) */
    .hero-showcase {
        position: relative;
        min-height: 84vh;
        display: flex;
        align-items: center;
        background:
            linear-gradient(105deg, rgba(20, 54, 40, 0.93) 0%, rgba(20, 54, 40, 0.80) 52%, rgba(82, 94, 67, 0.62) 100%),
            url('https://images.unsplash.com/photo-1555939594-58d7cb561ad1?auto=format&fit=crop&w=1800&q=85') center/cover no-repeat;
        color: var(--ivory);
        padding: 90px 0;
    }

    .hero-grid {
        display: grid;
        grid-template-columns: 1.2fr 0.8fr;
        gap: 44px;
        align-items: center;
    }

    .hero-kicker {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 8px 18px;
        border-radius: var(--radius-pill);
        background-color: rgba(232, 220, 200, 0.16);
        border: 1px solid rgba(232, 220, 200, 0.35);
        color: var(--champagne);
        font-size: 0.8rem;
        font-weight: 700;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        margin-bottom: 18px;
    }

    .hero-title {
        font-size: clamp(2.6rem, 5vw, 4.3rem);
        color: var(--ivory);
        line-height: 1.08;
        margin-bottom: 20px;
    }

    .hero-title em {
        font-style: italic;
        color: var(--champagne);
    }

    .hero-lead {
        font-size: 1.08rem;
        color: var(--cream);
        max-width: 600px;
        margin-bottom: 30px;
        opacity: 0.94;
    }

    .hero-cta-group {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 38px;
    }

    .hero-highlights {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        padding-top: 24px;
        border-top: 1px solid rgba(232, 220, 200, 0.22);
    }

    .hero-stat-num {
        font-family: var(--font-display);
        font-size: 1.85rem;
        font-weight: 700;
        color: var(--ivory);
        line-height: 1.1;
    }

    .hero-stat-label {
        font-size: 0.8rem;
        color: var(--champagne);
    }

    .hero-feature-card {
        background-color: rgba(252, 249, 243, 0.96);
        color: var(--ink-dark);
        border-radius: var(--radius-lg);
        padding: 24px;
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--champagne);
    }

    .hero-feature-img {
        height: 250px;
        border-radius: var(--radius-md);
        overflow: hidden;
        margin-bottom: 18px;
    }

    .hero-feature-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .category-strip-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 14px;
    }

    .category-tile {
        background-color: var(--ivory);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-md);
        padding: 18px 12px;
        text-align: center;
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
    }

    .category-tile:hover {
        background-color: var(--emerald-deep);
        color: var(--ivory);
        transform: translateY(-4px);
    }

    .category-tile:hover h4,
    .category-tile:hover span {
        color: var(--ivory);
    }

    .category-tile h4 {
        font-size: 1.15rem;
        margin: 0 0 4px;
    }

    .category-tile span {
        font-size: 0.78rem;
        color: var(--terracotta);
        font-weight: 600;
    }

    .offer-card {
        background-color: var(--ivory);
        border-radius: var(--radius-md);
        border: 1.5px solid var(--champagne-dark);
        overflow: hidden;
        box-shadow: var(--shadow-md);
        display: flex;
        flex-direction: column;
    }

    .offer-ribbon {
        background-color: var(--terracotta);
        color: var(--ivory);
        font-size: 0.76rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        padding: 7px 16px;
        text-align: center;
    }

    .service-box {
        background-color: var(--ivory);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-md);
        padding: 28px 24px;
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
    }

    .service-box:hover {
        border-color: var(--olive);
        transform: translateY(-5px);
        box-shadow: var(--shadow-md);
    }

    .service-icon-pill {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        background-color: var(--champagne);
        color: var(--emerald-deep);
        display: grid;
        place-items: center;
        font-family: var(--font-display);
        font-size: 1.35rem;
        font-weight: 700;
        margin-bottom: 16px;
    }

    .review-card {
        background-color: var(--ivory);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-md);
        padding: 26px;
        box-shadow: var(--shadow-sm);
    }

    .review-stars {
        color: var(--terracotta);
        letter-spacing: 2px;
        font-size: 1rem;
        margin-bottom: 12px;
    }

    .gallery-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 18px;
    }

    .gallery-item {
        position: relative;
        height: 240px;
        border-radius: var(--radius-md);
        overflow: hidden;
        box-shadow: var(--shadow-sm);
    }

    .gallery-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .gallery-item:hover img {
        transform: scale(1.07);
    }

    .gallery-caption {
        position: absolute;
        inset: auto 0 0 0;
        padding: 14px 16px;
        background: linear-gradient(to top, rgba(20, 54, 40, 0.9), transparent);
        color: var(--ivory);
        font-size: 0.88rem;
        font-weight: 600;
    }

    .info-split-card {
        background-color: var(--ivory);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-lg);
        padding: 34px;
        box-shadow: var(--shadow-md);
    }

    .hours-row {
        display: flex;
        justify-content: space-between;
        padding: 11px 0;
        border-bottom: 1px dashed var(--champagne-dark);
        font-size: 0.94rem;
    }

    .hours-row:last-child {
        border-bottom: none;
    }

    @media (max-width: 1024px) {
        .hero-grid {
            grid-template-columns: 1fr;
        }
        .category-strip-grid {
            grid-template-columns: repeat(3, 1fr);
        }
        .gallery-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 640px) {
        .category-strip-grid,
        .gallery-grid,
        .hero-highlights {
            grid-template-columns: 1fr;
        }
    }
</style>

<!-- 1. HERO SECTION -->
<section class="hero-showcase">
    <div class="container hero-grid">
        <div>
            <span class="hero-kicker">Welcome to Zaytoon &amp; Veranda</span>
            <h1 class="hero-title">Refined Multi-Cuisine Dining, <em>Crafted for Every Table.</em></h1>
            <p class="hero-lead">
                Experience authentic Pakistani heritage curries, wok-seared Chinese specialties, wood-fired Italian classics, artisanal desserts, and freshly brewed coffee and tea—served in our serene emerald dining rooms or delivered fresh to your doorstep.
            </p>
            <div class="hero-cta-group">
                <a href="menu.php" class="btn btn-primary">Explore Our Menu</a>
                <a href="order.php" class="btn btn-outline-ivory">Order Now</a>
                <a href="reservation.php" class="btn btn-olive">Reserve a Table</a>
            </div>
            <div class="hero-highlights">
                <div>
                    <div class="hero-stat-num">70+</div>
                    <div class="hero-stat-label">Signature Dishes &amp; Brews</div>
                </div>
                <div>
                    <div class="hero-stat-num">7</div>
                    <div class="hero-stat-label">Curated Cuisine Categories</div>
                </div>
                <div>
                    <div class="hero-stat-num">10 AM – 12 AM</div>
                    <div class="hero-stat-label">Open Daily Service</div>
                </div>
            </div>
        </div>

        <div class="hero-feature-card">
            <div class="hero-feature-img">
                <img src="https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?auto=format&fit=crop&w=900&q=85" alt="Signature Saffron Chicken Biryani at Zaytoon and Veranda">
            </div>
            <span class="section-eyebrow">Chef's Signature Table</span>
            <h3 style="font-size: 1.65rem; margin-bottom: 8px;">Royal Culinary Hospitality</h3>
            <p style="color: var(--ink-muted); font-size: 0.92rem; margin-bottom: 18px;">
                From slow-simmered Nihari and Chicken Biryani to handmade Alfredo Pasta and Kashmiri Chai, every plate is prepared fresh to order.
            </p>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="menu.php" class="btn btn-emerald btn-sm">Browse 7 Categories</a>
                <a href="reservation.php" class="btn btn-outline-emerald btn-sm">Check Table Availability</a>
            </div>
        </div>
    </div>
</section>

<!-- 2. SEVEN CULINARY CATEGORIES STRIP -->
<section class="section-padding bg-ivory">
    <div class="container">
        <div class="section-header-center">
            <span class="section-eyebrow">Seven Distinct Kitchens</span>
            <h2 class="section-heading">Explore Our Culinary Categories</h2>
            <p class="section-subtitle">
                Select any category below to jump straight to ten freshly crafted specialties prepared by our dedicated culinary teams.
            </p>
        </div>

        <div class="category-strip-grid">
            <?php foreach ($categories as $cat): ?>
                <a href="menu.php?category=<?= e($cat['slug']) ?>" class="category-tile reveal-on-scroll">
                    <h4><?= e($cat['name']) ?></h4>
                    <span>10 Dishes &rarr;</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 3. POPULAR DISHES SECTION -->
<section class="section-padding bg-cream">
    <div class="container">
        <div class="section-header-center">
            <span class="section-eyebrow">Guest Favorites</span>
            <h2 class="section-heading">Most Popular Dishes</h2>
            <p class="section-subtitle">
                Our highest-requested creations across Pakistani, Chinese, Italian, and dessert kitchens—ready for dine-in or Cash on Delivery.
            </p>
        </div>

        <div class="grid-3">
            <?php foreach ($popularDishes as $dish): ?>
                <article class="luxury-card reveal-on-scroll">
                    <div class="card-img-box">
                        <img src="<?= e($dish['image_url']) ?>" alt="<?= e($dish['name']) ?>" loading="lazy">
                        <span class="card-badge card-badge-olive"><?= e($dish['category_name']) ?></span>
                    </div>
                    <div class="card-body">
                        <div class="card-title-row">
                            <h3 class="card-title"><?= e($dish['name']) ?></h3>
                            <span class="card-price"><?= formatPKR($dish['price_pkr']) ?></span>
                        </div>
                        <p class="card-desc"><?= e($dish['description']) ?></p>
                        <div class="card-footer-actions">
                            <a href="menu.php?category=<?= e($dish['category_slug']) ?>" class="btn btn-outline-emerald btn-sm">View Category</a>
                            <button
                                type="button"
                                class="btn btn-primary btn-sm js-add-to-cart"
                                data-id="<?= (int) $dish['id'] ?>"
                                data-name="<?= e($dish['name']) ?>"
                                data-price="<?= e((string) $dish['price_pkr']) ?>"
                                data-image="<?= e($dish['image_url']) ?>"
                                data-category="<?= e($dish['category_name']) ?>"
                            >
                                + Add to Cart
                            </button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div style="text-align: center; margin-top: 38px;">
            <a href="menu.php" class="btn btn-emerald">View Complete 70-Item Menu</a>
        </div>
    </div>
</section>

<!-- 4. SPECIAL OFFERS SECTION -->
<section class="section-padding bg-champagne">
    <div class="container">
        <div class="section-header-center">
            <span class="section-eyebrow">Curated Value &amp; Combos</span>
            <h2 class="section-heading">Special Dining &amp; Delivery Offers</h2>
            <p class="section-subtitle">
                Enjoy generous platters and signature house selections tailored for family dinners, office lunches, and evening gatherings.
            </p>
        </div>

        <div class="grid-3">
            <?php foreach ($specialOffers as $offer): ?>
                <article class="offer-card reveal-on-scroll">
                    <div class="offer-ribbon"><?= e($offer['special_badge'] ?: 'Featured House Offer') ?></div>
                    <div class="card-img-box">
                        <img src="<?= e($offer['image_url']) ?>" alt="<?= e($offer['name']) ?>" loading="lazy">
                    </div>
                    <div class="card-body">
                        <div class="card-title-row">
                            <h3 class="card-title"><?= e($offer['name']) ?></h3>
                            <span class="card-price"><?= formatPKR($offer['price_pkr']) ?></span>
                        </div>
                        <p class="card-desc"><?= e($offer['description']) ?></p>
                        <div class="card-footer-actions">
                            <span style="font-size: 0.82rem; color: var(--olive-dark); font-weight: 600;">
                                <?= e($offer['category_name']) ?>
                            </span>
                            <button
                                type="button"
                                class="btn btn-primary btn-sm js-add-to-cart"
                                data-id="<?= (int) $offer['id'] ?>"
                                data-name="<?= e($offer['name']) ?>"
                                data-price="<?= e((string) $offer['price_pkr']) ?>"
                                data-image="<?= e($offer['image_url']) ?>"
                                data-category="<?= e($offer['category_name']) ?>"
                            >
                                Order Offer
                            </button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 5. OUR SERVICES SECTION -->
<section class="section-padding bg-ivory">
    <div class="container">
        <div class="section-header-center">
            <span class="section-eyebrow">Hospitality Beyond the Plate</span>
            <h2 class="section-heading">Our Signature Services</h2>
            <p class="section-subtitle">
                Whether dining in our tranquil emerald halls or hosting at home, every detail is thoughtfully arranged.
            </p>
        </div>

        <div class="grid-3">
            <div class="service-box reveal-on-scroll">
                <div class="service-icon-pill">01</div>
                <h3 style="font-size: 1.45rem; margin-bottom: 8px;">Luxury Dine-In</h3>
                <p style="color: var(--ink-muted); font-size: 0.92rem; margin-bottom: 16px;">
                    Attentive table service across our Emerald Courtyard, Ivory Dining Hall, and Olive Garden Terrace.
                </p>
                <a href="services.php" style="color: var(--terracotta); font-weight: 600; font-size: 0.9rem;">Learn More &rarr;</a>
            </div>

            <div class="service-box reveal-on-scroll">
                <div class="service-icon-pill">02</div>
                <h3 style="font-size: 1.45rem; margin-bottom: 8px;">Express Home Delivery</h3>
                <p style="color: var(--ink-muted); font-size: 0.92rem; margin-bottom: 16px;">
                    Temperature-sealed packaging dispatched straight from our kitchen with convenient Cash on Delivery.
                </p>
                <a href="order.php" style="color: var(--terracotta); font-weight: 600; font-size: 0.9rem;">Order Delivery &rarr;</a>
            </div>

            <div class="service-box reveal-on-scroll">
                <div class="service-icon-pill">03</div>
                <h3 style="font-size: 1.45rem; margin-bottom: 8px;">Online Table Reservation</h3>
                <p style="color: var(--ink-muted); font-size: 0.92rem; margin-bottom: 16px;">
                    Check real-time table availability between 10:00 AM and 12:00 AM and confirm your table instantly.
                </p>
                <a href="reservation.php" style="color: var(--terracotta); font-weight: 600; font-size: 0.9rem;">Reserve Now &rarr;</a>
            </div>
        </div>
    </div>
</section>

<!-- 6. CUSTOMER REVIEWS SECTION -->
<section class="section-padding bg-emerald">
    <div class="container">
        <div class="section-header-center">
            <span class="section-eyebrow" style="color: var(--champagne);">Guest Testimonials</span>
            <h2 class="section-heading">What Our Diners Say</h2>
            <p class="section-subtitle" style="color: var(--champagne);">
                Memorable evenings, fragrant spices, and warm service shared by our regular guests.
            </p>
        </div>

        <div class="grid-3">
            <div class="review-card reveal-on-scroll" style="color: var(--ink-dark);">
                <div class="review-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                <p style="font-size: 0.94rem; color: var(--ink-muted); margin-bottom: 16px;">
                    "The Mutton Karahi and Chicken Biryani taste remarkably authentic, and the emerald-and-ivory interior feels calm and unhurried. Easily our favorite family spot."
                </p>
                <strong style="color: var(--emerald-deep); display: block;">Ayesha Siddiqui</strong>
                <span style="font-size: 0.8rem; color: var(--olive-dark);">Family Dinner Guest</span>
            </div>

            <div class="review-card reveal-on-scroll" style="color: var(--ink-dark);">
                <div class="review-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                <p style="font-size: 0.94rem; color: var(--ink-muted); margin-bottom: 16px;">
                    "Being able to order Chicken Manchurian, Alfredo Pasta, and Kashmiri Chai in one single delivery order—and pay Cash on Delivery—is unbeatable."
                </p>
                <strong style="color: var(--emerald-deep); display: block;">Hamza Tariq</strong>
                <span style="font-size: 0.8rem; color: var(--olive-dark);">Online Delivery Customer</span>
            </div>

            <div class="review-card reveal-on-scroll" style="color: var(--ink-dark);">
                <div class="review-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                <p style="font-size: 0.94rem; color: var(--ink-muted); margin-bottom: 16px;">
                    "We booked an 8-seat table in the Champagne Salon online for an anniversary dinner. Everything was ready on arrival and the Chocolate Lava Cake was unforgettable."
                </p>
                <strong style="color: var(--emerald-deep); display: block;">Dr. Sana &amp; Bilal Mahmood</strong>
                <span style="font-size: 0.8rem; color: var(--olive-dark);">Table Reservation Guests</span>
            </div>
        </div>
    </div>
</section>

<!-- 7. RESTAURANT GALLERY SECTION -->
<section class="section-padding bg-cream">
    <div class="container">
        <div class="section-header-center">
            <span class="section-eyebrow">Ambiance &amp; Craft</span>
            <h2 class="section-heading">Inside Zaytoon &amp; Veranda</h2>
            <p class="section-subtitle">
                A glimpse into our dining salons, live charcoal grills, handmade Italian kitchen, and specialty coffee bar.
            </p>
        </div>

        <div class="gallery-grid">
            <div class="gallery-item reveal-on-scroll">
                <img src="https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=800&q=80" alt="Ivory and Emerald Main Dining Room" loading="lazy">
                <div class="gallery-caption">Ivory &amp; Emerald Dining Hall</div>
            </div>
            <div class="gallery-item reveal-on-scroll">
                <img src="https://images.unsplash.com/photo-1603894584373-5ac82b2ae398?auto=format&fit=crop&w=800&q=80" alt="Traditional Pakistani Karahi Preparation" loading="lazy">
                <div class="gallery-caption">Heritage Pakistani Kitchen</div>
            </div>
            <div class="gallery-item reveal-on-scroll">
                <img src="https://images.unsplash.com/photo-1574071318508-1cdbab80d002?auto=format&fit=crop&w=800&q=80" alt="Artisanal Wood-Fired Italian Pizza" loading="lazy">
                <div class="gallery-caption">Stone-Baked Italian Oven</div>
            </div>
            <div class="gallery-item reveal-on-scroll">
                <img src="https://images.unsplash.com/photo-1572442388796-11668a67e53d?auto=format&fit=crop&w=800&q=80" alt="Specialty Espresso and Chai Lounge" loading="lazy">
                <div class="gallery-caption">Artisan Coffee &amp; Chai Bar</div>
            </div>
        </div>
    </div>
</section>

<!-- 8. OPENING HOURS & CONTACT INFORMATION -->
<section class="section-padding bg-ivory">
    <div class="container">
        <div class="grid-2">
            <div class="info-split-card reveal-on-scroll">
                <span class="section-eyebrow">Plan Your Visit</span>
                <h3 style="font-size: 2rem; margin-bottom: 12px;">Opening Hours</h3>
                <p style="color: var(--ink-muted); font-size: 0.94rem; margin-bottom: 20px;">
                    Our dining rooms, takeaway counter, and online delivery kitchen operate seven days a week.
                </p>
                <div class="hours-row">
                    <strong>Monday – Thursday</strong>
                    <span>10:00 AM – 12:00 AM (Midnight)</span>
                </div>
                <div class="hours-row">
                    <strong>Friday</strong>
                    <span>10:00 AM – 12:00 AM (Midnight)</span>
                </div>
                <div class="hours-row">
                    <strong>Saturday &amp; Sunday</strong>
                    <span>10:00 AM – 12:00 AM (Midnight)</span>
                </div>
                <div class="hours-row">
                    <strong>Online Reservations</strong>
                    <span style="color: var(--terracotta); font-weight: 600;">Accepted 10:00 AM – 12:00 AM</span>
                </div>
                <div style="margin-top: 24px;">
                    <a href="reservation.php" class="btn btn-emerald">Book Your Table Online</a>
                </div>
            </div>

            <div class="info-split-card reveal-on-scroll">
                <span class="section-eyebrow">Get In Touch</span>
                <h3 style="font-size: 2rem; margin-bottom: 12px;">Location &amp; Contact</h3>
                <p style="color: var(--ink-muted); font-size: 0.94rem; margin-bottom: 20px;">
                    Reach our hospitality desk for private dining inquiries, catering packages, or delivery assistance.
                </p>
                <div class="hours-row">
                    <strong>Address</strong>
                    <span>42 Margalla Veranda Blvd, F-7 Markaz, Islamabad</span>
                </div>
                <div class="hours-row">
                    <strong>Reservations Desk</strong>
                    <span>+92 (51) 555-0194</span>
                </div>
                <div class="hours-row">
                    <strong>Delivery Hotline</strong>
                    <span>+92 (300) 555-0198</span>
                </div>
                <div class="hours-row">
                    <strong>Email</strong>
                    <span>concierge@zaytoonveranda.pk</span>
                </div>
                <div style="margin-top: 24px; display: flex; gap: 12px; flex-wrap: wrap;">
                    <a href="contact.php" class="btn btn-primary">Send a Message</a>
                    <a href="about.php" class="btn btn-outline-emerald">Our Story</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>