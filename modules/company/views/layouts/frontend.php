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

<script src="/assets/designer/main.js"></script>
</body>
</html>
