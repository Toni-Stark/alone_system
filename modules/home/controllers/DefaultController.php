<?php

namespace app\modules\home\controllers;

use app\common\models\rbac\Staff;
use app\common\services\auth\ApplicationAccessService;
use Throwable;
use Yii;
use yii\web\Controller;
use yii\web\HttpException;
use yii\web\Response;

class DefaultController extends Controller
{
    public function actionIndex(): string
    {
        return $this->render('index');
    }

    public function actionError(): string
    {
        $exception = Yii::$app->errorHandler->exception;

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
        if (count($availableApps) !== 1) {
            $this->layout = false;
        }

        if ($availableApps === []) {
            Yii::$app->response->statusCode = 403;

            return $this->render('forbidden', [
                'message' => '当前账号没有可用应用权限。',
                'requested' => '应用入口',
            ]);
        }

        if (count($availableApps) === 1) {
            return $this->redirect((string)$availableApps[0]['homeUrl']);
        }

        return $this->render('application', [
            'available_apps' => $availableApps,
        ]);
    }

    public function actionSwitchApplication(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $request = Yii::$app->request;

        if (!$request->getIsPost()) {
            Yii::$app->response->statusCode = 405;

            return $this->jsonFailure('METHOD_NOT_ALLOWED', '请使用 POST 请求切换应用。');
        }

        if (!Yii::$app->has('staffAuth')) {
            Yii::$app->response->statusCode = 401;

            return $this->jsonFailure('UNAUTHENTICATED', '请先登录。');
        }

        $staff = Yii::$app->staffAuth->getStaff();
        if (!$staff instanceof Staff) {
            Yii::$app->response->statusCode = 401;

            return $this->jsonFailure('UNAUTHENTICATED', '请先登录。');
        }

        $params = $this->requestBodyParams();
        $appId = (int)($params['app_id'] ?? 0);
        if ($appId <= 0) {
            Yii::$app->response->statusCode = 403;

            return $this->jsonFailure('APP_FORBIDDEN', '无权访问该应用。');
        }

        $app = $this->applicationAccessService()->getApp($staff, $appId);
        if ($app === null) {
            Yii::$app->response->statusCode = 403;

            return $this->jsonFailure('APP_FORBIDDEN', '无权访问该应用。');
        }

        return Yii::$app->staffAuth->switchApplication($appId, (bool)($params['remember'] ?? false));
    }

    public function actionForbidden(): string
    {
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

    private function requestBodyParams(): array
    {
        $request = Yii::$app->request;
        $params = $request->post();

        if ($params !== [] || stripos((string)$request->contentType, 'application/json') === false) {
            return is_array($params) ? $params : [];
        }

        $decoded = json_decode((string)$request->rawBody, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function jsonFailure(string $code, string $message): array
    {
        return [
            'success' => false,
            'code' => $code,
            'message' => $message,
            'data' => [],
        ];
    }

    private function applicationAccessService(): ApplicationAccessService
    {
        return new ApplicationAccessService();
    }
}
