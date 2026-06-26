<?php

use app\common\components\SiteSettings;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\modules\company\models\FactoryInfo|null $factoryInfo */
/** @var app\modules\company\models\ProductCategory[] $topCategories */
/** @var app\modules\company\models\ClientCase[] $homeCases */

$setting = static function (string $key, string $default): string {
    try {
        $value = SiteSettings::get($key, $default);
    } catch (\Throwable $e) {
        return $default;
    }

    $value = trim((string)$value);
    return $value !== '' ? $value : $default;
};

$pageTitle = $setting('seo.home_title', 'BAFULL Home Building Materials Co., Ltd — Premium Whole House Customization');
$metaDescription = $setting('seo.home_meta_description', 'BAFULL Home Building Materials Co., Ltd provides premium whole house customization, kitchen cabinets, wardrobes, furniture, doors, and windows for global projects.');
$contactEmail = $setting('contact.email', 'wanzhenzhi93@gmail.com');
$contactPhone = $setting('contact.phone', '+86 183 1200 6779');
$contactWhatsapp = $setting('contact.whatsapp', '+86 18312006779');
$whatsappDigits = preg_replace('/\D+/', '', $contactWhatsapp) ?: '8618312006779';
$whatsappHref = 'https://wa.me/' . $whatsappDigits;
$homeUrl = Url::to(['/company/default/index']);
$productsUrl = Url::to(['/company/default/products']);
$factoryUrl = Url::to(['/company/default/factory']);
$casesUrl = Url::to(['/company/default/cases']);
$kitchenCabinetUrl = Url::to(['/company/default/kitchen-cabinet']);
$furnitureLivingUrl = Url::to(['/company/default/furniture-living']);
$quoteUrl = $homeUrl . '#contact';
$inquiryCreateUrl = Url::to(['/company/inquiry/create']);

$facInfo       = $factoryInfo ?? null;
$facVideoCover = ($facInfo && !empty($facInfo->intro_image)) ? $facInfo->intro_image : '/assets/designer/mqontjxh-工厂封面图.png';
$facVideoUrl   = ($facInfo && !empty($facInfo->video_url))   ? $facInfo->video_url   : '';
$facSideImage1 = ($facInfo && !empty($facInfo->side_image_1)) ? $facInfo->side_image_1 : '/assets/designer/mqontjyf-工厂图1.png';
$facSideImage2 = ($facInfo && !empty($facInfo->side_image_2)) ? $facInfo->side_image_2 : '/assets/designer/mqontjyt-工厂图2.png';
$footerBrandDescription = $setting('footer.brand_description', 'BAFULL Home Building Materials Co., Ltd — Quality first, customer foremost.');
$footerCopyright = $setting('footer.copyright', '© 2026 BAFULL Home Building Materials Co., Ltd. All rights reserved.');
$footerLinksRaw = $setting('footer.footer_links', '[]');
$footerLinksData = json_decode($footerLinksRaw, true);
$footerLinks = [];
$legacyExtension = '.' . 'html';
$legacyFooterUrls = [
    'index' . $legacyExtension => $homeUrl,
    'products' . $legacyExtension => $productsUrl,
    'factory' . $legacyExtension => $factoryUrl,
    'cases' . $legacyExtension => $casesUrl,
    'about' . $legacyExtension => $quoteUrl,
    'product-detail' . $legacyExtension => $productsUrl,
];
$normalizeFooterUrl = static function (string $url) use ($legacyFooterUrls, $legacyExtension, $productsUrl): string {
    $path = ltrim(strtolower((string)(parse_url($url, PHP_URL_PATH) ?? '')), '/');
    $fragment = (string)(parse_url($url, PHP_URL_FRAGMENT) ?? '');

    if ($path === 'products' . $legacyExtension && $fragment !== '') {
        return $productsUrl . '#' . rawurlencode($fragment);
    }

    return $legacyFooterUrls[$path] ?? $url;
};

if (is_array($footerLinksData)) {
    foreach ($footerLinksData as $item) {
        if (!is_array($item)) {
            continue;
        }
        $label = trim((string)($item['label'] ?? ''));
        $url = trim((string)($item['url'] ?? ''));
        if ($label !== '' && $url !== '') {
            $footerLinks[] = ['label' => $label, 'url' => $normalizeFooterUrl($url)];
        }
    }
}

if ($footerLinks === []) {
    $footerLinks = [
        ['label' => 'Kitchen & Wardrobe', 'url' => $kitchenCabinetUrl],
        ['label' => 'Furniture Customization', 'url' => $furnitureLivingUrl],
        ['label' => 'System Doors & Windows', 'url' => $productsUrl],
        ['label' => 'Factory', 'url' => $factoryUrl],
        ['label' => 'Client Showcase', 'url' => $casesUrl],
    ];
}

