<?php

use yii\helpers\Html;
use yii\helpers\Json;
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
        ['title' => 'Client Project',          'image' => '/assets/designer/mqonhzha-客户10.jpg'],
        ['title' => 'Home Renovation',         'image' => '/assets/designer/mqoni3gs-客户13.jpg'],
        ['title' => 'Kitchen Customization',   'image' => '/assets/designer/mqonih1j-客户18.jpg'],
        ['title' => 'Cabinet Design',          'image' => '/assets/designer/mqonieeg-客户19.jpg'],
        ['title' => 'Living Room',             'image' => '/assets/designer/mqonilsn-客户22.jpg'],
        ['title' => 'Whole House',             'image' => '/assets/designer/mqoniru1-客户28.jpg'],
        ['title' => 'Wardrobe Storage',        'image' => '/assets/designer/mqoniwwu-客户33.jpg'],
        ['title' => 'Interior Design',         'image' => '/assets/designer/mqonj6zs-客户43.jpg'],
        ['title' => 'Home Project',            'image' => '/assets/designer/mqonjanx-客户46.jpg'],
        ['title' => 'Custom Furniture',        'image' => '/assets/designer/mqonjegs-image_1781069372257.jpg'],
        ['title' => 'Installation',            'image' => '/assets/designer/mqonjnth-IMG-20260516-WA0031_1_.jpg'],
        ['title' => 'Completed Project',       'image' => '/assets/designer/mqonjr59-IMG-20260526-WA0025.jpg'],
        ['title' => 'Home Showcase',           'image' => '/assets/designer/mqonk9vy-bca5cd5fabd1023f9afb57465f9103e5.jpg'],
        ['title' => 'Client Home',             'image' => '/assets/designer/mqonkdrk-image_1781068960363.jpg'],
    ];
}

$caseValue = static function ($case, string $key, $default = '') {
    if (is_array($case)) {
        return $case[$key] ?? $default;
    }
    return $case->{$key} ?? $default;
};

$casesJson = [];
foreach ($cases as $case) {
    $casesJson[] = [
        'src'   => (string)$caseValue($case, 'image', ''),
        'label' => (string)$caseValue($case, 'title', 'Client Project'),
    ];
}
$casesJsonStr = Json::htmlEncode($casesJson);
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

/* JUSTIFIED GALLERY */
.gallery-section { padding: 64px 0 96px; }
#gal-wrap { }

.gal-row {
    display: flex;
    gap: 8px;
    margin-bottom: 8px;
    overflow: hidden;
}
.gal-row:last-child { margin-bottom: 0; }

.gal-item {
    flex: none;
    overflow: hidden;
    border-radius: 10px;
    cursor: pointer;
    position: relative;
    background: #1a1d24;
}
.gal-item img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .4s ease;
}
.gal-item:hover img { transform: scale(1.05); }

.gal-overlay {
    position: absolute; inset: 0;
    background: linear-gradient(to top, rgba(0,0,0,.58) 0%, transparent 55%);
    opacity: 0; transition: opacity .25s;
    display: flex; align-items: flex-end; padding: 14px;
}
.gal-item:hover .gal-overlay { opacity: 1; }
.gal-label {
    font-family: var(--font-d); font-size: 13px; font-weight: 600;
    color: #fff; letter-spacing: .02em;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%;
}

