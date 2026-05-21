<?php

use app\assets\AppAsset;
use yii\helpers\Html;

AppAsset::register($this);

$this->title = $this->title ?: Yii::$app->name;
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
<body class="hold-transition sidebar-mini layout-fixed">
<?php $this->beginBody() ?>
<div class="wrapper">
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="切换侧边栏">
                    <i class="fas fa-bars"></i>
                </a>
            </li>
        </ul>
        <span class="navbar-text ml-2"><?= Html::encode(Yii::$app->name) ?></span>
    </nav>

    <?= $this->render('sidebar') ?>

    <main class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <h1 class="m-0 text-dark"><?= Html::encode($this->title) ?></h1>
            </div>
        </section>
        <section class="content">
            <div class="container-fluid">
                <?= $content ?>
            </div>
        </section>
    </main>

    <?= $this->render('footer') ?>
</div>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
