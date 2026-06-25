<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array|Traversable $cases */

$this->title = 'Client Showcase | BAFULL Home Building Materials Co., Ltd';

$cases = $cases ?? [];
if ($cases instanceof Traversable) {
    $cases = iterator_to_array($cases, false);
}
if ($cases === []) {
    $cases = [
        ['title' => 'Client Project', 'label' => 'Client Project', 'image' => '/assets/designer/mqonhzha-客户10.jpg'],
        ['title' => 'Home Renovation', 'label' => 'Home Renovation', 'image' => '/assets/designer/mqoni3gs-客户13.jpg'],
        ['title' => 'Kitchen Customization', 'label' => 'Kitchen Customization', 'image' => '/assets/designer/mqonih1j-客户18.jpg'],
        ['title' => 'Cabinet Design', 'label' => 'Cabinet Design', 'image' => '/assets/designer/mqonieeg-客户19.jpg'],
        ['title' => 'Living Room', 'label' => 'Living Room', 'image' => '/assets/designer/mqonilsn-客户22.jpg'],
        ['title' => 'Whole House Customization', 'label' => 'Whole House Customization', 'image' => '/assets/designer/mqoniru1-客户28.jpg'],
        ['title' => 'Wardrobe Storage', 'label' => 'Wardrobe Storage', 'image' => '/assets/designer/mqoniwwu-客户33.jpg'],
        ['title' => 'Interior Design', 'label' => 'Interior Design', 'image' => '/assets/designer/mqonj6zs-客户43.jpg'],
        ['title' => 'Home Project', 'label' => 'Home Project', 'image' => '/assets/designer/mqonjanx-客户46.jpg'],
        ['title' => 'Custom Furniture', 'label' => 'Custom Furniture', 'image' => '/assets/designer/mqonjegs-image_1781069372257.jpg'],
        ['title' => 'Installation', 'label' => 'Installation', 'image' => '/assets/designer/mqonjnth-IMG-20260516-WA0031_1_.jpg'],
        ['title' => 'Completed Project', 'label' => 'Completed Project', 'image' => '/assets/designer/mqonjr59-IMG-20260526-WA0025.jpg'],
        ['title' => 'Home Showcase', 'label' => 'Home Showcase', 'image' => '/assets/designer/mqonk9vy-bca5cd5fabd1023f9afb57465f9103e5.jpg'],
        ['title' => 'Client Home', 'label' => 'Client Home', 'image' => '/assets/designer/mqonkdrk-image_1781068960363.jpg'],
    ];
}

$caseGridClasses = ['gi-r1a', 'gi-r1b', 'gi-r1c', 'gi-r2a', 'gi-r2b', 'gi-r3a', 'gi-r3b', 'gi-r4a', 'gi-r4b', 'gi-r4c', 'gi-r5a', 'gi-r5b', 'gi-r6a', 'gi-r6b'];
$caseValue = static function ($case, string $key, $default = '') {
    if (is_array($case)) {
        return $case[$key] ?? $default;
    }

    return $case->{$key} ?? $default;
};
?>

