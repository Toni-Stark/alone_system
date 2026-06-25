<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array $categories */

$this->title = 'Products | BAFULL Home Building Materials Co., Ltd';

$categories = $categories ?? [];

$v = static function ($item, string $key, $default = null) {
    return is_array($item) ? ($item[$key] ?? $default) : ($item->{$key} ?? $default);
};
?>

<style>
  :root{--bg:#f4f5f7;--surface:#fff;--fg:#1a1d24;--muted:#6b7280;--border:#e2e6eb;--accent:#4daa7d;--accent-d:#3d8f68;--dark:#0f1117;--font-d:'Poppins',system-ui,sans-serif;--font-b:'Inter',system-ui,sans-serif;}
  *,*::before,*::after{box-sizing:border-box;}
  body{margin:0;font-family:var(--font-b);background:var(--bg);color:var(--fg);line-height:1.6;overflow-x:hidden;}
  img{display:block;max-width:100%;}
  a{text-decoration:none;color:inherit;}

  /* HERO */
  .hero{height:480px;display:flex;align-items:center;justify-content:center;background:var(--dark);position:relative;overflow:hidden;text-align:center;}
  .hero::before{content:'';position:absolute;inset:0;background:url('/assets/designer/mq64f4w4-5.png') center/cover;opacity:.45;}
  .hero::after{content:'';position:absolute;inset:0;background:linear-gradient(135deg,rgba(10,14,22,.72) 0%,rgba(10,14,22,.52) 100%);}
  .hero-body{position:relative;z-index:2;padding:0 40px;}
  .hero-title{font-family:var(--font-d);font-size:clamp(2.2rem,5.5vw,4rem);font-weight:800;color:#fff;line-height:1.1;margin-bottom:14px;}
  .hero-sub{font-size:1rem;color:rgba(255,255,255,.6);letter-spacing:.06em;text-transform:uppercase;font-family:var(--font-d);font-weight:500;}

  /* CATEGORY TABS */
  .cat-tabs{background:var(--dark);border-bottom:1px solid rgba(255,255,255,.1);}
  .cat-tabs-inner{max-width:1280px;margin:0 auto;padding:0 40px;display:flex;gap:0;overflow-x:auto;scrollbar-width:none;}
  .cat-tabs-inner::-webkit-scrollbar{display:none;}
  @media(max-width:768px){.cat-tabs-inner{padding:0 20px;}}
  .cat-tab{font-family:var(--font-d);font-size:.875rem;font-weight:600;color:rgba(255,255,255,.5);background:none;border:none;cursor:pointer;padding:20px 28px;white-space:nowrap;border-bottom:3px solid transparent;margin-bottom:-1px;transition:color .2s,border-color .2s;letter-spacing:.01em;}
  .cat-tab:hover{color:rgba(255,255,255,.8);}
  .cat-tab.active{color:#fff;border-bottom-color:var(--accent);}

  /* PRODUCT SHOWCASE */
  .products-section{background:var(--bg);padding:72px 0 96px;}
  .wrap{max-width:1280px;margin:0 auto;padding:0 40px;}
  @media(max-width:768px){.wrap{padding:0 20px;}}
  .cat-panel{display:none;}
  .cat-panel.active{display:block;}
  .product-tiles{display:grid;gap:3px;}
  @media(max-width:640px){.product-tiles{grid-template-columns:1fr !important;}}
  .product-tile{position:relative;overflow:hidden;aspect-ratio:4/3;display:block;cursor:pointer;}
  .product-tile.tile-wide{aspect-ratio:16/5;}
  .product-tile img{width:100%;height:100%;object-fit:cover;transition:transform .6s ease;display:block;}
  .product-tile:hover img{transform:scale(1.05);}
  .product-tile-overlay{position:absolute;inset:0;background:linear-gradient(to top,rgba(10,14,22,.85) 0%,rgba(10,14,22,.1) 55%,transparent 100%);transition:background .3s;}
  .product-tile:hover .product-tile-overlay{background:linear-gradient(to top,rgba(10,14,22,.92) 0%,rgba(10,14,22,.3) 55%,transparent 100%);}
  .product-tile-info{position:absolute;bottom:0;left:0;right:0;padding:28px 30px;}
  .product-tile-name{font-family:var(--font-d);font-size:clamp(1rem,1.6vw,1.25rem);font-weight:700;color:#fff;line-height:1.2;margin-bottom:10px;}
  .product-tile-cta{display:inline-flex;align-items:center;gap:6px;font-family:var(--font-d);font-size:.8rem;font-weight:600;color:var(--accent);letter-spacing:.04em;text-transform:uppercase;opacity:0;transform:translateY(6px);transition:opacity .3s,transform .3s;}
  .product-tile:hover .product-tile-cta{opacity:1;transform:translateY(0);}
  .product-tile-cta svg{width:14px;height:14px;}
  .tile-empty{padding:48px;text-align:center;color:var(--muted);font-size:.95rem;background:var(--surface);border-radius:8px;border:1px solid var(--border);}

  /* CONTACT */
  .contact-s{background:linear-gradient(135deg,#0f1117 0%,#1c2130 100%);padding:80px 0;}
  .ct-layout{display:grid;grid-template-columns:1fr 1fr;gap:72px;align-items:start;}
  @media(max-width:900px){.ct-layout{grid-template-columns:1fr;gap:44px;}}
  .ct-left h2{font-family:var(--font-d);font-size:clamp(1.5rem,3vw,2.2rem);font-weight:700;color:#fff;margin-bottom:12px;}
  .ct-left p{font-size:.95rem;color:rgba(255,255,255,.55);line-height:1.7;margin-bottom:32px;}
  .wa-btn{display:inline-flex;align-items:center;gap:10px;background:#25D366;color:#fff;padding:13px 26px;border-radius:8px;font-family:var(--font-d);font-size:14.5px;font-weight:600;margin-bottom:36px;transition:background .2s,transform .2s;}
  .wa-btn:hover{background:#1ebe57;transform:translateY(-2px);}
  .ct-info-item{display:flex;align-items:flex-start;gap:12px;margin-bottom:18px;}
  .ct-info-ico{width:38px;height:38px;background:rgba(77,170,125,.14);border-radius:8px;display:grid;place-items:center;flex-shrink:0;color:var(--accent);}
  .ct-info-text{font-size:.875rem;color:rgba(255,255,255,.55);line-height:1.5;}
  .ct-info-text strong{display:block;color:rgba(255,255,255,.85);font-weight:600;margin-bottom:2px;}
  .ct-form{display:flex;flex-direction:column;gap:14px;}
  .form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
  @media(max-width:540px){.form-row{grid-template-columns:1fr;}}
  .ct-form input,.ct-form textarea{width:100%;padding:13px 16px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);border-radius:8px;color:#fff;font-family:var(--font-b);font-size:.9rem;outline:none;transition:border-color .2s;}
  .ct-form input::placeholder,.ct-form textarea::placeholder{color:rgba(255,255,255,.35);}
  .ct-form input:focus,.ct-form textarea:focus{border-color:var(--accent);}
  .ct-form textarea{resize:none;height:110px;}
  .btn-submit{background:var(--accent);color:#fff;border:none;border-radius:8px;padding:14px 28px;font-family:var(--font-d);font-size:.95rem;font-weight:600;cursor:pointer;transition:background .2s,transform .15s;width:100%;}
  .btn-submit:hover{background:var(--accent-d);transform:translateY(-1px);}

  /* FOOTER */
  footer.site-footer{background:#161410;padding:72px 0 0;}
  .footer-grid{display:grid;grid-template-columns:1.4fr 1fr 1fr;gap:56px;padding-bottom:56px;}
  @media(max-width:900px){.footer-grid{grid-template-columns:1fr 1fr;gap:36px;}}
  @media(max-width:560px){.footer-grid{grid-template-columns:1fr;}}
  .footer-brand-name{font-family:Georgia,'Times New Roman',serif;font-size:2.6rem;font-weight:400;color:#fff;letter-spacing:-.01em;line-height:1;margin-bottom:14px;}
  .footer-tagline{font-size:.85rem;color:rgba(255,255,255,.38);line-height:1.65;max-width:280px;margin-bottom:0;}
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

<section class="hero">
  <div class="hero-body">
    <h1 class="hero-title">Our Products</h1>
    <p class="hero-sub">Kitchen &amp; Wardrobe · Furniture · Doors &amp; Windows</p>
  </div>
</section>

<?php if (!empty($categories)): ?>
<div class="cat-tabs">
  <div class="cat-tabs-inner">
    <?php foreach ($categories as $i => $cat): ?>
      <button class="cat-tab<?= $i === 0 ? ' active' : '' ?>"
              data-tab="cat-<?= (int)$v($cat, 'id', 0) ?>">
        <?= Html::encode((string)$v($cat, 'name', '')) ?>
      </button>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<section class="products-section">
  <div class="wrap">
    <?php if (empty($categories)): ?>
      <div class="tile-empty">No product categories configured yet. Please add categories in the admin panel.</div>
    <?php else: ?>
      <?php foreach ($categories as $i => $cat): ?>
        <?php
        $catId    = (int)$v($cat, 'id', 0);
        $gridCols = max(1, (int)$v($cat, 'panel_columns', 2));
        $children = is_array($cat) ? ($cat['children'] ?? []) : ($cat->children ?? []);
        ?>
        <div class="cat-panel<?= $i === 0 ? ' active' : '' ?>" id="panel-cat-<?= $catId ?>">
          <?php if (empty($children)): ?>
            <div class="tile-empty">No subcategories yet.</div>
          <?php else: ?>
            <div class="product-tiles" style="grid-template-columns:repeat(<?= $gridCols ?>,1fr)">
              <?php foreach ($children as $sub): ?>
                <?php
                $subId   = (int)$v($sub, 'id', 0);
                $subName = (string)$v($sub, 'name', '');
                $subImg  = trim((string)$v($sub, 'image', ''));
                $subFull = (int)$v($sub, 'full_width', 0) === 1;
                $subCols = max(1, min((int)$v($sub, 'panel_columns', 1), $gridCols));
                $href    = Url::to(['/company/default/category-detail', 'id' => $subId]);
                if ($subFull) {
                    $tileStyle = 'grid-column:1/-1';
                } elseif ($subCols > 1) {
                    $tileStyle = 'grid-column:span ' . $subCols;
                } else {
                    $tileStyle = '';
                }
                $tileClass = 'product-tile' . ($subFull ? ' tile-wide' : '');
                ?>
                <a class="<?= $tileClass ?>"
                   href="<?= Html::encode($href) ?>"
                   <?= $tileStyle ? 'style="' . Html::encode($tileStyle) . '"' : '' ?>>
                  <?php if ($subImg !== ''): ?>
                    <img src="<?= Html::encode($subImg) ?>" alt="<?= Html::encode($subName) ?>" loading="lazy">
                  <?php endif; ?>
                  <div class="product-tile-overlay"></div>
                  <div class="product-tile-info">
                    <div class="product-tile-name"><?= Html::encode($subName) ?></div>
                    <div class="product-tile-cta">View Products <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg></div>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>

<section class="contact-s" id="product-inquiry">
  <div class="wrap">
    <div class="ct-layout">
      <div class="ct-left">
        <h2>Get in Touch</h2>
        <p>Ready to start your project? Reach out for a free consultation and custom quote.</p>
        <a href="https://wa.me/8618312006779" target="_blank" class="wa-btn">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12 0C5.373 0 0 5.373 0 12c0 2.112.548 4.1 1.508 5.829L0 24l6.335-1.48A11.934 11.934 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 21.818a9.791 9.791 0 01-5.001-1.37l-.36-.214-3.729.978.994-3.636-.235-.374A9.796 9.796 0 012.182 12C2.182 6.57 6.57 2.182 12 2.182S21.818 6.57 21.818 12 17.43 21.818 12 21.818z"/></svg>
          WhatsApp Us
        </a>
        <div class="ct-info-item">
          <div class="ct-info-ico"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 014.36 12 19.79 19.79 0 011.3 3.49 2 2 0 013.28 1h3a2 2 0 012 1.72 12.84 12.84 0 00.7 2.81 2 2 0 01-.45 2.11L7.91 9a16 16 0 006 6l.62-.62a2 2 0 012.11-.45 12.84 12.84 0 002.81.7A2 2 0 0122 16.92z"/></svg></div>
          <div class="ct-info-text"><strong>Phone / WeChat / WhatsApp</strong>+86 183 1200 6779</div>
        </div>
        <div class="ct-info-item">
          <div class="ct-info-ico"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
          <div class="ct-info-text"><strong>Email</strong>wanzhenzhi93@gmail.com</div>
        </div>
      </div>
      <form class="ct-form" action="<?= Html::encode(Url::to(['/company/inquiry/create'])) ?>" method="post">
        <div class="form-row">
          <input type="text" name="name" placeholder="Your Name *" required>
          <input type="email" name="email" placeholder="Email Address *" required>
        </div>
        <div class="form-row">
          <input type="text" name="country" placeholder="Country / Region">
          <input type="tel" name="whatsapp" placeholder="Phone Number">
        </div>
        <textarea name="message" placeholder="Tell us about your project requirements..." required></textarea>
        <button type="submit" class="btn-submit">Send Inquiry →</button>
      </form>
    </div>
  </div>
</section>

<footer class="site-footer">
  <div class="wrap">
    <div class="footer-grid">
      <div>
        <div class="footer-brand-name">BaFull</div>
        <p class="footer-tagline">BAFULL Home Building Materials Co., Ltd — Quality first, customer foremost.</p>
      </div>
      <div>
        <div class="footer-col-title">Collections</div>
        <ul class="footer-links">
          <?php foreach ($categories as $cat): ?>
            <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>"><?= Html::encode((string)$v($cat, 'name', '')) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div>
        <div class="footer-col-title">Company</div>
        <ul class="footer-links">
          <li><a href="<?= Html::encode(Url::to(['/company/default/factory'])) ?>">Factory</a></li>
          <li><a href="<?= Html::encode(Url::to(['/company/default/cases'])) ?>">Client Showcase</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span class="footer-copy">© 2026 BAFULL Home Building Materials Co., Ltd. All rights reserved.</span>
      <span class="footer-wa">WhatsApp <a href="https://wa.me/8618312006779">18312006779</a></span>
    </div>
  </div>
</footer>

<script>
(function () {
  var tabs   = document.querySelectorAll('.cat-tab');
  var panels = document.querySelectorAll('.cat-panel');
  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      tabs.forEach(function (t) { t.classList.remove('active'); });
      panels.forEach(function (p) { p.classList.remove('active'); });
      tab.classList.add('active');
      var target = document.getElementById('panel-' + tab.dataset.tab);
      if (target) { target.classList.add('active'); }
    });
  });
})();
</script>
