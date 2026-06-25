<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var string $content */

$actionId = Yii::$app->controller->action->id;

function navActive(string $action, string $current): string {
    return $action === $current ? ' active' : '';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= Html::encode($this->title ?? 'BAFULL Home Building Materials Co., Ltd') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/designer/shared.css">
  <style>
    /* ── NAV ── */
    nav#main-nav {
      position: fixed; top: 0; left: 0; right: 0; height: 72px;
      background: rgba(13,16,22,.95);
      backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
      box-shadow: 0 1px 0 rgba(255,255,255,.06);
      z-index: 900;
    }
    nav#main-nav.nav-transparent {
      background: transparent;
      backdrop-filter: none; -webkit-backdrop-filter: none;
      box-shadow: none;
      transition: background .35s, backdrop-filter .35s, box-shadow .35s;
    }
    nav#main-nav.nav-transparent.scrolled {
      background: rgba(13,16,22,.95);
      backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
      box-shadow: 0 1px 0 rgba(255,255,255,.06);
    }
    .nav-inner { max-width: 1280px; margin: 0 auto; padding: 0 48px; height: 100%; display: flex; align-items: center; justify-content: space-between; }
    .nav-logo { font-family: 'Poppins', system-ui, sans-serif; font-size: 1.35rem; font-weight: 800; color: #fff; letter-spacing: -.02em; text-decoration: none; flex-shrink: 0; }
    .nav-logo em { font-style: normal; color: #4daa7d; }
    .nav-links { display: flex; align-items: center; gap: 4px; list-style: none; margin: 0; padding: 0; }
    .nav-links a { font-family: 'Poppins', system-ui, sans-serif; font-size: .875rem; font-weight: 500; color: rgba(255,255,255,.72); padding: 7px 14px; border-radius: 5px; transition: color .2s, background .2s; text-decoration: none; white-space: nowrap; }
    .nav-links a:hover { color: #fff; background: rgba(255,255,255,.09); }
    .nav-links a.active { color: #4daa7d; background: transparent; }
    .nav-links a.active:hover { background: rgba(77,170,125,.1); }
    .nav-burger { display: none; flex-direction: column; gap: 5px; cursor: pointer; padding: 8px; background: none; border: none; margin-left: 12px; }
    .nav-burger span { display: block; width: 22px; height: 2px; background: #fff; border-radius: 2px; }
    @media (max-width: 900px) { .nav-links { display: none; } .nav-burger { display: flex; } }
    .nav-drawer { display: none; position: fixed; inset: 0; background: rgba(13,16,22,.98); z-index: 999; flex-direction: column; align-items: center; justify-content: center; gap: 8px; }
    .nav-drawer.open { display: flex; }
    .nav-drawer a { font-family: 'Poppins', system-ui, sans-serif; font-size: 1.4rem; font-weight: 600; color: rgba(255,255,255,.85); padding: 10px 24px; border-radius: 8px; transition: color .2s; text-decoration: none; }
    .nav-drawer a:hover, .nav-drawer a.active { color: #4daa7d; }
    .nav-drawer-close { position: absolute; top: 18px; right: 18px; background: none; border: none; color: rgba(255,255,255,.6); font-size: 28px; cursor: pointer; padding: 8px; }
    @media (max-width: 768px) { .nav-inner { padding: 0 20px; } }
    /* GLOBAL FOOTER */
    .gf{background:#161410;border-top:1px solid rgba(255,255,255,.06);padding:64px 0 0;}
    .gf-inner{max-width:1380px;margin:0 auto;padding:0 48px;}
    @media(max-width:768px){.gf-inner{padding:0 20px;}}
    .gf-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:48px;padding-bottom:48px;border-bottom:1px solid rgba(255,255,255,.07);}
    @media(max-width:900px){.gf-grid{grid-template-columns:1fr 1fr;gap:32px;}}
    @media(max-width:480px){.gf-grid{grid-template-columns:1fr;}}
    .gf-logo{font-family:'Poppins',system-ui,sans-serif;font-size:26px;font-weight:800;color:#fff;letter-spacing:-.02em;display:inline-block;margin-bottom:14px;text-decoration:none;}
    .gf-logo em{font-style:normal;color:#4daa7d;}
    .gf-brand p{font-size:13.5px;color:rgba(255,255,255,.45);line-height:1.7;max-width:280px;}
    .gf-col h4{color:#c4a24e;font-family:'Inter',system-ui,sans-serif;font-size:11px;font-weight:600;letter-spacing:.22em;text-transform:uppercase;margin-bottom:18px;}
    .gf-col ul{list-style:none;display:flex;flex-direction:column;gap:10px;}
    .gf-col ul li a{color:rgba(255,255,255,.55);font-size:14px;transition:color .2s;text-decoration:none;}
    .gf-col ul li a:hover{color:#fff;}
    .gf-bottom{padding:22px 0;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;}
    .gf-bottom p{font-size:12.5px;color:rgba(255,255,255,.3);}
    .gf-wa span{color:#25D366 !important;font-weight:600;text-decoration:none;}
  </style>
</head>
<body>

<nav id="main-nav"<?= $actionId === 'index' ? ' class="nav-transparent"' : '' ?>>
  <div class="nav-inner">
    <a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>" class="nav-logo">Ba<em>Full</em></a>
    <ul class="nav-links">
      <li><a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>"<?= $actionId === 'index' ? ' class="active"' : '' ?>>Home</a></li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>"<?= $actionId === 'products' ? ' class="active"' : '' ?>>Products</a></li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/factory'])) ?>"<?= $actionId === 'factory' ? ' class="active"' : '' ?>>Factory</a></li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/cases'])) ?>"<?= $actionId === 'cases' ? ' class="active"' : '' ?>>Client Showcase</a></li>
    </ul>
    <button class="nav-burger" id="nav-burger" aria-label="Open menu"><span></span><span></span><span></span></button>
  </div>
</nav>
<div class="nav-drawer" id="nav-drawer">
  <button class="nav-drawer-close" id="nav-drawer-close">✕</button>
  <a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>"<?= $actionId === 'index' ? ' class="active"' : '' ?>>Home</a>
  <a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>"<?= $actionId === 'products' ? ' class="active"' : '' ?>>Products</a>
  <a href="<?= Html::encode(Url::to(['/company/default/factory'])) ?>"<?= $actionId === 'factory' ? ' class="active"' : '' ?>>Factory</a>
  <a href="<?= Html::encode(Url::to(['/company/default/cases'])) ?>"<?= $actionId === 'cases' ? ' class="active"' : '' ?>>Client Showcase</a>
</div>

<script>
(function() {
  var burger = document.getElementById('nav-burger');
  var drawer = document.getElementById('nav-drawer');
  var close  = document.getElementById('nav-drawer-close');
  if (burger && drawer) {
    burger.addEventListener('click', function() { drawer.classList.add('open'); });
    if (close) close.addEventListener('click', function() { drawer.classList.remove('open'); });
    drawer.querySelectorAll('a').forEach(function(a) {
      a.addEventListener('click', function() { drawer.classList.remove('open'); });
    });
  }
  var nav = document.getElementById('main-nav');
  if (nav && nav.classList.contains('nav-transparent')) {
    function onScroll() { nav.classList.toggle('scrolled', window.scrollY > 40); }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }
})();
</script>

<?= $content ?>

<?php
$_gf_phone  = \app\common\components\SiteSettings::get('contact.phone',    '+86 183 1200 6779');
$_gf_email  = \app\common\components\SiteSettings::get('contact.email',    'wanzhenzhi93@gmail.com');
$_gf_wa     = \app\common\components\SiteSettings::get('contact.whatsapp', '8618312006779');
$_gf_wanum  = preg_replace('/\D/', '', $_gf_wa) ?: '8618312006779';
$_gf_wahref = 'https://wa.me/' . $_gf_wanum;
$_gf_copy   = \app\common\components\SiteSettings::get('footer.copyright', '© 2026 BAFULL Home Building Materials Co., Ltd.');
?>
<footer class="gf">
  <div class="gf-inner">
    <div class="gf-grid">
      <div class="gf-brand">
        <a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>" class="gf-logo">Ba<em>Full</em></a>
        <p>Quality First, Customer Foremost — Premium Cabinet Solutions for Homes, Engineering &amp; Commercial Spaces.</p>
      </div>
      <div class="gf-col">
        <h4>Collections</h4>
        <ul>
          <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">Whole House Customization</a></li>
          <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">System Windows &amp; Doors</a></li>
          <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">Whole House Furniture</a></li>
          <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">View All Products</a></li>
        </ul>
      </div>
      <div class="gf-col">
        <h4>Company</h4>
        <ul>
          <li><a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>#contact">About Us</a></li>
          <li><a href="<?= Html::encode(Url::to(['/company/default/factory'])) ?>">Our Factory</a></li>
          <li><a href="<?= Html::encode(Url::to(['/company/default/cases'])) ?>">Client Showcase</a></li>
          <li><a href="#contact">Contact</a></li>
        </ul>
      </div>
      <div class="gf-col">
        <h4>Contact</h4>
        <ul>
          <li><a href="mailto:<?= Html::encode($_gf_email) ?>"><?= Html::encode($_gf_email) ?></a></li>
          <li><a href="tel:<?= Html::encode(preg_replace('/\s+/', '', $_gf_phone)) ?>"><?= Html::encode($_gf_phone) ?></a></li>
          <li><a href="<?= Html::encode($_gf_wahref) ?>">WhatsApp Us</a></li>
        </ul>
      </div>
    </div>
    <div class="gf-bottom">
      <p><?= Html::encode($_gf_copy) ?></p>
      <p><a href="<?= Html::encode($_gf_wahref) ?>" class="gf-wa">WhatsApp &nbsp; <span><?= Html::encode($_gf_wanum) ?></span></a></p>
    </div>
  </div>
</footer>

<script src="/assets/designer/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('form[action*="inquiry/create"]').forEach(function(form) {
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      var btn = form.querySelector('[type="submit"]');
      var origText = btn ? btn.textContent : '';
      if (btn) { btn.disabled = true; btn.textContent = 'Sending...'; }
      fetch(form.action, { method: 'POST', body: new FormData(form) })
        .then(function(res) { return res.json().then(function(d) { return { ok: res.ok, d: d }; }); })
        .then(function(r) {
          if (r.ok && r.d.success) {
            alert(r.d.message || 'Your inquiry has been submitted successfully! We will contact you within 24 hours.');
            form.reset();
          } else {
            alert(r.d.message || 'Submission failed. Please try again.');
          }
        })
        .catch(function() { alert('Network error. Please check your connection and try again.'); })
        .finally(function() { if (btn) { btn.disabled = false; btn.textContent = origText; } });
    });
  });
});
</script>
</body>
</html>
