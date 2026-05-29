<?php

namespace app\modules\home\controllers;

use app\common\models\rbac\Staff;
use app\common\services\applog\AppLogService;
use app\common\services\auth\ApplicationAccessService;
use Throwable;
use Yii;
use yii\web\Controller;
use yii\web\HttpException;
use yii\web\Response;

class DefaultController extends Controller
{
    public function actionIndex(): Response
    {
        return $this->redirect(['/home/default/application']);
    }

    public function actionError(): string
    {
        $this->layout = false;
        $exception = Yii::$app->errorHandler->exception;
        $this->recordExceptionLog($exception);

        return $this->render('error', [
            'name' => $this->resolveErrorName($exception),
            'message' => $this->resolveErrorMessage($exception),
        ]);
    }

    public function actionApplication()
    {
        $staff = $this->currentStaffOrRedirect();
        if ($staff instanceof Response) {
            return $staff;
        }

        $availableApps = $this->applicationAccessService()->getAvailableApps($staff);
        if ($availableApps === []) {
            $this->layout = false;
            Yii::$app->response->statusCode = 403;

            return $this->render('forbidden', [
                'message' => '当前账号没有可用应用权限。',
                'requested' => '应用入口',
            ]);
        }

        if (count($availableApps) === 1) {
            return $this->redirect((string)$availableApps[0]['homeUrl']);
        }

        $this->layout = false;

        return $this->render('application', [
            'available_apps' => $availableApps,
        ]);
    }

    public function actionForbidden(): string
    {
        $this->layout = false;
        Yii::$app->response->statusCode = 403;

        return $this->render('forbidden', [
            'message' => '无权访问当前资源。',
            'requested' => trim((string)Yii::$app->request->get('route', '')),
        ]);
    }

    private function resolveErrorName(?Throwable $exception): string
    {
        if ($exception instanceof HttpException) {
            return $exception->statusCode . ' ' . $exception->getName();
        }

        return $exception === null ? 'Error' : 'Server Error';
    }

    private function resolveErrorMessage(?Throwable $exception): string
    {
        return $exception === null ? '请求处理失败。' : $exception->getMessage();
    }

    private function recordExceptionLog(?Throwable $exception): void
    {
        try {
            AppLogService::addExceptionLog($exception, 'home');
        } catch (Throwable $e) {
        }
    }

    private function currentStaffOrRedirect()
    {
        if (!Yii::$app->has('staffAuth')) {
            return $this->redirectLogin();
        }

        $staff = Yii::$app->staffAuth->getStaff();
        if (!$staff instanceof Staff) {
            return $this->redirectLogin();
        }

        return $staff;
    }

    private function redirectLogin(): Response
    {
        $redirect = (string)Yii::$app->request->url;
        if ($redirect === '') {
            $redirect = '/home/default/application';
        }

        return $this->redirect(['/home/user/login', 'redirect' => $redirect]);
    }

    private function applicationAccessService(): ApplicationAccessService
    {
        return new ApplicationAccessService();
    }
}
