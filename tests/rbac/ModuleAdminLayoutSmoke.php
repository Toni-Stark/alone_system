<?php

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';

$config = require $root . '/config/web.php';
$config['components']['request']['cookieValidationKey'] = 'module-admin-layout-smoke-cookie-key';
$config['components']['request']['scriptFile'] = $root . '/web/index.php';
$config['components']['request']['scriptUrl'] = '/index.php';
new yii\web\Application($config);

$fail = static function (string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

set_error_handler(static function (int $severity, string $message, string $file, int $line) {
    if ((error_reporting() & $severity) !== 0) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    return false;
});

try {
    Yii::$app->request->setPathInfo('home/company/rbac/staff/index');
    Yii::$app->controller = new yii\web\Controller('layout-smoke', Yii::$app);

    $view = new yii\web\View();
    $view->title = 'Layout Smoke';
    $view->params['moduleAdmin'] = [
        'moduleName' => 'company',
    ];

    $html = $view->renderFile(Yii::getAlias('@app/views/layouts/module-admin.php'), [
        'content' => '<div id="layout-smoke-content">OK</div>',
    ]);
} catch (Throwable $e) {
    restore_error_handler();
    $fail('Module admin layout rendered with an error: ' . $e->getMessage());
}

restore_error_handler();

foreach ([
    '<div id="layout-smoke-content">OK</div>' => 'layout content',
    'module-admin-navbar' => 'navbar partial',
    'module-admin-sidebar' => 'sidebar partial',
    'module-admin-footer' => 'footer partial',
    'module-admin-company' => 'Company body class',
] as $needle => $label) {
    if (strpos($html, $needle) === false) {
        $fail('Rendered layout is missing ' . $label . '.');
    }
}

foreach ([
    'content-header' => 'content-header wrapper',
    'module-admin-breadcrumbs' => 'breadcrumbs partial',
] as $needle => $label) {
    if (strpos($html, $needle) !== false) {
        $fail('Rendered layout should not include ' . $label . '.');
    }
}

echo "ModuleAdminLayout smoke passed.\n";
