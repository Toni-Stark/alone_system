<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array|\Traversable $products */

$this->title = 'Bedroom Area Furniture | BAFULL';
$products = $products ?? [];

$value = static function ($item, string $key, $default = null) {
    if (is_array($item)) {
        return $item[$key] ?? $default;
    }

    return $item->{$key} ?? $default;
};

$cover = static function ($product) use ($value): string {
    return trim((string)$value($product, 'cover_image', ''));
};
?>

<style>
  :root { --bg:#f4f5f7; --surface:#ffffff; --fg:#1a1d24; --muted:#6b7280; --border:#e2e6eb; --accent:#4daa7d; --accent-d:#3d8f68; --dark:#0f1117; --dark-2:#1c2130; --font-d:'Poppins',system-ui,sans-serif; --font-b:'Inter',system-ui,sans-serif; --r:6px; --ease:cubic-bezier(.4,0,.2,1); }
  *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
  html { scroll-behavior:smooth; }
  body { font-family:var(--font-b); background:var(--bg); color:var(--fg); line-height:1.6; overflow-x:hidden; }
  img { display:block; max-width:100%; }
  a { text-decoration:none; color:inherit; }
  .wrap { max-width:1280px; margin:0 auto; padding:0 48px; }
  @media (max-width:768px) { .wrap { padding:0 20px; } }
  .nav { position:fixed; top:0; left:0; right:0; height:72px; background:rgba(13,16,22,.95); backdrop-filter:blur(14px); -webkit-backdrop-filter:blur(14px); box-shadow:0 1px 0 rgba(255,255,255,.06); z-index:900; }
  .nav .wrap { height:100%; display:flex; align-items:center; justify-content:space-between; }
  .logo { font-family:var(--font-d); font-size:21px; font-weight:800; color:#fff; letter-spacing:-.02em; }
  .logo em { color:var(--accent); font-style:normal; }
  .nav-list { display:flex; align-items:center; gap:2px; list-style:none; }
  .nav-list a { color:rgba(255,255,255,.72); font-family:var(--font-d); font-size:13px; font-weight:500; padding:7px 14px; border-radius:4px; transition:color .2s,background .2s; }
  .nav-list a:hover { color:#fff; background:rgba(255,255,255,.09); }
  .nav-list a.cur { color:var(--accent); }
  .burger { display:none; flex-direction:column; gap:5px; cursor:pointer; padding:8px; background:none; border:0; }
  .burger span { width:22px; height:2px; background:#fff; border-radius:2px; }
  @media (max-width:900px) { .nav-list { display:none; } .burger { display:flex; } }
  .drawer { display:none; position:fixed; inset:0; background:#0d1016; z-index:950; flex-direction:column; align-items:center; justify-content:center; gap:4px; }
  .drawer.open { display:flex; }
  .drawer a { font-family:var(--font-d); font-size:19px; font-weight:600; color:rgba(255,255,255,.8); padding:12px 40px; border-radius:8px; transition:color .2s; }
  .drawer a:hover, .drawer a.cur { color:var(--accent); }
  .drawer-close { position:absolute; top:18px; right:18px; background:none; border:0; color:rgba(255,255,255,.6); font-size:26px; cursor:pointer; padding:8px; }
  .hero { height:420px; position:relative; overflow:hidden; display:flex; align-items:center; justify-content:center; text-align:center; }
  .hero-bg { position:absolute; inset:0; background:url('/assets/designer/mqomutfa-bedroom-area-furniture.png') center/cover no-repeat; }
  .hero-overlay { position:absolute; inset:0; background:linear-gradient(135deg,rgba(10,14,22,.75) 0%,rgba(10,14,22,.5) 100%); }
  .hero-body { position:relative; z-index:2; padding:0 40px; }
  .hero-eyebrow { font-family:var(--font-d); font-size:11px; font-weight:600; letter-spacing:.28em; text-transform:uppercase; color:var(--accent); margin-bottom:14px; }
  .hero-title { font-family:var(--font-d); font-size:clamp(28px,4vw,48px); font-weight:800; color:#fff; line-height:1.1; margin-bottom:10px; }
  .hero-sub { font-size:14px; color:rgba(255,255,255,.55); font-family:var(--font-d); font-weight:500; letter-spacing:.06em; }
  .products-sec { padding:64px 0 96px; }
  .back-btn { display:inline-flex; align-items:center; gap:7px; font-family:var(--font-d); font-size:13px; font-weight:600; color:var(--muted); border:1px solid var(--border); background:var(--surface); padding:8px 16px; border-radius:6px; transition:color .2s,border-color .2s; margin-bottom:40px; cursor:pointer; }
  .back-btn:hover { color:var(--accent); border-color:var(--accent); }
  .grid { display:grid; grid-template-columns:repeat(3,1fr); gap:26px; }
  @media (max-width:900px) { .grid { grid-template-columns:1fr 1fr; } }
  @media (max-width:560px) { .grid { grid-template-columns:1fr; } }
  .pcard { background:var(--surface); border-radius:12px; overflow:hidden; border:1px solid var(--border); transition:transform .35s var(--ease),box-shadow .35s var(--ease); }
  .pcard:hover { transform:translateY(-7px); box-shadow:0 20px 50px rgba(0,0,0,.09); }
  .pcard-img { height:255px; overflow:hidden; position:relative; background:var(--bg); }
  .pcard-img img { width:100%; height:100%; object-fit:cover; transition:transform .6s ease; }
  .pcard:hover .pcard-img img { transform:scale(1.08); }
  .img-placeholder { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg,#e8ecf0 0%,#d8dce2 100%); }
  .img-placeholder span { font-family:var(--font-d); font-size:11px; font-weight:600; color:#9ca3af; letter-spacing:.1em; text-transform:uppercase; }
  .pcard-body { padding:22px 24px; }
  .pcard-title { font-family:var(--font-d); font-size:17px; font-weight:700; color:var(--fg); margin-bottom:14px; }
  .pcard-link { display:inline-flex; align-items:center; gap:6px; font-family:var(--font-d); font-size:13px; font-weight:600; color:var(--accent); transition:gap .2s; }
  .pcard:hover .pcard-link { gap:10px; }
  .empty { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:38px; text-align:center; color:var(--muted); }
  .contact-sec { background:linear-gradient(135deg,var(--dark) 0%,var(--dark-2) 100%); padding:80px 0; }
  .contact-grid { display:grid; grid-template-columns:1fr 1fr; gap:64px; align-items:start; }
  @media (max-width:900px) { .contact-grid { grid-template-columns:1fr; gap:40px; } }
  .ct-label { font-family:var(--font-d); font-size:11px; font-weight:600; letter-spacing:.24em; text-transform:uppercase; color:var(--accent); margin-bottom:14px; }
  .ct-title { font-family:var(--font-d); font-size:clamp(24px,3vw,36px); font-weight:700; color:#fff; margin-bottom:16px; line-height:1.2; }
  .ct-info { display:flex; flex-direction:column; gap:12px; margin-top:28px; }
  .ct-info-item { display:flex; align-items:center; gap:12px; color:rgba(255,255,255,.62); font-size:14px; }
  .ct-info-item a { color:#25D366; font-weight:600; }
  .ct-form { display:flex; flex-direction:column; gap:14px; }
  .form-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
  @media (max-width:560px) { .form-row { grid-template-columns:1fr; } }
  .ct-form input, .ct-form textarea { width:100%; background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.12); border-radius:var(--r); padding:12px 16px; font-family:var(--font-b); font-size:14px; color:#fff; transition:border-color .2s; outline:none; }
  .ct-form input::placeholder, .ct-form textarea::placeholder { color:rgba(255,255,255,.3); }
  .ct-form input:focus, .ct-form textarea:focus { border-color:var(--accent); }
  .ct-form textarea { height:110px; resize:none; }
  .ct-submit { background:var(--accent); color:#fff; border:0; border-radius:var(--r); padding:13px 28px; font-family:var(--font-d); font-size:14px; font-weight:600; cursor:pointer; transition:background .2s,transform .2s; width:100%; }
  .ct-submit:hover { background:var(--accent-d); transform:translateY(-2px); }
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
</style>

<div style="height:72px"></div>
<nav class="nav">
  <div class="wrap">
    <a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>" class="logo">Ba<em>Full</em></a>
    <ul class="nav-list">
      <li><a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>">Home</a></li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>" class="cur">Products</a></li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/factory'])) ?>">Factory</a></li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/cases'])) ?>">Client Showcase</a></li>
    </ul>
    <button class="burger" id="burger" aria-label="Menu"><span></span><span></span><span></span></button>
  </div>
</nav>
<div class="drawer" id="drawer">
  <button class="drawer-close" id="drawer-close">x</button>
  <a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>">Home</a>
  <a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>" class="cur">Products</a>
  <a href="<?= Html::encode(Url::to(['/company/default/factory'])) ?>">Factory</a>
  <a href="<?= Html::encode(Url::to(['/company/default/cases'])) ?>">Client Showcase</a>
</div>

<section class="hero">
  <div class="hero-bg"></div>
  <div class="hero-overlay"></div>
  <div class="hero-body">
    <p class="hero-eyebrow">Furniture Customization</p>
    <h1 class="hero-title">Bedroom Area Furniture</h1>
    <p class="hero-sub">Study - Mattress - Dressing Table - Study Desk - Bed</p>
  </div>
</section>

<section class="products-sec">
  <div class="wrap">
    <a class="back-btn" href="<?= Html::encode(Url::to(['/company/default/products'])) ?>"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>Back to Furniture</a>
    <?php if (empty($products)): ?>
      <div class="empty">No bedroom furniture products are available yet. Please submit an inquiry and our team will send the latest catalog.</div>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($products as $p): ?>
          <?php
          $id = (int)$value($p, 'id', 0);
          $name = trim((string)$value($p, 'name', 'Bedroom Furniture'));
          $image = $cover($p);
          $detailUrl = $id > 0 ? Url::to(['/company/default/product-detail', 'id' => $id]) : Url::to(['/company/inquiry/create']);
          ?>
          <article class="pcard">
            <a class="pcard-img" href="<?= Html::encode($detailUrl) ?>" aria-label="<?= Html::encode($name) ?>">
              <?php if ($image !== ''): ?><img src="<?= Html::encode($image) ?>" alt="<?= Html::encode($name) ?>" loading="lazy"><?php else: ?><div class="img-placeholder"><span>BAFULL</span></div><?php endif; ?>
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

<section class="contact-sec">
  <div class="wrap">
    <div class="contact-grid">
      <div>
        <p class="ct-label">Get In Touch</p>
        <h2 class="ct-title">Interested in Bedroom Furniture?</h2>
        <div class="ct-info">
          <div class="ct-info-item">+86 183 1200 6779</div>
          <div class="ct-info-item">wanzhenzhi93@gmail.com</div>
          <div class="ct-info-item">WhatsApp: <a href="https://wa.me/8618312006779" target="_blank" rel="noopener">18312006779</a></div>
        </div>
      </div>
      <form class="ct-form" action="<?= Html::encode(Url::to(['/company/inquiry/create'])) ?>" method="post">
        <div class="form-row"><input type="text" name="name" placeholder="Your Name" required><input type="email" name="email" placeholder="Email Address" required></div>
        <div class="form-row"><input type="text" name="country" placeholder="Country / Region"><input type="tel" name="whatsapp" placeholder="Phone Number"></div>
        <textarea name="message" placeholder="Tell us about your project - product type, quantity, size requirements..." required></textarea>
        <button type="submit" class="ct-submit">Send Inquiry -&gt;</button>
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

<script>
  const burger = document.getElementById('burger');
  const drawer = document.getElementById('drawer');
  const drawerClose = document.getElementById('drawer-close');
  if (burger) burger.addEventListener('click', () => drawer.classList.add('open'));
  if (drawerClose) drawerClose.addEventListener('click', () => drawer.classList.remove('open'));
  if (drawer) drawer.querySelectorAll('a').forEach(a => a.addEventListener('click', () => drawer.classList.remove('open')));
</script>