<style>
:root {
    --bg: #f4f5f7;
    --surface: #ffffff;
    --fg: #1a1d24;
    --muted: #6b7280;
    --border: #e2e6eb;
    --accent: #4daa7d;
    --accent-d: #3d8f68;
    --dark: #0f1117;
    --font-d: 'Poppins', system-ui, sans-serif;
    --font-b: 'Inter', system-ui, sans-serif;
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  html { scroll-behavior: smooth; }
  body { font-family: var(--font-b); background: var(--bg); color: var(--fg); line-height: 1.6; overflow-x: hidden; }
  img { display: block; max-width: 100%; }
  a { text-decoration: none; color: inherit; }

  .wrap { max-width: 1380px; margin: 0 auto; padding: 0 48px; }
  @media (max-width: 768px) { .wrap { padding: 0 20px; } }

  /* NAV */
  #main-nav {
    position: fixed; top: 0; left: 0; right: 0; height: 72px; z-index: 900;
    background: rgba(13,16,22,.95); backdrop-filter: blur(14px);
    box-shadow: 0 1px 0 rgba(255,255,255,.06);
  }
  .nav-inner {
    max-width: 1380px; margin: 0 auto; padding: 0 48px;
    height: 100%; display: flex; align-items: center; justify-content: space-between;
  }
  @media (max-width: 768px) { .nav-inner { padding: 0 20px; } }
  .nav-logo { font-family: var(--font-d); font-size: 21px; font-weight: 800; color: #fff; letter-spacing: -.02em; }
  .nav-logo em { color: var(--accent); font-style: normal; }
  .nav-links { display: flex; align-items: center; gap: 4px; list-style: none; }
  .nav-links a { font-family: var(--font-d); font-size: .875rem; font-weight: 500; color: rgba(255,255,255,.72); padding: 7px 14px; border-radius: 5px; transition: color .2s, background .2s; white-space: nowrap; }
  .nav-links a:hover { color: #fff; background: rgba(255,255,255,.09); }
  .nav-links a.active { color: var(--accent); }
  .nav-links a.active:hover { background: rgba(77,170,125,.1); }
  .nav-burger { display: none; flex-direction: column; gap: 5px; background: none; border: none; cursor: pointer; padding: 8px; }
  .nav-burger span { width: 22px; height: 2px; background: #fff; border-radius: 2px; transition: .3s; }
  @media (max-width: 900px) { .nav-links { display: none; } .nav-burger { display: flex; } }

  /* MOBILE DRAWER */
  #nav-drawer {
    display: none; position: fixed; inset: 0; background: #0d1016; z-index: 950;
    flex-direction: column; align-items: center; justify-content: center; gap: 6px;
  }
  #nav-drawer.open { display: flex; }
  #nav-drawer a { font-family: var(--font-d); font-size: 19px; font-weight: 600; color: rgba(255,255,255,.8); padding: 12px 40px; border-radius: 8px; transition: color .2s; }
  #nav-drawer a:hover { color: var(--accent); }
  #drawer-close { position: absolute; top: 18px; right: 18px; background: none; border: none; color: rgba(255,255,255,.6); font-size: 28px; cursor: pointer; padding: 8px; }

  /* HERO */
  .page-hero {
    height: 580px; position: relative; overflow: hidden;
    display: flex; align-items: center; justify-content: center; text-align: center;
  }
  .page-hero-bg {
    position: absolute; inset: 0;
    background: url('/assets/designer/mqonopf2-c50e3925ffa2cb7a134722d4629040f5.jpg') center/cover no-repeat;
  }
  .page-hero-bg::after {
    content: ''; position: absolute; inset: 0;
    background: linear-gradient(to bottom, rgba(0,0,0,.6) 0%, rgba(0,0,0,.45) 100%);
  }
  .page-hero-body { position: relative; z-index: 1; }
  .page-eyebrow {
    display: inline-block; font-family: var(--font-d); font-size: 11px; font-weight: 600;
    letter-spacing: .28em; text-transform: uppercase; color: var(--accent);
    margin-bottom: 18px;
  }
  .page-title {
    font-family: var(--font-d); font-size: clamp(32px, 4.5vw, 60px);
    font-weight: 800; line-height: 1.1; color: #fff; margin-bottom: 18px;
  }
  .page-sub {
    font-size: 16px; color: rgba(255,255,255,.75); max-width: 520px;
    margin: 0 auto; line-height: 1.75;
  }

  /* GALLERY */
  .gallery-section { padding: 64px 0 96px; }

  /* Mixed-ratio grid */
  .ratio-grid {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr;
    grid-auto-rows: 300px;
    gap: 12px;
  }
  @media (max-width: 900px) { .ratio-grid { grid-template-columns: 1fr 1fr; grid-auto-rows: 220px; } }
  @media (max-width: 520px) { .ratio-grid { grid-template-columns: 1fr; grid-auto-rows: 260px; } }

  /* 14-image layout — 5 rows, 3 columns */
  .gi-r1a { grid-column: 1; grid-row: 1; }
  .gi-r1b { grid-column: 2; grid-row: 1 / span 2; } /* tall */
  .gi-r1c { grid-column: 3; grid-row: 1; }
  .gi-r2a { grid-column: 1; grid-row: 2; }
  .gi-r2b { grid-column: 3; grid-row: 2; }
  .gi-r3a { grid-column: 1 / span 2; grid-row: 3; } /* wide */
  .gi-r3b { grid-column: 3; grid-row: 3; }
  .gi-r4a { grid-column: 1; grid-row: 4; }
  .gi-r4b { grid-column: 2; grid-row: 4 / span 2; } /* tall */
  .gi-r4c { grid-column: 3; grid-row: 4; }
  .gi-r5a { grid-column: 1; grid-row: 5; }
  .gi-r5b { grid-column: 3; grid-row: 5; }
  .gi-r6a { grid-column: 1; grid-row: 6; }
  .gi-r6b { grid-column: 2 / span 2; grid-row: 6; } /* wide */

  /* Mobile: all items auto flow */
  @media (max-width: 900px) {
    .gi-r1a, .gi-r1b, .gi-r1c, .gi-r2a, .gi-r2b,
    .gi-r3a, .gi-r3b, .gi-r4a, .gi-r4b, .gi-r4c,
    .gi-r5a, .gi-r5b, .gi-r6a, .gi-r6b {
      grid-column: auto; grid-row: auto;
    }
  }

  .gi {
    position: relative; overflow: hidden; border-radius: 10px; cursor: pointer;
  }
  .gi img {
    width: 100%; height: 100%; object-fit: cover; display: block;
    transition: transform .55s ease;
  }
  .gi:hover img { transform: scale(1.06); }
  .gi-overlay {
    position: absolute; inset: 0;
    background: linear-gradient(to top, rgba(0,0,0,.58) 0%, transparent 55%);
    opacity: 0; transition: opacity .3s ease;
    display: flex; align-items: flex-end; padding: 18px;
  }
  .gi:hover .gi-overlay { opacity: 1; }
  .gi-label {
    font-family: var(--font-d); font-size: 13px; font-weight: 600;
    color: #fff; letter-spacing: .02em;
  }

  /* LIGHTBOX */
  .lightbox {
    display: none; position: fixed; inset: 0; z-index: 1000;
    background: rgba(0,0,0,.92); backdrop-filter: blur(8px);
    align-items: center; justify-content: center;
  }
  .lightbox.open { display: flex; }
  .lightbox-img {
    max-width: 90vw; max-height: 88vh; border-radius: 8px;
    object-fit: contain; box-shadow: 0 40px 80px rgba(0,0,0,.5);
  }
  .lightbox-close {
    position: absolute; top: 24px; right: 28px;
    background: rgba(255,255,255,.12); border: none; color: #fff;
    width: 44px; height: 44px; border-radius: 50%; font-size: 22px;
    cursor: pointer; display: grid; place-items: center;
    transition: background .2s;
  }
  .lightbox-close:hover { background: rgba(255,255,255,.25); }
  .lightbox-prev, .lightbox-next {
    position: absolute; top: 50%; transform: translateY(-50%);
    background: rgba(255,255,255,.12); border: none; color: #fff;
    width: 52px; height: 52px; border-radius: 50%; font-size: 24px;
    cursor: pointer; display: grid; place-items: center;
    transition: background .2s;
  }
  .lightbox-prev:hover, .lightbox-next:hover { background: rgba(255,255,255,.25); }
  .lightbox-prev { left: 24px; }
  .lightbox-next { right: 24px; }
  @media (max-width: 600px) { .lightbox-prev { left: 8px; } .lightbox-next { right: 8px; } }
  .lightbox-counter {
    position: absolute; bottom: 24px; left: 50%; transform: translateX(-50%);
    color: rgba(255,255,255,.55); font-family: var(--font-d); font-size: 12px;
    letter-spacing: .14em;
  }

  /* CTA */
  .cta-dark {
    background: var(--dark); padding: 80px 0; text-align: center;
  }
  .cta-eyebrow {
    font-family: var(--font-d); font-size: 11px; font-weight: 600;
    letter-spacing: .26em; text-transform: uppercase; color: var(--accent);
    display: block; margin-bottom: 14px;
  }
  .cta-dark h2 { font-family: var(--font-d); font-size: clamp(26px,3vw,40px); font-weight: 700; color: #fff; margin-bottom: 16px; }
  .cta-dark p { font-size: 16px; color: rgba(255,255,255,.6); max-width: 520px; margin: 0 auto 36px; line-height: 1.7; }
  .btn-green {
    display: inline-flex; align-items: center; gap: 8px;
    background: var(--accent); color: #fff;
    font-family: var(--font-d); font-size: 14px; font-weight: 600;
    padding: 14px 28px; border-radius: 6px;
    transition: background .2s, transform .2s, box-shadow .2s;
  }
  .btn-green:hover { background: var(--accent-d); transform: translateY(-2px); box-shadow: 0 8px 24px rgba(77,170,125,.3); }

  /* FOOTER */
  footer { background: #161410; border-top: 1px solid rgba(255,255,255,.06); padding: 64px 0 0; }
  .footer-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 48px; padding-bottom: 48px; border-bottom: 1px solid rgba(255,255,255,.07); }
  @media (max-width: 900px) { .footer-grid { grid-template-columns: 1fr 1fr; gap: 32px; } }
  @media (max-width: 480px) { .footer-grid { grid-template-columns: 1fr; } }
  .footer-brand .nav-logo { font-size: 26px; display: inline-block; margin-bottom: 14px; }
  .footer-brand p { font-size: 13.5px; color: rgba(255,255,255,.45); line-height: 1.7; max-width: 280px; }
  .footer-col h4 { color: #c4a24e; font-family: var(--font-b); font-size: 11px; font-weight: 600; letter-spacing: .22em; text-transform: uppercase; margin-bottom: 18px; }
  .footer-col ul { list-style: none; display: flex; flex-direction: column; gap: 10px; }
  .footer-col ul li a { color: rgba(255,255,255,.55); font-size: 14px; transition: color .2s; }
  .footer-col ul li a:hover { color: #fff; }
  .footer-bottom { padding: 22px 0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; }
  .footer-bottom p { font-size: 12.5px; color: rgba(255,255,255,.3); }
  .case-form { max-width: 760px; margin: 34px auto 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
  .case-form input, .case-form textarea { width: 100%; border: 1px solid rgba(255,255,255,.14); background: rgba(255,255,255,.07); color: #fff; border-radius: 6px; padding: 13px 14px; font: inherit; }
  .case-form input::placeholder, .case-form textarea::placeholder { color: rgba(255,255,255,.45); }
  .case-form textarea { grid-column: 1 / -1; min-height: 118px; resize: vertical; }
  .case-form .btn-green { border: 0; cursor: pointer; justify-self: center; grid-column: 1 / -1; }
  @media (max-width: 640px) { .case-form { grid-template-columns: 1fr; } }
</style>

<!-- NAV -->
<nav id="main-nav">
  <div class="nav-inner">
    <a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>" class="nav-logo">Ba<em>Full</em></a>
    <ul class="nav-links">
      <li><a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>">Home</a></li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">Products</a></li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/factory'])) ?>">Factory</a></li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/cases'])) ?>" class="active">Client Showcase</a></li>
    </ul>
    <button class="nav-burger" id="nav-burger" aria-label="Open menu"><span></span><span></span><span></span></button>
  </div>
</nav>

<!-- MOBILE DRAWER -->
<div id="nav-drawer">
  <button id="drawer-close">✕</button>
  <a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>">Home</a>
  <a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">Products</a>
  <a href="<?= Html::encode(Url::to(['/company/default/factory'])) ?>">Factory</a>
  <a href="<?= Html::encode(Url::to(['/company/default/cases'])) ?>">Client Showcase</a>
</div>

<!-- HERO -->
<div class="page-hero">
  <div class="page-hero-bg"></div>
  <div class="page-hero-body">
    <span class="page-eyebrow">Real Projects · Real Homes</span>
    <h1 class="page-title">Client Showcase</h1>
    <p class="page-sub">A curated look at homes, kitchens, wardrobes, and living spaces crafted by BaFull for clients around the world.</p>
  </div>
</div>

<!-- GALLERY -->
<section class="gallery-section">
  <div class="wrap">
    <div class="ratio-grid" id="gallery">
      <?php foreach ($cases as $index => $case): ?>
        <?php
        $image = trim((string)$caseValue($case, 'image', ''));
        $title = trim((string)$caseValue($case, 'title', 'Client Project'));
        $label = trim((string)$caseValue($case, 'label', $title));
        $layoutClass = $caseGridClasses[$index % count($caseGridClasses)];
        ?>
        <div class="gi <?= Html::encode($layoutClass) ?>" data-src="<?= Html::encode($image) ?>" data-label="<?= Html::encode($label) ?>">
          <img src="<?= Html::encode($image) ?>" alt="<?= Html::encode($title) ?>" loading="lazy">
          <div class="gi-overlay"><span class="gi-label"><?= Html::encode($label) ?></span></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- LIGHTBOX -->
<div class="lightbox" id="lightbox">
  <button class="lightbox-close" id="lb-close">✕</button>
  <button class="lightbox-prev" id="lb-prev">‹</button>
  <img class="lightbox-img" id="lb-img" src="" alt="">
  <button class="lightbox-next" id="lb-next">›</button>
  <div class="lightbox-counter" id="lb-counter"></div>
</div>

<!-- CTA -->
<section class="cta-dark" id="case-inquiry">
  <div class="wrap">
    <span class="cta-eyebrow">Start Your Project</span>
    <h2>Ready to Create Your Ideal Space?</h2>
    <p>Tell us about your requirements and we'll respond with ideas, samples, and pricing within 24 hours.</p>
    <form class="case-form" action="<?= Html::encode(Url::to(['/company/inquiry/create'])) ?>" method="post">
      <input type="text" name="name" placeholder="Your Name" required>
      <input type="email" name="email" placeholder="Email Address" required>
      <input type="text" name="country" placeholder="Country / Region">
      <input type="tel" name="whatsapp" placeholder="Phone Number">
      <textarea name="message" placeholder="Tell us about your project - product interest, quantity, timeline..." required></textarea>
      <button type="submit" class="btn-green">Get a Free Quote →</button>
    </form>
  </div>
</section>

<!-- FOOTER -->
<footer>
  <div class="wrap">
    <div class="footer-grid">
      <div class="footer-brand">
        <a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>" class="nav-logo">Ba<em>Full</em></a>
        <p>Quality First, Customer Foremost — Premium Cabinet Solutions for Homes, Engineering &amp; Commercial Spaces.</p>
      </div>
      <div class="footer-col">
        <h4>Collections</h4>
        <ul>
          <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">Whole House Customization</a></li>
          <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">System Windows &amp; Doors</a></li>
          <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">Whole House Furniture</a></li>
          <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">View All Products</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Company</h4>
        <ul>
          <li><a href="<?= Html::encode(Url::to(['/company/default/index']) . '#contact') ?>">About Us</a></li>
          <li><a href="<?= Html::encode(Url::to(['/company/default/factory'])) ?>">Our Factory</a></li>
          <li><a href="<?= Html::encode(Url::to(['/company/default/cases'])) ?>">Client Showcase</a></li>
          <li><a href="#case-inquiry">Contact</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Contact</h4>
        <ul>
          <li><a href="mailto:wanzhenzhi93@gmail.com">wanzhenzhi93@gmail.com</a></li>
          <li><a href="tel:+8618312006779">+86 183 1200 6779</a></li>
          <li><a href="https://wa.me/8618312006779">WhatsApp Us</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; 2026 BAFULL : +86 18312006779</p>
      <p><a href="https://wa.me/8618312006779" style="color:rgba(255,255,255,.3);">WhatsApp &nbsp; 18312006779</a></p>
    </div>
  </div>
</footer>

<script>
  // Mobile drawer
  const burger = document.getElementById('nav-burger');
  const drawer = document.getElementById('nav-drawer');
  const drawerClose = document.getElementById('drawer-close');
  if (burger) burger.addEventListener('click', () => drawer.classList.add('open'));
  if (drawerClose) drawerClose.addEventListener('click', () => drawer.classList.remove('open'));
  if (drawer) drawer.querySelectorAll('a').forEach(a => a.addEventListener('click', () => drawer.classList.remove('open')));

  // Lightbox
  const items = Array.from(document.querySelectorAll('.gi[data-src]'));
  const lightbox = document.getElementById('lightbox');
  const lbImg = document.getElementById('lb-img');
  const lbCounter = document.getElementById('lb-counter');
  let currentIdx = 0;
  let visibleItems = items;

  function getVisible() {
    return items;
  }

  function openLightbox(idx) {
    visibleItems = getVisible();
    currentIdx = Math.max(0, Math.min(idx, visibleItems.length - 1));
    const item = visibleItems[currentIdx];
    lbImg.src = item.dataset.src;
    lbImg.alt = item.dataset.label;
    lbCounter.textContent = (currentIdx + 1) + ' / ' + visibleItems.length;
    lightbox.classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function closeLightbox() {
    lightbox.classList.remove('open');
    document.body.style.overflow = '';
    lbImg.src = '';
  }

  items.forEach((item, i) => {
    item.addEventListener('click', () => {
      visibleItems = getVisible();
      const visIdx = visibleItems.indexOf(item);
      openLightbox(visIdx >= 0 ? visIdx : 0);
    });
  });

  document.getElementById('lb-close').addEventListener('click', closeLightbox);
  document.getElementById('lb-prev').addEventListener('click', () => openLightbox(currentIdx - 1));
  document.getElementById('lb-next').addEventListener('click', () => openLightbox(currentIdx + 1));
  lightbox.addEventListener('click', e => { if (e.target === lightbox) closeLightbox(); });
  document.addEventListener('keydown', e => {
    if (!lightbox.classList.contains('open')) return;
    if (e.key === 'Escape') closeLightbox();
    if (e.key === 'ArrowLeft') openLightbox(currentIdx - 1);
    if (e.key === 'ArrowRight') openLightbox(currentIdx + 1);
  });
</script>
