<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\modules\company\models\FactoryInfo|null $factoryInfo */
/** @var app\modules\company\models\FactoryImage[] $galleryImages */

$this->title = 'Factory Overview | BAFULL Home Building Materials Co., Ltd';

$info = $factoryInfo ?? null;
$facName        = ($info && $info->name)             ? $info->name             : 'BAFULL Home Building Materials Co. Ltd';
$facDescription = ($info && $info->description)      ? $info->description      : null;
$facYear        = ($info && $info->established_year) ? (int)$info->established_year : 2008;
$facArea        = ($info && $info->area)             ? $info->area             : '20,000 m²';
$facEmployees   = ($info && $info->employees)        ? $info->employees        : '350+';
$facVideoUrl    = ($info && $info->video_url)        ? $info->video_url        : '';
$facIntroImage  = ($info && $info->intro_image)     ? $info->intro_image      : '/assets/designer/mqonxvoj-BAFULL-Home-Building-Materials-Co.-Ltd对应图片.png';
$facVideoCover  = '/uploads/products/covers/img_6a3ca92e27ea78.78945482.png';
$facSideImage1  = ($info && !empty($info->side_image_1))  ? $info->side_image_1  : '/assets/designer/mqoo4t4o-工厂4.png';
$facSideImage2  = ($info && !empty($info->side_image_2))  ? $info->side_image_2  : '/assets/designer/mqoo52cz-see-it-for-yourself-1.png';

$gallery = $galleryImages ?? [];
if (empty($gallery)) {
    $gallery = [
        (object)['url' => '/assets/designer/mqoo6m97-工厂1.png',      'caption' => 'Factory floor'],
        (object)['url' => '/assets/designer/mqoo6cew-工厂顶部图.png',   'caption' => 'Factory overview'],
        (object)['url' => '/assets/designer/mqoo6a1j-工厂6.png',       'caption' => 'Factory facility'],
    ];
}
?>

