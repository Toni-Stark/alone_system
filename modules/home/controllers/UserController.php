<?php

namespace app\modules\home\controllers;

use app\common\services\auth\CaptchaService;
use app\common\services\auth\StaffOauthBindService;
use app\common\services\auth\WechatOpenClient;
use app\common\services\auth\WechatOpenIdentity;
use app\common\services\auth\WechatOpenLoginConfig;
use app\common\services\auth\WechatOpenStateService;
use Yii;
use yii\web\Controller;
use yii\web\Response;

class UserController extends Controller
{
    public $layout = false;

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

    public function actionCaptcha(): string
    {
        return (new CaptchaService())->generateResponse(Yii::$app->response);
    }

    public function actionLogout(): Response
    {
        Yii::$app->staffAuth->logout();

        return $this->redirect(['/home/user/login']);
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
}
