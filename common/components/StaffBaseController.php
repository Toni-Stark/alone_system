<?php

namespace app\common\components;

use app\common\services\applog\AppLogService;
use app\common\services\auth\StaffIdentity;
use app\common\services\rbac\ModuleAdminContextResolver;
use app\common\services\rbac\RbacService;
use Yii;
use yii\web\Controller;
use yii\web\Response;

class StaffBaseController extends Controller
{
    private const CODE_UNAUTHENTICATED = 'UNAUTHENTICATED';
    private const CODE_PERMISSION_DENIED = 'PERMISSION_DENIED';
    private const LOGIN_PATH = '/home/user/login';

    public function beforeAction($action): bool
    {
        if ($this->isPublicAuthRoute()) {
            return parent::beforeAction($action);
        }

        $identity = $this->currentStaffIdentity();
        if ($identity === null) {
            return $this->denyUnauthenticated();
        }

        $requiredAppId = $this->requiredAppId();
        if (!$this->canAccessRequiredApp($identity, $requiredAppId)) {
            return $this->denyPermission();
        }

        if (!$this->canAccessCurrentAction($identity, $requiredAppId)) {
            return $this->denyPermission();
        }

        $this->exposeModuleContextToView();

        $parentAllowed = parent::beforeAction($action);
        if ($parentAllowed) {
            AppLogService::addStaffAccessLog($identity, $requiredAppId);
        }

        return $parentAllowed;
    }

    protected function authModuleName(): string
    {
        return trim((string)($this->module ? $this->module->id : ''), '/');
    }

    protected function shouldCheckActionPermission(): bool
    {
        return true;
    }

    private function currentStaffIdentity(): ?StaffIdentity
    {
        if (!Yii::$app->has('staffAuth')) {
            return null;
        }

        return Yii::$app->staffAuth->getIdentity();
    }

    private function requiredAppId(): int
    {
        $moduleName = $this->authModuleName();
        if ($moduleName === '') {
            return 0;
        }

        foreach ((array)(Yii::$app->params['applications'] ?? []) as $key => $config) {
            if (!is_array($config)) {
                continue;
            }

            $appId = (int)($config['app_id'] ?? (is_numeric($key) ? $key : 0));
            $module = trim((string)($config['module'] ?? ''), '/');
            if ($appId > 0 && $module === $moduleName) {
                return $appId;
            }
        }

        return 0;
    }

    private function canAccessCurrentAction(StaffIdentity $identity, int $requiredAppId): bool
    {
        if (!$this->shouldCheckActionPermission()) {
            return true;
        }

        if ($this->canBypassCurrentActionPermission($identity, $requiredAppId)) {
            return true;
        }

        $permissionRoute = $this->permissionRoute();
        if ($permissionRoute === '') {
            return false;
        }

        $rbac = new RbacService();

        return $rbac->canAccess([
            'uid' => $identity->uid,
            'merchant_id' => $identity->merchant_id,
            'current_app_id' => $requiredAppId,
            'staff_type' => $identity->getStaffType(),
        ], $permissionRoute, $requiredAppId);
    }

    private function canAccessRequiredApp(StaffIdentity $identity, int $requiredAppId): bool
    {
        if ($requiredAppId <= 0 || !Yii::$app->staffAuth->canAccessApp($requiredAppId)) {
            return false;
        }

        $staff = Yii::$app->staffAuth->getCurrentStaff();
        if ($staff === null || !$staff->hasAuthorizedApp($requiredAppId)) {
            return false;
        }

        return $identity->hasApp($requiredAppId);
    }

    private function canBypassCurrentActionPermission(StaffIdentity $identity, int $requiredAppId): bool
    {
        return $requiredAppId > 0
            && $identity->hasApp($requiredAppId)
            && $identity->isSuperAdmin();
    }

    private function permissionRoute(): string
    {
        $route = trim((string)$this->getRoute(), '/');
        if ($route !== '') {
            return $this->normalizeRbacPermissionRoute($route);
        }

        return $this->normalizeRbacPermissionRoute(trim(Yii::$app->request->pathInfo, '/'));
    }

    private function normalizeRbacPermissionRoute(string $route): string
    {
        if (preg_match('#^home/[^/]+/rbac/(.+)$#', $route, $matches) === 1) {
            return 'home/rbac/' . trim((string)$matches[1], '/');
        }

        return trim($route, '/');
    }

    private function isPublicAuthRoute(): bool
    {
        $route = trim((string)$this->getRoute(), '/');
        $path = trim(Yii::$app->request->pathInfo, '/');
        $publicRoutes = [
            'home/user/login',
            'home/user/captcha',
            'home/user/logout',
            'home/default/error',
            'home/default/forbidden',
        ];

        return in_array($route, $publicRoutes, true) || in_array($path, $publicRoutes, true);
    }

    private function denyUnauthenticated(): bool
    {
        if ($this->expectsJsonResponse()) {
            return $this->jsonError(self::CODE_UNAUTHENTICATED, '登录已失效，请重新登录');
        }

        $this->redirect($this->loginUrl());

        return false;
    }

    private function denyPermission(): bool
    {
        if ($this->expectsJsonResponse()) {
            return $this->jsonError(self::CODE_PERMISSION_DENIED, '无权访问当前资源');
        }

        $this->redirect(['/home/default/forbidden']);

        return false;
    }

    private function jsonError(string $code, string $message): bool
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        Yii::$app->response->data = [
            'success' => false,
            'code' => $code,
            'message' => $message,
            'data' => [],
        ];

        return false;
    }

    private function loginUrl(): string
    {
        return self::LOGIN_PATH . '?redirect=' . rawurlencode($this->currentRequestUrl());
    }

    private function currentRequestUrl(): string
    {
        $url = (string)Yii::$app->request->url;

        return $url !== '' ? $url : '/';
    }

    private function expectsJsonResponse(): bool
    {
        $request = Yii::$app->request;
        $accept = strtolower((string)$request->headers->get('Accept', ''));

        return $request->isAjax
            || stripos((string)$request->contentType, 'application/json') !== false
            || strpos($accept, 'application/json') !== false
            || strpos(trim($request->pathInfo, '/'), 'api/') === 0;
    }

    private function exposeModuleContextToView(): void
    {
        $moduleName = $this->authModuleName();
        if ($moduleName === '') {
            return;
        }

        $context = ModuleAdminContextResolver::resolve($moduleName);
        if ($context === null) {
            return;
        }

        $this->layout = $context['layout'] ?? $this->layout;
        $this->view->params['moduleAdmin'] = array_replace(
            $context,
            is_array($this->view->params['moduleAdmin'] ?? null) ? $this->view->params['moduleAdmin'] : []
        );
        $this->view->params['moduleAdminMenu'] = $this->view->params['moduleAdminMenu'] ?? ($context['menu'] ?? []);
        $this->view->params['moduleAdminBreadcrumbs'] = $this->view->params['moduleAdminBreadcrumbs'] ?? ($context['breadcrumbs'] ?? []);
    }
}
