<?php

namespace app\common\services\backend;

use app\common\models\isp\IspMerchant;
use app\common\services\auth\StaffIdentity;
use Throwable;
use Yii;

class BackendRequestContextService
{
    public const DEFAULT_PAGE_SIZE = 20;
    public const MAX_PAGE_SIZE = 100;

    private $request;
    private ?StaffIdentity $identity;
    private $merchantOptionsLoader;

    public function __construct($request = null, ?StaffIdentity $identity = null, ?callable $merchantOptionsLoader = null)
    {
        $this->request = $request;
        $this->identity = $identity;
        $this->merchantOptionsLoader = $merchantOptionsLoader;
    }

    public function requestParams(): array
    {
        $request = $this->request();
        $params = array_replace(
            $this->queryParams($request),
            $this->bodyParams($request)
        );

        if (!$this->isJsonRequest($request)) {
            return $params;
        }

        $decoded = json_decode($this->rawBody($request), true);
        if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
            return $params;
        }

        return array_replace($params, $decoded);
    }

    public function staffIdentity(): ?StaffIdentity
    {
        if ($this->identity instanceof StaffIdentity) {
            return $this->identity;
        }

        try {
            if (Yii::$app !== null && Yii::$app->has('staffAuth')) {
                $identity = Yii::$app->staffAuth->getIdentity();

                return $identity instanceof StaffIdentity ? $identity : null;
            }
        } catch (Throwable $e) {
            return null;
        }

        return null;
    }

    public function merchantContext(array $params = []): array
    {
        $identity = $this->staffIdentity();
        $identityMerchantId = $identity === null ? 0 : (int)$identity->merchant_id;
        $canSelectMerchant = $identity !== null && $identity->canSelectMerchant();
        $merchantOptions = $this->merchantOptions($identityMerchantId, $canSelectMerchant);
        $requestedMerchantId = $this->positiveInteger($params['merchant_id'] ?? null);
        $merchantId = $identityMerchantId;

        if ($canSelectMerchant) {
            $merchantId = $requestedMerchantId > 0 && isset($merchantOptions[(string)$requestedMerchantId])
                ? $requestedMerchantId
                : 0;
        } elseif ($identityMerchantId > 0 && !isset($merchantOptions[(string)$identityMerchantId])) {
            $merchantOptions[(string)$identityMerchantId] = '商户 ' . $identityMerchantId;
        }

        return [
            'merchant_id' => $merchantId,
            'identity_merchant_id' => $identityMerchantId,
            'can_select_merchant' => $canSelectMerchant,
            'merchant_options' => $merchantOptions,
        ];
    }

    public function operatorContext(): array
    {
        $identity = $this->staffIdentity();
        if ($identity === null) {
            return [];
        }

        return [
            'uid' => (int)$identity->uid,
            'merchant_id' => (int)$identity->merchant_id,
            'login_name' => (string)$identity->login_name,
            'display_name' => $identity->displayName(),
        ];
    }

    public function pageSize($value): int
    {
        $pageSize = $this->positiveInteger($value);
        if ($pageSize <= 0) {
            return self::DEFAULT_PAGE_SIZE;
        }

        return min($pageSize, self::MAX_PAGE_SIZE);
    }

    public function pageSizeOptions(): array
    {
        return [
            self::DEFAULT_PAGE_SIZE => self::DEFAULT_PAGE_SIZE,
            50 => 50,
            self::MAX_PAGE_SIZE => self::MAX_PAGE_SIZE,
        ];
    }

    public function positiveInteger($value): int
    {
        if (!is_scalar($value)) {
            return 0;
        }

        $value = trim((string)$value);
        if ($value === '' || !preg_match('/^\d+$/', $value)) {
            return 0;
        }

        return (int)$value;
    }

    public function trimScalar($value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        return trim((string)$value);
    }

    private function request()
    {
        if ($this->request !== null) {
            return $this->request;
        }

        try {
            if (Yii::$app !== null && Yii::$app->has('request')) {
                return Yii::$app->get('request');
            }
        } catch (Throwable $e) {
            return null;
        }

        return null;
    }

    private function queryParams($request): array
    {
        try {
            if ($request !== null && method_exists($request, 'getQueryParams')) {
                $params = $request->getQueryParams();

                return is_array($params) ? $params : [];
            }

            if ($request !== null && method_exists($request, 'get')) {
                $params = $request->get();

                return is_array($params) ? $params : [];
            }
        } catch (Throwable $e) {
            return [];
        }

        return $_GET;
    }

    private function bodyParams($request): array
    {
        try {
            if ($request !== null && method_exists($request, 'getBodyParams')) {
                $params = $request->getBodyParams();

                return is_array($params) ? $params : [];
            }

            if ($request !== null && method_exists($request, 'post')) {
                $params = $request->post();

                return is_array($params) ? $params : [];
            }
        } catch (Throwable $e) {
            return [];
        }

        return $_POST;
    }

    private function isJsonRequest($request): bool
    {
        $contentType = '';
        try {
            if ($request !== null && isset($request->contentType)) {
                $contentType = (string)$request->contentType;
            }
        } catch (Throwable $e) {
            $contentType = '';
        }

        if ($contentType === '') {
            $contentType = (string)($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '');
        }

        return stripos($contentType, 'application/json') !== false;
    }

    private function rawBody($request): string
    {
        try {
            if ($request !== null && isset($request->rawBody)) {
                return (string)$request->rawBody;
            }

            if ($request !== null && method_exists($request, 'getRawBody')) {
                return (string)$request->getRawBody();
            }
        } catch (Throwable $e) {
            return '';
        }

        $body = file_get_contents('php://input');

        return $body === false ? '' : $body;
    }

    private function merchantOptions(int $identityMerchantId, bool $canSelectMerchant): array
    {
        $fallback = $canSelectMerchant ? ['0' => '全部来源'] : [];
        if (!$canSelectMerchant && $identityMerchantId > 0) {
            $fallback[(string)$identityMerchantId] = '商户 ' . $identityMerchantId;
        }

        try {
            if ($this->merchantOptionsLoader !== null) {
                $options = call_user_func($this->merchantOptionsLoader, $identityMerchantId, $canSelectMerchant);

                return is_array($options) ? array_replace($fallback, $options) : $fallback;
            }

            return IspMerchant::enabledMerchantOptions($identityMerchantId, $canSelectMerchant);
        } catch (Throwable $e) {
            return $fallback;
        }
    }
}
