<?php

namespace app\common\services\auth;

use RuntimeException;
use Throwable;
use Yii;
use yii\web\Cookie;
use yii\web\Response;

class CaptchaService
{
    private const CACHE_PREFIX = 'auth:captcha_id:';
    private const CHARSET = 'abcdefghkmnprstuvwxyzABCDEFGHKMNPRSTUVWXYZ23456789';

    public function generate(): string
    {
        $previousCaptchaId = $this->readCaptchaIdCookie();
        if ($previousCaptchaId !== '') {
            $this->deleteCache($previousCaptchaId);
        }

        $code = $this->createCode();
        $png = $this->renderPng($code);
        $captchaId = $this->createCaptchaId();
        $expire = $this->expireSeconds();
        $expiresAt = time() + $expire;

        $stored = Yii::$app->cache->set($this->cacheKey($captchaId), [
            'hash' => $this->hashCode($code),
            'expiresAt' => $expiresAt,
        ], $expire);

        if (!$stored) {
            throw new RuntimeException('Unable to store captcha credential.');
        }

        try {
            $this->issueCaptchaIdCookie($captchaId, $expiresAt);
        } catch (Throwable $exception) {
            $this->deleteCache($captchaId);
            throw $exception;
        }

        return $png;
    }

    public function generateResponse(?Response $response = null): string
    {
        $response = $response ?: Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->headers->set('Content-Type', 'image/png');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');

        return $this->generate();
    }

    public function validate(string $input): bool
    {
        $captchaId = $this->readCaptchaIdCookie();
        if ($captchaId === '') {
            $this->removeCaptchaIdCookie();
            return false;
        }

        $payload = Yii::$app->cache->get($this->cacheKey($captchaId));
        $this->deleteCache($captchaId);
        $this->removeCaptchaIdCookie();

        if (!is_array($payload)) {
            return false;
        }

        $expiresAt = (int)($payload['expiresAt'] ?? 0);
        if ($expiresAt <= time()) {
            return false;
        }

        $expectedHash = (string)($payload['hash'] ?? '');
        if ($expectedHash === '') {
            return false;
        }

        return hash_equals($expectedHash, $this->hashCode($input));
    }

    public function clear(): void
    {
        $captchaId = $this->readCaptchaIdCookie();
        if ($captchaId !== '') {
            $this->deleteCache($captchaId);
        }

        $this->removeCaptchaIdCookie();
    }

    private function createCode(): string
    {
        $length = $this->length();
        $max = strlen(self::CHARSET) - 1;
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= self::CHARSET[random_int(0, $max)];
        }

