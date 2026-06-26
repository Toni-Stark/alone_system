<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\modules\company\models\ProductCategory $category */
/** @var app\modules\company\models\ProductCategory|null $parent */
/** @var app\modules\company\models\ProductCategory|null $grandparent */
/** @var app\modules\company\models\ProductCategory[] $children */
/** @var app\modules\company\models\Product[] $products */

$catName         = Html::encode((string)($category->name ?? ''));
$parentName      = Html::encode((string)($parent->name ?? ''));
$grandparentName = Html::encode((string)($grandparent->name ?? ''));
$hasChildren     = !empty($children);

$childrenNames = $hasChildren
    ? implode(' · ', array_map(fn($c) => Html::encode((string)($c->name ?? '')), $children))
    : '';
$catImage = trim((string)($category->image ?? ''));

$this->title = $catName . ' | BAFULL Home Building Materials Co., Ltd';

$productsJson = '[]';
if (!$hasChildren) {
    $pdata = [];
    foreach ($products as $product) {
        $pdata[] = [
            'src'   => (string)($product->cover_image ?? ''),
            'label' => (string)($product->name ?? ''),
        ];
    }
    $productsJson = Json::htmlEncode($pdata);
}
?>

<style>
  :root{--bg:#f4f5f7;--surface:#fff;--fg:#1a1d24;--muted:#6b7280;--border:#e2e6eb;--accent:#4daa7d;--accent-d:#3d8f68;--dark:#0f1117;--font-d:'Poppins',system-ui,sans-serif;--font-b:'Inter',system-ui,sans-serif;}
  *,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
  body{font-family:var(--font-b);background:var(--bg);color:var(--fg);line-height:1.6;overflow-x:hidden;}
  img{display:block;max-width:100%;}
  a{text-decoration:none;color:inherit;}
  .wrap{max-width:1280px;margin:0 auto;padding:0 48px;}
  @media(max-width:768px){.wrap{padding:0 20px;}}

  /* BREADCRUMB */
  .breadcrumb{padding:18px 0;border-bottom:1px solid var(--border);background:var(--surface);}
  .bc-list{display:flex;align-items:center;gap:6px;font-size:.8rem;color:var(--muted);list-style:none;flex-wrap:wrap;}
  .bc-list a{color:var(--muted);transition:color .2s;}
  .bc-list a:hover{color:var(--accent);}
  .bc-sep{color:var(--border);}
  .bc-list li:last-child{color:var(--fg);font-weight:500;}

  /* ── HAS-CHILDREN LAYOUT ─────────────────────────── */
  .cat-hero{height:420px;position:relative;overflow:hidden;display:flex;align-items:center;justify-content:center;text-align:center;background:var(--dark);}
  .cat-hero-bg{position:absolute;inset:0;background-size:cover;background-position:center;background-repeat:no-repeat;}
  .cat-hero-overlay{position:absolute;inset:0;background:linear-gradient(135deg,rgba(10,14,22,.75) 0%,rgba(10,14,22,.5) 100%);}
  .cat-hero-body{position:relative;z-index:2;padding:0 40px;}
  .cat-hero-eyebrow{font-family:var(--font-d);font-size:11px;font-weight:600;letter-spacing:.28em;text-transform:uppercase;color:var(--accent);margin-bottom:14px;}
  .cat-hero-title{font-family:var(--font-d);font-size:clamp(28px,4vw,48px);font-weight:800;color:#fff;line-height:1.1;margin-bottom:10px;}
  .cat-hero-sub{font-size:14px;color:rgba(255,255,255,.55);font-family:var(--font-d);font-weight:500;letter-spacing:.03em;}

  .subcats-section{padding:64px 0 96px;}
  .back-btn{display:inline-flex;align-items:center;gap:7px;font-family:var(--font-d);font-size:13px;font-weight:600;color:var(--muted);border:1px solid var(--border);background:var(--surface);padding:8px 16px;border-radius:6px;transition:color .2s,border-color .2s;margin-bottom:40px;}
  .back-btn:hover{color:var(--accent);border-color:var(--accent);}
  .pcard-grid{display:grid;gap:26px;}
  @media(max-width:900px){.pcard-grid{grid-template-columns:1fr 1fr !important;}}
  @media(max-width:560px){.pcard-grid{grid-template-columns:1fr !important;}}
  .pcard{background:var(--surface);border-radius:12px;overflow:hidden;border:1px solid var(--border);transition:transform .35s cubic-bezier(.4,0,.2,1),box-shadow .35s cubic-bezier(.4,0,.2,1);display:block;color:inherit;}
  .pcard:hover{transform:translateY(-7px);box-shadow:0 20px 50px rgba(0,0,0,.09);}
  .pcard-img{height:255px;overflow:hidden;position:relative;background:var(--bg);}
  .pcard-img img{width:100%;height:100%;object-fit:cover;transition:transform .6s ease;}
  .pcard:hover .pcard-img img{transform:scale(1.08);}
  .pcard-img .img-placeholder{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#e8ecf0 0%,#d8dce2 100%);}
  .pcard-img .img-placeholder span{font-family:var(--font-d);font-size:11px;font-weight:600;color:#9ca3af;letter-spacing:.1em;text-transform:uppercase;}
  .pcard-body{padding:22px 24px;}
  .pcard-title{font-family:var(--font-d);font-size:17px;font-weight:700;color:var(--fg);margin-bottom:14px;}
  .pcard-link{display:inline-flex;align-items:center;gap:6px;font-family:var(--font-d);font-size:13px;font-weight:600;color:var(--accent);transition:gap .2s;}
  .pcard:hover .pcard-link{gap:10px;}
  .pcard-link svg{flex-shrink:0;}

  /* ── LEAF LAYOUT ─────────────────────────────────── */
  .product-header{padding:56px 0 44px;text-align:center;background:var(--surface);}
  .prod-category{font-family:var(--font-d);font-size:.75rem;font-weight:600;letter-spacing:.18em;text-transform:uppercase;color:var(--accent);margin-bottom:14px;}
  .prod-title{font-family:var(--font-d);font-size:clamp(2rem,4vw,3.2rem);font-weight:800;color:var(--fg);line-height:1.1;margin-bottom:18px;}
  .prod-meta{display:flex;align-items:center;justify-content:center;gap:28px;flex-wrap:wrap;}
  .prod-meta-item{display:flex;align-items:center;gap:7px;font-size:.85rem;color:var(--muted);}
  .prod-meta-item svg{width:15px;height:15px;color:var(--accent);flex-shrink:0;}

  /* JUSTIFIED GALLERY */
  .photo-section{padding:24px 0 80px;background:var(--surface);}
  .empty-gallery{padding:72px 0;text-align:center;color:var(--muted);font-size:.95rem;}

  .gal-row{display:flex;gap:8px;margin-bottom:8px;overflow:hidden;}
  .gal-row:last-child{margin-bottom:0;}
  .gal-item{flex:none;overflow:hidden;border-radius:10px;cursor:pointer;position:relative;background:#1a1d24;}
  .gal-item img{display:block;width:100%;height:100%;object-fit:cover;transition:transform .4s ease;}
  .gal-item:hover img{transform:scale(1.05);}
  .gal-overlay{position:absolute;inset:0;background:linear-gradient(to top,rgba(0,0,0,.58) 0%,transparent 55%);opacity:0;transition:opacity .25s;display:flex;align-items:flex-end;padding:14px;}
  .gal-item:hover .gal-overlay{opacity:1;}
  .gal-label{font-family:var(--font-d);font-size:13px;font-weight:600;color:#fff;letter-spacing:.02em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%;}

  /* skeleton */
  #gal-skeleton{display:flex;gap:8px;flex-wrap:wrap;}
  .gal-skel{height:280px;border-radius:10px;background:linear-gradient(90deg,#e8ecf0 25%,#f4f5f7 50%,#e8ecf0 75%);background-size:400% 100%;animation:skel-shine 1.4s infinite;flex:1 1 220px;}
  @keyframes skel-shine{0%{background-position:100% 0}100%{background-position:-100% 0}}

  /* LIGHTBOX */
  .lightbox{display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.94);backdrop-filter:blur(8px);align-items:center;justify-content:center;}
  .lightbox.open{display:flex;}
  .lightbox-img{max-width:90vw;max-height:88vh;border-radius:8px;object-fit:contain;box-shadow:0 40px 80px rgba(0,0,0,.5);}
  .lb-close{position:absolute;top:24px;right:28px;background:rgba(255,255,255,.12);border:none;color:#fff;width:44px;height:44px;border-radius:50%;font-size:22px;cursor:pointer;display:grid;place-items:center;transition:background .2s;}
  .lb-close:hover{background:rgba(255,255,255,.25);}
  .lb-prev,.lb-next{position:absolute;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.12);border:none;color:#fff;width:52px;height:52px;border-radius:50%;font-size:24px;cursor:pointer;display:grid;place-items:center;transition:background .2s;}
  .lb-prev:hover,.lb-next:hover{background:rgba(255,255,255,.25);}
  .lb-prev{left:24px;} .lb-next{right:24px;}
  @media(max-width:600px){.lb-prev{left:8px;} .lb-next{right:8px;}}
  .lb-counter{position:absolute;bottom:24px;left:50%;transform:translateX(-50%);color:rgba(255,255,255,.55);font-family:var(--font-d);font-size:12px;letter-spacing:.14em;}

  /* ── SHARED: CONTACT ────────────────────────────── */
  .contact-s{background:linear-gradient(135deg,#0f1117 0%,#1c2130 100%);padding:80px 0;}
  .contact-grid{display:grid;grid-template-columns:1fr 1fr;gap:64px;align-items:start;}
  @media(max-width:900px){.contact-grid{grid-template-columns:1fr;gap:40px;}}
  .ct-label{font-family:var(--font-d);font-size:11px;font-weight:600;letter-spacing:.24em;text-transform:uppercase;color:var(--accent);margin-bottom:14px;}
  .ct-title{font-family:var(--font-d);font-size:clamp(24px,3vw,36px);font-weight:700;color:#fff;margin-bottom:16px;line-height:1.2;}
  .ct-info{display:flex;flex-direction:column;gap:12px;margin-top:28px;}
  .ct-info-item{display:flex;align-items:center;gap:12px;color:rgba(255,255,255,.62);font-size:14px;}
  .ct-info-item svg{flex-shrink:0;opacity:.7;}
  .ct-info-item a{color:#25D366;font-weight:600;}
  .ct-form{display:flex;flex-direction:column;gap:14px;}
  .form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
  @media(max-width:560px){.form-row{grid-template-columns:1fr;}}
  .ct-form input,.ct-form textarea{width:100%;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:6px;padding:12px 16px;font-family:var(--font-b);font-size:14px;color:#fff;transition:border-color .2s;outline:none;}
  .ct-form input::placeholder,.ct-form textarea::placeholder{color:rgba(255,255,255,.3);}
  .ct-form input:focus,.ct-form textarea:focus{border-color:var(--accent);}
  .ct-form textarea{height:110px;resize:none;}
  .ct-submit{background:var(--accent);color:#fff;border:none;border-radius:6px;padding:13px 28px;font-family:var(--font-d);font-size:14px;font-weight:600;cursor:pointer;transition:background .2s,transform .2s;width:100%;}
  .ct-submit:hover{background:var(--accent-d);transform:translateY(-2px);}
  footer.site-footer{background:#161410;padding:72px 0 0;}
  .footer-grid{display:grid;grid-template-columns:1.4fr 1fr 1fr;gap:56px;padding-bottom:56px;}
  @media(max-width:900px){.footer-grid{grid-template-columns:1fr 1fr;gap:36px;}}
  @media(max-width:560px){.footer-grid{grid-template-columns:1fr;}}
  .footer-brand-name{font-family:Georgia,'Times New Roman',serif;font-size:2.6rem;font-weight:400;color:#fff;letter-spacing:-.01em;line-height:1;margin-bottom:14px;}
  .footer-tagline{font-size:.85rem;color:rgba(255,255,255,.38);line-height:1.65;max-width:280px;}
  .footer-col-title{font-family:var(--font-d);font-size:.72rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:#c4a24e;margin-bottom:20px;}
  .footer-links{list-style:none;padding:0;margin:0;}
  .footer-links li{margin-bottom:10px;}
  .footer-links a{font-size:.875rem;color:rgba(255,255,255,.45);transition:color .2s;}
  .footer-links a:hover{color:rgba(255,255,255,.85);}
  .footer-bottom{border-top:1px solid rgba(255,255,255,.06);padding:20px 0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;}
  .footer-copy{font-size:.78rem;color:rgba(255,255,255,.28);}
  .footer-wa{font-size:.82rem;color:rgba(255,255,255,.4);display:flex;align-items:center;gap:6px;}
  .footer-wa a{color:#25D366;font-weight:600;}
</style>

<div style="height:72px"></div>

<!-- BREADCRUMB -->
<div class="breadcrumb">
  <div class="wrap">
    <ol class="bc-list">
      <li><a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>">Home</a></li>
      <li class="bc-sep">/</li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">Products</a></li>
      <?php if ($grandparentName !== ''): ?>
        <li class="bc-sep">/</li>
        <li><?= $grandparentName ?></li>
      <?php endif; ?>
      <?php if ($parentName !== ''): ?>
        <li class="bc-sep">/</li>
        <?php if ($grandparent !== null): ?>
          <li><a href="<?= Html::encode(Url::to(['/company/default/category-detail', 'id' => $parent->id])) ?>"><?= $parentName ?></a></li>
        <?php else: ?>
          <li><?= $parentName ?></li>
        <?php endif; ?>
      <?php endif; ?>
      <li class="bc-sep">/</li>
      <li><?= $catName ?></li>
    </ol>
  </div>
</div>

<?php if ($hasChildren): ?>

<!-- ══ HAS-CHILDREN: hero + pcard grid ══ -->

<section class="cat-hero">
  <?php if ($catImage !== ''): ?>
    <div class="cat-hero-bg" style="background-image:url('<?= Html::encode($catImage) ?>')"></div>
  <?php endif; ?>
  <div class="cat-hero-overlay"></div>
  <div class="cat-hero-body">
    <?php if ($parentName !== ''): ?><p class="cat-hero-eyebrow"><?= $parentName ?></p><?php endif; ?>
    <h1 class="cat-hero-title"><?= $catName ?></h1>
    <?php if ($childrenNames !== ''): ?><p class="cat-hero-sub"><?= $childrenNames ?></p><?php endif; ?>
  </div>
</section>

<section class="subcats-section">
  <div class="wrap">
    <a class="back-btn" href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
      Back to Products
    </a>
    <?php $gridCols = 3; ?>
    <div class="pcard-grid" style="grid-template-columns:repeat(<?= $gridCols ?>,1fr)">
      <?php foreach ($children as $child): ?>
        <?php
        $childId   = (int)$child->id;
        $childName = Html::encode((string)($child->name ?? ''));
        $childImg  = trim((string)($child->image ?? ''));
        $href      = Html::encode(Url::to(['/company/default/category-detail', 'id' => $childId]));
        ?>
        <a class="pcard" href="<?= $href ?>">
          <div class="pcard-img">
            <?php if ($childImg !== ''): ?>
              <img src="<?= Html::encode($childImg) ?>" alt="<?= $childName ?>" loading="lazy">
            <?php else: ?>
              <div class="img-placeholder"><span>No Image</span></div>
            <?php endif; ?>
          </div>
          <div class="pcard-body">
            <div class="pcard-title"><?= $childName ?></div>
            <div class="pcard-link">View Details
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php else: ?>

<!-- ══ LEAF: product header + justified gallery ══ -->

<div class="product-header">
  <div class="wrap">
    <?php if ($parentName !== ''): ?>
      <div class="prod-category"><?= $parentName ?></div>
    <?php endif; ?>
    <h1 class="prod-title"><?= $catName ?></h1>
    <div class="prod-meta">
      <div class="prod-meta-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        Custom Size Available
      </div>
      <div class="prod-meta-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        30–45 Day Lead Time
      </div>
      <div class="prod-meta-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
        Ships Worldwide
      </div>
    </div>
  </div>
</div>

<section class="photo-section">
  <div class="wrap">
    <?php if (empty($products)): ?>
      <div class="empty-gallery">No products in this category yet. <a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>" style="color:var(--accent)">← Back to Products</a></div>
    <?php else: ?>
      <div id="gal-skeleton">
        <div class="gal-skel"></div>
        <div class="gal-skel"></div>
        <div class="gal-skel"></div>
      </div>
      <div id="gal-wrap" style="display:none;"></div>
    <?php endif; ?>
  </div>
</section>

<div class="lightbox" id="lightbox">
  <button class="lb-close" id="lb-close">✕</button>
  <button class="lb-prev" id="lb-prev">‹</button>
  <img class="lightbox-img" id="lb-img" src="" alt="">
  <button class="lb-next" id="lb-next">›</button>
  <div class="lb-counter" id="lb-counter"></div>
</div>

<?php endif; ?>

<!-- CONTACT -->
<section class="contact-s" id="product-inquiry">
  <div class="wrap">
    <div class="contact-grid">
      <div>
        <p class="ct-label">Get In Touch</p>
        <h2 class="ct-title">Interested in <?= $catName ?>?</h2>
        <div class="ct-info">
          <div class="ct-info-item">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 11a19.79 19.79 0 01-3.07-8.67A2 2 0 012 .18h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.09 7.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 14.92z"/></svg>
            <?= Html::encode(\app\common\components\SiteSettings::get('contact.phone', '+86 183 1200 6779')) ?>
          </div>
          <div class="ct-info-item">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            <?= Html::encode(\app\common\components\SiteSettings::get('contact.email', 'wanzhenzhi93@gmail.com')) ?>
          </div>
          <?php
          $_cd_wa    = \app\common\components\SiteSettings::get('contact.whatsapp', '8618312006779');
          $_cd_wanum = preg_replace('/\D/', '', $_cd_wa) ?: '8618312006779';
          ?>
          <div class="ct-info-item">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>
            WhatsApp: <a href="https://wa.me/<?= Html::encode($_cd_wanum) ?>" target="_blank"><?= Html::encode($_cd_wanum) ?></a>
          </div>
        </div>
      </div>
      <form class="ct-form" action="<?= Html::encode(Url::to(['/company/inquiry/create'])) ?>" method="post">
        <div class="form-row">
          <input type="text" name="name" placeholder="Your Name" required>
          <input type="email" name="email" placeholder="Email Address" required>
        </div>
        <div class="form-row">
          <input type="text" name="country" placeholder="Country / Region">
          <input type="tel" name="whatsapp" placeholder="Phone Number">
        </div>
        <textarea name="message" placeholder="Tell us about your project — product type, quantity, size requirements…"></textarea>
        <button type="submit" class="ct-submit">Send Inquiry →</button>
      </form>
    </div>
  </div>
</section>

<?php if (!$hasChildren && !empty($products)): ?>
<script>
(function () {
  var IMAGES   = <?= $productsJson ?>;
  var ROW_H    = 280;
  var GAP      = 8;
  var galWrap  = document.getElementById('gal-wrap');
  var skeleton = document.getElementById('gal-skeleton');

  // ── lightbox ──────────────────────────────────────
  var lightbox  = document.getElementById('lightbox');
  var lbImg     = document.getElementById('lb-img');
  var lbCounter = document.getElementById('lb-counter');
  var galItems  = [];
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

  // ── justified layout ──────────────────────────────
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
      var n = row.length, gaps = (n - 1) * GAP;
      var rowH, scale;
      if (isLast) { rowH = ROW_H; scale = 1; }
      else { scale = (W - gaps) / accW; rowH = Math.round(ROW_H * scale); }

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
          var w = isLastItem ? Math.max(1, W - gaps - usedW) : Math.round(img.sw * scale);
          div.style.width = w + 'px';
          usedW += w;
        }

        var el = document.createElement('img');
        el.src = img.src; el.alt = img.label || ''; el.loading = 'lazy';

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
      row = []; accW = 0;
    }

    scaled.forEach(function (img) {
      row.push(img);
      accW += img.sw;
      if (accW + (row.length - 1) * GAP >= W) flush(false);
    });
    flush(true);
  }

  // ── preload to get natural dimensions ─────────────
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

  var resizeTimer;
  window.addEventListener('resize', function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function () {
      if (loaded.every(Boolean)) layout(loaded);
    }, 120);
  });
})();
</script>
<?php endif; ?>
