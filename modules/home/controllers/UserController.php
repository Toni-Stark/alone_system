<?php

namespace app\modules\home\controllers;

use app\common\models\rbac\Staff;
use app\common\services\auth\CaptchaService;
use app\common\services\auth\StaffOauthBindService;
use app\common\services\auth\WechatOpenClient;
use app\common\services\auth\WechatOpenIdentity;
use app\common\services\auth\WechatOpenLoginConfig;
use app\common\services\auth\WechatOpenStateService;
use app\common\services\rbac\ModuleAdminContextResolver;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;

class UserController extends Controller
{
    public $layout = false;

    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'wechat-open-unbind' => ['POST'],
                ],
            ],
        ];
    }

    public function actionLogin()
    {
        $request = Yii::$app->request;

        if ($request->getIsPost()) {
            Yii::$app->response->format = Response::FORMAT_JSON;

            return Yii::$app->staffAuth->login(
                (string)$request->post('username', ''),
                (string)$request->post('password', ''),
                (string)$request->post('captcha', ''),
                (bool)$request->post('remember', false)
            );
        }

        return $this->render('login', [
            'loginUrl' => ['/home/user/login'],
            'captchaUrl' => ['/home/user/captcha'],
            'wechatOpenAvailable' => WechatOpenLoginConfig::fromAppParams()->isAvailable(WechatOpenLoginConfig::SCENE_LOGIN),
            'wechatOpenConfigUrl' => ['/home/user/wechat-open-config'],
            'loginError' => (string)Yii::$app->session->getFlash('login_error', ''),
            'loginErrorCode' => (string)Yii::$app->session->getFlash('login_error_code', ''),
        ]);
    }

    public function actionWechatOpenConfig(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $config = WechatOpenLoginConfig::fromAppParams();
        if (!$config->isAvailable(WechatOpenLoginConfig::SCENE_LOGIN)) {
            return [
                'success' => false,
                'code' => 'WECHAT_OPEN_UNAVAILABLE',
                'message' => '微信扫码登录暂不可用。',
                'data' => [],
            ];
        }

        $state = (new WechatOpenStateService())->createLoginState(
            (string)Yii::$app->request->get('redirect', '')
        );
        if ($state === '') {
            return [
                'success' => false,
                'code' => 'WECHAT_OPEN_UNAVAILABLE',
                'message' => '微信扫码登录暂不可用。',
                'data' => [],
            ];
        }

        return $config->toWxLoginConfig(WechatOpenLoginConfig::SCENE_LOGIN, $state);
    }

    public function actionWechatOpenCallback(): Response
    {
        $request = Yii::$app->request;
        $code = trim((string)$request->get('code', ''));
        $state = trim((string)$request->get('state', ''));

        if ($code === '') {
            return $this->wechatOpenLoginFailed('WECHAT_OPEN_CODE_REQUIRED', '微信扫码登录失败，请重新扫码。');
        }

        $stateResult = (new WechatOpenStateService())->consumeLoginState($state);
        if (!$stateResult['success']) {
            return $this->wechatOpenLoginFailed(
                (string)$stateResult['code'],
                (string)$stateResult['message']
            );
        }

        $identityResult = (new WechatOpenClient())->exchangeCode($code, WechatOpenLoginConfig::SCENE_LOGIN);
        if (!$identityResult['success']) {
            return $this->wechatOpenLoginFailed(
                (string)$identityResult['code'],
                (string)$identityResult['message']
            );
        }

        $identity = $identityResult['data']['identity'] ?? null;
        if (!$identity instanceof WechatOpenIdentity) {
            return $this->wechatOpenLoginFailed('WECHAT_OPEN_IDENTITY_INVALID', '微信身份不可用，请联系管理员。');
        }

        $staffResult = (new StaffOauthBindService())->findWechatOpenStaff(
            $identity->getOpenid(),
            $identity->getUnionid()
        );
        if (!$staffResult['success']) {
            return $this->wechatOpenLoginFailed(
                (string)$staffResult['code'],
                $this->wechatOpenLoginMessage((string)$staffResult['code'], (string)$staffResult['message'])
            );
        }

        $staff = $staffResult['data']['staff'] ?? null;
        if ($staff === null) {
            return $this->wechatOpenLoginFailed('STAFF_DISABLED', '账号已禁用。');
        }

        $loginResult = Yii::$app->staffAuth->loginResolvedStaff($staff, false, null);
        if (!$loginResult['success']) {
            return $this->wechatOpenLoginFailed(
                (string)$loginResult['code'],
                (string)$loginResult['message']
            );
        }

        $redirectUrl = (string)($loginResult['data']['redirect_url'] ?? '');

        return $this->redirect($redirectUrl !== '' ? $redirectUrl : ['/home/default/application']);
    }

    public function actionProfile()
    {
        $staff = $this->currentStaff();
        if (!$staff instanceof Staff) {
            return $this->redirect(['/home/user/login', 'redirect' => Yii::$app->request->url]);
        }

        $this->exposeCurrentModuleContextToView();
        $this->layout = '@app/views/layouts/module-admin';

        $bindStatusResult = (new StaffOauthBindService())->getWechatOpenBindStatus($staff);
        $bindStatus = $bindStatusResult['success'] ? (array)$bindStatusResult['data'] : [
            'bound' => false,
            'masked_openid' => '',
            'masked_unionid' => '',
        ];

        return $this->render('profile', [
            'staff' => $staff,
            'identity' => Yii::$app->staffAuth->getIdentity(),
            'bindStatus' => $bindStatus,
            'wechatOpenAvailable' => WechatOpenLoginConfig::fromAppParams()->isAvailable(WechatOpenLoginConfig::SCENE_BIND),
            'wechatOpenBindConfigUrl' => ['/home/user/wechat-open-bind-config'],
            'wechatOpenUnbindUrl' => ['/home/user/wechat-open-unbind'],
        ]);
    }

    public function actionWechatOpenBindConfig(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $staff = $this->currentStaff();
        if (!$staff instanceof Staff) {
            Yii::$app->response->statusCode = 401;

            return [
                'success' => false,
                'code' => 'UNAUTHENTICATED',
                'message' => '请先登录。',
                'data' => [],
            ];
        }

        $config = WechatOpenLoginConfig::fromAppParams();
        if (!$config->isAvailable(WechatOpenLoginConfig::SCENE_BIND)) {
            return [
                'success' => false,
                'code' => 'WECHAT_OPEN_UNAVAILABLE',
                'message' => '微信扫码登录暂不可用。',
                'data' => [],
            ];
        }

        $state = (new WechatOpenStateService())->createBindState((int)$staff->uid, (int)$staff->merchant_id);
        if ($state === '') {
            return [
                'success' => false,
                'code' => 'WECHAT_OPEN_UNAVAILABLE',
                'message' => '微信扫码登录暂不可用。',
                'data' => [],
            ];
        }

        return $config->toWxLoginConfig(WechatOpenLoginConfig::SCENE_BIND, $state);
    }

    public function actionWechatOpenBindCallback(): Response
    {
        $staff = $this->currentStaff();
        if (!$staff instanceof Staff) {
            return $this->redirect(['/home/user/login', 'redirect' => Yii::$app->request->url]);
        }

        $config = WechatOpenLoginConfig::fromAppParams();
        if (!$config->isAvailable(WechatOpenLoginConfig::SCENE_BIND)) {
            return $this->wechatOpenBindFailed('WECHAT_OPEN_UNAVAILABLE', '微信扫码登录暂不可用。');
        }

        $request = Yii::$app->request;
        $code = trim((string)$request->get('code', ''));
        $state = trim((string)$request->get('state', ''));

        if ($code === '') {
            return $this->wechatOpenBindFailed('WECHAT_OPEN_CODE_REQUIRED', '微信绑定失败，请重新扫码。');
        }

        $stateResult = (new WechatOpenStateService())->consumeBindState(
            $state,
            (int)$staff->uid,
            (int)$staff->merchant_id
        );
        if (!$stateResult['success']) {
            return $this->wechatOpenBindFailed(
                (string)$stateResult['code'],
                (string)$stateResult['message']
            );
        }

        $identityResult = (new WechatOpenClient())->exchangeCode($code, WechatOpenLoginConfig::SCENE_BIND);
        if (!$identityResult['success']) {
            return $this->wechatOpenBindFailed(
                (string)$identityResult['code'],
                $this->wechatOpenBindMessage((string)$identityResult['code'], (string)$identityResult['message'])
            );
        }

        $identity = $identityResult['data']['identity'] ?? null;
        if (!$identity instanceof WechatOpenIdentity) {
            return $this->wechatOpenBindFailed('WECHAT_OPEN_IDENTITY_INVALID', '微信身份不可用，请联系管理员。');
        }

        $bindResult = (new StaffOauthBindService())->bindWechatOpen(
            $staff,
            $identity->getOpenid(),
            $identity->getUnionid()
        );
        if (!$bindResult['success']) {
            return $this->wechatOpenBindFailed(
                (string)$bindResult['code'],
                $this->wechatOpenBindMessage((string)$bindResult['code'], (string)$bindResult['message'])
            );
        }

        Yii::$app->session->setFlash('success', $this->wechatOpenBindMessage(
            (string)$bindResult['code'],
            (string)$bindResult['message']
        ));

        return $this->redirect(['/home/user/profile']);
    }

    public function actionWechatOpenUnbind()
    {
        $staff = $this->currentStaff();
        if (!$staff instanceof Staff) {
            return $this->wechatOpenUnbindResult(false, 'UNAUTHENTICATED', '请先登录。');
        }

        if (!WechatOpenLoginConfig::fromAppParams()->isAvailable(WechatOpenLoginConfig::SCENE_BIND)) {
            return $this->wechatOpenUnbindResult(false, 'WECHAT_OPEN_UNAVAILABLE', '微信扫码登录暂不可用。');
        }

        $result = (new StaffOauthBindService())->unbindWechatOpen($staff);

        return $this->wechatOpenUnbindResult(
            (bool)$result['success'],
            (string)$result['code'],
            $this->wechatOpenBindMessage((string)$result['code'], (string)$result['message']),
            (array)($result['data'] ?? [])
        );
    }

    public function actionCaptcha(): string
    {
        return (new CaptchaService())->generateResponse(Yii::$app->response);
    }

    public function actionLogout(): Response
    {
        Yii::$app->staffAuth->logout();

        return $this->redirect(['/home/user/login']);
    }

    private function currentStaff(): ?Staff
    {
        if (!Yii::$app->has('staffAuth')) {
            return null;
        }

        $staff = Yii::$app->staffAuth->getCurrentStaff();

        return $staff instanceof Staff ? $staff : null;
    }

    private function exposeCurrentModuleContextToView(): void
    {
        $identity = Yii::$app->staffAuth->getIdentity();
        $moduleName = '';
        $currentAppId = (int)($identity->current_app_id ?? 0);

        foreach ((array)($identity->available_apps ?? []) as $app) {
            if (!is_array($app)) {
                continue;
            }

            if ($currentAppId > 0 && (int)($app['app_id'] ?? 0) !== $currentAppId) {
                continue;
            }

            $moduleName = trim((string)($app['module'] ?? ''));
            if ($moduleName !== '') {
                break;
            }
        }

        if ($moduleName === '') {
            foreach ((array)($identity->available_apps ?? []) as $app) {
                if (is_array($app)) {
                    $moduleName = trim((string)($app['module'] ?? ''));
                    if ($moduleName !== '') {
                        break;
                    }
                }
            }
        }

        $context = ModuleAdminContextResolver::resolve($moduleName);
        if ($context === null) {
            return;
        }

        $this->view->params['moduleAdmin'] = array_replace(
            $context,
            is_array($this->view->params['moduleAdmin'] ?? null) ? $this->view->params['moduleAdmin'] : []
        );
        $this->view->params['moduleAdminMenu'] = $this->view->params['moduleAdminMenu'] ?? ($context['menu'] ?? []);
        $this->view->params['moduleAdminBreadcrumbs'] = [
            [
                'label' => $context['homeLabel'] ?? $context['label'] ?? '首页',
                'url' => $context['defaultRoute'] ?? ['/home/default/application'],
            ],
            [
                'label' => '个人资料',
            ],
        ];
    }

    private function wechatOpenLoginFailed(string $code, string $message): Response
    {
        Yii::$app->staffAuth->logout();
        Yii::$app->session->setFlash('login_error_code', $code);
        Yii::$app->session->setFlash('login_error', $this->wechatOpenLoginMessage($code, $message));

        Yii::warning([
            'event' => 'wechat_open_login_failed',
            'code' => $code,
        ], __METHOD__);

        return $this->redirect(['/home/user/login']);
    }

    private function wechatOpenBindFailed(string $code, string $message): Response
    {
        Yii::$app->session->setFlash('error', $this->wechatOpenBindMessage($code, $message));

        Yii::warning([
            'event' => 'wechat_open_bind_failed',
            'code' => $code,
        ], __METHOD__);

        return $this->redirect(['/home/user/profile']);
    }

    private function wechatOpenUnbindResult(bool $success, string $code, string $message, array $data = [])
    {
        if ($this->expectsJsonResponse()) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            if (!$success && $code === 'UNAUTHENTICATED') {
                Yii::$app->response->statusCode = 401;
            }

            return [
                'success' => $success,
                'code' => $code,
                'message' => $message,
                'data' => $data,
            ];
        }

        Yii::$app->session->setFlash($success ? 'success' : 'error', $message);

        return $this->redirect(['/home/user/profile']);
    }

    private function expectsJsonResponse(): bool
    {
        $request = Yii::$app->request;
        $accept = strtolower((string)$request->headers->get('Accept', ''));

        return $request->isAjax
            || stripos((string)$request->contentType, 'application/json') !== false
            || strpos($accept, 'application/json') !== false;
    }

    private function wechatOpenLoginMessage(string $code, string $fallback): string
    {
        $messages = [
            'WECHAT_OPEN_UNAVAILABLE' => '微信扫码登录暂不可用。',
            'WECHAT_OPEN_CODE_REQUIRED' => '微信扫码登录失败，请重新扫码。',
            'WECHAT_OPEN_STATE_INVALID' => '微信扫码状态无效或已过期。',
            'WECHAT_OPEN_API_FAILED' => '微信扫码登录失败，请重新扫码。',
            'WECHAT_OPEN_IDENTITY_INVALID' => '微信身份不可用，请联系管理员。',
            'WECHAT_OPEN_BIND_NOT_FOUND' => '微信扫码登录未绑定员工账号。',
            'WECHAT_OPEN_BIND_DUPLICATED' => '微信绑定关系异常，请联系管理员。',
            'STAFF_DISABLED' => '账号已禁用。',
            'APP_FORBIDDEN' => '当前账号没有可用应用权限。',
        ];

        return $messages[$code] ?? ($fallback !== '' ? $fallback : '微信扫码登录失败，请重新扫码。');
    }

    private function wechatOpenBindMessage(string $code, string $fallback): string
    {
        $messages = [
            'OK' => '微信扫码登录绑定成功。',
            'WECHAT_OPEN_ALREADY_BOUND_SELF' => '微信扫码登录已绑定。',
            'WECHAT_OPEN_UNAVAILABLE' => '微信扫码登录暂不可用。',
            'WECHAT_OPEN_DISABLED' => '微信扫码登录暂不可用。',
            'WECHAT_OPEN_CODE_REQUIRED' => '微信绑定失败，请重新扫码。',
            'WECHAT_OPEN_STATE_INVALID' => '微信扫码状态无效或已过期。',
            'WECHAT_OPEN_API_FAILED' => '微信绑定失败，请重新扫码。',
            'WECHAT_OPEN_IDENTITY_INVALID' => '微信身份不可用，请联系管理员。',
            'WECHAT_OPEN_BOUND_OTHER_IDENTITY' => '当前账号已绑定其他微信，请先解绑。',
            'WECHAT_OPEN_BOUND_BY_OTHER_STAFF' => '该微信已绑定其他账号。',
            'WECHAT_OPEN_BIND_DUPLICATED' => '微信绑定关系异常，请联系管理员。',
            'WECHAT_OPEN_BIND_SAVE_FAILED' => '微信绑定失败，请稍后重试。',
            'WECHAT_OPEN_UNBIND_SAVE_FAILED' => '微信解绑失败，请稍后重试。',
            'UNAUTHENTICATED' => '请先登录。',
        ];

        return $messages[$code] ?? ($fallback !== '' ? $fallback : '微信操作失败，请稍后重试。');
    }
}
