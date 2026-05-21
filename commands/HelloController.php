<?php

namespace app\commands;

use yii\console\Controller;
use yii\console\ExitCode;

class HelloController extends Controller
{
    public function actionIndex(string $message = 'CMS v2 v0.1 console is ready.'): int
    {
        $this->stdout($message . PHP_EOL);

        return ExitCode::OK;
    }
}