$footerLinkColumns = [array_slice($footerLinks, 0, 3), array_slice($footerLinks, 3)];
?><!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= Html::encode($metaDescription) ?>">
  <title><?= Html::encode($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #f4f5f7;
      --surface: #ffffff;
      --surface-2: #edf0f3;
      --fg: #1a1d24;
      --muted: #6b7280;
      --border: #e2e6eb;
      --accent: #4daa7d;
      --accent-d: #3d8f68;
      --blue: #4a7bb5;
      --dark: #0f1117;
      --dark-2: #1c2130;
      --font-d: 'Poppins', system-ui, sans-serif;
      --font-b: 'Inter', system-ui, sans-serif;
      --nav-h: 72px;
      --r: 6px;
      --ease: cubic-bezier(.4,0,.2,1);
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body { font-family: var(--font-b); background: var(--bg); color: var(--fg); line-height: 1.6; overflow-x: hidden; }
    img { display: block; max-width: 100%; }
    a { text-decoration: none; color: inherit; }

    /* Utilities */
    .wrap { max-width: 1280px; margin: 0 auto; padding: 0 48px; }
    .nav .wrap { height: 100%; }
    @media (max-width: 768px) { .wrap { padding: 0 20px; } }
    .sec { padding: 96px 0; }
    @media (max-width: 768px) { .sec { padding: 60px 0; } }
    .eyebrow { font-family: var(--font-d); font-size: 11px; font-weight: 600; letter-spacing: .24em; text-transform: uppercase; color: var(--accent); margin-bottom: 14px; }
    .h2 { font-family: var(--font-d); font-size: clamp(28px,3.2vw,44px); font-weight: 700; line-height: 1.18; color: var(--fg); margin-bottom: 18px; }
    .lead { font-size: 16px; color: var(--muted); line-height: 1.75; max-width: 560px; }
    .btn { display: inline-flex; align-items: center; gap: 8px; padding: 13px 26px; font-family: var(--font-d); font-size: 13.5px; font-weight: 600; letter-spacing: .03em; border-radius: var(--r); cursor: pointer; transition: all .25s var(--ease); border: 2px solid transparent; }
    .btn-green { background: var(--accent); color: #fff; }
    .btn-green:hover { background: var(--accent-d); transform: translateY(-2px); box-shadow: 0 8px 24px rgba(77,170,125,.28); }
    .btn-ghost-w { background: transparent; color: #fff; border-color: rgba(255,255,255,.45); }
    .btn-ghost-w:hover { background: rgba(255,255,255,.1); border-color: #fff; }
    .btn-outline { background: transparent; color: var(--fg); border-color: var(--border); }
    .btn-outline:hover { border-color: var(--accent); color: var(--accent); }

    /* Scroll reveal */
    .reveal { opacity: 0; transform: translateY(28px); transition: opacity .7s var(--ease), transform .7s var(--ease); }
    .reveal.in { opacity: 1; transform: none; }

    /* ——— NAV ——— */
    nav#main-nav { position: fixed; top: 0; left: 0; right: 0; height: 72px; z-index: 900; transition: background .35s, box-shadow .35s; }
    nav#main-nav.s { background: rgba(13,16,22,.95); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); box-shadow: 0 1px 0 rgba(255,255,255,.06); }
    .nav-inner { max-width: 1280px; margin: 0 auto; padding: 0 48px; height: 100%; display: flex; align-items: center; justify-content: space-between; }
    .nav-logo { font-family: var(--font-d); font-size: 1.35rem; font-weight: 800; color: #fff; letter-spacing: -.02em; text-decoration: none; flex-shrink: 0; }
    .nav-logo em { color: var(--accent); font-style: normal; }
    .nav-links { display: flex; align-items: center; gap: 4px; list-style: none; }
    .nav-links a { font-family: var(--font-d); font-size: .875rem; font-weight: 500; color: rgba(255,255,255,.72); padding: 7px 14px; border-radius: 5px; transition: color .2s, background .2s; text-decoration: none; white-space: nowrap; }
    .nav-links a:hover { color: #fff; background: rgba(255,255,255,.09); }
    .nav-links a.active { color: var(--accent); background: transparent; }
    .nav-links a.active:hover { background: rgba(77,170,125,.1); }
    .nav-burger { display: none; flex-direction: column; gap: 5px; cursor: pointer; padding: 8px; background: none; border: none; margin-left: 12px; }
    .nav-burger span { display: block; width: 22px; height: 2px; background: #fff; border-radius: 2px; }
    @media (max-width: 900px) { .nav-links { display: none; } .nav-burger { display: flex; } }
    .nav-drawer { display: none; position: fixed; inset: 0; background: rgba(13,16,22,.98); z-index: 999; flex-direction: column; align-items: center; justify-content: center; gap: 8px; }
    .nav-drawer.open { display: flex; }
    .nav-drawer a { font-family: var(--font-d); font-size: 1.4rem; font-weight: 600; color: rgba(255,255,255,.85); padding: 10px 24px; border-radius: 8px; transition: color .2s; text-decoration: none; }
    .nav-drawer a:hover, .nav-drawer a.active { color: var(--accent); }
    .nav-drawer-close { position: absolute; top: 18px; right: 18px; background: none; border: none; color: rgba(255,255,255,.6); font-size: 28px; cursor: pointer; padding: 8px; }
    @media (max-width: 768px) { .nav-inner { padding: 0 20px; } }

    /* ——— HERO ——— */
    .hero { position: relative; height: 680px; min-height: 480px; overflow: hidden; }
    .slides { position: absolute; inset: 0; }
    .slide { position: absolute; inset: 0; opacity: 0; transition: opacity 1.1s ease; }
    .slide.on { opacity: 1; }
    .slide-bg { position: absolute; inset: 0; background-size: cover; background-position: center; transform: scale(1.05); transition: transform 8s ease; }
    .slide.on .slide-bg { transform: scale(1); }
    .slide::after { content: ''; position: absolute; inset: 0; background: linear-gradient(130deg, rgba(0,0,0,.64) 0%, rgba(0,0,0,.18) 100%); }
    .hero-body { position: absolute; inset: 0; display: flex; flex-direction: column; justify-content: center; z-index: 2; }
    .hero-eyebrow { font-family: var(--font-d); font-size: 11px; font-weight: 600; letter-spacing: .3em; text-transform: uppercase; color: var(--accent); margin-bottom: 20px; }
    .hero-h1 { font-family: var(--font-d); font-size: clamp(36px,5.6vw,72px); font-weight: 800; line-height: 1.08; color: #fff; margin-bottom: 22px; max-width: 700px; }
    .hero-sub { font-size: clamp(15px,1.5vw,18px); color: rgba(255,255,255,.78); max-width: 500px; margin-bottom: 40px; line-height: 1.75; }
    .hero-btns { display: flex; gap: 14px; flex-wrap: wrap; }
    .dots { position: absolute; bottom: 36px; left: 50%; transform: translateX(-50%); display: flex; gap: 8px; z-index: 10; }
    .dot { width: 6px; height: 6px; border-radius: 3px; background: rgba(255,255,255,.38); cursor: pointer; transition: width .3s, background .3s; }
    .dot.on { width: 22px; background: var(--accent); }
    .arr { position: absolute; top: 50%; transform: translateY(-50%); z-index: 10; width: 46px; height: 46px; background: rgba(255,255,255,.1); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,.18); border-radius: 50%; display: grid; place-items: center; cursor: pointer; color: #fff; font-size: 20px; transition: background .2s; }
    .arr:hover { background: rgba(255,255,255,.22); }
    .arr-l { left: 28px; }
    .arr-r { right: 28px; }
    @media (max-width: 768px) { .arr { display: none; } }
    .scroll-hint { position: absolute; bottom: 36px; right: 36px; z-index: 10; display: flex; flex-direction: column; align-items: center; gap: 8px; color: rgba(255,255,255,.45); font-size: 10px; letter-spacing: .22em; text-transform: uppercase; font-family: var(--font-d); }
    .scroll-line { width: 1px; height: 46px; background: linear-gradient(to bottom, transparent, rgba(255,255,255,.38)); animation: sline 2.1s infinite; }
    @keyframes sline { 0%{opacity:0;transform:scaleY(0);transform-origin:top} 50%{opacity:1;transform:scaleY(1);transform-origin:top} 100%{opacity:0;transform:scaleY(1);transform-origin:bottom} }
    @media (max-width: 768px) { .scroll-hint { display: none; } }

    /* ——— STATS ——— */
    .stats { background: var(--surface); border-bottom: 1px solid var(--border); padding: 40px 0 28px; }
    .stats-row { display: grid; grid-template-columns: repeat(4,1fr); }
    @media (max-width: 680px) { .stats-row { grid-template-columns: 1fr 1fr; } }
    .stat { text-align: center; padding: 28px 16px; border-right: 1px solid var(--border); }
    .stat:last-child { border-right: none; }
    @media (max-width: 680px) { .stat:nth-child(2) { border-right: none; } .stat { border-bottom: 1px solid var(--border); } .stat:nth-child(3), .stat:last-child { border-bottom: none; } }
    .stat-n { font-family: var(--font-d); font-size: clamp(34px,4vw,50px); font-weight: 800; color: var(--fg); line-height: 1; margin-bottom: 7px; }
    .stat-n span { color: var(--accent); }
    .stat-l { font-size: 12px; color: var(--muted); letter-spacing: .1em; text-transform: uppercase; font-family: var(--font-d); }

    /* ——— PRODUCTS ——— */
    .prod-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 26px; margin-top: 56px; }
    @media (max-width: 900px) { .prod-grid { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 560px) { .prod-grid { grid-template-columns: 1fr; } }
    .pcard { background: var(--surface); border-radius: 12px; overflow: hidden; border: 1px solid var(--border); transition: transform .35s var(--ease), box-shadow .35s var(--ease); }
    .pcard:hover { transform: translateY(-7px); box-shadow: 0 20px 50px rgba(0,0,0,.09); }
    .pcard-img { height: 255px; overflow: hidden; position: relative; }
    .pcard-img img { width: 100%; height: 100%; object-fit: cover; transition: transform .6s ease; }
    .pcard:hover .pcard-img img { transform: scale(1.08); }
    .pcard-tag { position: absolute; top: 14px; left: 14px; background: var(--accent); color: #fff; font-family: var(--font-d); font-size: 10px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; padding: 4px 9px; border-radius: 3px; }
    .pcard-body { padding: 26px; }
    .pcard-title { font-family: var(--font-d); font-size: 19px; font-weight: 700; color: var(--fg); margin-bottom: 9px; }
    .pcard-desc { font-size: 14px; color: var(--muted); line-height: 1.65; margin-bottom: 18px; }
    .pcard-link { font-family: var(--font-d); font-size: 13px; font-weight: 600; color: var(--accent); display: inline-flex; align-items: center; gap: 6px; transition: gap .2s; }
    .pcard:hover .pcard-link { gap: 10px; }

    /* ——— WHY US ——— */
    .why { background: var(--surface); }
    .why-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 24px; margin-top: 56px; }
    @media (max-width: 900px) { .why-grid { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 480px) { .why-grid { grid-template-columns: 1fr; } }
    .wcard { padding: 28px 22px; background: var(--bg); border-radius: 10px; border: 1px solid var(--border); transition: transform .28s, box-shadow .28s; }
    .wcard:hover { transform: translateY(-4px); box-shadow: 0 14px 36px rgba(0,0,0,.07); }
    .wcard-icon { width: 46px; height: 46px; background: #e8f7ef; border-radius: 10px; display: grid; place-items: center; margin-bottom: 18px; }
    .wcard-icon svg { width: 22px; height: 22px; }
    .wcard-title { font-family: var(--font-d); font-size: 16px; font-weight: 700; color: var(--fg); margin-bottom: 8px; }
    .wcard-desc { font-size: 13.5px; color: var(--muted); line-height: 1.65; }

    /* ——— FACTORY ——— */
    .factory { background: var(--dark); color: #fff; }
    .factory .h2 { color: #fff; }
    .factory .lead { color: rgba(255,255,255,.6); }
    .fac-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: center; margin-top: 56px; }
    @media (max-width: 900px) { .fac-layout { grid-template-columns: 1fr; gap: 36px; } }
    .fac-gallery { display: grid; grid-template-columns: 2fr 1fr; grid-template-rows: 230px 185px; gap: 10px; }
    .fac-img { border-radius: 8px; overflow: hidden; background: rgba(255,255,255,.04); }
    .fac-img:first-child { grid-row: 1/3; }
    .fac-img img { width: 100%; height: 100%; object-fit: cover; }
    .fac-facts { display: grid; grid-template-columns: repeat(4,1fr); gap: 16px; margin-top: 28px; }
    @media (max-width: 680px) { .fac-facts { grid-template-columns: 1fr 1fr; } }
    .fac-fact { background: rgba(255,255,255,.05); border: 1px solid rgba(255,255,255,.08); border-radius: 8px; padding: 18px; }
    .fac-fact-n { font-family: var(--font-d); font-size: 26px; font-weight: 800; color: var(--accent); line-height: 1; margin-bottom: 5px; }
    .fac-fact-l { font-size: 12px; color: rgba(255,255,255,.45); letter-spacing: .05em; }
    .fac-txt { color: rgba(255,255,255,.65); font-size: 15.5px; line-height: 1.8; margin-bottom: 28px; }

    /* ——— TESTIMONIALS (dark band) ——— */
    .testi-sec { background: var(--dark); }
    .testi-sec .eyebrow { color: var(--accent); }
    .testi-sec .h2 { color: #fff; }
    .testi-sec .lead { color: rgba(255,255,255,.5); }
    .testi-grid-home { display: grid; grid-template-columns: repeat(3,1fr); gap: 20px; margin-top: 56px; }
    @media (max-width: 960px) { .testi-grid-home { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 540px) { .testi-grid-home { grid-template-columns: 1fr; } }
    .tcard-home { background: rgba(255,255,255,.05); border: 1px solid rgba(255,255,255,.09); border-radius: 14px; padding: 32px 28px 26px; position: relative; transition: transform .3s, background .3s, box-shadow .3s; }
    .tcard-home:hover { transform: translateY(-5px); background: rgba(255,255,255,.08); box-shadow: 0 24px 56px rgba(0,0,0,.3); }
    .tcard-quote-icon { width: 38px; height: 38px; background: rgba(77,170,125,.18); border-radius: 9px; display: grid; place-items: center; margin-bottom: 20px; }
    .tcard-quote-icon svg { width: 18px; height: 18px; fill: var(--accent); }
    .tcard-stars-home { font-size: 13px; color: var(--accent); letter-spacing: 2px; margin-bottom: 14px; }
    .tcard-body-home { font-family: var(--font-b); font-size: 14.5px; line-height: 1.8; color: rgba(255,255,255,.7); margin-bottom: 24px; }
    .tcard-divider-home { width: 100%; height: 1px; background: rgba(255,255,255,.08); margin-bottom: 20px; }
    .tcard-author-home { display: flex; align-items: center; gap: 12px; }
    .tcard-avatar-home { width: 44px; height: 44px; border-radius: 50%; object-fit: cover; flex-shrink: 0; border: 2px solid rgba(255,255,255,.12); }
    .tcard-name-home { font-family: var(--font-d); font-size: 14px; font-weight: 600; color: #fff; margin-bottom: 2px; }
    .tcard-role-home { font-family: var(--font-b); font-size: 12px; color: rgba(255,255,255,.4); }
    .cases-ft { text-align: center; margin-top: 44px; }

    /* ——— CONTACT ——— */
    .contact-s { background: linear-gradient(135deg, #0f1117 0%, #1c2130 100%); }
    .contact-s .h2 { color: #fff; }
    .ct-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 72px; align-items: start; margin-top: 56px; }
    @media (max-width: 900px) { .ct-layout { grid-template-columns: 1fr; gap: 44px; } }
    .wa-btn { display: inline-flex; align-items: center; gap: 10px; background: #25D366; color: #fff; padding: 13px 26px; border-radius: 8px; font-family: var(--font-d); font-size: 14.5px; font-weight: 600; margin-bottom: 36px; transition: background .2s, transform .2s; }
    .wa-btn:hover { background: #1ebe57; transform: translateY(-2px); }
    .ct-info-item { display: flex; align-items: flex-start; gap: 14px; margin-bottom: 22px; }
    .ct-info-ico { width: 40px; height: 40px; background: rgba(77,170,125,.14); border-radius: 8px; display: grid; place-items: center; flex-shrink: 0; color: var(--accent); }
    .ct-info-lbl { font-size: 11px; color: rgba(255,255,255,.4); text-transform: uppercase; letter-spacing: .12em; font-family: var(--font-d); margin-bottom: 3px; }
    .ct-info-val { font-size: 15px; color: rgba(255,255,255,.82); }
    .ct-desc { color: rgba(255,255,255,.58); font-size: 15px; line-height: 1.8; margin-bottom: 32px; }
    .form { display: flex; flex-direction: column; gap: 14px; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    @media (max-width: 480px) { .form-row { grid-template-columns: 1fr; } }
    .finput, .ftarea { width: 100%; padding: 12px 15px; background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.11); border-radius: 6px; color: #fff; font-family: var(--font-b); font-size: 14px; outline: none; transition: border-color .2s, background .2s; }
    .finput::placeholder, .ftarea::placeholder { color: rgba(255,255,255,.32); }
    .finput:focus, .ftarea:focus { border-color: var(--accent); background: rgba(77,170,125,.06); }
    .ftarea { resize: vertical; min-height: 115px; }
    .fsub { background: var(--accent); color: #fff; border: none; padding: 13px 30px; border-radius: 6px; font-family: var(--font-d); font-size: 14.5px; font-weight: 600; cursor: pointer; transition: background .2s, transform .2s; align-self: flex-start; }
    .fsub:hover { background: var(--accent-d); transform: translateY(-2px); }

    /* ——— PRODUCT HERO CARDS ——— */
    .prod-hero-sec { background: var(--bg); padding: 96px 0; }
    @media (max-width: 768px) { .prod-hero-sec { padding: 60px 0; } }
    .prod-hero-sec .eyebrow { color: var(--accent); }
    .prod-hero-sec .h2 { color: var(--fg); }
    .prod-hero-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 22px; margin-top: 52px; }
    @media (max-width: 900px) { .prod-hero-grid { grid-template-columns: 1fr; gap: 16px; } }
    .prod-hero-card { position: relative; height: 520px; border-radius: 12px; overflow: hidden; display: block; text-decoration: none; }
    @media (max-width: 768px) { .prod-hero-card { height: 340px; } }
    .prod-hero-card img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .65s ease; }
    .prod-hero-card:hover img { transform: scale(1.06); }
    .prod-hero-card::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to top, rgba(0,0,0,.82) 0%, rgba(0,0,0,.18) 55%, rgba(0,0,0,.04) 100%); }
    .prod-hero-body { position: absolute; bottom: 0; left: 0; right: 0; padding: 30px 28px 28px; z-index: 2; }
    .prod-hero-num { font-family: var(--font-d); font-size: 10.5px; font-weight: 600; letter-spacing: .28em; text-transform: uppercase; color: var(--accent); margin-bottom: 10px; }
    .prod-hero-name { font-family: var(--font-d); font-size: clamp(20px,2vw,26px); font-weight: 700; color: #fff; margin-bottom: 10px; line-height: 1.2; }
    .prod-hero-desc { font-size: 13px; color: rgba(255,255,255,.62); margin-bottom: 22px; line-height: 1.65; }
    .prod-hero-btn { display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px; border: 1.5px solid rgba(255,255,255,.45); border-radius: 5px; color: #fff; font-family: var(--font-d); font-size: 12.5px; font-weight: 600; transition: all .22s; }
    .prod-hero-card:hover .prod-hero-btn { background: var(--accent); border-color: var(--accent); }

    /* ——— STRENGTH SECTION ——— */
    .strength-sec { background: var(--surface); padding: 88px 0; border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); }
    .strength-layout { display: grid; grid-template-columns: 1fr 1.5fr; gap: 80px; align-items: center; }
    @media (max-width: 900px) { .strength-layout { grid-template-columns: 1fr; gap: 40px; } }
    .strength-headline { font-family: var(--font-d); font-size: clamp(32px,3.8vw,52px); font-weight: 800; color: var(--fg); line-height: 1.1; margin-top: 12px; margin-bottom: 32px; }
    .strength-stats { display: flex; gap: 32px; }
    .s-stat { display: flex; flex-direction: column; }
    .s-stat-n { font-family: var(--font-d); font-size: 32px; font-weight: 800; color: var(--fg); line-height: 1; }
    .s-stat-n sup { font-size: .55em; color: var(--accent); }
    .s-stat-l { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: .1em; margin-top: 5px; font-family: var(--font-d); }
    .strength-body { font-size: 15.5px; color: var(--muted); line-height: 1.82; }
    .strength-body em { color: var(--fg); font-style: italic; font-weight: 500; }

    /* ——— PROCESS (horizontal stepper with arrows) ——— */
    .proc-flow { display: flex; align-items: flex-start; margin-top: 28px; gap: 0; }
    .proc-step { flex: 1; display: flex; flex-direction: column; align-items: center; text-align: center; position: relative; padding: 0 4px; }
    .proc-num {
      width: 38px; height: 38px; border-radius: 50%;
      background: var(--surface); border: 2px solid var(--border);
      display: flex; align-items: center; justify-content: center;
      font-family: var(--font-d); font-size: 13px; font-weight: 800; color: var(--fg);
      position: relative; z-index: 1; margin-bottom: 10px; flex-shrink: 0;
      transition: background .3s, border-color .3s, color .3s, box-shadow .3s;
    }
    .proc-step:hover .proc-num { background: var(--accent); border-color: var(--accent); color: #fff; box-shadow: 0 6px 18px rgba(77,170,125,.28); }
    .proc-step-title { font-family: var(--font-d); font-size: 12.5px; font-weight: 700; color: var(--fg); margin-bottom: 5px; line-height: 1.3; }
    .proc-step-desc { font-size: 11.5px; color: var(--muted); line-height: 1.5; }
    /* Arrow between steps */
    .proc-arrow {
      display: flex; align-items: flex-start; padding-top: 13px;
      flex-shrink: 0; color: var(--accent); font-size: 18px; line-height: 1; opacity: .65;
    }
    /* Mobile: vertical list */
    @media (max-width: 768px) {
      .proc-flow { flex-direction: column; align-items: flex-start; padding-left: 0; gap: 0; border-left: none; margin-top: 40px; }
      .proc-step { flex-direction: row; align-items: flex-start; text-align: left; gap: 18px; padding: 0 0 28px 0; width: 100%; }
      .proc-step:not(:last-child)::before { content: ''; position: absolute; left: 22px; top: 46px; width: 1.5px; height: calc(100% - 46px); background: linear-gradient(to bottom, var(--accent), var(--border)); opacity: .4; z-index: 0; }
      .proc-num { flex-shrink: 0; }
      .proc-step-title { font-size: 14px; }
      .proc-step-desc { font-size: 12.5px; }
      .proc-arrow { display: none; }
    }

    /* Factory: ensure reveals are always visible (dark bg, no scroll trigger needed) */
    .factory .reveal, .stats .reveal { opacity: 1 !important; transform: none !important; }

    /* ——— FACTORY VIDEO ——— */
    .fac-media { display: grid; grid-template-columns: 3fr 2fr; gap: 14px; }
    @media (max-width: 768px) { .fac-media { grid-template-columns: 1fr; height: auto; } }
    .fac-video-wrap { position: relative; border-radius: 10px; overflow: hidden; cursor: pointer; height: 420px; }
    .fac-video-wrap img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .5s ease; }
    .fac-video-wrap:hover img { transform: scale(1.03); }
    .fac-play-btn { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,.18); transition: background .3s; }
    .fac-video-wrap:hover .fac-play-btn { background: rgba(0,0,0,.3); }
    .fac-play-circle { width: 64px; height: 64px; border-radius: 50%; background: rgba(255,255,255,.9); display: flex; align-items: center; justify-content: center; box-shadow: 0 6px 24px rgba(0,0,0,.3); transition: transform .25s; }
    .fac-video-wrap:hover .fac-play-circle { transform: scale(1.08); }
    .fac-side-photos { display: flex; flex-direction: column; gap: 14px; height: 420px; }
    .fac-side-photo { flex: 1; border-radius: 10px; overflow: hidden; background: rgba(255,255,255,.04); }
    .fac-side-photo img { width: 100%; height: 100%; object-fit: cover; }
    /* Video Modal */
    .vid-modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.88); z-index: 999; align-items: center; justify-content: center; }
    .vid-modal.open { display: flex; }
    .vid-modal-inner { position: relative; width: 90vw; max-width: 900px; background: #000; border-radius: 10px; overflow: hidden; aspect-ratio: 16/9; display: flex; align-items: center; justify-content: center; }
    .vid-modal-close { position: absolute; top: -40px; right: 0; background: none; border: none; color: #fff; font-size: 30px; cursor: pointer; opacity: .7; }
    .vid-modal-close:hover { opacity: 1; }
    .vid-placeholder { text-align: center; color: rgba(255,255,255,.5); font-family: var(--font-d); font-size: 16px; }

    /* ——— ABOUT TEASER ——— */
    .about-t { background: var(--bg); }
    .about-t-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 72px; align-items: center; margin-top: 52px; }
    @media (max-width: 900px) { .about-t-layout { grid-template-columns: 1fr; gap: 36px; } }
    .about-t-img { border-radius: 10px; overflow: hidden; height: 420px; }
    .about-t-img img { width: 100%; height: 100%; object-fit: cover; }
    .about-t-values { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin: 28px 0; }
    .about-t-val { padding: 16px; background: var(--surface); border-radius: 8px; border: 1px solid var(--border); }
    .about-t-val-h { font-family: var(--font-d); font-size: 13.5px; font-weight: 700; color: var(--fg); margin-bottom: 4px; }
    .about-t-val-d { font-size: 12px; color: var(--muted); line-height: 1.55; }

    /* ——— CASES GALLERY ——— */
    .cases-t { background: var(--dark); padding: 96px 0; }
    @media (max-width: 768px) { .cases-t { padding: 60px 0; } }
    .cases-t .eyebrow { color: var(--accent); }
    .cases-t .h2 { color: #fff; }
    .cases-t .lead { color: rgba(255,255,255,.55); }
    .photo-grid { display: grid; grid-template-columns: repeat(3, 1fr); grid-auto-rows: 260px; gap: 10px; margin-top: 48px; }
    @media (max-width: 1024px) { .photo-grid { grid-template-columns: repeat(3,1fr); grid-auto-rows: 200px; } }
    @media (max-width: 640px) { .photo-grid { grid-template-columns: 1fr 1fr; grid-auto-rows: 160px; } }
    .photo-tile { border-radius: 8px; overflow: hidden; cursor: pointer; position: relative; }
    .photo-tile.wide { grid-column: span 2; }
    .photo-tile.tall { grid-row: span 2; }
    .photo-tile img { width: 100%; height: 100%; object-fit: cover; transition: transform .55s ease; display: block; }
    .photo-tile:hover img { transform: scale(1.07); }
    .photo-tile::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to top, rgba(0,0,0,.5) 0%, transparent 60%); opacity: 0; transition: opacity .35s; }
    .photo-tile:hover::after { opacity: 1; }
    .photo-tile .tile-label { position: absolute; bottom: 16px; left: 16px; color: #fff; font-family: var(--font-d); font-size: 13px; font-weight: 600; letter-spacing: .04em; opacity: 0; transform: translateY(8px); transition: opacity .35s, transform .35s; z-index: 2; }
    .photo-tile:hover .tile-label { opacity: 1; transform: none; }
    .cases-ft { margin-top: 40px; text-align: center; }

    /* ——— FOOTER ——— */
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


<!-- HERO -->
<?php
$heroBanners = $banners ?? [];
if (empty($heroBanners)) {
    $heroBanners = [
        (object)['image' => '/assets/designer/mqoo8hvo-bathroom-cabinet-_13_.jpg'],
        (object)['image' => '/assets/designer/mqoo8lxo-厨房-_4_.png'],
        (object)['image' => '/assets/designer/mqoo8xe1-coffee-table-16-_5_.jpg'],
        (object)['image' => '/assets/designer/mqoo930h-沙发SOFA-_27_.jpg'],
    ];
}
?>
<section class="hero">
  <div class="slides" id="slides">
    <?php foreach ($heroBanners as $i => $banner): ?>
    <div class="slide<?= $i === 0 ? ' on' : '' ?>">
      <div class="slide-bg" style="background-image:url('<?= Html::encode($banner->image ?? '') ?>')"></div>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="hero-body">
    <div class="wrap">
      <div class="hero-eyebrow">Premium Manufacturing · Global Delivery</div>
      <h1 class="hero-h1">Crafting Spaces<br>That Inspire Living</h1>
      <p class="hero-sub">Kitchen &amp; Wardrobe Customization &nbsp;·&nbsp; Furniture Customization &nbsp;·&nbsp; System Doors &amp; Windows</p>
      <div class="hero-btns">
        <a href="<?= Html::encode($productsUrl) ?>" class="btn btn-green">Explore Products</a>
        <a href="<?= Html::encode($quoteUrl) ?>" class="btn btn-ghost-w">Request a Quote</a>
      </div>
    </div>
  </div>
  <button class="arr arr-l" id="arr-l">&#8249;</button>
  <button class="arr arr-r" id="arr-r">&#8250;</button>
  <div class="dots" id="dots">
    <?php foreach ($heroBanners as $i => $banner): ?><div class="dot<?= $i === 0 ? ' on' : '' ?>"></div><?php endforeach; ?>
  </div>
  <div class="scroll-hint">
    <div class="scroll-line"></div>
    <span>Scroll</span>
  </div>
</section>

<!-- STATS -->
<section class="stats">
  <div class="wrap">
    <div class="stats-row">
      <div class="stat reveal">
        <div class="stat-n"><span class="cu" data-t="20">0</span><span>+</span></div>
        <div class="stat-l">Years Experience</div>
      </div>
      <div class="stat reveal">
        <div class="stat-n"><span class="cu" data-t="5000">0</span><span>+</span></div>
        <div class="stat-l">Products Available</div>
      </div>
      <div class="stat reveal">
        <div class="stat-n"><span class="cu" data-t="30">0</span><span>+</span></div>
        <div class="stat-l">Countries Served</div>
      </div>
      <div class="stat reveal">
        <div class="stat-n"><span class="cu" data-t="1200">0</span><span>+</span></div>
        <div class="stat-l">Projects Completed</div>
      </div>
    </div>
  </div>
</section>

<!-- FACTORY -->
<section class="factory" style="padding:28px 0 52px">
  <div class="wrap">
    <div class="reveal" style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:24px">
      <div>
        <div class="eyebrow">Manufacturing Strength</div>
        <h2 class="h2" style="margin-bottom:0">Our Production Facility</h2>
      </div>
      <a href="<?= Html::encode($factoryUrl) ?>" class="btn btn-ghost-w" style="white-space:nowrap">Tour the Factory →</a>
    </div>
    <!-- Facts row -->
    <div class="fac-facts reveal" style="margin-bottom:20px">
      <div class="fac-fact"><div class="fac-fact-n">30,000<span style="font-size:.55em;color:var(--accent)">+</span></div><div class="fac-fact-l">m² Factory Area</div></div>
      <div class="fac-fact"><div class="fac-fact-n">500<span style="font-size:.55em;color:var(--accent)">+</span></div><div class="fac-fact-l">Skilled Workers</div></div>
      <div class="fac-fact"><div class="fac-fact-n">12</div><div class="fac-fact-l">Production Lines</div></div>
      <div class="fac-fact"><div class="fac-fact-n">ISO</div><div class="fac-fact-l">9001 Certified</div></div>
    </div>
    <!-- Video left (large) + photos right -->
    <div class="fac-media reveal">
      <div class="fac-video-wrap" onclick="openFacVideo()">
        <img src="<?= Html::encode($facVideoCover) ?>" alt="Factory overview video" loading="lazy">
        <div class="fac-play-btn">
          <div class="fac-play-circle">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="#1a1d24"><polygon points="5,3 19,12 5,21"/></svg>
          </div>
        </div>
      </div>
      <div class="fac-side-photos">
        <div class="fac-side-photo"><img src="<?= Html::encode($facSideImage1) ?>" alt="Factory interior" loading="lazy"></div>
        <div class="fac-side-photo"><img src="<?= Html::encode($facSideImage2) ?>" alt="Factory detail" loading="lazy"></div>
      </div>
    </div>
  </div>
</section>

<!-- Video Modal -->
<div class="vid-modal" id="fac-vid-modal" onclick="closeFacVideo(event)">
  <div class="vid-modal-inner">
    <button class="vid-modal-close" onclick="closeFacVideoBtn()">✕</button>
    <div id="facVidFrame" style="position:absolute;inset:0"></div>
  </div>
</div>

<!-- PROCESS -->
<section class="process" style="padding:40px 0 56px">
  <div class="wrap">
    <div class="proc-wrap reveal" style="text-align:center;max-width:600px;margin:0 auto 20px">
      <div class="eyebrow">How We Work</div>
      <h2 class="h2" style="margin-bottom:0">Our Cooperation Process</h2>
    </div>
    <div class="proc-flow">
      <div class="proc-step reveal">
        <div class="proc-num">01</div>
        <div class="proc-step-title">Consultation &amp; Communication</div>
        <div class="proc-step-desc">Understand your needs, space, and budget goals</div>
      </div>
      <div class="proc-arrow">›</div>
      <div class="proc-step reveal">
        <div class="proc-num">02</div>
        <div class="proc-step-title">Requirement Confirmation</div>
        <div class="proc-step-desc">Confirm dimensions, materials, and functional requirements</div>
      </div>
      <div class="proc-arrow">›</div>
      <div class="proc-step reveal">
        <div class="proc-num">03</div>
        <div class="proc-step-title">Solution Design</div>
        <div class="proc-step-desc">3D renderings and layout plans for your approval</div>
      </div>
      <div class="proc-arrow">›</div>
      <div class="proc-step reveal">
        <div class="proc-num">04</div>
        <div class="proc-step-title">Quotation &amp; Contract</div>
        <div class="proc-step-desc">Transparent pricing and formal agreement signing</div>
      </div>
      <div class="proc-arrow">›</div>
      <div class="proc-step reveal">
        <div class="proc-num">05</div>
        <div class="proc-step-title">Manufacturing</div>
        <div class="proc-step-desc">Precision production with strict QC at every stage</div>
      </div>
      <div class="proc-arrow">›</div>
      <div class="proc-step reveal">
        <div class="proc-num">06</div>
        <div class="proc-step-title">Logistics &amp; Installation</div>
        <div class="proc-step-desc">Safe packaging, global shipping, and on-site installation</div>
      </div>
      <div class="proc-arrow">›</div>
      <div class="proc-step reveal">
        <div class="proc-num">07</div>
        <div class="proc-step-title">After-sales Service</div>
        <div class="proc-step-desc">Dedicated support, warranty, and long-term care</div>
      </div>
    </div>
  </div>
</section>

<!-- PRODUCTS -->
<section class="prod-hero-sec" id="products">
  <div class="wrap">
    <div style="text-align:center" class="reveal">
      <div class="eyebrow">Our Product Lines</div>
      <h2 class="h2">What We Build</h2>
    </div>
    <div class="prod-hero-grid">
      <?php
      $tcLabels = ['01 · Most Popular', '02 · Space by Space', '03 · Performance Series'];
      foreach (($topCategories ?? []) as $i => $topCat):
        $tcId    = (int)$topCat->id;
        $tcName  = Html::encode((string)$topCat->name);
        $tcImg   = trim((string)($topCat->image ?? ''));
        $tcHref  = Html::encode(Url::to(['/company/default/category-detail', 'id' => $tcId]));
        $tcDelay = $i > 0 ? ' style="transition-delay:' . ($i * 0.1) . 's"' : '';
        $tcLabel = $tcLabels[$i] ?? str_pad($i + 1, 2, '0', STR_PAD_LEFT);
      ?>
        <a href="<?= $tcHref ?>" class="prod-hero-card reveal"<?= $tcDelay ?>>
          <?php if ($tcImg !== ''): ?>
            <img src="<?= Html::encode($tcImg) ?>" alt="<?= $tcName ?>" loading="lazy">
          <?php endif; ?>
          <div class="prod-hero-body">
            <div class="prod-hero-num"><?= Html::encode($tcLabel) ?></div>
            <div class="prod-hero-name"><?= $tcName ?></div>
            <span class="prod-hero-btn">Explore Products →</span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- WHY US -->
<section class="sec why">
  <div class="wrap">
    <div class="reveal" style="text-align:center;max-width:580px;margin:0 auto">
      <div class="eyebrow">Why Choose Us</div>
      <h2 class="h2">Factory Strength Meets Global Standards</h2>
    </div>
    <div class="why-grid">
      <div class="wcard reveal">
        <div class="wcard-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="#4daa7d" stroke-width="2" stroke-linecap="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-4 0v2M8 7V5a2 2 0 0 0-4 0v2"/></svg>
        </div>
        <h3 class="wcard-title">Factory Direct</h3>
        <p class="wcard-desc">Own factory. Better pricing, consistent quality, direct communication.</p>
      </div>
      <div class="wcard reveal">
        <div class="wcard-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="#4daa7d" stroke-width="2" stroke-linecap="round"><path d="M12 20h9M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
        </div>
        <h3 class="wcard-title">Full Customization</h3>
        <p class="wcard-desc">Material, dimension, finish, function — every detail tailored to your spec.</p>
      </div>
      <div class="wcard reveal">
        <div class="wcard-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="#4daa7d" stroke-width="2" stroke-linecap="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </div>
        <h3 class="wcard-title">Certified Quality</h3>
        <p class="wcard-desc">ISO-certified. Multi-stage QC on every production run.</p>
      </div>
      <div class="wcard reveal">
        <div class="wcard-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="#4daa7d" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
        </div>
        <h3 class="wcard-title">Global Delivery</h3>
        <p class="wcard-desc">30+ countries. Full export packaging, docs, and after-sales.</p>
      </div>
    </div>
  </div>
</section>

<!-- CLIENT CASES GALLERY -->
<section class="cases-t">
  <div class="wrap">
    <div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:20px;margin-bottom:0">
      <div>
        <div class="eyebrow">Real Projects · Real Homes</div>
        <h2 class="h2" style="margin-bottom:8px">Client Home Gallery</h2>
      </div>
      <a href="<?= Html::encode($casesUrl) ?>" class="btn btn-ghost-w" style="flex-shrink:0">View All Cases →</a>
    </div>
    <div class="photo-grid">
      <?php foreach (($homeCases ?? []) as $ci => $hc): ?>
        <div class="photo-tile<?= $ci === 0 ? ' wide tall' : '' ?>">
          <img src="<?= Html::encode((string)($hc->image ?? '')) ?>" alt="<?= Html::encode((string)($hc->title ?? '')) ?>" loading="lazy">
          <span class="tile-label"><?= Html::encode((string)($hc->title ?? '')) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CONTACT -->
<section class="sec contact-s" id="contact">
  <div class="wrap">
    <div class="reveal">
      <div class="eyebrow" style="color:var(--accent)">Get in Touch</div>
      <h2 class="h2" style="max-width:480px">Ready to Start Your Next Project?</h2>
    </div>
    <div class="ct-layout">
      <div class="reveal">
        <p class="ct-desc">Whether you're a distributor, architect, or project owner — we're ready to support your vision. Reach us on WhatsApp or submit an inquiry and our team responds within 24 hours.</p>
        <a href="<?= Html::encode($whatsappHref) ?>" class="wa-btn" target="_blank" rel="noopener">
          <svg width="21" height="21" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
          Chat on WhatsApp
        </a>
        <div class="ct-info-item">
          <div class="ct-info-ico"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
          <div><div class="ct-info-lbl">Email</div><div class="ct-info-val"><?= Html::encode($contactEmail) ?></div></div>
        </div>
        <div class="ct-info-item">
          <div class="ct-info-ico"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 14 19.79 19.79 0 0 1 1.65 5.45 2 2 0 0 1 3.62 3.27h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 10.9a16 16 0 0 0 6 6l.9-.9a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 21.73 18.3z"/></svg></div>
          <div><div class="ct-info-lbl">Phone / WhatsApp</div><div class="ct-info-val"><?= Html::encode($contactWhatsapp) ?></div></div>
        </div>
      </div>
      <div class="reveal">
        <form class="form" id="hform" action="<?= Html::encode($inquiryCreateUrl) ?>" method="POST">
          <div class="form-row">
            <input class="finput" type="text" name="name" placeholder="Your Name *" required>
            <input class="finput" type="email" name="email" placeholder="Email Address *" required>
          </div>
          <div class="form-row">
            <input class="finput" type="text" name="country" placeholder="Country / Region">
            <input class="finput" type="tel" name="whatsapp" placeholder="Phone Number">
          </div>
          <textarea class="ftarea" name="message" placeholder="Tell us about your project — product type, quantity, timeline, or any specific requirements..." required></textarea>
          <button type="submit" class="fsub">Send Inquiry →</button>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer class="gf">
  <div class="gf-inner">
    <div class="gf-grid">
      <div class="gf-brand">
        <a href="<?= Html::encode($homeUrl) ?>" class="gf-logo">Ba<em>Full</em></a>
        <p>Quality First, Customer Foremost — Premium Cabinet Solutions for Homes, Engineering &amp; Commercial Spaces.</p>
      </div>
      <div class="gf-col">
        <h4>Collections</h4>
        <ul>
          <li><a href="<?= Html::encode($productsUrl) ?>">Whole House Customization</a></li>
          <li><a href="<?= Html::encode($productsUrl) ?>">System Windows &amp; Doors</a></li>
          <li><a href="<?= Html::encode($productsUrl) ?>">Whole House Furniture</a></li>
          <li><a href="<?= Html::encode($productsUrl) ?>">View All Products</a></li>
        </ul>
      </div>
      <div class="gf-col">
        <h4>Company</h4>
        <ul>
          <li><a href="<?= Html::encode($homeUrl) ?>#contact">About Us</a></li>
          <li><a href="<?= Html::encode($factoryUrl) ?>">Our Factory</a></li>
          <li><a href="<?= Html::encode($casesUrl) ?>">Client Showcase</a></li>
          <li><a href="#contact">Contact</a></li>
        </ul>
      </div>
      <div class="gf-col">
        <h4>Contact</h4>
        <ul>
          <li><a href="mailto:<?= Html::encode($contactEmail) ?>"><?= Html::encode($contactEmail) ?></a></li>
          <li><a href="tel:<?= Html::encode(preg_replace('/\s+/', '', $contactPhone)) ?>"><?= Html::encode($contactPhone) ?></a></li>
          <li><a href="<?= Html::encode($whatsappHref) ?>">WhatsApp Us</a></li>
        </ul>
      </div>
    </div>
    <div class="gf-bottom">
      <p><?= Html::encode($footerCopyright) ?></p>
      <p><a href="<?= Html::encode($whatsappHref) ?>" class="gf-wa">WhatsApp &nbsp; <span><?= Html::encode($whatsappDigits) ?></span></a></p>
    </div>
  </div>
</footer>

<script>


  // Hero carousel
  const sls = document.querySelectorAll('.slide');
  const dts = document.querySelectorAll('.dot');
  let ci = 0, tmr;
  function gto(n) {
    sls[ci].classList.remove('on'); dts[ci].classList.remove('on');
    ci = (n + sls.length) % sls.length;
    sls[ci].classList.add('on'); dts[ci].classList.add('on');
  }
  function next() { gto(ci+1); }
  function rst() { clearInterval(tmr); tmr = setInterval(next, 5600); }
  document.getElementById('arr-l').onclick = () => { gto(ci-1); rst(); };
  document.getElementById('arr-r').onclick = () => { gto(ci+1); rst(); };
  dts.forEach((d,i) => d.onclick = () => { gto(i); rst(); });
  rst();

  // Scroll reveal
  const ro = new IntersectionObserver(es => {
    es.forEach(e => { if(e.isIntersecting){ e.target.classList.add('in'); ro.unobserve(e.target); } });
  }, {threshold:.1, rootMargin:'0px 0px -30px 0px'});
  document.querySelectorAll('.reveal').forEach((el,i) => {
    el.style.transitionDelay = (i % 4) * 75 + 'ms';
    ro.observe(el);
  });

  // Count up
  const co = new IntersectionObserver(es => {
    es.forEach(e => {
      if(!e.isIntersecting) return;
      const el = e.target, t = +el.dataset.t, dur = 1700;
      const st = Math.max(1, Math.ceil(t / (dur / 16)));
      let v = 0;
      const tick = () => {
        v = Math.min(v + st, t);
        el.textContent = v.toLocaleString();
        if(v < t) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
      co.unobserve(el);
    });
  }, {threshold:.5});
  document.querySelectorAll('.cu').forEach(el => co.observe(el));

  // Process step highlight
  const stps = document.querySelectorAll('.step');
  let si = 0;
  const po = new IntersectionObserver(es => {
    es.forEach(e => {
      if(!e.isIntersecting) return;
      const itv = setInterval(() => {
        stps.forEach((s,i) => s.classList.toggle('lit', i === si));
        si = (si+1) % stps.length;
      }, 700);
      setTimeout(() => clearInterval(itv), stps.length * 700 * 2 + 400);
      po.unobserve(e.target);
    });
  }, {threshold:.3});
  const se = document.getElementById('steps');
  if(se) po.observe(se);

  // Product category tabs
  var pcatIdx = 0;
  var pcatTabs = document.querySelectorAll('.pcat-tab');
  var pcatPanels = document.querySelectorAll('.pcat-panel');
  function showPcat(n) {
    pcatIdx = (n + 3) % 3;
    pcatTabs.forEach(function(t,i){ t.classList.toggle('on', i===pcatIdx); });
    pcatPanels.forEach(function(p,i){ p.classList.toggle('on', i===pcatIdx); });
  }
  pcatTabs.forEach(function(t,i){ t.onclick = function(){ showPcat(i); }; });
  window.switchPanel = function(d){ showPcat(pcatIdx+d); };

  // Factory video modal
  var FAC_VIDEO_URL = <?= json_encode($facVideoUrl ?: '/uploads/factory/video.mp4') ?>;
  window.toggleFacPhotos = function(btn) {
    var hidden = document.querySelectorAll('.fac-hidden-photo');
    var open = btn.dataset.open === '1';
    hidden.forEach(function(el) {
      el.style.maxHeight = open ? '0' : '200px';
      el.style.marginTop = open ? '0' : '14px';
    });
    btn.dataset.open = open ? '0' : '1';
    btn.textContent = open ? '▼ Show More Photos' : '▲ Show Less';
  };
  window.openFacVideo = function() {
    if (!FAC_VIDEO_URL) return;
    var modal = document.getElementById('fac-vid-modal');
    var frame = document.getElementById('facVidFrame');
    if (!frame.querySelector('iframe,video')) {
      var el;
      if (/^https?:\/\//i.test(FAC_VIDEO_URL)) {
        el = document.createElement('iframe');
        el.src = FAC_VIDEO_URL;
        el.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture';
        el.allowFullscreen = true;
        el.setAttribute('allowfullscreen', '');
        el.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;border:none;';
        el.title = 'BaFull Factory Tour';
      } else {
        el = document.createElement('video');
        el.src = FAC_VIDEO_URL;
        el.controls = true;
        el.autoplay = true;
        el.playsInline = true;
        el.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;display:block;object-fit:contain;background:#000;';
      }
      frame.appendChild(el);
    }
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
  };
  window.closeFacVideo = function(e) {
    if (e.target === document.getElementById('fac-vid-modal')) {
      document.getElementById('facVidFrame').innerHTML = '';
      document.getElementById('fac-vid-modal').classList.remove('open');
      document.body.style.overflow = '';
    }
  };
  window.closeFacVideoBtn = function() {
    document.getElementById('facVidFrame').innerHTML = '';
    document.getElementById('fac-vid-modal').classList.remove('open');
    document.body.style.overflow = '';
  };

  // Form submit
  document.getElementById('hform').onsubmit = function(e) {
    e.preventDefault();
    const b = this.querySelector('.fsub');
    const originalText = b.textContent;
    b.textContent = 'Sending...';
    b.disabled = true;
    fetch(this.action, {
      method: this.method || 'POST',
      body: new FormData(this),
      headers: {'X-Requested-With': 'XMLHttpRequest'}
    })
      .then(function(r) {
        return r.json().then(function(data) { return {ok: r.ok, data: data}; });
      })
      .then(function(res) {
        if (!res.ok || !res.data.success) {
          throw new Error(res.data.message || 'Submission failed.');
        }
        b.textContent = 'Sent - we will respond within 24 hours';
        b.style.background = '#25D366';
      })
      .catch(function(err) {
        b.textContent = err.message || 'Submission failed.';
        b.style.background = '#b94a48';
        setTimeout(function() {
          b.textContent = originalText;
          b.style.background = '';
          b.disabled = false;
        }, 3000);
      });
  };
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
</script>
</body>
</html>
