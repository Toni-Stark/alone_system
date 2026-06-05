<?php

namespace app\common\components;

use app\modules\icp\controllers\BaseController as IcpBaseController;
use Yii;
use yii\base\BootstrapInterface;
use yii\base\Event;
use yii\web\Application;
use yii\web\Response;

class GlobalLoginGuard implements BootstrapInterface
{
    public array $publicRoutes = [
        'home/user/login',
        'home/user/captcha',
        'home/user/logout',
        'home/default/error',
    ];

    public array $publicPrefixes = [];

    public array $jsonPublicRoutes = [];

    public string $loginRoute = 'home/user/login';

    public function bootstrap($app): void
    {
        if (!$app instanceof Application) {
            return;
        }

        $app->on(Application::EVENT_BEFORE_REQUEST, function (Event $event) use ($app): void {
            $this->guard($app);
        });
    }

    private function guard(Application $app): void
    {
        if ($this->isPublicRequest($app)) {
            return;
        }

        if ($app->has('staffAuth') && $app->staffAuth->getIdentity() !== null) {
            return;
        }

        if ($this->expectsJsonResponse($app)) {
            $app->response->statusCode = 401;
            $app->response->format = Response::FORMAT_JSON;
            $app->response->data = [
                'success' => false,
                'code' => 'UNAUTHENTICATED',
                'message' => '请先登录。',
                'data' => [],
            ];
            $app->response->send();
            $app->end();
        }

        $app->response->redirect($this->loginUrl($app));
        $app->response->send();
        $app->end();
    }

    private function isPublicRequest(Application $app): bool
    {
        $path = trim((string)$app->request->pathInfo, '/');
        $route = $this->resolveRoute($app);
        $publicRoutes = array_map(static fn($item): string => trim((string)$item, '/'), $this->publicRoutes);

        if (in_array($path, $publicRoutes, true) || in_array($route, $publicRoutes, true)) {
            return true;
        }

        if ($this->isJsonPublicRoute($path, $route)) {
            return true;
        }

        foreach ($this->publicPrefixes as $prefix) {
            $prefix = trim((string)$prefix, '/');
            if ($prefix !== '' && ($path === $prefix || strpos($path, $prefix . '/') === 0)) {
                return true;
            }
        }

        return false;
    }

    private function isJsonPublicRoute(string $path, string $route): bool
    {
        $jsonPublicRoutes = array_merge($this->jsonPublicRoutes, IcpBaseController::jsonPublicRoutes());
        $jsonPublicRoutes = array_map(static fn($item): string => trim((string)$item, '/'), $jsonPublicRoutes);

        return in_array($path, $jsonPublicRoutes, true) || in_array($route, $jsonPublicRoutes, true);
    }

    private function resolveRoute(Application $app): string
    {
        try {
            $parsed = $app->urlManager->parseRequest($app->request);
        } catch (\Throwable $e) {
            return trim((string)$app->request->pathInfo, '/');
        }

        return is_array($parsed) ? trim((string)($parsed[0] ?? ''), '/') : '';
    }

    private function expectsJsonResponse(Application $app): bool
    {
        $request = $app->request;
        $accept = strtolower((string)$request->headers->get('Accept', ''));

        return $request->isAjax
            || stripos((string)$request->contentType, 'application/json') !== false
            || strpos($accept, 'application/json') !== false
            || $this->isJsonPublicRoute(trim((string)$request->pathInfo, '/'), $this->resolveRoute($app))
            || strpos(trim((string)$request->pathInfo, '/'), 'api/') === 0;
    }

    private function loginUrl(Application $app): array
    {
        $redirect = (string)$app->request->url;
        if ($redirect === '' || trim($redirect, '/') === $this->loginRoute) {
            return ['/' . trim($this->loginRoute, '/')];
        }

        return ['/' . trim($this->loginRoute, '/'), 'redirect' => $redirect];
    }
}
