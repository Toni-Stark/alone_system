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

    private const ALLOWED_VIDEO_MIME = ['video/mp4', 'video/webm', 'video/quicktime', 'video/x-msvideo'];
    private const MAX_VIDEO_SIZE     = 500 * 1024 * 1024; // 500MB
    private const FACTORY_VIDEO_NAME = 'factory.mp4';

    public function beforeAction($action): bool
    {
        if (in_array($action->id, ['image', 'video'], true)) {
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

        // Check magic bytes via getimagesize() (requires GD, no fileinfo needed)
        $imageInfo = @\getimagesize($file->tempName);
        if ($imageInfo === false || !isset($imageInfo['mime'])) {
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => '不支持的文件类型（Magic Bytes 校验失败）'];
        }
        $realMime = $imageInfo['mime'];
        if (!in_array($realMime, self::ALLOWED_MIME, true)) {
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

    public function actionVideo(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $file = UploadedFile::getInstanceByName('file');
        if ($file === null) {
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => '未选择文件'];
        }

        if ($file->size > self::MAX_VIDEO_SIZE) {
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => '视频文件不能超过 500MB'];
        }

        $contentType = strtolower(trim((string)$file->type));
        if (!in_array($contentType, self::ALLOWED_VIDEO_MIME, true)) {
            Yii::$app->response->statusCode = 400;
            return ['success' => false, 'message' => '仅支持 mp4 / webm / mov 格式'];
        }

        $uploadDir = Yii::getAlias('@webroot') . '/uploads/factory/';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            Yii::$app->response->statusCode = 500;
            return ['success' => false, 'message' => '上传目录创建失败'];
        }

        $dest = $uploadDir . self::FACTORY_VIDEO_NAME;
        if (!$file->saveAs($dest)) {
            Yii::$app->response->statusCode = 500;
            return ['success' => false, 'message' => '视频保存失败'];
        }

        $url = Yii::$app->request->baseUrl . '/uploads/factory/' . self::FACTORY_VIDEO_NAME;

        return ['success' => true, 'url' => $url, 'filename' => $file->name];
    }
}
