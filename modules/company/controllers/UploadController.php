<?php

namespace app\modules\company\controllers;

use app\common\components\StaffBaseController;
use Yii;
use yii\web\Response;
use yii\web\UploadedFile;

class UploadController extends StaffBaseController
{
    private const ALLOWED_MIME  = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    private const MAX_SIZE      = 5 * 1024 * 1024; // 5MB
    private const MAX_GALLERY   = 10;

    public function beforeAction($action): bool
    {
        if ($action->id === 'image') {
            $this->enableCsrfValidation = false;
        }
        return parent::beforeAction($action);
    }

    public function actionImage(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $type = (string)Yii::$app->request->post('type', 'cover');
        if (!in_array($type, ['cover', 'gallery'], true)) {
            $type = 'cover';
        }

        $file = UploadedFile::getInstanceByName('file');
        if ($file === null) {
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => '未选择文件'];
        }

        if ($file->size > self::MAX_SIZE) {
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => '文件不能超过 5MB'];
        }

        // Check HTTP Content-Type
        $contentType = strtolower(trim((string)$file->type));
        if (!in_array($contentType, self::ALLOWED_MIME, true)) {
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => '不支持的文件类型（Content-Type 校验失败）'];
        }

        // Check magic bytes via finfo_file()
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $realMime = finfo_file($finfo, $file->tempName);
        finfo_close($finfo);

        if ($realMime === false || !in_array($realMime, self::ALLOWED_MIME, true)) {
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => '不支持的文件类型（Magic Bytes 校验失败）'];
        }

        $ext      = strtolower($file->extension ?: 'jpg');
        $filename = uniqid('img_', true) . '.' . $ext;

        $subDir    = ($type === 'gallery') ? 'gallery' : 'covers';
        $uploadDir = Yii::getAlias('@webroot') . '/uploads/products/' . $subDir . '/';

        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            Yii::$app->response->statusCode = 500;
            return ['success' => false, 'message' => '上传目录创建失败'];
        }

        if (!$file->saveAs($uploadDir . $filename)) {
            Yii::$app->response->statusCode = 500;
            return ['success' => false, 'message' => '文件保存失败'];
        }

        $url = Yii::$app->request->baseUrl . '/uploads/products/' . $subDir . '/' . $filename;

        return ['success' => true, 'url' => $url];
    }
}
