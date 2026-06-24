<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array|\Traversable $products */

$this->title = 'Kitchen Cabinet Customization | BAFULL';
$products = $products ?? [];

$value = static function ($item, string $key, $default = null) {
    if (is_array($item)) {
        return $item[$key] ?? $default;
    }

    return $item->{$key} ?? $default;
};

$productImage = static function ($product) use ($value): string {
    $image = trim((string)$value($product, 'cover_image', ''));
    if ($image === '') {
        return '';
    }

    return $image;
};
?>

<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root { --bg:#fff; --surface:#f4f5f7; --fg:#1a1d24; --muted:#6b7280; --border:#e2e6eb; --accent:#4daa7d; --accent-d:#3d8f68; --dark:#0f1117; --font-d:'Poppins',system-ui,sans-serif; --font-b:'Inter',system-ui,sans-serif; --ease:cubic-bezier(.4,0,.2,1); }
  html { scroll-behavior:smooth; }
  body { font-family:var(--font-b); background:var(--bg); color:var(--fg); line-height:1.6; overflow-x:hidden; }
  img { display:block; max-width:100%; }
  a { text-decoration:none; color:inherit; }
  nav#main-nav { position:fixed; top:0; left:0; right:0; height:72px; background:rgba(13,16,22,.95); backdrop-filter:blur(14px); -webkit-backdrop-filter:blur(14px); box-shadow:0 1px 0 rgba(255,255,255,.06); z-index:900; }
  .nav-inner { max-width:1280px; margin:0 auto; padding:0 48px; height:100%; display:flex; align-items:center; justify-content:space-between; }
  .nav-logo { font-family:var(--font-d); font-size:1.35rem; font-weight:800; color:#fff; letter-spacing:-.02em; flex-shrink:0; }
  .nav-logo em { font-style:normal; color:var(--accent); }
  .nav-links { display:flex; align-items:center; gap:4px; list-style:none; }
  .nav-links a { font-family:var(--font-d); font-size:.875rem; font-weight:500; color:rgba(255,255,255,.72); padding:7px 14px; border-radius:5px; transition:color .2s,background .2s; white-space:nowrap; }
  .nav-links a:hover { color:#fff; background:rgba(255,255,255,.09); }
  .nav-links a.active { color:var(--accent); }
  .nav-burger { display:none; flex-direction:column; gap:5px; cursor:pointer; padding:8px; background:none; border:0; }
  .nav-burger span { display:block; width:22px; height:2px; background:#fff; border-radius:2px; }
  @media (max-width:900px) { .nav-links { display:none; } .nav-burger { display:flex; } }
  .nav-drawer { display:none; position:fixed; inset:0; background:rgba(13,16,22,.98); z-index:999; flex-direction:column; align-items:center; justify-content:center; gap:8px; }
  .nav-drawer.open { display:flex; }
  .nav-drawer a { font-family:var(--font-d); font-size:1.4rem; font-weight:600; color:rgba(255,255,255,.85); padding:10px 24px; border-radius:8px; transition:color .2s; }
  .nav-drawer a:hover, .nav-drawer a.active { color:var(--accent); }
  .nav-drawer-close { position:absolute; top:18px; right:18px; background:none; border:0; color:rgba(255,255,255,.6); font-size:28px; cursor:pointer; padding:8px; }
  @media (max-width:768px) { .nav-inner { padding:0 20px; } }
  .nav-spacer { height:72px; }
  .wrap { max-width:1280px; margin:0 auto; padding:0 48px; }
  @media (max-width:768px) { .wrap { padding:0 20px; } }
  .breadcrumb { padding:18px 0; border-bottom:1px solid var(--border); }
  .bc-list { display:flex; align-items:center; gap:6px; font-size:.8rem; color:var(--muted); list-style:none; flex-wrap:wrap; }
  .bc-list a { color:var(--muted); transition:color .2s; }
  .bc-list a:hover { color:var(--accent); }
  .bc-sep { color:var(--border); }
  .bc-list li:last-child { color:var(--fg); font-weight:500; }
  .product-header { padding:56px 0 44px; text-align:center; }
  .prod-category { font-family:var(--font-d); font-size:.75rem; font-weight:600; letter-spacing:.18em; text-transform:uppercase; color:var(--accent); margin-bottom:14px; }
  .prod-title { font-family:var(--font-d); font-size:clamp(2rem,4vw,3.2rem); font-weight:800; line-height:1.1; margin-bottom:18px; }
  .prod-meta { display:flex; align-items:center; justify-content:center; gap:28px; flex-wrap:wrap; }
  .prod-meta-item { display:flex; align-items:center; gap:7px; font-size:.85rem; color:var(--muted); }
  .prod-meta-item svg { width:15px; height:15px; color:var(--accent); flex-shrink:0; }
  .photo-section { padding:0 0 64px; }
  .photo-hero { max-width:1280px; margin:0 auto; padding:0 48px; cursor:pointer; }
  @media (max-width:768px) { .photo-hero { padding:0 20px; } }
  .photo-hero-inner { width:100%; aspect-ratio:16/9; overflow:hidden; border-radius:10px; }
  .photo-hero img { width:100%; height:100%; object-fit:cover; transition:transform .6s ease; }
  .photo-hero:hover img { transform:scale(1.03); }
  .products-sec { background:var(--surface); padding:70px 0 96px; }
  .grid { display:grid; grid-template-columns:repeat(3,1fr); gap:26px; }
  @media (max-width:900px) { .grid { grid-template-columns:1fr 1fr; } }
  @media (max-width:560px) { .grid { grid-template-columns:1fr; } }
  .pcard { background:#fff; border-radius:12px; overflow:hidden; border:1px solid var(--border); transition:transform .35s var(--ease),box-shadow .35s var(--ease); }
  .pcard:hover { transform:translateY(-7px); box-shadow:0 20px 50px rgba(0,0,0,.09); }
  .pcard-img { height:255px; overflow:hidden; position:relative; background:#e8ecf0; }
  .pcard-img img { width:100%; height:100%; object-fit:cover; transition:transform .6s ease; }
  .pcard:hover .pcard-img img { transform:scale(1.08); }
  .img-placeholder { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg,#e8ecf0,#d8dce2); }
  .img-placeholder span { font-family:var(--font-d); font-size:11px; font-weight:600; color:#9ca3af; letter-spacing:.1em; text-transform:uppercase; }
  .pcard-body { padding:22px 24px; }
  .pcard-title { font-family:var(--font-d); font-size:17px; font-weight:700; margin-bottom:14px; }
  .pcard-link { display:inline-flex; align-items:center; gap:6px; font-family:var(--font-d); font-size:13px; font-weight:600; color:var(--accent); transition:gap .2s; }
  .pcard:hover .pcard-link { gap:10px; }
  .empty { background:#fff; border:1px solid var(--border); border-radius:12px; padding:38px; text-align:center; color:var(--muted); }
  .contact-s { background:linear-gradient(135deg,#0f1117 0%,#1c2130 100%); padding:80px 0; }
  .ct-layout { display:grid; grid-template-columns:1fr 1fr; gap:72px; align-items:start; }
  @media (max-width:900px) { .ct-layout { grid-template-columns:1fr; gap:44px; } }
  .ct-left h2 { font-family:var(--font-d); font-size:clamp(1.5rem,3vw,2.2rem); font-weight:700; color:#fff; margin-bottom:12px; }
  .ct-left p { font-size:.95rem; color:rgba(255,255,255,.55); line-height:1.7; margin-bottom:32px; }
  .wa-btn { display:inline-flex; align-items:center; gap:10px; background:#25D366; color:#fff; padding:13px 26px; border-radius:8px; font-family:var(--font-d); font-size:14.5px; font-weight:600; margin-bottom:36px; transition:background .2s,transform .2s; }
  .wa-btn:hover { background:#1ebe57; transform:translateY(-2px); }
  .ct-info-item { display:flex; align-items:flex-start; gap:12px; margin-bottom:18px; }
  .ct-info-ico { width:38px; height:38px; background:rgba(77,170,125,.14); border-radius:8px; display:grid; place-items:center; flex-shrink:0; color:var(--accent); }
  .ct-info-text { font-size:.875rem; color:rgba(255,255,255,.55); line-height:1.5; }
  .ct-info-text strong { display:block; color:rgba(255,255,255,.85); font-weight:600; margin-bottom:2px; }
  .ct-form { display:flex; flex-direction:column; gap:14px; }
  .form-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
  @media (max-width:540px) { .form-row { grid-template-columns:1fr; } }
  .ct-form input, .ct-form textarea { width:100%; padding:13px 16px; background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.12); border-radius:8px; color:#fff; font-family:var(--font-b); font-size:.9rem; outline:none; transition:border-color .2s; }
  .ct-form input::placeholder, .ct-form textarea::placeholder { color:rgba(255,255,255,.35); }
  .ct-form input:focus, .ct-form textarea:focus { border-color:var(--accent); }
  .ct-form textarea { resize:none; height:110px; }
  .btn-submit { background:var(--accent); color:#fff; border:0; border-radius:8px; padding:14px 28px; font-family:var(--font-d); font-size:.95rem; font-weight:600; cursor:pointer; transition:background .2s,transform .15s; width:100%; }
  .btn-submit:hover { background:var(--accent-d); transform:translateY(-1px); }
  footer { background:#161410; padding:72px 0 0; }
  .footer-grid { display:grid; grid-template-columns:1.4fr 1fr 1fr; gap:56px; padding-bottom:56px; }
  @media (max-width:900px) { .footer-grid { grid-template-columns:1fr 1fr; gap:36px; } }
  @media (max-width:560px) { .footer-grid { grid-template-columns:1fr; } }
  .footer-brand-name { font-family:Georgia,'Times New Roman',serif; font-size:2.6rem; font-weight:400; color:#fff; letter-spacing:-.01em; line-height:1; margin-bottom:14px; }
  .footer-tagline { font-size:.85rem; color:rgba(255,255,255,.38); line-height:1.65; max-width:280px; }
  .footer-col-title { font-family:var(--font-d); font-size:.72rem; font-weight:700; letter-spacing:.14em; text-transform:uppercase; color:#c4a24e; margin-bottom:20px; }
  .footer-links { list-style:none; }
  .footer-links li { margin-bottom:10px; }
  .footer-links a { font-size:.875rem; color:rgba(255,255,255,.45); transition:color .2s; }
  .footer-links a:hover { color:rgba(255,255,255,.85); }
  .footer-bottom { border-top:1px solid rgba(255,255,255,.06); padding:20px 0; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; }
  .footer-copy { font-size:.78rem; color:rgba(255,255,255,.28); }
  .footer-wa { font-size:.82rem; color:rgba(255,255,255,.4); display:flex; align-items:center; gap:6px; }
  .footer-wa a { color:#25D366; font-weight:600; }
  .lightbox { display:none; position:fixed; inset:0; background:rgba(0,0,0,.96); z-index:9999; align-items:center; justify-content:center; }
  .lightbox.open { display:flex; }
  .lightbox-img { max-width:90vw; max-height:90vh; object-fit:contain; border-radius:4px; }
  .lb-close { position:absolute; top:20px; right:24px; background:none; border:0; color:rgba(255,255,255,.7); font-size:32px; cursor:pointer; line-height:1; }
  .lb-counter { position:absolute; bottom:20px; left:50%; transform:translateX(-50%); color:rgba(255,255,255,.5); font-size:.8rem; font-family:var(--font-d); letter-spacing:.1em; }
</style>

<nav id="main-nav">
  <div class="nav-inner">
    <a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>" class="nav-logo">Ba<em>Full</em></a>
    <ul class="nav-links">
      <li><a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>">Home</a></li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>" class="active">Products</a></li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/factory'])) ?>">Factory</a></li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/cases'])) ?>">Client Showcase</a></li>
    </ul>
    <button class="nav-burger" id="burger" aria-label="Menu"><span></span><span></span><span></span></button>
  </div>
</nav>
<div class="nav-drawer" id="drawer">
  <button class="nav-drawer-close" id="drawer-close">x</button>
  <a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>">Home</a>
  <a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>" class="active">Products</a>
  <a href="<?= Html::encode(Url::to(['/company/default/factory'])) ?>">Factory</a>
  <a href="<?= Html::encode(Url::to(['/company/default/cases'])) ?>">Client Showcase</a>
</div>
<div class="nav-spacer"></div>

<div class="breadcrumb">
  <div class="wrap">
    <ol class="bc-list">
      <li><a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>">Home</a></li>
      <li class="bc-sep">/</li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">Products</a></li>
      <li class="bc-sep">/</li>
      <li>Kitchen Cabinet Customization</li>
    </ol>
  </div>
</div>

<div class="product-header">
  <div class="wrap">
    <div class="prod-category">Kitchen &amp; Wardrobe Customization</div>
    <h1 class="prod-title">Kitchen Cabinet Customization</h1>
    <div class="prod-meta">
      <div class="prod-meta-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>Custom Size Available</div>
      <div class="prod-meta-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>30-45 Day Lead Time</div>
      <div class="prod-meta-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>Ships Worldwide</div>
    </div>
  </div>
</div>

<section class="photo-section">
  <div class="photo-hero" onclick="openLightbox(0)">
    <div class="photo-hero-inner">
      <img src="/assets/designer/mqolj9mq-Kitchen-cabinet-customization.png" alt="Kitchen Cabinet Customization">
    </div>
  </div>
</section>

<section class="products-sec">
  <div class="wrap">
    <?php if (empty($products)): ?>
      <div class="empty">No kitchen cabinet products are available yet. Please submit an inquiry and our team will send the latest catalog.</div>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($products as $p): ?>
          <?php
          $id = (int)$value($p, 'id', 0);
          $name = trim((string)$value($p, 'name', 'Kitchen Cabinet'));
          $cover = $productImage($p);
          $detailUrl = $id > 0 ? Url::to(['/company/default/product-detail', 'id' => $id]) : Url::to(['/company/inquiry/create']);
          ?>
          <article class="pcard">
            <a class="pcard-img" href="<?= Html::encode($detailUrl) ?>" aria-label="<?= Html::encode($name) ?>">
              <?php if ($cover !== ''): ?>
                <img src="<?= Html::encode($cover) ?>" alt="<?= Html::encode($name) ?>" loading="lazy">
              <?php else: ?>
                <div class="img-placeholder"><span>BAFULL</span></div>
              <?php endif; ?>
            </a>
            <div class="pcard-body">
              <div class="pcard-title"><?= Html::encode($name) ?></div>
              <a href="<?= Html::encode($detailUrl) ?>" class="pcard-link">View Details <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="contact-s">
  <div class="wrap">
    <div class="ct-layout">
      <div class="ct-left">
        <h2>Request a Custom Quote</h2>
        <p>Tell us your requirements and we'll get back to you within 24 hours.</p>
        <a href="https://wa.me/8618312006779" target="_blank" class="wa-btn" rel="noopener">WhatsApp Us</a>
        <div class="ct-info-item"><div class="ct-info-ico">P</div><div class="ct-info-text"><strong>Phone / WeChat / WhatsApp</strong>+86 183 1200 6779</div></div>
        <div class="ct-info-item"><div class="ct-info-ico">@</div><div class="ct-info-text"><strong>Email</strong>wanzhenzhi93@gmail.com</div></div>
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
        <textarea name="message" placeholder="Product of interest, quantity, dimensions..." required></textarea>
        <button type="submit" class="btn-submit">Send Inquiry -&gt;</button>
      </form>
    </div>
  </div>
</section>

<footer>
  <div class="wrap">
    <div class="footer-grid">
      <div><div class="footer-brand-name">BaFull</div><p class="footer-tagline">BAFULL Home Building Materials Co., Ltd - Quality first, customer foremost.</p></div>
      <div><div class="footer-col-title">Collections</div><ul class="footer-links"><li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">Kitchen &amp; Wardrobe</a></li><li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">Furniture Customization</a></li><li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">System Doors &amp; Windows</a></li></ul></div>
      <div><div class="footer-col-title">Company</div><ul class="footer-links"><li><a href="<?= Html::encode(Url::to(['/company/default/factory'])) ?>">Factory</a></li><li><a href="<?= Html::encode(Url::to(['/company/default/cases'])) ?>">Client Showcase</a></li></ul></div>
    </div>
    <div class="footer-bottom"><span class="footer-copy">2026 BAFULL Home Building Materials Co., Ltd. All rights reserved.</span><span class="footer-wa">WhatsApp <a href="https://wa.me/8618312006779">18312006779</a></span></div>
  </div>
</footer>

<div class="lightbox" id="lightbox">
  <button class="lb-close" onclick="closeLightbox()">x</button>
  <img class="lightbox-img" id="lb-img" src="" alt="">
  <div class="lb-counter" id="lb-counter"></div>
</div>

<script>
  const burger = document.getElementById('burger');
  const drawer = document.getElementById('drawer');
  const drawerClose = document.getElementById('drawer-close');
  if (burger) burger.addEventListener('click', () => drawer.classList.add('open'));
  if (drawerClose) drawerClose.addEventListener('click', () => drawer.classList.remove('open'));
  if (drawer) drawer.querySelectorAll('a').forEach(a => a.addEventListener('click', () => drawer.classList.remove('open')));
  const images = ['/assets/designer/mqolj9mq-Kitchen-cabinet-customization.png'];
  let lbIdx = 0;
  const lb = document.getElementById('lightbox');
  const lbImg = document.getElementById('lb-img');
  const lbCounter = document.getElementById('lb-counter');
  function openLightbox(idx) { lbIdx = idx; lbImg.src = images[lbIdx]; lbCounter.textContent = (lbIdx + 1) + ' / ' + images.length; lb.classList.add('open'); document.body.style.overflow = 'hidden'; }
  function closeLightbox() { lb.classList.remove('open'); document.body.style.overflow = ''; }
  lb.addEventListener('click', e => { if (e.target === lb) closeLightbox(); });
  document.addEventListener('keydown', e => { if (!lb.classList.contains('open')) return; if (e.key === 'Escape') closeLightbox(); });
</script>
