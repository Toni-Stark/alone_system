<?php

use yii\helpers\Html;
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

  /* CATEGORY HERO */
  .cat-hero{height:420px;position:relative;overflow:hidden;display:flex;align-items:center;justify-content:center;text-align:center;background:var(--dark);}
  .cat-hero-bg{position:absolute;inset:0;background-size:cover;background-position:center;background-repeat:no-repeat;}
  .cat-hero-overlay{position:absolute;inset:0;background:linear-gradient(135deg,rgba(10,14,22,.75) 0%,rgba(10,14,22,.5) 100%);}
  .cat-hero-body{position:relative;z-index:2;padding:0 40px;}
  .cat-hero-eyebrow{font-family:var(--font-d);font-size:11px;font-weight:600;letter-spacing:.28em;text-transform:uppercase;color:var(--accent);margin-bottom:14px;}
  .cat-hero-title{font-family:var(--font-d);font-size:clamp(28px,4vw,48px);font-weight:800;color:#fff;line-height:1.1;margin-bottom:10px;}
  .cat-hero-sub{font-size:14px;color:rgba(255,255,255,.55);font-family:var(--font-d);font-weight:500;letter-spacing:.03em;}

  /* SUBCATEGORY PCARD GRID */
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

  /* PRODUCT HEADER */
  .product-header{padding:56px 0 44px;text-align:center;background:var(--surface);}
  .prod-category{font-family:var(--font-d);font-size:.75rem;font-weight:600;letter-spacing:.18em;text-transform:uppercase;color:var(--accent);margin-bottom:14px;}
  .prod-title{font-family:var(--font-d);font-size:clamp(2rem,4vw,3.2rem);font-weight:800;color:var(--fg);line-height:1.1;margin-bottom:18px;}
  .prod-meta{display:flex;align-items:center;justify-content:center;gap:28px;flex-wrap:wrap;}
  .prod-meta-item{display:flex;align-items:center;gap:7px;font-size:.85rem;color:var(--muted);}
  .prod-meta-item svg{width:15px;height:15px;color:var(--accent);flex-shrink:0;}

  /* GALLERY */
  .photo-section{padding:24px 0 80px;background:var(--surface);}
  .gallery-grid{display:grid;grid-template-columns:repeat(3,1fr);grid-auto-rows:320px;grid-auto-flow:row dense;gap:14px;}
  @media(max-width:900px){.gallery-grid{grid-template-columns:repeat(2,1fr);grid-auto-rows:240px;}}
  @media(max-width:520px){.gallery-grid{grid-template-columns:1fr;grid-auto-rows:260px;}}
  @media(max-width:900px){.gallery-grid .gallery-item{grid-column:auto !important;grid-row:auto !important;}}
  .gallery-item{position:relative;overflow:hidden;border-radius:10px;cursor:pointer;}
  .gallery-item img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .55s ease;}
  .gallery-item:hover img{transform:scale(1.06);}
  .gi-overlay{position:absolute;inset:0;background:linear-gradient(to top,rgba(0,0,0,.58) 0%,transparent 55%);opacity:0;transition:opacity .3s;display:flex;align-items:flex-end;padding:18px;}
  .gallery-item:hover .gi-overlay{opacity:1;}
  .gi-label{font-family:var(--font-d);font-size:13px;font-weight:600;color:#fff;letter-spacing:.02em;}
  .empty-gallery{padding:72px 0;text-align:center;color:var(--muted);font-size:.95rem;}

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

  /* ── SHARED: CONTACT + FOOTER ────────────────────── */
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

<!-- ══ LEAF: product header + gallery ══ -->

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
      <div class="gallery-grid" id="gallery">
        <?php foreach ($products as $product): ?>
          <div class="gallery-item"
               data-src="<?= Html::encode((string)($product->cover_image ?? '')) ?>"
               data-label="<?= Html::encode((string)($product->name ?? '')) ?>"
               data-layout="<?= Html::encode((string)($product->layout_flag ?: '1x1')) ?>">
            <img src="<?= Html::encode((string)($product->cover_image ?? '')) ?>"
                 alt="<?= Html::encode((string)($product->name ?? '')) ?>"
                 loading="lazy">
            <div class="gi-overlay">
              <span class="gi-label"><?= Html::encode((string)($product->name ?? '')) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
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
    <div class="ct-layout">
      <div class="ct-left">
        <h2>Request a Custom Quote</h2>
        <p>Tell us your requirements and we'll get back to you within 24 hours.</p>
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
        <textarea name="message" placeholder="Product of interest, quantity, dimensions, timeline..."></textarea>
        <button type="submit" class="btn-submit">Send Inquiry →</button>
      </form>
    </div>
  </div>
</section>

<!-- FOOTER -->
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
          <li><a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">View All Products</a></li>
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

<?php if (!$hasChildren): ?>
<script>
(function () {
  var LAYOUT_MAP = {
    '1x1': {col: 1, row: 1},
    '2x1': {col: 2, row: 1},
    '3x1': {col: 3, row: 1},
    '1x2': {col: 1, row: 2},
    '1x3': {col: 1, row: 3}
  };
  var items = document.querySelectorAll('.gallery-item');
  items.forEach(function (el) {
    var layout = LAYOUT_MAP[el.dataset.layout] || {col: 1, row: 1};
    el.style.gridColumn = 'span ' + layout.col;
    el.style.gridRow    = 'span ' + layout.row;
  });

  var lightbox  = document.getElementById('lightbox');
  var lbImg     = document.getElementById('lb-img');
  var lbCounter = document.getElementById('lb-counter');
  var lbClose   = document.getElementById('lb-close');
  var lbPrev    = document.getElementById('lb-prev');
  var lbNext    = document.getElementById('lb-next');

  if (!lightbox) { return; }

  var photos = Array.from(items).map(function (el) {
    return { src: el.dataset.src || '', label: el.dataset.label || '' };
  });
  var cur = 0;

  function openAt(idx) {
    cur = (idx + photos.length) % photos.length;
    lbImg.src = photos[cur].src;
    lbImg.alt = photos[cur].label;
    lbCounter.textContent = (cur + 1) + ' / ' + photos.length;
    lightbox.classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function close() {
    lightbox.classList.remove('open');
    document.body.style.overflow = '';
    lbImg.src = '';
  }

  items.forEach(function (el, i) {
    el.addEventListener('click', function () { openAt(i); });
  });

  lbClose.addEventListener('click', close);
  lbPrev.addEventListener('click', function () { openAt(cur - 1); });
  lbNext.addEventListener('click', function () { openAt(cur + 1); });
  lightbox.addEventListener('click', function (e) { if (e.target === lightbox) { close(); } });
  document.addEventListener('keydown', function (e) {
    if (!lightbox.classList.contains('open')) { return; }
    if (e.key === 'Escape')     { close(); }
    if (e.key === 'ArrowLeft')  { openAt(cur - 1); }
    if (e.key === 'ArrowRight') { openAt(cur + 1); }
  });
})();
</script>
<?php endif; ?>
