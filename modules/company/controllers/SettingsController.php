<?php

namespace app\modules\company\controllers;

use app\common\components\SiteSettings;
use app\common\components\StaffBaseController;
use app\modules\company\models\SiteSettings as SiteSettingsModel;
use Yii;

class SettingsController extends StaffBaseController
{
    private const GROUP_KEYS = [
        'contact'      => ['email', 'phone', 'whatsapp', 'wechat', 'address', 'map_link',
                           'social_facebook', 'social_instagram', 'social_youtube', 'social_linkedin'],
        'footer'       => ['copyright', 'icp', 'footer_links'],
        'notification' => ['inquiry_notify_email', 'inquiry_notify_enable'],
    ];

    public function actionContactFooter()
    {
        if (Yii::$app->request->isPost) {
            $contactData = (array)Yii::$app->request->post('contact', []);
            $footerData  = (array)Yii::$app->request->post('footer', []);

            if (isset($footerData['footer_links'])) {
                $error = $this->validateFooterLinks((string)$footerData['footer_links']);
                if ($error !== null) {
                    Yii::$app->session->setFlash('error', $error);
                    return $this->render('contact-footer', [
                        'contactSettings' => array_merge($this->loadGroup('contact'), $contactData),
                        'footerSettings'  => array_merge($this->loadGroup('footer'), $footerData),
                    ]);
                }
            }

            $this->saveGroup('contact', $contactData);
            $this->saveGroup('footer', $footerData);
            SiteSettings::clearGroup('contact');
            SiteSettings::clearGroup('footer');
            Yii::$app->session->setFlash('success', '保存成功');
            return $this->redirect(['contact-footer']);
        }

        return $this->render('contact-footer', [
            'contactSettings' => $this->loadGroup('contact'),
            'footerSettings'  => $this->loadGroup('footer'),
        ]);
    }

    public function actionContact()
    {
        $group = 'contact';

        if (Yii::$app->request->isPost) {
            $data = (array)Yii::$app->request->post('settings', []);
            $this->saveGroup($group, $data);
            SiteSettings::clearGroup($group);
            Yii::$app->session->setFlash('success', '保存成功');
            return $this->redirect(['contact']);
        }

        $settings = $this->loadGroup($group);
        return $this->render('contact', ['settings' => $settings]);
    }

    public function actionFooter()
    {
        $group = 'footer';

        if (Yii::$app->request->isPost) {
            $data = (array)Yii::$app->request->post('settings', []);

            if (isset($data['footer_links'])) {
                $error = $this->validateFooterLinks((string)$data['footer_links']);
                if ($error !== null) {
                    Yii::$app->session->setFlash('error', $error);
                    return $this->render('footer', ['settings' => $data, 'footerLinksError' => $error]);
                }
            }

            $this->saveGroup($group, $data);
            SiteSettings::clearGroup($group);
            Yii::$app->session->setFlash('success', '保存成功');
            return $this->redirect(['footer']);
        }

        $settings = $this->loadGroup($group);
        return $this->render('footer', ['settings' => $settings]);
    }

    public function actionNotification()
    {
        $group = 'notification';

        if (Yii::$app->request->isPost) {
            $data = (array)Yii::$app->request->post('settings', []);
            $this->saveGroup($group, $data);
            SiteSettings::clearGroup($group);
            Yii::$app->session->setFlash('success', '保存成功');
            return $this->redirect(['notification']);
        }

        $settings = $this->loadGroup($group);
        return $this->render('notification', ['settings' => $settings]);
    }

    private function loadGroup(string $group): array
    {
        $keys = self::GROUP_KEYS[$group] ?? [];
        $settings = [];
        foreach ($keys as $key) {
            $settings[$key] = SiteSettings::get($group . '.' . $key, '');
        }
        return $settings;
    }

    private function saveGroup(string $group, array $data): void
    {
        $now = date('Y-m-d H:i:s');
        foreach ($data as $key => $value) {
            $model = SiteSettingsModel::findOne(['group' => $group, 'key' => (string)$key]);
            if ($model === null) {
                $model = new SiteSettingsModel();
                $model->group = $group;
                $model->key = (string)$key;
                $model->created_at = $now;
            }
            $model->value = (string)$value;
            $model->updated_at = $now;
            $model->save(false);
        }
    }

    private function validateFooterLinks(string $json): ?string
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return 'footer_links 格式错误，必须是合法的 JSON 数组';
        }
        if (count($decoded) > 10) {
            return 'footer_links 最多允许 10 条';
        }
        foreach ($decoded as $item) {
            if (!is_array($item)
                || !isset($item['label']) || trim((string)$item['label']) === ''
                || !isset($item['url'])   || trim((string)$item['url'])   === ''
            ) {
                return 'footer_links 每项必须包含非空的 label 和 url';
            }
        }
        return null;
    }
}
