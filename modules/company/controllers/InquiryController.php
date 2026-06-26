<?php

namespace app\modules\company\controllers;

use app\common\components\StaffBaseController;
use app\common\models\applog\AppErrLogs;
use app\modules\company\models\Inquiry;
use app\modules\company\models\SiteSettings;
use Yii;
use yii\data\ActiveDataProvider;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class InquiryController extends StaffBaseController
{
    private const VALID_TRANSITIONS = [
        0 => [1],
        1 => [2, 3],
    ];

    protected function shouldCheckActionPermission(): bool
    {
        return $this->action === null || $this->action->id !== 'create';
    }

    public function beforeAction($action): bool
    {
        if ($action->id === 'create') {
            $this->enableCsrfValidation = false;
            return \yii\web\Controller::beforeAction($action);
        }
        return parent::beforeAction($action);
    }

    public function actionIndex(): string
    {
        $query = Inquiry::find();

        $name     = (string)Yii::$app->request->get('name', '');
        $email    = (string)Yii::$app->request->get('email', '');
        $whatsapp = (string)Yii::$app->request->get('whatsapp', '');
        $status   = Yii::$app->request->get('status', '');
        if ($name !== '') {
            $query->andWhere(['like', 'name', $name]);
        }
        if ($email !== '') {
            $query->andWhere(['like', 'email', $email]);
        }
        if ($whatsapp !== '') {
            $query->andWhere(['like', 'whatsapp', $whatsapp]);
        }
        if ($status !== '') {
            $query->andWhere(['status' => (int)$status]);
        }

        $dataProvider = new ActiveDataProvider([
            'query'      => $query->orderBy(['created_at' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);

        return $this->render('index', ['dataProvider' => $dataProvider]);
    }

    public function actionView(int $id)
    {
        $model = $this->findModel($id);

        if (Yii::$app->request->isPost) {
            $notes = (string)Yii::$app->request->post('notes', '');
            if ($notes !== '') {
                $prefix = '[' . date('Y-m-d H:i:s') . '] ';
                $existing = (string)($model->notes ?? '');
                $model->notes = ($existing !== '' ? $existing . "\n" : '') . $prefix . $notes;
                $model->updated_at = time();
                $model->save(false);
            }
            return $this->redirect(['view', 'id' => $id]);
        }

        return $this->render('view', ['model' => $model]);
    }

    public function actionData(int $id): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model  = $this->findModel($id);
        $waRaw  = (string)($model->whatsapp ?? '');
        $waNum  = preg_replace('/[^0-9+]/', '', $waRaw);
        return [
            'id'         => $model->id,
            'name'       => (string)$model->name,
            'email'      => (string)$model->email,
            'whatsapp'   => $waRaw,
            'wa_link'    => $waNum !== '' ? 'https://wa.me/' . $waNum : '',
            'country'    => (string)($model->country ?? ''),
            'product_id' => $model->product_id ?? null,
            'message'    => (string)$model->message,
            'notes'      => (string)($model->notes ?? ''),
            'status'     => (int)$model->status,
            'created_at' => date('Y-m-d H:i:s', (int)$model->created_at),
            'updated_at' => date('Y-m-d H:i:s', (int)$model->updated_at),
        ];
    }

    public function actionNoteAdd(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $id    = (int)Yii::$app->request->post('id', 0);
        $notes = (string)Yii::$app->request->post('notes', '');
        if ($notes === '') {
            return ['success' => false, 'message' => '备注内容不能为空'];
        }
        $model    = $this->findModel($id);
        $prefix   = '[' . date('Y-m-d H:i:s') . '] ';
        $existing = (string)($model->notes ?? '');
        $model->notes      = ($existing !== '' ? $existing . "\n" : '') . $prefix . $notes;
        $model->updated_at = time();
        $model->save(false);
        return ['success' => true, 'notes' => (string)$model->notes];
    }

    public function actionUpdateStatus(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $id        = (int)Yii::$app->request->post('id', 0);
        $newStatus = (int)Yii::$app->request->post('status', -1);

        $model         = $this->findModel($id);
        $currentStatus = (int)$model->status;

        $allowed = self::VALID_TRANSITIONS[$currentStatus] ?? [];
        if (!in_array($newStatus, $allowed, true)) {
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => 'Invalid status transition.'];
        }

        $model->status     = $newStatus;
        $model->updated_at = time();
        $model->save(false);

        return ['success' => true];
    }

    public function actionDelete()
    {
        $id    = (int)Yii::$app->request->post('id', 0);
        $model = $this->findModel($id);
        $model->delete();

        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return ['success' => true];
        }
        return $this->redirect(['index']);
    }

    public function actionCreate(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $ip       = (string)Yii::$app->request->userIP;
        $cacheKey = 'rate_limit_inquiry_' . $ip;
        $count    = (int)(Yii::$app->cache->get($cacheKey) ?: 0);

        if ($count >= 5) {
            Yii::$app->response->statusCode = 429;
            return ['success' => false, 'message' => 'Too many requests. Please try again later.'];
        }

        Yii::$app->cache->set($cacheKey, $count + 1, 60);

        $model             = new Inquiry();
        $model->name       = (string)Yii::$app->request->post('name', '');
        $model->email      = (string)Yii::$app->request->post('email', '');
        $model->whatsapp   = (string)Yii::$app->request->post('whatsapp', '');
        $model->country    = (string)Yii::$app->request->post('country', '');
        $model->message    = (string)Yii::$app->request->post('message', '');
        $productId         = Yii::$app->request->post('product_id');
        $model->product_id = ($productId !== null && $productId !== '') ? (int)$productId : null;
        $model->status     = 0;
        $model->created_at = time();
        $model->updated_at = time();

        if (!$model->validate()) {
            Yii::$app->response->statusCode = 422;
            $errors = [];
            foreach ($model->getErrors() as $msgs) {
                foreach ($msgs as $msg) {
                    $errors[] = $msg;
                }
            }
            return ['success' => false, 'message' => implode('; ', $errors)];
        }

        $model->save(false);

        try {
            $this->sendInquiryEmail($model);
        } catch (\Throwable $e) {
            $log              = new AppErrLogs();
            $log->app_name    = 'company';
            $log->request_uri = '/company/inquiry/create';
            $log->content     = 'Email send failed: ' . substr($e->getMessage(), 0, 4000);
            $log->ip          = $ip;
            $log->save(false);
        }

        return ['success' => true, 'message' => 'Your inquiry has been submitted.'];
    }

    private function sendInquiryEmail(Inquiry $inquiry): void
    {
        $setting = SiteSettings::find()->where(['group' => 'general', 'key' => 'contact_email'])->one();
        $contactEmail = $setting ? (string)$setting->value : '';

        if ($contactEmail === '') {
            return;
        }

        Yii::$app->mailer->compose()
            ->setTo($contactEmail)
            ->setSubject('New Inquiry from ' . $inquiry->name)
            ->setTextBody(
                "Name: {$inquiry->name}\nEmail: {$inquiry->email}\n" .
                "WhatsApp: {$inquiry->whatsapp}\nCountry: {$inquiry->country}\n" .
                "Message: {$inquiry->message}"
            )
            ->send();
    }

    private function findModel(int $id): Inquiry
    {
        $model = Inquiry::findOne($id);
        if ($model === null) {
            throw new NotFoundHttpException('Inquiry not found.');
        }
        return $model;
    }
}