        return $code;
    }

    private function createCaptchaId(): string
    {
        return bin2hex(random_bytes(16));
    }

    private function renderPng(string $code): string
    {
        if (!function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('GD extension is required to generate captcha images.');
        }

        $width = $this->width();
        $height = $this->height();
        $image = imagecreatetruecolor($width, $height);
        if ($image === false) {
            throw new RuntimeException('Unable to create captcha image canvas.');
        }

        $obLevel = ob_get_level();

        try {
            $this->drawBackground($image, $width, $height);
            $this->drawNoise($image, $width, $height);
            $this->drawCode($image, $code, $width, $height);

            ob_start();
            $result = imagepng($image);
            $png = ob_get_clean();

            if (!$result || !is_string($png) || $png === '') {
                throw new RuntimeException('Unable to render captcha image.');
            }

            return $png;
        } finally {
            while (ob_get_level() > $obLevel) {
                ob_end_clean();
            }

            imagedestroy($image);
        }
    }

    private function drawBackground($image, int $width, int $height): void
    {
        $background = imagecolorallocate($image, 245, 248, 252);
        imagefilledrectangle($image, 0, 0, $width, $height, $background);
    }

    private function drawNoise($image, int $width, int $height): void
    {
        for ($i = 0; $i < 8; $i++) {
            $color = imagecolorallocate($image, random_int(80, 180), random_int(80, 180), random_int(80, 180));
            imageline(
                $image,
                random_int(0, $width),
                random_int(0, $height),
                random_int(0, $width),
                random_int(0, $height),
                $color
            );
        }

        for ($i = 0; $i < 40; $i++) {
            $color = imagecolorallocate($image, random_int(120, 230), random_int(120, 230), random_int(120, 230));
            imagesetpixel($image, random_int(0, $width - 1), random_int(0, $height - 1), $color);
        }
    }

    private function drawCode($image, string $code, int $width, int $height): void
    {
        $fontFile = $this->fontFile();
        $useTrueType = $fontFile !== '' && is_file($fontFile) && function_exists('imagettftext');
        $slotWidth = $width / max(1, strlen($code));

        foreach (str_split($code) as $index => $character) {
            $color = imagecolorallocate($image, random_int(20, 120), random_int(20, 120), random_int(20, 120));

            if ($useTrueType) {
                imagettftext(
                    $image,
                    max(16, (int)floor($height * 0.6)),
                    random_int(-25, 25),
                    (int)($slotWidth * $index + 5),
                    (int)($height * 0.75),
                    $color,
                    $fontFile,
                    $character
                );
                continue;
            }

            $font = 5;
            $x = (int)($slotWidth * $index + max(1, ($slotWidth - imagefontwidth($font)) / 2));
            $y = (int)max(0, ($height - imagefontheight($font)) / 2);
            imagestring($image, $font, $x, $y, $character, $color);
        }
    }

    private function readCaptchaIdCookie(): string
    {
        $value = (string)Yii::$app->request->cookies->getValue($this->cookieName(), '');
        $value = trim($value);

        return preg_match('/^[a-f0-9]{32}$/i', $value) ? strtolower($value) : '';
    }

    private function issueCaptchaIdCookie(string $captchaId, int $expiresAt): void
    {
        Yii::$app->response->cookies->add(new Cookie([
            'name' => $this->cookieName(),
            'value' => $captchaId,
            'expire' => $expiresAt,
            'path' => '/',
            'httpOnly' => true,
            'secure' => $this->isSecureRequest(),
            'sameSite' => Cookie::SAME_SITE_LAX,
        ]));
    }

    private function removeCaptchaIdCookie(): void
    {
        Yii::$app->response->cookies->remove(new Cookie([
            'name' => $this->cookieName(),
            'path' => '/',
            'httpOnly' => true,
            'secure' => $this->isSecureRequest(),
            'sameSite' => Cookie::SAME_SITE_LAX,
        ]));
    }

    private function deleteCache(string $captchaId): void
    {
        Yii::$app->cache->delete($this->cacheKey($captchaId));
    }

    private function cacheKey(string $captchaId): string
    {
        return self::CACHE_PREFIX . $captchaId;
    }

    private function hashCode(string $code): string
    {
        return hash_hmac('sha256', $this->normalizeCode($code), $this->hashKey());
    }

    private function normalizeCode(string $code): string
    {
        return strtolower(trim($code));
    }

    private function cookieName(): string
    {
        $params = Yii::$app->params['auth'] ?? [];

        return (string)($params['captchaCookieName'] ?? 'icp_captcha_id');
    }

    private function expireSeconds(): int
    {
        $params = Yii::$app->params['auth'] ?? [];

        return max(60, (int)($params['captchaExpire'] ?? 300));
    }

    private function length(): int
    {
        $params = Yii::$app->params['auth'] ?? [];

        return max(4, (int)($params['captchaLength'] ?? 4));
    }

    private function width(): int
    {
        $params = Yii::$app->params['auth'] ?? [];

        return max(80, (int)($params['captchaWidth'] ?? 100));
    }

    private function height(): int
    {
        $params = Yii::$app->params['auth'] ?? [];

        return max(30, (int)($params['captchaHeight'] ?? 37));
    }

    private function fontFile(): string
    {
        $params = Yii::$app->params['auth'] ?? [];
        $fontFile = trim((string)($params['captchaFontFile'] ?? ''));
        if ($fontFile === '') {
            return '';
        }

        $resolved = Yii::getAlias($fontFile, false);

        return is_string($resolved) ? $resolved : '';
    }

    private function hashKey(): string
    {
        $params = Yii::$app->params['auth'] ?? [];
        $key = (string)($params['captchaHashKey'] ?? '');
        if ($key !== '') {
            return $key;
        }

        $key = (string)($params['authTokenSalt'] ?? '');
        if ($key !== '') {
            return $key;
        }

        return (string)(Yii::$app->request->cookieValidationKey ?? 'icp-platform-development-captcha-key');
    }

    private function isSecureRequest(): bool
    {
        return method_exists(Yii::$app->request, 'getIsSecureConnection')
            && Yii::$app->request->getIsSecureConnection();
    }
}
