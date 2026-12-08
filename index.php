<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/media_functions.php';

$pdo = db();
$pageTitle = 'Bella Vista Hotel & Events Place';
$pageCss = ['navigation.css', 'landing.css', 'responsive.css'];
$loggedIn = !empty($_SESSION['user_id']);
$isLanding = true;

$hotelName = get_setting('hotel_name', 'Bella Vista Hotel & Events Place');
$tagline = get_setting('tagline', 'Your Place to Relax and Feel the Comfort');
$address = get_setting('address', 'Baguio City, Philippines');
$phone = get_setting('phone', '');
$email = get_setting('email', '');
$mapQuery = rawurlencode($address ?: 'Baguio City, Benguet, Philippines');
$heroImage = img_exists('assets/images/hero/hero-photo-1.jpg') ? url('assets/images/hero/hero-photo-1.jpg') : '';
$aboutImage = img_exists('assets/images/hotel-exterior/hotel-exterior-photo-1.jpg') ? url('assets/images/hotel-exterior/hotel-exterior-photo-1.jpg') : '';

$roomRows = $pdo->query(
    "SELECT r.id, r.category_id, r.room_code, r.name, r.description, r.amenities,
            r.capacity_min, r.capacity_max, r.rate_per_night, r.image,
            rc.name AS category_name, rc.slug AS category_slug, rc.description AS category_description,
            rc.min_capacity AS category_min_capacity, rc.max_capacity AS category_max_capacity,
            rc.included_guests, rc.extra_guest_fee, rc.base_rate, rc.is_event_venue
       FROM rooms r
       JOIN room_categories rc ON rc.id = r.category_id
      WHERE r.is_active = 1 AND rc.is_active = 1
       ORDER BY rc.sort_order, r.id"
)->fetchAll();

