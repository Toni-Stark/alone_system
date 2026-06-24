<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var object $product */
/** @var array|\Traversable $images */

$product = $product ?? (object)[
    'id' => 0,
    'name' => 'Custom Product',
    'cover_image' => '',
    'description' => '',
];
$images = $images ?? [];

$this->title = ((string)($product->name ?? 'Product Detail')) . ' | BAFULL Home Building Materials Co., Ltd';

$productId = (int)($product->id ?? 0);
$productName = trim((string)($product->name ?? 'Custom Product'));
$coverImage = trim((string)($product->cover_image ?? ''));

$imageUrl = static function ($image): string {
    if (is_array($image)) {
        return trim((string)($image['url'] ?? $image['image'] ?? ''));
    }

    return trim((string)($image->url ?? $image->image ?? ''));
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
  .detail-hero { background:var(--dark); color:#fff; padding:86px 0 74px; }
  .crumb { font-family:var(--font-d); font-size:12px; font-weight:600; letter-spacing:.08em; text-transform:uppercase; color:rgba(255,255,255,.5); margin-bottom:22px; }
  .crumb a { color:var(--accent); }
  .detail-hero h1 { font-family:var(--font-d); font-size:clamp(36px,5vw,64px); line-height:1.08; margin:0; max-width:820px; }
  .detail-hero p { max-width:620px; margin:22px 0 0; color:rgba(255,255,255,.68); font-size:17px; }
  .sec { padding:92px 0; }
  .detail-layout { display:grid; grid-template-columns:1.12fr .88fr; gap:56px; align-items:start; }
  @media (max-width:920px) { .detail-layout { grid-template-columns:1fr; gap:36px; } }
  .cover { background:#e8edf0; border-radius:12px; overflow:hidden; border:1px solid var(--border); min-height:420px; }
  .cover img { width:100%; height:100%; min-height:420px; object-fit:cover; }
  .gallery { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-top:14px; }
  @media (max-width:560px) { .gallery { grid-template-columns:1fr 1fr; } }
  .gallery-item { background:#e8edf0; border-radius:8px; overflow:hidden; border:1px solid var(--border); aspect-ratio:4/3; }
  .gallery-item img { width:100%; height:100%; object-fit:cover; }
  .panel { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:32px; }
  .eyebrow { font-family:var(--font-d); font-size:11px; font-weight:600; letter-spacing:.24em; text-transform:uppercase; color:var(--accent); margin-bottom:14px; }
  .h2 { font-family:var(--font-d); font-size:clamp(26px,3vw,38px); line-height:1.18; margin:0 0 18px; }
  .description { color:var(--muted); font-size:15.5px; line-height:1.82; }
  .description p { margin:0 0 16px; }
  .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:13px 26px; font-family:var(--font-d); font-size:13.5px; font-weight:600; border-radius:var(--r); border:2px solid transparent; cursor:pointer; transition:all .25s var(--ease); }
  .btn-green { background:var(--accent); color:#fff; }
  .btn-green:hover { background:var(--accent-d); transform:translateY(-2px); box-shadow:0 8px 24px rgba(77,170,125,.28); }
  .contact-s { background:var(--dark); color:#fff; }
  .contact-s .h2 { color:#fff; }
  .contact-s .lead { color:rgba(255,255,255,.62); max-width:560px; margin:0; }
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

<header class="detail-hero">
  <div class="wrap">
    <div class="crumb"><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">Products</a> / Detail</div>
    <h1><?= Html::encode($productName) ?></h1>
    <p>Factory-direct customization, stable production quality, and project support for distributors, contractors, architects, and home owners.</p>
  </div>
</header>

<main>
  <section class="sec">
    <div class="wrap detail-layout">
      <div>
        <div class="cover">
          <?php if ($coverImage !== ''): ?>
            <img src="<?= Html::encode($coverImage) ?>" alt="<?= Html::encode($productName) ?>">
          <?php endif; ?>
        </div>
        <?php if (!empty($images)): ?>
          <div class="gallery">
            <?php foreach ($images as $image): ?>
              <?php $url = $imageUrl($image); ?>
              <?php if ($url !== ''): ?>
                <div class="gallery-item">
                  <img src="<?= Html::encode($url) ?>" alt="<?= Html::encode($productName) ?> gallery image" loading="lazy">
                </div>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <aside class="panel">
        <div class="eyebrow">Product Detail</div>
        <h2 class="h2"><?= Html::encode($productName) ?></h2>
        <div class="description">
          <?php if ((string)($product->description ?? '') !== ''): ?>
            <?php echo $product->description; ?>
          <?php else: ?>
            <p>This product supports custom dimensions, materials, finishes, and hardware options. Contact BAFULL for project quotation and technical recommendations.</p>
          <?php endif; ?>
        </div>
        <p style="margin-top:26px">
          <a class="btn btn-green" href="#product-inquiry">Request Product Quote</a>
        </p>
      </aside>
    </div>
  </section>

  <section class="sec contact-s" id="product-inquiry">
    <div class="wrap">
      <div class="ct-layout">
        <div>
          <div class="eyebrow">Send Inquiry</div>
          <h2 class="h2">Ask About <?= Html::encode($productName) ?></h2>
          <p class="lead">Share your quantity, sizes, finish preferences, target market, and delivery timeline. We will respond with the next quotation steps.</p>
        </div>
        <form class="form" action="<?= Html::encode(Url::to(['/company/inquiry/create'])) ?>" method="post">
          <input type="hidden" name="product_id" value="<?= Html::encode((string)$productId) ?>">
          <div class="form-row">
            <input class="finput" type="text" name="name" placeholder="Your Name *" required>
            <input class="finput" type="email" name="email" placeholder="Email Address *" required>
          </div>
          <div class="form-row">
            <input class="finput" type="text" name="country" placeholder="Country / Region">
            <input class="finput" type="tel" name="whatsapp" placeholder="Phone Number">
          </div>
          <textarea class="ftarea" name="message" placeholder="Tell us your quantity, dimensions, material preference, and project timeline..." required>I am interested in <?= Html::encode($productName) ?>.</textarea>
          <button type="submit" class="fsub">Send Inquiry -></button>
        </form>
      </div>
    </div>
  </section>
</main>

<footer>
  <div class="wrap">BAFULL Home Building Materials Co., Ltd. Quality first, customer foremost.</div>
</footer>
