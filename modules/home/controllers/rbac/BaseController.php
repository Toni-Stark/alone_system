<?php

namespace app\modules\home\controllers\rbac;

use app\common\components\StaffBaseController;
use app\common\helpers\rbac\RouteContextHelper;
use app\common\services\rbac\ModuleAdminContextResolver;
use Yii;
use yii\base\Action;
use yii\filters\VerbFilter;
use yii\helpers\Url;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class BaseController extends StaffBaseController
{
    private ?string $rbacModuleName = null;
    private array $rbacModuleContext = [];

    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['verbs'] = [
            'class' => VerbFilter::class,
            'actions' => $this->verbs(),
        ];

        return $behaviors;
    }

    public function beforeAction($action): bool
    {
        if (RouteContextHelper::isLegacyRbacPath(Yii::$app->request->pathInfo)) {
            throw new NotFoundHttpException('RBAC module context is required.');
        }

        $this->rbacModuleName = RouteContextHelper::requireModuleName(null, Yii::$app->request);
        $context = ModuleAdminContextResolver::resolve($this->rbacModuleName);
        if ($context === null) {
            throw new NotFoundHttpException('RBAC module context is not supported.');
        }

        $this->rbacModuleContext = $context;
        $this->layout = $this->rbacModuleContext['layout'] ?? '@app/views/layouts/module-admin';
        $this->exposeRbacContextToView();

        return parent::beforeAction($action);
    }

    protected function authModuleName(): string
    {
        return $this->rbacModuleName();
    }

    protected function verbs(): array
    {
        return [
            'save' => ['POST'],
            'create' => ['POST'],
            'update' => ['POST'],
            'delete' => ['POST'],
            'status' => ['POST'],
            'toggle-status' => ['POST'],
            'batch-delete' => ['POST'],
            'batch-status' => ['POST'],
        ];
    }

    protected function jsonSuccess(string $message = '操作成功', array $data = []): array
    {
        return $this->jsonResponse(true, $message, $data);
    }

    protected function jsonFailure(string $message = '操作失败', array $data = []): array
    {
        return $this->jsonResponse(false, $message, $data);
    }

    protected function flashSuccess(string $message = '操作成功'): void
    {
        Yii::$app->session->setFlash('success', $message);
    }

    protected function flashFailure(string $message = '操作失败'): void
    {
        Yii::$app->session->setFlash('error', $message);
    }

    protected function rbacRoute($route, array $params = []): array
    {
        if (is_array($route)) {
            $routeParams = $route;
            $routeName = array_shift($routeParams);
            $params = array_replace($routeParams, $params);
        } else {
            $routeName = $route;
        }

        return RouteContextHelper::rbacRoute(
            $this->normalizeControllerRoute((string)$routeName),
            $this->rbacModuleName(),
            $params
        );
    }

    protected function rbacUrl($route, array $params = [], $scheme = false): string
    {
        return Url::to($this->rbacRoute($route, $params), $scheme);
    }

    protected function redirectToRbac($route, array $params = [], int $statusCode = 302): Response
    {
        return $this->redirect($this->rbacRoute($route, $params), $statusCode);
    }

    protected function rbacModuleName(): string
    {
        return $this->rbacModuleName ?? RouteContextHelper::requireModuleName(null, Yii::$app->request);
    }

    protected function rbacModuleContext(): array
    {
        if ($this->rbacModuleContext === []) {
            $moduleName = $this->rbacModuleName();
            $context = ModuleAdminContextResolver::resolve($moduleName);
            if ($context === null) {
                throw new NotFoundHttpException('RBAC module context is not supported.');
            }

            $this->rbacModuleContext = $context;
        }

        return $this->rbacModuleContext;
    }

    private function jsonResponse(bool $success, string $message, array $data = []): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        return [
            'success' => $success,
            'message' => $message,
            'data' => $data,
        ];
    }

    private function exposeRbacContextToView(): void
    {
        $context = $this->rbacModuleContext();
        $view = $this->view;
        $moduleAdmin = $view->params['moduleAdmin'] ?? [];
        $moduleAdmin = array_replace($context, is_array($moduleAdmin) ? $moduleAdmin : []);

        $view->params['moduleAdmin'] = $moduleAdmin;
        $view->params['moduleAdminMenu'] = $moduleAdmin['menu'] ?? $moduleAdmin['menuItems'] ?? [];
        $view->params['moduleAdminBreadcrumbs'] = $moduleAdmin['breadcrumbs'] ?? [];
        $view->params['rbacRoute'] = fn($route, array $params = []): array => $this->rbacRoute($route, $params);
        $view->params['rbacUrl'] = fn($route, array $params = [], $scheme = false): string => $this->rbacUrl($route, $params, $scheme);
    }

    private function normalizeControllerRoute(string $route): string
    {
        $route = trim($route);

        if ($route === '') {
            $route = $this->action instanceof Action ? $this->action->id : 'index';
        }

        if (strpos($route, '/') === 0) {
            return $route;
        }

        if (strpos($route, '/') === false) {
            return '/' . trim($this->uniqueId . '/' . $route, '/');
        }

        return '/' . trim($this->module->uniqueId . '/' . $route, '/');
    }
}
