<?php

use app\assets\IcpAsset;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var string $content */

IcpAsset::register($this);

$this->title = $this->title ?: Yii::$app->name;
$navbarView = __DIR__ . '/_navbar.php';
$sidebarView = __DIR__ . '/_sidebar.php';
?>
<?php $this->beginPage() ?>
<!doctype html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php $this->registerCsrfMetaTags() ?>
    <title><?= Html::encode($this->title) ?></title>
    <?php $this->head() ?>
</head>
<body class="hold-transition sidebar-mini layout-fixed icp-admin">
<?php $this->beginBody() ?>
<div class="wrapper">
    <?php if (is_file($navbarView)): ?>
        <?= $this->render('_navbar') ?>
    <?php else: ?>
        <nav class="main-header navbar navbar-expand navbar-white navbar-light">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="切换侧边栏">
                        <i class="fas fa-bars"></i>
                    </a>
                </li>
            </ul>
            <span class="navbar-text ml-2 icp-admin-navbar-context"><?= Html::encode($this->title) ?></span>
        </nav>
    <?php endif; ?>

    <?php if (is_file($sidebarView)): ?>
        <?= $this->render('_sidebar') ?>
    <?php else: ?>
        <aside class="main-sidebar sidebar-dark-primary elevation-4">
            <a href="<?= Html::encode(Url::to(['/icp/default/index'])) ?>" class="brand-link">
                <span class="brand-text font-weight-light">ICP 管理后台</span>
            </a>
        </aside>
    <?php endif; ?>

    <main class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <?= $this->render('_breadcrumbs') ?>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <?= $content ?>
            </div>
        </section>
    </main>

    <?= $this->render('_footer') ?>
</div>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