$totalRooms = 0;
foreach ($roomRows as $roomRow) {
    if (!(bool)$roomRow['is_event_venue']) {
        $totalRooms++;
    }
}
$availableRooms = (int)$pdo->query("SELECT COUNT(*)
    FROM rooms r
    JOIN room_categories rc ON rc.id = r.category_id
    WHERE r.is_active = 1 AND rc.is_active = 1 AND rc.is_event_venue = 0
      AND r.status <> 'maintenance'
      AND NOT EXISTS (
          SELECT 1 FROM booking_items bi
          WHERE bi.room_id = r.id AND bi.item_status = 'active'
            AND bi.check_in < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
            AND bi.check_out > CURDATE()
      )
      AND NOT EXISTS (
          SELECT 1 FROM room_blocks rb
          WHERE rb.room_id = r.id
            AND rb.start_date < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
            AND rb.end_date >= CURDATE()
      )")->fetchColumn();
$checkedInGuests = (int)$pdo->query("SELECT COALESCE(SUM(guests), 0)
    FROM bookings
    WHERE status = 'checked_in' AND check_in <= CURDATE() AND check_out > CURDATE()")->fetchColumn();

$roomLabel = static function (array $room): string {
    $code = (string)$room['room_code'];
    if ((string)$room['category_slug'] === 'standard-room' && preg_match('/([A-C])$/', $code, $matches)) {
         return 'Room ' . $matches[1];
    }
    if ((string)$room['category_slug'] === 'family-room' && preg_match('/FR\d+$/', $code, $matches)) {
         return 'Family Room ' . $code;
    }
    if ((string)$room['category_slug'] === 'event-hall') {
         return 'Event Hall';
    }
    return (string)$room['name'];
};

$roomCategories = [];
$roomDetails = [];
foreach ($roomRows as $room) {
    $slug = (string)$room['category_slug'];
    if (!isset($roomCategories[$slug])) {
        $extraFee = (float)$room['extra_guest_fee'];
        $includedGuests = (int)$room['included_guests'];
        $maxGuests = (int)$room['category_max_capacity'];
        $capacity = $room['is_event_venue']
            ? 'Up to ' . $maxGuests
            : (int)$room['category_min_capacity'] . '-' . $maxGuests;
        $extraText = $extraFee > 0
            ? 'Rate covers ' . $includedGuests . ' guests; ₱' . number_format($extraFee, 0) . ' per additional guest per night (up to ' . $maxGuests . ' guests).'
            : 'Up to ' . $includedGuests . ' guests included.';
        $roomCategories[$slug] = [
            'name' => (string)$room['category_name'],
            'description' => (string)$room['category_description'],
            'count' => 0,
            'is_event_venue' => (bool)$room['is_event_venue'],
            'capacity' => $capacity,
            'included_guests' => $includedGuests,
            'extra_guest_fee' => $extraFee,
            'extra_text' => $extraText,
            'rate' => (float)$room['base_rate'],
            'rooms' => [],
            'image' => '',
        ];
        $roomDetails[$slug] = [
            'name' => (string)$room['category_name'],
            'description' => (string)$room['category_description'],
            'capacity' => $capacity,
            'extra' => $extraText,
            'rate' => '₱' . number_format((float)$room['base_rate'], 0),
            'rooms' => [],
            'book' => url(($loggedIn ? 'user/booking.php?room_id=' : 'login.php') . ( $loggedIn ? (int)$room['id'] : '')),
        ];
    }

    $photos = room_photo_urls($room);
    if ($roomCategories[$slug]['image'] === '' && $photos) {
        $roomCategories[$slug]['image'] = $photos[0];
    }
    $roomCategories[$slug]['count']++;
    $roomCategories[$slug]['rooms'][] = $room;
    $roomDetails[$slug]['rooms'][] = [
        'name' => $roomLabel($room),
        'capacity' => (int)$room['capacity_min'] . '-' . (int)$room['capacity_max'],
        'rate' => '₱' . number_format((float)$room['rate_per_night'], 0),
        'description' => (string)$room['description'],
        'photos' => $photos,
    ];
}

$facilities = $pdo->query('SELECT * FROM facilities WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll();
$facilityCards = [];
foreach ($facilities ?: facility_default_list() as $facility) {
    $name = (string)$facility['name'];
    if ($name === 'Indoor and Outdoor Event Hall') {
        $name = 'Indoor & Outdoor Event Hall';
    }
    $images = facility_image_urls($facility);
    $facilityCards[] = [
        'name' => $name,
        'description' => (string)$facility['description'],
        'icon' => (string)($facility['icon'] ?? 'bi-stars'),
        'images' => $images,
    ];
}
$facilityCards[] = [
    'name' => 'Restaurant & Dining Area',
    'description' => 'A welcoming place to enjoy meals, coffee, and time together.',
    'icon' => 'bi-cup-hot',
    'images' => existing_urls([
        'assets/images/restaurant/restaurant-photo-1.jpg',
        'assets/images/restaurant/restaurant-photo-2.jpg',
    ]),
];
$reviews = $pdo->query(
    "SELECT rv.rating, rv.comment, rv.image, rv.created_at, rv.booking_id, rv.hide_name,
            u.full_name, u.profile_image
       FROM reviews rv
       JOIN `User` u ON u.id = rv.user_id
      WHERE rv.is_visible = 1
      ORDER BY rv.created_at DESC
      LIMIT 6"
)->fetchAll();
$galleryItems = gallery_fallback_items();

$coreValueDefaults = implode("\n", [
    'Hospitality|Treat every guest with warmth, kindness, and respect.',
    'Customer Satisfaction|Prioritize the comfort and happiness of every guest.',
    'Quality Service|Provide reliable, professional, and excellent hotel services.',
    'Integrity|Practice honesty, transparency, and responsibility.',
    'Comfort and Safety|Maintain a clean, secure, and relaxing environment.',
    'Continuous Improvement|Strive to improve facilities, services, and guest experiences.',
]);
$coreValues = [];
foreach (preg_split('/\r?\n/', get_setting('landing_core_values', $coreValueDefaults)) as $line) {
    $parts = explode('|', $line, 2);
    if (count($parts) === 2 && trim($parts[0]) !== '' && trim($parts[1]) !== '') {
        $coreValues[] = ['name' => trim($parts[0]), 'description' => trim($parts[1])];
    }
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main>
  <section class="hero" id="home">
    <?php if ($heroImage): ?><img class="hero-bg" src="<?= e($heroImage) ?>" alt="<?= e($hotelName) ?>" fetchpriority="high"><?php endif; ?>
    <div class="hero-content">
      <h1 class="fade-up"><?= e(get_setting('hero_headline', 'A Peaceful Sanctuary at the Foothills')) ?></h1>
      <p class="hero-tag fade-up"><?= e($tagline) ?></p>
      <div class="hero-actions fade-up">
        <a href="<?= e($loggedIn ? url('user/booking.php') : url('login.php')) ?>" class="btn btn-gold">
          <i class="bi bi-calendar-check"></i> Book Your Stay
        </a>
        <a href="#rooms" class="btn btn-outline-dark">Explore Rooms</a>
      </div>
      <section class="occupancy-section" aria-labelledby="occupancyTitle">
        <div class="container">
          <div class="occupancy-widget">
            <div class="occupancy-widget-heading">
              <span class="occupancy-live"><span aria-hidden="true"></span> Live hotel status</span>
              <h2 id="occupancyTitle">Hotel occupancy</h2>
              <p>Current room and guest counts</p>
            </div>
            <div class="occupancy-metrics">
              <div class="occupancy-metric">
                <i class="bi bi-door-open" aria-hidden="true"></i>
                <strong><?= number_format($totalRooms) ?></strong>
                <span>Total rooms</span>
              </div>
              <div class="occupancy-metric">
                <i class="bi bi-person-check" aria-hidden="true"></i>
                <strong><?= number_format($checkedInGuests) ?></strong>
                <span>Guests checked in</span>
              </div>
              <div class="occupancy-metric">
                <i class="bi bi-key" aria-hidden="true"></i>
                <strong><?= number_format($availableRooms) ?></strong>
                <span>Available rooms</span>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  </section>

  <section class="about section" id="about">
    <?php if ($aboutImage): ?><img class="about-bg" src="<?= e($aboutImage) ?>" alt="" loading="lazy"><?php endif; ?>
    <div class="container about-grid">
      <div class="about-copy">
        <p class="eyebrow">About Us</p>
        <h2>Bella Vista Hotel &amp; Events Place</h2>
        <p>Bella Vista Hotel &amp; Events Place is a premier eco-chic boutique hotel and events destination nestled at the scenic foothills of the mountains. Designed to provide a tranquil, elegant, and exclusive retreat, Bella Vista offers a peaceful sanctuary for families, tourists, couples, and corporate guests seeking comfort and relaxation away from the busy city.</p>
        <p>With its beautiful surroundings, welcoming atmosphere, comfortable accommodations, and thoughtfully designed event spaces, Bella Vista creates the perfect setting for meaningful gatherings, special celebrations, and unforgettable experiences.</p>
        <button type="button" class="btn btn-gold history-trigger" data-open="historyDialog" aria-haspopup="dialog">Our History</button>
      </div>
    </div>
  <dialog id="historyDialog" class="modal history-dialog" aria-labelledby="historyDialogTitle">
    <form method="dialog" class="history-dialog-close-form">
      <button type="submit" class="history-dialog-close" aria-label="Close history">&times;</button>
    </form>
    <h3 id="historyDialogTitle">Our History &ndash; A Dream Shared Among Friends</h3>
    <div class="modal-body history-dialog-content">
      <p>Bella Vista began in 2021 as a simple dream shared among a circle of friends who envisioned creating a peaceful place where people could relax, connect, and create lasting memories.</p>
      <p>What started as a humble family-owned resthouse gradually grew through friendship, passion, and a shared vision. As more people discovered the beauty and peaceful surroundings of the place, the demand for comfortable getaways and intimate celebrations inspired its development into a boutique hotel and events destination.</p>
      <p>Now, in 2026, Bella Vista Hotel &amp; Events Place continues to bring people together through memorable stays, meaningful celebrations, and exceptional hospitality. What began as a shared dream among friends has become a place where every visit creates a story worth remembering.</p>
    </div>
    <form method="dialog"><button type="submit" class="btn btn-gold">Close</button></form>
  </dialog>

  <section class="section bg-white" id="mission">
    <div class="container">
      <header class="section-head">
        <p class="eyebrow"><?= e(get_setting('landing_mission_eyebrow', 'Who We Are')) ?></p>
        <h2><?= e(get_setting('landing_mission_heading', 'Mission, Vision & Core Values')) ?></h2>
      </header>
      <div class="mv-grid">
        <article class="mv-card">
          <div class="mv-top"><span class="icon-badge"><i class="bi bi-compass"></i></span><h3><?= e(get_setting('landing_mission_title', 'Our Mission')) ?></h3></div>
          <p><?= e(get_setting('mission_text', 'To provide comfortable stays, thoughtful service, and memorable experiences.')) ?></p>
        </article>
        <article class="mv-card">
          <div class="mv-top"><span class="icon-badge"><i class="bi bi-eye"></i></span><h3><?= e(get_setting('landing_vision_title', 'Our Vision')) ?></h3></div>
          <p><?= e(get_setting('vision_text', 'To be a welcoming destination known for comfort, hospitality, and meaningful moments.')) ?></p>
        </article>
      </div>
      <?php if ($coreValues): ?>
        <h3 class="sub-head"><?= e(get_setting('landing_core_values_heading', 'Our Core Values')) ?></h3>
        <div class="values-grid">
          <?php foreach ($coreValues as $value):
            $icons = [
                'hospitality' => 'bi-heart',
                'customer satisfaction' => 'bi-emoji-smile',
                'quality service' => 'bi-award',
                'integrity' => 'bi-shield-check',
                'comfort and safety' => 'bi-house-heart',
                'continuous improvement' => 'bi-graph-up-arrow',
            ];
            $icon = $icons[strtolower($value['name'])] ?? 'bi-stars';
          ?>
            <article class="value-card">
              <span class="icon-badge"><i class="bi <?= e($icon) ?>"></i></span>
              <h3><?= e($value['name']) ?></h3>
              <p><?= e($value['description']) ?></p>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
  </section>

  <section class="section bg-cream" id="rooms">
    <div class="container">
      <header class="section-head">
        <p class="eyebrow"><?= e(get_setting('landing_rooms_eyebrow', 'Accommodations')) ?></p>
        <h2><?= e(get_setting('landing_rooms_heading', 'Rooms and Accommodations')) ?></h2>
        <p class="sub">Check-in <?= e(show_time(get_setting('check_in_time', '14:00'))) ?> &middot; Check-out <?= e(show_time(get_setting('check_out_time', '12:00'))) ?></p>
      </header>
      <?php if ($roomCategories): ?>
        <div class="rooms-grid">
          <?php foreach ($roomCategories as $slug => $category):
            $roomNames = implode(', ', array_map($roomLabel, $category['rooms']));
            $firstRoom = $category['rooms'][0];
          ?>
            <article class="room-card">
              <div class="room-img">
                <?php if ($category['image']): ?><img src="<?= e($category['image']) ?>" alt="<?= e($category['name']) ?>" loading="lazy"><?php endif; ?>
                <span class="room-badge"><?= (int)$category['count'] ?> <?= $category['is_event_venue'] ? 'VENUE' : 'ROOMS' ?></span>
              </div>
              <div class="room-body">
                <h3><?= e($category['name']) ?></h3>
                <p class="room-names"><?= e($roomNames) ?></p>
                <p class="room-desc"><?= e($category['description']) ?></p>
                <ul class="room-meta">
                  <li><i class="bi bi-people"></i> <?= e($category['capacity']) ?> guests</li>
                  <li><i class="bi bi-info-circle"></i> <?= e($category['extra_text']) ?></li>
                </ul>
                <div class="room-foot">
                  <div class="price"><small>From </small><?= e('₱' . number_format((float)$category['rate'], 0)) ?><small>/night</small></div>
                  <div class="room-btns">
                    <button type="button" class="btn btn-outline-dark" data-room-details="<?= e($slug) ?>">View Details</button>
                    <a class="btn btn-gold" href="<?= e($loggedIn ? url('user/booking.php?room_id=' . (int)$firstRoom['id']) : url('login.php')) ?>">Book Now</a>
                  </div>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="empty">Room information is currently unavailable.</p>
      <?php endif; ?>
    </div>
  </section>
  <script>window.ROOMS = <?= json_encode($roomDetails, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;</script>
  <dialog id="dlgRoom" class="modal modal-wide" aria-label="Room details"><div id="roomBody"></div></dialog>

  <section class="section bg-white" id="facilities">
    <div class="container">
      <header class="section-head">
        <p class="eyebrow"><?= e(get_setting('landing_facilities_eyebrow', 'Experience')) ?></p>
        <h2><?= e(get_setting('landing_facilities_heading', 'Facilities, Dining & Events')) ?></h2>
      </header>
      <div class="fac-grid">
        <?php foreach ($facilityCards as $index => $facility): ?>
          <article class="fac-card">
            <div class="fac-img">
              <?php if (!empty($facility['images'][0])): ?><img src="<?= e($facility['images'][0]) ?>" alt="<?= e($facility['name']) ?>" loading="lazy"><?php endif; ?>
              <span class="fac-icon"><i class="bi <?= e($facility['icon'] ?: 'bi-stars') ?>"></i></span>
            </div>
            <div class="fac-body">
              <h3><?= e($facility['name']) ?></h3>
              <p><?= e($facility['description']) ?></p>
              <button type="button" class="btn btn-outline-dark" data-fac="<?= (int)$index ?>">View Details</button>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <script>window.FACILITIES = <?= json_encode($facilityCards, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;</script>
  <dialog id="dlgFac" class="modal modal-wide" aria-label="Facility details"><div id="facBody"></div></dialog>

  <section class="section dark-section gallery-section" id="gallery">
    <div class="container">
      <header class="section-head">
        <p class="eyebrow">Gallery</p>
        <h2>A Glimpse of Bella Vista</h2>
      </header>
      <?php if ($galleryItems): ?>
        <div class="carousel gal-car gallery-home-carousel" id="galCarousel" aria-label="Bella Vista photo gallery">
          <div class="car-viewport"><div class="car-track"></div></div>
          <button type="button" class="car-btn car-prev" aria-label="Previous photo"><i class="bi bi-chevron-left"></i></button>
          <button type="button" class="car-btn car-next" aria-label="Next photo"><i class="bi bi-chevron-right"></i></button>
          <div class="car-dots"></div>
        </div>
        <div class="gal-thumbs gallery-home-thumbs" id="galThumbs" aria-label="Choose a gallery photo"></div>
        <script>window.GALLERY = <?= json_encode($galleryItems, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;</script>
      <?php else: ?>
        <p class="empty">Photos coming soon.</p>
      <?php endif; ?>
    </div>
  </section>

  <section class="section bg-cream" id="testimonials">
    <div class="container">
      <div class="guest-grid review-experience-grid">
        <div class="guest-reviews">
          <h2 class="testimonial-heading">What Guests Say</h2>
          <?php if ($reviews): ?>
            <div class="carousel review-car" id="revCarousel" aria-label="Guest reviews">
              <div class="car-viewport">
                <div class="car-track">
                  <?php foreach ($reviews as $review):
                    $rating = max(1, min(5, (int)$review['rating']));
                    $reviewName = !empty($review['hide_name']) ? 'Guest' : (string)$review['full_name'];
                    $avatar = !empty($review['hide_name']) || empty($review['profile_image']) || !img_exists($review['profile_image'])
                      ? ''
                      : url($review['profile_image']);
                  ?>
                    <div class="car-slide">
                      <article class="review">
                        <div class="rv-head">
                          <?php if ($avatar): ?>
                            <img class="rv-avatar" src="<?= e($avatar) ?>" alt="" loading="lazy">
                          <?php else: ?>
                            <span class="rv-avatar"><?= e(initials($reviewName)) ?></span>
                          <?php endif; ?>
                          <span><strong><?= e($reviewName) ?></strong><small><?= e(fmt_date($review['created_at'])) ?></small></span>
                        </div>
                        <div class="stars" aria-label="<?= $rating ?> out of 5 stars"><?= str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) ?></div>
                        <small class="review-verification"><?= $review['booking_id'] ? 'Verified guest review' : 'Unverified customer feedback' ?></small>
                        <p><?= e($review['comment']) ?></p>
                        <?php if (!empty($review['image']) && img_exists($review['image'])): ?>
                          <img class="rv-photo" src="<?= e(url($review['image'])) ?>" alt="Guest review photo" data-lb="reviews" loading="lazy">
                        <?php endif; ?>
                      </article>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
              <button type="button" class="car-btn car-prev" aria-label="Previous review"><i class="bi bi-chevron-left"></i></button>
              <button type="button" class="car-btn car-next" aria-label="Next review"><i class="bi bi-chevron-right"></i></button>
              <div class="car-dots"></div>
            </div>
          <?php else: ?>
            <div class="rv-empty"><h3>No guest reviews yet</h3><p>Be the first to share your experience.</p></div>
          <?php endif; ?>
          <div class="rv-cta">
            <h3>Share your experience</h3>
            <p><?= $loggedIn ? 'We would love to hear about your stay at Bella Vista.' : 'Sign in with a customer account to share hotel feedback.' ?></p>
            <div class="btn-row">
              <a class="btn btn-gold" href="<?= e(url($loggedIn ? 'user/reviews.php' : 'login.php')) ?>"><?= $loggedIn ? 'Write a review' : 'Log in to write a review' ?></a>
              <?php if (!$loggedIn): ?><a class="btn btn-outline-dark" href="<?= e(url('register.php')) ?>">Create an account</a><?php endif; ?>
              <a class="btn btn-outline-dark" href="<?= e($email ? 'mailto:' . $email : url('index.php#contact')) ?>">Send us a message</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="section bg-cream" id="contact">
    <div class="container">
      <header class="section-head">
        <p class="eyebrow">Get in touch</p><h2>Contact Us</h2>
      </header>
      <div class="contact-grid" id="location">
        <div class="info-card">
          <h3><?= e($hotelName) ?></h3>
          <ul class="info-list">
            <?php if ($address): ?>
              <li><span class="ci"><i class="bi bi-geo-alt" aria-hidden="true"></i></span><span><strong>Address</strong><?= e($address) ?></span></li>
            <?php endif; ?>
            <?php if ($phone): ?>
              <li><span class="ci"><i class="bi bi-telephone" aria-hidden="true"></i></span><span><strong>Phone</strong><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= e($phone) ?></a></span></li>
            <?php endif; ?>
            <?php if ($email): ?>
              <li><span class="ci"><i class="bi bi-envelope" aria-hidden="true"></i></span><span><strong>Email</strong><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></span></li>
            <?php endif; ?>
          </ul>
          <a class="btn btn-gold" href="<?= e(url($loggedIn ? 'user/booking.php' : 'login.php')) ?>">Book Your Stay</a>
        </div>
        <div class="map-frame">
          <iframe
            src="https://maps.google.com/maps?hl=en&amp;q=<?= e($mapQuery) ?>&amp;z=12&amp;output=embed"
            title="Map showing <?= e($address ?: 'Bella Vista Hotel & Events Place') ?>"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            allowfullscreen></iframe>
        </div>
      </div>
    </div>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