/* skeleton while loading */
#gal-skeleton {
    display: flex; gap: 8px; flex-wrap: wrap;
}
.gal-skel {
    height: 280px; border-radius: 10px;
    background: linear-gradient(90deg, #e8ecf0 25%, #f4f5f7 50%, #e8ecf0 75%);
    background-size: 400% 100%;
    animation: skel-shine 1.4s infinite;
    flex: 1 1 220px;
}
@keyframes skel-shine {
    0%   { background-position: 100% 0; }
    100% { background-position: -100% 0; }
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
.cta-dark { background: var(--dark); padding: 80px 0; text-align: center; }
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
    <div id="gal-skeleton">
      <div class="gal-skel"></div>
      <div class="gal-skel"></div>
      <div class="gal-skel"></div>
      <div class="gal-skel"></div>
    </div>
    <div id="gal-wrap" style="display:none;"></div>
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

<script>
(function () {
  var IMAGES    = <?= $casesJsonStr ?>;
  var ROW_H     = 280;
  var GAP       = 8;
  var galWrap   = document.getElementById('gal-wrap');
  var skeleton  = document.getElementById('gal-skeleton');

  // ── lightbox ──────────────────────────────────────────────────
  var lightbox  = document.getElementById('lightbox');
  var lbImg     = document.getElementById('lb-img');
  var lbCounter = document.getElementById('lb-counter');
  var galItems  = [];   // filled after layout
  var cur       = 0;

  function openAt(idx) {
    cur = (idx + galItems.length) % galItems.length;
    lbImg.src = galItems[cur].dataset.src;
    lbImg.alt = galItems[cur].dataset.label || '';
    lbCounter.textContent = (cur + 1) + ' / ' + galItems.length;
    lightbox.classList.add('open');
    document.body.style.overflow = 'hidden';
  }
  function closeLb() {
    lightbox.classList.remove('open');
    document.body.style.overflow = '';
    lbImg.src = '';
  }
  document.getElementById('lb-close').addEventListener('click', closeLb);
  document.getElementById('lb-prev').addEventListener('click', function () { openAt(cur - 1); });
  document.getElementById('lb-next').addEventListener('click', function () { openAt(cur + 1); });
  lightbox.addEventListener('click', function (e) { if (e.target === lightbox) closeLb(); });
  document.addEventListener('keydown', function (e) {
    if (!lightbox.classList.contains('open')) return;
    if (e.key === 'Escape')     closeLb();
    if (e.key === 'ArrowLeft')  openAt(cur - 1);
    if (e.key === 'ArrowRight') openAt(cur + 1);
  });

  // ── justified layout ──────────────────────────────────────────
  function layout(imgs) {
    var W = galWrap.clientWidth;
    if (W <= 0) return;
    galWrap.innerHTML = '';
    galItems = [];

    var scaled = imgs.map(function (img) {
      return Object.assign({}, img, { sw: img.w / img.h * ROW_H });
    });

    var row = [], accW = 0;

    function flush(isLast) {
      if (!row.length) return;
      var n    = row.length;
      var gaps = (n - 1) * GAP;
      var rowH, scale;
      if (isLast) {
        rowH  = ROW_H;
        scale = 1;
      } else {
        scale = (W - gaps) / accW;
        rowH  = Math.round(ROW_H * scale);
      }

      var rowDiv = document.createElement('div');
      rowDiv.className = 'gal-row';
      rowDiv.style.height = rowH + 'px';

      var usedW = 0;
      row.forEach(function (img, idx) {
        var isLastItem = idx === n - 1;
        var div = document.createElement('div');
        div.className = 'gal-item';
        div.dataset.src   = img.src;
        div.dataset.label = img.label || '';

        if (!isLast && isLastItem) {
          div.style.flex = '1';
        } else {
          var w = isLastItem
            ? Math.max(1, W - gaps - usedW)
            : Math.round(img.sw * scale);
          div.style.width = w + 'px';
          usedW += w;
        }

        var el = document.createElement('img');
        el.src     = img.src;
        el.alt     = img.label || '';
        el.loading = 'lazy';

        var overlay = document.createElement('div');
        overlay.className = 'gal-overlay';
        var lbl = document.createElement('span');
        lbl.className = 'gal-label';
        lbl.textContent = img.label || '';
        overlay.appendChild(lbl);

        div.appendChild(el);
        div.appendChild(overlay);

        var itemIdx = galItems.length;
        div.addEventListener('click', function () { openAt(itemIdx); });
        galItems.push(div);
        rowDiv.appendChild(div);
      });

      galWrap.appendChild(rowDiv);
      row  = [];
      accW = 0;
    }

    scaled.forEach(function (img) {
      row.push(img);
      accW += img.sw;
      if (accW + (row.length - 1) * GAP >= W) flush(false);
    });
    flush(true);
  }

  // ── preload to get natural dimensions ────────────────────────
  var loaded = new Array(IMAGES.length);
  var done   = 0;

  function tryLayout() {
    done++;
    if (done === IMAGES.length) {
      skeleton.style.display = 'none';
      galWrap.style.display  = '';
      layout(loaded);
    }
  }

  if (IMAGES.length === 0) {
    skeleton.style.display = 'none';
  } else {
    IMAGES.forEach(function (img, i) {
      var el = new Image();
      el.onload = function () {
        loaded[i] = Object.assign({}, img, { w: el.naturalWidth || 4, h: el.naturalHeight || 3 });
        tryLayout();
      };
      el.onerror = function () {
        loaded[i] = Object.assign({}, img, { w: 4, h: 3 });
        tryLayout();
      };
      el.src = img.src;
    });
  }

  // ── re-layout on resize ───────────────────────────────────────
  var resizeTimer;
  window.addEventListener('resize', function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function () {
      if (loaded.every(Boolean)) layout(loaded);
    }, 120);
  });
})();
</script>
