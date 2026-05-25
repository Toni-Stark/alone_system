<?php

namespace app\modules\home\controllers\rbac;

use app\common\helpers\rbac\RouteContextHelper;
use Yii;
use yii\base\Action;
use yii\filters\VerbFilter;
use yii\helpers\Url;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class BaseController extends Controller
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
        $context = RouteContextHelper::context($this->rbacModuleName);

        if ($context === null) {
            RouteContextHelper::requireModuleName($this->rbacModuleName, Yii::$app->request);
        }

        $this->rbacModuleContext = $this->normalizeContext($this->rbacModuleName, $context ?? []);
        $this->layout = $this->rbacModuleContext['layout'] ?? '@app/views/layouts/module-admin';
        $this->exposeRbacContextToView();

        return parent::beforeAction($action);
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
            $this->rbacModuleContext = $this->normalizeContext($moduleName, RouteContextHelper::context($moduleName) ?? []);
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

    private function normalizeContext(string $moduleName, array $context): array
    {
        $context['moduleName'] = $context['moduleName'] ?? $moduleName;
        $context['module_name'] = $context['module_name'] ?? $moduleName;

        return $context;
    }

    private function exposeRbacContextToView(): void
    {
        $context = $this->rbacModuleContext();
        $view = $this->view;
        $menu = $this->loadContextMenu($context);

        $view->params['rbacModuleName'] = $this->rbacModuleName();
        $view->params['rbacModuleContext'] = $context;
        $view->params['rbacContext'] = $context;
        $view->params['moduleAdminContext'] = $context;
        $moduleAdmin = $view->params['moduleAdmin'] ?? [];
        $view->params['moduleAdmin'] = array_replace($context, is_array($moduleAdmin) ? $moduleAdmin : []);
        $view->params['rbacRoute'] = fn($route, array $params = []): array => $this->rbacRoute($route, $params);
        $view->params['rbacUrl'] = fn($route, array $params = [], $scheme = false): string => $this->rbacUrl($route, $params, $scheme);

        if ($menu !== []) {
            $view->params['moduleAdminMenu'] = $this->withCurrentRbacModule($menu);
        }

        if (!empty($context['breadcrumbs']) && is_array($context['breadcrumbs'])) {
            $view->params['moduleAdminBreadcrumbs'] = $context['breadcrumbs'];
        }
    }

    private function loadContextMenu(array $context): array
    {
        $menuSource = $context['menu'] ?? $context['menuItems'] ?? null;

        if ($menuSource === null && !empty($context['menuConfig']) && is_string($context['menuConfig'])) {
            $menuConfigPath = Yii::getAlias($context['menuConfig'], false);
            if (is_string($menuConfigPath) && is_file($menuConfigPath)) {
                $menuSource = require $menuConfigPath;
            }
        }

        if (is_array($menuSource) && isset($menuSource['items']) && is_array($menuSource['items'])) {
            return $menuSource['items'];
        }

        return is_array($menuSource) ? $menuSource : [];
    }

    private function withCurrentRbacModule(array $items): array
    {
        foreach ($items as &$item) {
            if (!is_array($item)) {
                continue;
            }

            if (isset($item['route']) && $this->isRbacRoute($item['route'])) {
                $item['route'] = $this->rbacRoute($item['route']);
            }

            if (isset($item['url']) && is_array($item['url']) && $this->isRbacRoute($item['url'])) {
                $item['url'] = $this->rbacRoute($item['url']);
            }

            if (!empty($item['items']) && is_array($item['items'])) {
                $item['items'] = $this->withCurrentRbacModule($item['items']);
            }
        }
        unset($item);

        return $items;
    }

    private function isRbacRoute($route): bool
    {
        if (is_array($route)) {
            $route = reset($route);
        }

        return is_string($route) && strpos('/' . trim($route, '/'), '/home/rbac/') === 0;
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