<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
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
      --font-d: 'Poppins', system-ui, sans-serif;
      --font-b: 'Inter', system-ui, sans-serif;
    }
    html { scroll-behavior: smooth; }
    body { font-family: var(--font-b); background: var(--bg); color: var(--fg); line-height: 1.6; overflow-x: hidden; }
    img { display: block; max-width: 100%; }
    a { text-decoration: none; color: inherit; }

    /* ── NAV (canonical) ── */
    nav#main-nav { position: fixed; top: 0; left: 0; right: 0; height: 72px; background: rgba(13,16,22,.95); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); box-shadow: 0 1px 0 rgba(255,255,255,.06); z-index: 900; }
    .nav-inner { max-width: 1280px; margin: 0 auto; padding: 0 48px; height: 100%; display: flex; align-items: center; justify-content: space-between; }
    .nav-logo { font-family: var(--font-d); font-size: 1.35rem; font-weight: 800; color: #fff; letter-spacing: -.02em; text-decoration: none; flex-shrink: 0; }
    .nav-logo em { font-style: normal; color: var(--accent); }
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

    /* ── HERO ── */
    .hero {
      position: relative;
      height: 580px;
      overflow: hidden;
      display: flex;
      align-items: center;
    }
    .hero-bg {
      position: absolute;
      inset: 0;
      background-image: url('/assets/designer/mqoo3bjt-工厂顶部1.png');
      background-size: cover;
      background-position: center;
      opacity: 0.55;
      transition: opacity 1s, transform 1s;
      transform: scale(1.04);
    }
    .hero-bg.loaded { opacity: 0.55; transform: scale(1); }
    .hero::after {
      content: '';
      position: absolute;
      inset: 0;
      background: linear-gradient(135deg, rgba(0,0,0,.72) 0%, rgba(0,0,0,.28) 100%);
    }
    .hero-body {
      position: relative;
      z-index: 2;
      max-width: 1280px;
      margin: 0 auto;
      padding: 0 48px;
      width: 100%;
      padding-top: 72px;
    }
    .hero-eyebrow {
      font-family: var(--font-d);
      font-size: 11px;
      font-weight: 600;
      letter-spacing: .28em;
      text-transform: uppercase;
      color: var(--accent);
      margin-bottom: 18px;
    }
    .hero-title {
      font-family: var(--font-d);
      font-size: clamp(32px, 4vw, 52px);
      font-weight: 800;
      color: #fff;
      line-height: 1.1;
      margin-bottom: 18px;
      max-width: 640px;
    }
    .hero-sub {
      font-size: 16px;
      color: rgba(255,255,255,.75);
      max-width: 480px;
      line-height: 1.75;
      margin-bottom: 34px;
    }
    .hero-cta {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 13px 26px;
      background: var(--accent);
      color: #fff;
      font-family: var(--font-d);
      font-size: 13.5px;
      font-weight: 600;
      border-radius: 6px;
      transition: background .25s, transform .25s, box-shadow .25s;
    }
    .hero-cta:hover { background: var(--accent-d); transform: translateY(-2px); box-shadow: 0 8px 24px rgba(77,170,125,.3); }
    @media (max-width: 768px) { .hero { height: 460px; } .hero-body { padding: 0 20px; padding-top: 72px; } }

    /* ── SECTIONS ── */
    .wrap { max-width: 1280px; margin: 0 auto; padding: 0 48px; }
    @media (max-width: 768px) { .wrap { padding: 0 20px; } }
    .sec { padding: 88px 0; }
    @media (max-width: 768px) { .sec { padding: 56px 0; } }
    .eyebrow { font-family: var(--font-d); font-size: 11px; font-weight: 600; letter-spacing: .24em; text-transform: uppercase; color: var(--accent); margin-bottom: 14px; }
    .h2 { font-family: var(--font-d); font-size: clamp(26px, 3vw, 40px); font-weight: 700; line-height: 1.2; margin-bottom: 16px; }
    .lead { font-size: 16px; color: var(--muted); line-height: 1.75; max-width: 580px; }
    .reveal { opacity: 0; transform: translateY(24px); transition: opacity .7s ease, transform .7s ease; }
    .reveal.in { opacity: 1; transform: none; }

    /* ── INTRO ── */
    .intro { background: var(--surface); }
    .intro-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 72px; align-items: center; }
    @media (max-width: 820px) { .intro-grid { grid-template-columns: 1fr; gap: 40px; } }
    .intro-img { border-radius: 12px; overflow: hidden; }
    .intro-img img { width: 100%; height: 380px; object-fit: cover; }
    .intro-badges { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 24px; }
    .badge { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: #e8f7ef; color: var(--accent-d); border-radius: 20px; font-size: 12.5px; font-weight: 600; font-family: var(--font-d); }

    /* ── VIDEO ── */
    .fac-video-sec { background: var(--surface-2); }
    .fac-media { display: grid; grid-template-columns: 3fr 2fr; gap: 18px; }
    @media (max-width: 820px) { .fac-media { grid-template-columns: 1fr; } }
    .video-thumb {
      position: relative;
      border-radius: 12px;
      overflow: hidden;
      cursor: pointer;
      background: var(--dark);
    }
    .video-thumb img { width: 100%; height: 380px; object-fit: cover; opacity: .7; transition: opacity .3s; }
    .video-thumb:hover img { opacity: .85; }
    .play-btn {
      position: absolute;
      top: 50%; left: 50%;
      transform: translate(-50%, -50%);
      width: 72px; height: 72px;
      background: rgba(255,255,255,.92);
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      box-shadow: 0 8px 32px rgba(0,0,0,.28);
      transition: transform .25s, box-shadow .25s;
      pointer-events: none;
    }
    .video-thumb:hover .play-btn { transform: translate(-50%, -50%) scale(1.1); box-shadow: 0 12px 40px rgba(0,0,0,.35); }
    .play-btn svg { margin-left: 5px; }
    .video-label {
      position: absolute;
      bottom: 16px; left: 20px;
      background: rgba(0,0,0,.55);
      color: #fff;
      font-family: var(--font-d);
      font-size: 12px;
      font-weight: 500;
      padding: 5px 12px;
      border-radius: 4px;
      backdrop-filter: blur(6px);
    }
    .fac-side-photos { display: flex; flex-direction: column; gap: 18px; }
    .fac-side-photos img { width: 100%; height: 181px; object-fit: cover; border-radius: 10px; }

    /* Video modal */
    .video-modal {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,.85);
      z-index: 2000;
      align-items: center;
      justify-content: center;
    }
    .video-modal.open { display: flex; }
    .video-modal-inner {
      position: relative;
      width: 90vw;
      max-width: 960px;
      aspect-ratio: 16/9;
      background: #000;
      border-radius: 10px;
      overflow: hidden;
    }
    .video-modal-close {
      position: absolute;
      top: -42px; right: 0;
      background: none;
      border: none;
      color: #fff;
      font-size: 28px;
      cursor: pointer;
      padding: 4px 8px;
    }

    /* ── GALLERY SLIDER ── */
    .gallery-sec { background: var(--surface); }
    .gallery-slider-wrap { position: relative; overflow: hidden; border-radius: 12px; }
    .gallery-track-outer { overflow: hidden; }
    .gallery-track { display: flex; gap: 14px; transition: transform .45s cubic-bezier(.4,0,.2,1); }
    .gallery-item { flex: 0 0 calc((100% - 28px) / 3); border-radius: 10px; overflow: hidden; }
    @media (max-width: 768px) { .gallery-item { flex: 0 0 calc((100% - 14px) / 2); } }
    @media (max-width: 480px) { .gallery-item { flex: 0 0 100%; } }
    .gallery-item img { width: 100%; height: 300px; object-fit: cover; transition: transform .5s ease; }
    .gallery-item:hover img { transform: scale(1.05); }
    .gallery-nav { display: flex; gap: 10px; margin-top: 20px; justify-content: center; }
    .gallery-arrow {
      width: 42px; height: 42px;
      border-radius: 50%;
      border: 1.5px solid var(--border);
      background: var(--surface);
      color: var(--fg);
      font-size: 18px;
      display: grid; place-items: center;
      cursor: pointer;
      transition: border-color .2s, background .2s, color .2s;
    }
    .gallery-arrow:hover { border-color: var(--accent); color: var(--accent); }
    .gallery-arrow:disabled { opacity: .35; cursor: default; }
    .gallery-dots { display: flex; gap: 6px; align-items: center; }
    .gallery-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--border); border: none; cursor: pointer; transition: background .2s, transform .2s; padding: 0; }
    .gallery-dot.on { background: var(--accent); transform: scale(1.3); }

    /* ── STATS ── */
    .stats-bar { background: var(--dark); padding: 52px 0; }
    .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); }
    @media (max-width: 640px) { .stats-grid { grid-template-columns: 1fr 1fr; } }
    .stat-item { text-align: center; padding: 24px 16px; border-right: 1px solid rgba(255,255,255,.07); }
    .stat-item:last-child { border-right: none; }
    @media (max-width: 640px) {
      .stat-item:nth-child(2) { border-right: none; }
      .stat-item { border-bottom: 1px solid rgba(255,255,255,.07); }
      .stat-item:nth-child(3), .stat-item:last-child { border-bottom: none; }
    }
    .stat-number { font-family: var(--font-d); font-size: clamp(32px, 4vw, 48px); font-weight: 800; color: #fff; line-height: 1; margin-bottom: 8px; }
    .stat-number span { color: var(--accent); }
    .stat-label { font-size: 12px; color: rgba(255,255,255,.45); letter-spacing: .1em; text-transform: uppercase; font-family: var(--font-d); }

    /* ── PRODUCTION ── */
    .prod-caps { background: var(--surface-2); }
    .caps-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin-top: 48px; }
    @media (max-width: 900px) { .caps-grid { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 560px) { .caps-grid { grid-template-columns: 1fr; } }
    .cap-card { background: var(--surface); padding: 30px 24px; border-radius: 12px; border: 1px solid var(--border); }
    .cap-icon { width: 44px; height: 44px; background: #e8f7ef; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-bottom: 16px; }
    .cap-icon svg { width: 22px; height: 22px; stroke: var(--accent); }
    .cap-title { font-family: var(--font-d); font-size: 15px; font-weight: 700; margin-bottom: 8px; }
    .cap-desc { font-size: 13.5px; color: var(--muted); line-height: 1.65; }

    /* ── CONTACT FORM ── */
    .contact-sec { background: var(--dark); padding: 88px 0; }
    .contact-grid { display: grid; grid-template-columns: 1fr 1.4fr; gap: 64px; align-items: start; }
    @media (max-width: 820px) { .contact-grid { grid-template-columns: 1fr; gap: 40px; } }
    .ct-heading { font-family: var(--font-d); font-size: clamp(24px, 2.8vw, 36px); font-weight: 700; color: #fff; margin-bottom: 16px; line-height: 1.2; }
    .ct-sub { font-size: 15px; color: rgba(255,255,255,.6); line-height: 1.75; margin-bottom: 32px; }
    .ct-info { display: flex; flex-direction: column; gap: 16px; }
    .ct-info-row { display: flex; align-items: center; gap: 14px; }
    .ct-info-ico { width: 38px; height: 38px; background: rgba(77,170,125,.15); border-radius: 8px; display: grid; place-items: center; flex-shrink: 0; color: var(--accent); }
    .ct-info-text { font-size: 14px; color: rgba(255,255,255,.7); }
    .ct-info-text strong { color: #fff; display: block; font-size: 13px; font-weight: 600; margin-bottom: 2px; }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    @media (max-width: 560px) { .form-grid { grid-template-columns: 1fr; } }
    .form-field { display: flex; flex-direction: column; }
    .form-field.full { grid-column: 1 / -1; }
    .form-field input,
    .form-field textarea {
      padding: 13px 16px;
      background: rgba(255,255,255,.07);
      border: 1px solid rgba(255,255,255,.12);
      border-radius: 7px;
      color: #fff;
      font-family: var(--font-b);
      font-size: 14px;
      transition: border-color .2s;
      outline: none;
    }
    .form-field input::placeholder, .form-field textarea::placeholder { color: rgba(255,255,255,.35); }
    .form-field input:focus, .form-field textarea:focus { border-color: var(--accent); }
    .form-field textarea { height: 120px; resize: vertical; }
    .btn-submit {
      grid-column: 1 / -1;
      padding: 14px 28px;
      background: var(--accent);
      color: #fff;
      border: none;
      border-radius: 7px;
      font-family: var(--font-d);
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      transition: background .25s, transform .2s;
    }
    .btn-submit:hover { background: var(--accent-d); transform: translateY(-2px); }

    /* ── FOOTER ── */
    .footer { background: #161410; padding: 72px 0 0; }
    .ft-grid { display: grid; grid-template-columns: 1.4fr 1fr 1fr; gap: 56px; margin-bottom: 56px; }
    @media (max-width: 820px) { .ft-grid { grid-template-columns: 1fr 1fr; gap: 36px; } }
    @media (max-width: 540px) { .ft-grid { grid-template-columns: 1fr; } }
    .ft-brand-logo { font-family: Georgia, serif; font-size: 42px; font-weight: 400; color: #fff; letter-spacing: -.01em; margin-bottom: 14px; }
    .ft-tagline { font-size: 13.5px; color: rgba(255,255,255,.45); line-height: 1.7; max-width: 300px; margin-bottom: 20px; }
    .ft-contact-row { display: flex; align-items: center; gap: 10px; color: rgba(255,255,255,.5); font-size: 13px; margin-bottom: 8px; }
    .ft-contact-row svg { flex-shrink: 0; opacity: .6; }
    .ft-col-title { font-family: var(--font-d); font-size: 11px; font-weight: 700; letter-spacing: .2em; text-transform: uppercase; color: #c4a24e; margin-bottom: 20px; }
    .ft-links { display: flex; flex-direction: column; gap: 10px; }
    .ft-links a { font-size: 13.5px; color: rgba(255,255,255,.5); transition: color .2s; }
    .ft-links a:hover { color: #fff; }
    .ft-bottom { border-top: 1px solid rgba(255,255,255,.07); padding: 20px 0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
    .ft-copy { font-size: 12px; color: rgba(255,255,255,.3); }
    .ft-wa { display: flex; align-items: center; gap: 7px; font-size: 12.5px; color: rgba(255,255,255,.5); transition: color .2s; }
    .ft-wa:hover { color: #25d366; }
</style>

<!-- HERO -->
<section class="hero">
  <div class="hero-bg" id="hero-bg"></div>
  <div class="hero-body">
    <p class="hero-eyebrow">Factory Overview</p>
    <h1 class="hero-title">Built for Quality,<br>Designed to Last</h1>
    <p class="hero-sub">A state-of-the-art manufacturing facility with 20,000 m² of production space, precision machinery, and a 350+ strong skilled workforce.</p>
    <a href="#contact" class="hero-cta">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
      WhatsApp Us
    </a>
  </div>
</section>

<!-- STATS BAR -->
<section class="stats-bar">
  <div class="wrap">
    <div class="stats-grid">
      <div class="stat-item">
        <div class="stat-number"><?= Html::encode($facArea) ?></div>
        <div class="stat-label">Factory Area</div>
      </div>
      <div class="stat-item">
        <div class="stat-number"><?= Html::encode($facEmployees) ?></div>
        <div class="stat-label">Skilled Workers</div>
      </div>
      <div class="stat-item">
        <div class="stat-number" data-count="12">0</div>
        <div class="stat-label">Production Lines</div>
      </div>
      <div class="stat-item">
        <div class="stat-number" data-count="<?= (int)$facYear ?>">0</div>
        <div class="stat-label">Est. Year</div>
      </div>
    </div>
  </div>
</section>

<!-- INTRO -->
<section class="intro sec">
  <div class="wrap">
    <div class="intro-grid">
      <div class="reveal">
        <p class="eyebrow">About the Facility</p>
        <h2 class="h2"><?= Html::encode($facName) ?></h2>
        <?php if ($facDescription): ?>
          <?php foreach (array_filter(array_map('trim', explode("\n", $facDescription))) as $para): ?>
            <p class="lead" style="margin-top:16px;"><?= Html::encode($para) ?></p>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="lead">We are a professional cabinet manufacturing enterprise integrating R&amp;D, design, production, sales, and service. Focused on high-quality integrated kitchen cabinet products, we provide one-stop kitchen solutions for homes, engineering, and commercial spaces.</p>
          <p class="lead" style="margin-top:16px;">We adhere to the business philosophy of "quality first, customer foremost", strictly control the production process, and balance durability, practicality, and aesthetics to build safe, healthy, durable, and beautiful ideal kitchens for every user.</p>
        <?php endif; ?>
        <div class="intro-badges">
          <span class="badge">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>
            ISO 9001 Certified
          </span>
          <span class="badge">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
            15+ Years Experience
          </span>
          <span class="badge">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/></svg>
            Foshan, Guangdong
          </span>
        </div>
      </div>
      <div class="reveal" style="transition-delay:.15s">
        <div class="intro-img">
          <img src="<?= Html::encode($facIntroImage) ?>" alt="Factory interior" loading="lazy" />
        </div>
      </div>
    </div>
  </div>
</section>

<!-- VIDEO + SIDE PHOTOS -->
<section class="fac-video-sec sec">
  <div class="wrap">
    <p class="eyebrow" style="text-align:center">Factory Tour</p>
    <h2 class="h2" style="text-align:center;margin-bottom:40px">See It For Yourself</h2>
    <div class="fac-media reveal">
      <div class="video-thumb" onclick="openVideoModal()">
        <img src="<?= Html::encode($facVideoCover) ?>" alt="Factory video cover" loading="lazy" />
        <div class="play-btn">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="var(--accent)"><polygon points="5 3 19 12 5 21 5 3"/></svg>
        </div>
        <span class="video-label">▶ Play Factory Tour</span>
      </div>
      <div class="fac-side-photos">
        <img src="<?= Html::encode($facSideImage1) ?>" alt="Factory detail" loading="lazy" />
        <img src="<?= Html::encode($facSideImage2) ?>" alt="Factory detail" loading="lazy" />
      </div>
    </div>
  </div>
</section>

<!-- GALLERY -->
<section class="gallery-sec sec">
  <div class="wrap">
    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:36px;flex-wrap:wrap;gap:16px">
      <div>
        <p class="eyebrow">Photo Gallery</p>
        <h2 class="h2" style="margin-bottom:0">Inside Our Facility</h2>
      </div>
    </div>
    <div class="gallery-slider-wrap">
      <div class="gallery-track-outer">
        <div class="gallery-track" id="gal-track">
          <?php foreach ($gallery as $img): ?>
            <?php
            $imgUrl  = is_object($img) ? ($img->url     ?? '') : ($img['url']     ?? '');
            $imgAlt  = is_object($img) ? ($img->caption ?? '') : ($img['caption'] ?? '');
            ?>
            <div class="gallery-item">
              <img src="<?= Html::encode($imgUrl) ?>" alt="<?= Html::encode($imgAlt ?: 'Factory') ?>" loading="lazy" />
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="gallery-nav">
      <button class="gallery-arrow" id="gal-prev" disabled>‹</button>
      <div class="gallery-dots" id="gal-dots"></div>
      <button class="gallery-arrow" id="gal-next">›</button>
    </div>
  </div>
</section>


<!-- CONTACT FORM -->
<section class="contact-sec" id="contact">
  <div class="wrap">
    <div class="contact-grid">
      <div class="reveal">
        <h2 class="ct-heading">Get in Touch</h2>
        <p class="ct-sub">Ready to start your project? Send us your requirements and our team will respond within 24 hours.</p>
        <div class="ct-info">
          <div class="ct-info-row">
            <div class="ct-info-ico">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            </div>
            <div class="ct-info-text"><strong>WhatsApp / WeChat</strong>+86 18312006779</div>
          </div>
          <div class="ct-info-row">
            <div class="ct-info-ico">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            </div>
            <div class="ct-info-text"><strong>Email</strong>wanzhenzhi93@gmail.com</div>
          </div>
          <div class="ct-info-row">
            <div class="ct-info-ico">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 14 19.79 19.79 0 0 1 1.65 5.45 2 2 0 0 1 3.62 3.27h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 10.9a16 16 0 0 0 6 6l.9-.9a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 21.73 18.3z"/></svg>
            </div>
            <div class="ct-info-text"><strong>Phone</strong>+86 18312006779</div>
          </div>
        </div>
      </div>
      <form class="reveal" style="transition-delay:.15s" action="<?= Html::encode(Url::to(['/company/inquiry/create'])) ?>" method="post">
        <div class="form-grid">
          <div class="form-field"><input type="text" name="name" placeholder="Your Name" required /></div>
          <div class="form-field"><input type="email" name="email" placeholder="Email Address" required /></div>
          <div class="form-field"><input type="text" name="country" placeholder="Country / Region" /></div>
          <div class="form-field"><input type="tel" name="whatsapp" placeholder="Phone Number" /></div>
          <div class="form-field full"><textarea name="message" placeholder="Tell us about your project - product interest, quantity, timeline..." required></textarea></div>
          <button type="submit" class="btn-submit">Send Inquiry →</button>
        </div>
      </form>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer class="footer">
  <div class="wrap">
    <div class="ft-grid">
      <div>
        <div class="ft-brand-logo">BaFull</div>
        <p class="ft-tagline">Professional cabinet manufacturing — R&D, design, production, sales &amp; service since 2008.</p>
        <div class="ft-contact-row">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 014.69 14 19.79 19.79 0 011.65 5.45 2 2 0 013.62 3.27h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L7.91 10.9a16 16 0 006 6l.9-.9a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0121.73 18.3z"/></svg>
          +86 18312006779
        </div>
        <div class="ft-contact-row">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          wanzhenzhi93@gmail.com
        </div>
      </div>
      <div>
        <div class="ft-col-title">Collections</div>
        <div class="ft-links">
          <a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">Whole House Customization</a>
          <a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">System Windows &amp; Doors</a>
          <a href="<?= Html::encode(Url::to(['/company/default/products'])) ?>">Whole House Furniture</a>
        </div>
      </div>
      <div>
        <div class="ft-col-title">Company</div>
        <div class="ft-links">
          <a href="<?= Html::encode(Url::to(['/company/default/index'])) ?>">Home</a>
          <a href="<?= Html::encode(Url::to(['/company/default/factory'])) ?>">Factory</a>
          <a href="<?= Html::encode(Url::to(['/company/default/cases'])) ?>">Client Showcase</a>
          
        </div>
      </div>
    </div>
    <div class="ft-bottom">
      <span class="ft-copy">© 2026 BAFULL &nbsp;·&nbsp; +86 18312006779</span>
      <a href="https://wa.me/8618312006779" class="ft-wa" target="_blank">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
        WhatsApp &nbsp; 18312006779
      </a>
    </div>
  </div>
</footer>

<!-- VIDEO MODAL -->
<div class="video-modal" id="videoModal" onclick="closeVideoModalOnBg(event)">
  <div class="video-modal-inner">
    <button class="video-modal-close" onclick="closeVideoModal()">✕</button>
    <div id="videoFrame" style="width:100%;height:100%;position:relative"></div>
  </div>
</div>

<script>
  // Hero bg load
  const heroBg = document.getElementById('hero-bg');
  if (heroBg) setTimeout(() => heroBg.classList.add('loaded'), 100);

  // Scroll reveal
  const reveals = document.querySelectorAll('.reveal');
  const revealObs = window.IntersectionObserver ? new IntersectionObserver(entries => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); revealObs.unobserve(e.target); } });
  }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' }) : null;
  reveals.forEach(el => { el.classList.add('in'); if (revealObs) revealObs.observe(el); }); // add 'in' immediately for screenshots

  // Count-up
  function animateCount(el) {
    const target = parseInt(el.dataset.count, 10);
    const suffix = el.dataset.suffix || '';
    const dur = 1800, start = performance.now();
    (function update(now) {
      const p = Math.min((now - start) / dur, 1);
      const v = Math.round((1 - Math.pow(1 - p, 3)) * target);
      el.textContent = (target >= 1000 ? v.toLocaleString() : v) + suffix;
      if (p < 1) requestAnimationFrame(update);
    })(performance.now());
  }
  const countObs = window.IntersectionObserver ? new IntersectionObserver(entries => {
    entries.forEach(e => { if (e.isIntersecting) { animateCount(e.target); countObs.unobserve(e.target); } });
  }, { threshold: 0.5 }) : null;
  if (window.IntersectionObserver) { document.querySelectorAll('.stat-number[data-count]').forEach(el => countObs.observe(el)); } else { document.querySelectorAll('.stat-number[data-count]').forEach(animateCount); }

  // Video modal
  var VIDEO_URL = '/uploads/factory/video.mp4';
  function openVideoModal() {
    var frame = document.getElementById('videoFrame');
    if (!frame.querySelector('iframe,video')) {
      var el;
      if (/^https?:\/\//i.test(VIDEO_URL)) {
        el = document.createElement('iframe');
        el.src = VIDEO_URL;
        el.allow = 'autoplay; fullscreen';
        el.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;border:none';
        el.title = 'BaFull Factory Tour';
      } else {
        el = document.createElement('video');
        el.src = VIDEO_URL;
        el.controls = true;
        el.autoplay = true;
        el.muted = false;
        el.playsInline = true;
        el.style.cssText = 'width:100%;height:100%;display:block;object-fit:contain;background:#000';
      }
      frame.style.position = 'relative';
      frame.appendChild(el);
    }
    document.getElementById('videoModal').classList.add('open');
    document.body.style.overflow = 'hidden';
  }
  function closeVideoModal() {
    document.getElementById('videoFrame').innerHTML = '';
    document.getElementById('videoModal').classList.remove('open');
    document.body.style.overflow = '';
  }
  function closeVideoModalOnBg(e) {
    if (e.target === document.getElementById('videoModal')) closeVideoModal();
  }

  // Gallery slider
  (function() {
    var track = document.getElementById('gal-track');
    var prev = document.getElementById('gal-prev');
    var next = document.getElementById('gal-next');
    var dotsWrap = document.getElementById('gal-dots');
    if (!track) return;
    var items = track.querySelectorAll('.gallery-item');
    var total = items.length;
    function getPerView() { return window.innerWidth <= 480 ? 1 : window.innerWidth <= 768 ? 2 : 3; }
    var perView = getPerView();
    var idx = 0;
    var maxIdx = total - perView;

    for (var i = 0; i <= maxIdx; i++) {
      var d = document.createElement('button');
      d.className = 'gallery-dot' + (i === 0 ? ' on' : '');
      d.dataset.i = i;
      d.addEventListener('click', function() { go(parseInt(this.dataset.i)); });
      dotsWrap.appendChild(d);
    }

    function getSlideW() {
      var outer = track.parentElement;
      var cols = getPerView();
      var gap = 14;
      return (outer.offsetWidth - gap * (cols - 1)) / cols + gap;
    }

    function go(i) {
      perView = getPerView();
      maxIdx = total - perView;
      idx = Math.max(0, Math.min(maxIdx, i));
      track.style.transform = 'translateX(-' + (idx * getSlideW()) + 'px)';
      prev.disabled = idx <= 0;
      next.disabled = idx >= maxIdx;
      dotsWrap.querySelectorAll('.gallery-dot').forEach(function(d, j) { d.classList.toggle('on', j === idx); });
    }

    prev.addEventListener('click', function() { go(idx - 1); });
    next.addEventListener('click', function() { go(idx + 1); });
    go(0);

    var startX = 0;
    track.addEventListener('touchstart', function(e) { startX = e.touches[0].clientX; }, {passive:true});
    track.addEventListener('touchend', function(e) {
      var dx = e.changedTouches[0].clientX - startX;
      if (Math.abs(dx) > 40) go(dx < 0 ? idx + 1 : idx - 1);
    }, {passive:true});
  })();
</script>
