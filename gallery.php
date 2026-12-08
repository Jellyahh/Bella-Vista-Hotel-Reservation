<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/media_functions.php';

$galleryItems = gallery_fallback_items();
$pageTitle = 'Photo Gallery | Bella Vista Hotel & Events Place';
$pageCss = ['navigation.css', 'landing.css', 'responsive.css', 'gallery.css'];
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main class="gallery-page">
  <section class="gallery-screen dark-section" aria-labelledby="galleryTitle">
    <div class="container gallery-page-inner">
      <header class="gallery-page-head">
        <div>
          <p class="eyebrow">Bella Vista</p>
          <h1 id="galleryTitle">Photo Gallery</h1>
        </div>
        <p class="gallery-page-intro">Explore our rooms, dining spaces, events, and the people who make every stay special.</p>
      </header>
      <?php if ($galleryItems): ?>
        <div class="carousel gal-car gallery-page-carousel" id="galCarousel" aria-label="Bella Vista photo gallery">
          <div class="car-viewport"><div class="car-track"></div></div>
          <button type="button" class="car-btn car-prev" aria-label="Previous photo"><i class="bi bi-chevron-left"></i></button>
          <button type="button" class="car-btn car-next" aria-label="Next photo"><i class="bi bi-chevron-right"></i></button>
          <div class="car-dots"></div>
        </div>
        <div class="gal-thumbs" id="galThumbs" aria-label="Choose a gallery photo"></div>
        <script>window.GALLERY = <?= json_encode($galleryItems, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;</script>
      <?php else: ?>
        <div class="gal-empty"><span class="icon-badge"><i class="bi bi-images"></i></span><h2>Photos coming soon</h2><p>We are preparing a collection of photographs of Bella Vista. Please check back shortly.</p></div>
      <?php endif; ?>
    </div>
  </section>
</main>
<dialog id="lightbox" class="lightbox">
  <button type="button" class="lb-close" aria-label="Close"><i class="bi bi-x-lg"></i></button>
  <button type="button" class="lb-nav lb-prev" aria-label="Previous"><i class="bi bi-chevron-left"></i></button>
  <figure><img id="lbImg" alt=""><figcaption id="lbCap"></figcaption></figure>
  <button type="button" class="lb-nav lb-next" aria-label="Next"><i class="bi bi-chevron-right"></i></button>
</dialog>
<script src="<?= e(asset('assets/js/main.js')) ?>"></script>
</body>
</html>
