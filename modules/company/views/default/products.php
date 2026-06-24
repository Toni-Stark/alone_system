<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array|\Traversable $products */

$this->title = 'Products | BAFULL Home Building Materials Co., Ltd';

$products = $products ?? [];

$value = static function ($item, string $key, $default = null) {
    if (is_array($item)) {
        return $item[$key] ?? $default;
    }

    return $item->{$key} ?? $default;
};

$categoryName = static function ($product) use ($value): string {
    foreach (['category_name', 'categoryName', 'category_title', 'categoryTitle'] as $key) {
        $name = trim((string)$value($product, $key, ''));
        if ($name !== '') {
            return $name;
        }
    }

    $categoryId = (int)$value($product, 'category_id', 0);
    return $categoryId > 0 ? 'Category #' . $categoryId : 'Custom Collection';
};

$productSummary = static function ($product) use ($value): string {
    $description = trim(strip_tags((string)$value($product, 'description', '')));
    if ($description === '') {
        return 'Custom-made home building materials with factory-direct production and project support.';
    }

    $length = function_exists('mb_strlen') ? mb_strlen($description, 'UTF-8') : strlen($description);
    if ($length <= 126) {
        return $description;
    }

    return (function_exists('mb_substr') ? mb_substr($description, 0, 126, 'UTF-8') : substr($description, 0, 126)) . '...';
};
?>

<style>
  :root { --bg:#f4f5f7; --surface:#fff; --fg:#1a1d24; --muted:#6b7280; --border:#e2e6eb; --accent:#4daa7d; --accent-d:#3d8f68; --dark:#0f1117; --font-d:'Poppins',system-ui,sans-serif; --font-b:'Inter',system-ui,sans-serif; --r:6px; --ease:cubic-bezier(.4,0,.2,1); }
  *,*::before,*::after { box-sizing:border-box; }
  body { margin:0; font-family:var(--font-b); background:var(--bg); color:var(--fg); line-height:1.6; }
  a { color:inherit; text-decoration:none; }
  img { display:block; max-width:100%; }
  .wrap { max-width:1280px; margin:0 auto; padding:0 48px; }
  @media (max-width:768px) { .wrap { padding:0 20px; } }
  .nav { position:sticky; top:0; z-index:50; background:rgba(15,17,23,.96); box-shadow:0 1px 0 rgba(255,255,255,.08); }
  .nav-inner { height:72px; display:flex; align-items:center; justify-content:space-between; gap:28px; }
  .nav-logo { font-family:var(--font-d); font-size:1.35rem; font-weight:800; color:#fff; letter-spacing:-.02em; }
  .nav-logo em { color:var(--accent); font-style:normal; }
  .nav-links { display:flex; align-items:center; gap:4px; list-style:none; margin:0; padding:0; }
  .nav-links a { display:block; font-family:var(--font-d); font-size:.875rem; font-weight:500; color:rgba(255,255,255,.72); padding:7px 14px; border-radius:5px; }
  .nav-links a:hover,.nav-links a.active { color:var(--accent); background:rgba(77,170,125,.1); }
  @media (max-width:780px) { .nav-links { display:none; } }
  .hero { background:linear-gradient(130deg,rgba(0,0,0,.68),rgba(0,0,0,.28)),url('/web/mqokfpgn-Kitchen-and-wardrobe-customization.png') center/cover; min-height:430px; display:flex; align-items:center; color:#fff; }
  .hero-body { max-width:720px; padding:96px 0 72px; }
  .eyebrow { font-family:var(--font-d); font-size:11px; font-weight:600; letter-spacing:.24em; text-transform:uppercase; color:var(--accent); margin-bottom:14px; }
  .hero h1 { font-family:var(--font-d); font-size:clamp(38px,5vw,64px); font-weight:800; line-height:1.08; margin:0 0 20px; }
  .hero p { max-width:560px; margin:0; color:rgba(255,255,255,.76); font-size:17px; }
  .sec { padding:92px 0; }
  .sec-head { display:flex; align-items:flex-end; justify-content:space-between; gap:24px; margin-bottom:48px; }
  .h2 { font-family:var(--font-d); font-size:clamp(28px,3.2vw,44px); font-weight:700; line-height:1.18; margin:0; }
  .lead { color:var(--muted); max-width:560px; margin:12px 0 0; }
  @media (max-width:720px) { .sec-head { display:block; } }
  .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:13px 26px; font-family:var(--font-d); font-size:13.5px; font-weight:600; border-radius:var(--r); border:2px solid transparent; cursor:pointer; transition:all .25s var(--ease); }
  .btn-green { background:var(--accent); color:#fff; }
  .btn-green:hover { background:var(--accent-d); transform:translateY(-2px); box-shadow:0 8px 24px rgba(77,170,125,.28); }
  .btn-outline { background:transparent; color:var(--fg); border-color:var(--border); }
  .btn-outline:hover { border-color:var(--accent); color:var(--accent); }
  .prod-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:26px; }
  @media (max-width:980px) { .prod-grid { grid-template-columns:1fr 1fr; } }
  @media (max-width:620px) { .prod-grid { grid-template-columns:1fr; } }
  .pcard { background:var(--surface); border-radius:12px; overflow:hidden; border:1px solid var(--border); transition:transform .35s var(--ease),box-shadow .35s var(--ease); }
  .pcard:hover { transform:translateY(-7px); box-shadow:0 20px 50px rgba(0,0,0,.09); }
  .pcard-img { height:255px; overflow:hidden; position:relative; background:#e8edf0; }
  .pcard-img img { width:100%; height:100%; object-fit:cover; transition:transform .6s ease; }
  .pcard:hover .pcard-img img { transform:scale(1.08); }
  .pcard-tag { position:absolute; top:14px; left:14px; background:var(--accent); color:#fff; font-family:var(--font-d); font-size:10px; font-weight:700; letter-spacing:.12em; text-transform:uppercase; padding:4px 9px; border-radius:3px; }
  .pcard-body { padding:26px; }
  .pcard-title { font-family:var(--font-d); font-size:19px; font-weight:700; margin:0 0 9px; }
  .pcard-desc { font-size:14px; color:var(--muted); line-height:1.65; min-height:70px; margin:0 0 18px; }
  .pcard-actions { display:flex; align-items:center; flex-wrap:wrap; gap:12px; }
  .pcard-link { font-family:var(--font-d); font-size:13px; font-weight:600; color:var(--accent); display:inline-flex; align-items:center; gap:6px; }
  .empty { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:42px; text-align:center; color:var(--muted); }
  .contact-s { background:var(--dark); color:#fff; }
  .contact-s .h2 { color:#fff; }
  .contact-s .lead { color:rgba(255,255,255,.62); }
  .ct-layout { display:grid; grid-template-columns:.9fr 1.1fr; gap:56px; align-items:start; }
  @media (max-width:860px) { .ct-layout { grid-template-columns:1fr; gap:32px; } }
  .form { display:flex; flex-direction:column; gap:14px; }
  .form-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
  @media (max-width:520px) { .form-row { grid-template-columns:1fr; } }
  .finput,.ftarea { width:100%; border:1px solid rgba(255,255,255,.14); background:rgba(255,255,255,.07); color:#fff; border-radius:6px; padding:13px 14px; font:inherit; }
  .finput::placeholder,.ftarea::placeholder { color:rgba(255,255,255,.45); }
  .ftarea { min-height:138px; resize:vertical; }
  .fsub { align-self:flex-start; background:var(--accent); color:#fff; border:0; padding:13px 30px; border-radius:6px; font-family:var(--font-d); font-size:14.5px; font-weight:600; cursor:pointer; }
  footer { background:#090b10; color:rgba(255,255,255,.58); padding:34px 0; }
</style>

<nav class="nav">
  <div class="wrap nav-inner">
    <a class="nav-logo" href="<?= Html::encode(Url::to(['/company/default/index'])) ?>">Ba<em>Full</em></a>
    <ul class="nav-links">
      <li><a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>">Home</a></li>
      <li><a class="active" href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">Products</a></li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/factory'])) ?>">Factory</a></li>
      <li><a href="<?= Html::encode(Url::to(['/company/default/cases'])) ?>">Cases</a></li>
    </ul>
  </div>
</nav>

<header class="hero">
  <div class="wrap">
    <div class="hero-body">
      <div class="eyebrow">Our Product Lines</div>
      <h1>Whole House Customization for Global Projects</h1>
      <p>Explore kitchen cabinets, wardrobes, furniture, system doors, windows, and project-ready custom solutions from BAFULL factory.</p>
    </div>
  </div>
</header>

<main>
  <section class="sec">
    <div class="wrap">
      <div class="sec-head">
        <div>
          <div class="eyebrow">Products</div>
          <h2 class="h2">Factory Direct Collections</h2>
          <p class="lead">Each product can be customized by size, material, finish, function, and project quantity.</p>
        </div>
        <a class="btn btn-green" href="#product-inquiry">Request a Quote</a>
      </div>

      <?php if (empty($products)): ?>
        <div class="empty">No products are available yet. Please submit an inquiry and our team will send the latest catalog.</div>
      <?php else: ?>
        <div class="prod-grid">
          <?php foreach ($products as $product): ?>
            <?php
            $id = (int)$value($product, 'id', 0);
            $name = trim((string)$value($product, 'name', 'Custom Product'));
            $cover = trim((string)$value($product, 'cover_image', ''));
            $detailUrl = $id > 0 ? Url::to(['/company/default/product-detail', 'id' => $id]) : '#product-inquiry';
            ?>
            <article class="pcard">
              <a class="pcard-img" href="<?= Html::encode($detailUrl) ?>" aria-label="<?= Html::encode($name) ?>">
                <?php if ($cover !== ''): ?>
                  <img src="<?= Html::encode($cover) ?>" alt="<?= Html::encode($name) ?>" loading="lazy">
                <?php endif; ?>
                <span class="pcard-tag"><?= Html::encode($categoryName($product)) ?></span>
              </a>
              <div class="pcard-body">
                <h3 class="pcard-title"><?= Html::encode($name) ?></h3>
                <p class="pcard-desc"><?= Html::encode($productSummary($product)) ?></p>
                <div class="pcard-actions">
                  <a class="pcard-link" href="<?= Html::encode($detailUrl) ?>">View Details -></a>
                  <a class="pcard-link" href="#product-inquiry">Send Inquiry -></a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="sec contact-s" id="product-inquiry">
    <div class="wrap">
      <div class="ct-layout">
        <div>
          <div class="eyebrow">Get in Touch</div>
          <h2 class="h2">Tell Us What You Want to Build</h2>
          <p class="lead">Send product type, quantity, size, material, and target delivery time. Our team will respond with project suggestions and quotation details.</p>
        </div>
        <form class="form" action="<?= Html::encode(Url::to(['/company/inquiry/create'])) ?>" method="post">
          <div class="form-row">
            <input class="finput" type="text" name="name" placeholder="Your Name *" required>
            <input class="finput" type="email" name="email" placeholder="Email Address *" required>
          </div>
          <div class="form-row">
            <input class="finput" type="text" name="country" placeholder="Country / Region">
            <input class="finput" type="tel" name="whatsapp" placeholder="Phone Number">
          </div>
          <textarea class="ftarea" name="message" placeholder="Tell us about the product type, quantity, dimensions, and project timeline..." required></textarea>
          <button type="submit" class="fsub">Send Inquiry -></button>
        </form>
      </div>
    </div>
  </section>
</main>

<footer>
  <div class="wrap">BAFULL Home Building Materials Co., Ltd. Quality first, customer foremost.</div>
</footer>
