<?php

namespace app\common\services\icp;

use Throwable;
use yii\base\BaseObject;

class IcpBeianQueryService extends BaseObject
{
    public int $maxDomains = 20;
    public ?WccOpenApiClient $client = null;

    public function query($domains): array
    {
        $inputs = $this->parseDomains($domains);
        if ($inputs === null) {
            return $this->failure('REQUEST_INVALID', '域名输入格式不正确。');
        }
        if ($inputs === []) {
            return $this->failure('EMPTY_DOMAIN', '请输入域名后再查询。');
        }
        if (count($inputs) > $this->maxDomains) {
            return $this->failure('REQUEST_INVALID', '单次最多查询 ' . $this->maxDomains . ' 个域名。');
        }

        $client = $this->getClient();
        $available = $client->availability();
        if (!$available['success']) {
            return $this->failure(
                (string)($available['code'] ?? 'CONFIG_MISSING'),
                (string)($available['message'] ?? 'WCC OpenAPI 配置缺失。')
            );
        }

        $items = [];
        foreach ($inputs as $input) {
            $domain = $this->normalizeDomain($input);
            $items[] = $this->queryOne($client, $input, $domain);
        }

        return [
            'success' => true,
            'code' => 'OK',
            'message' => '查询完成',
            'data' => [
                'items' => $items,
            ],
        ];
    }

    public function normalizeDomain(string $input): string
    {
        $host = $this->extractHost($input);
        if ($host === '') {
            return '';
        }

        $host = strtolower(trim($host, ". \t\n\r\0\x0B"));
        $ipHost = trim($host, '[]');
        if (filter_var($ipHost, FILTER_VALIDATE_IP) !== false) {
            return $ipHost;
        }

        if (str_ends_with($host, '.gov.cn') || $host === 'gov.cn') {
            return $host;
        }

        $labels = array_values(array_filter(explode('.', $host), static fn(string $label): bool => $label !== ''));
        if (count($labels) <= 2) {
            return implode('.', $labels);
        }

        return implode('.', array_slice($labels, -2));
    }

    private function parseDomains($domains): ?array
    {
        if (is_string($domains)) {
            return $this->parseLines([$domains]);
        }

        if (!is_array($domains)) {
            return null;
        }

        return $this->parseLines($domains);
    }

    private function parseLines(array $values): array
    {
        $inputs = [];
        foreach ($values as $value) {
            if (!is_scalar($value) && $value !== null) {
                continue;
            }

            foreach (preg_split('/\r\n|\r|\n/', (string)$value) ?: [] as $line) {
                $line = trim($line);
                if ($line !== '') {
                    $inputs[] = $line;
                }
            }
        }

        return $inputs;
    }

    private function extractHost(string $input): string
    {
        $value = trim($input);
        if ($value === '') {
            return '';
        }

        $candidate = $value;
        if (str_contains($candidate, '://')) {
            $parsedHost = parse_url($candidate, PHP_URL_HOST);
            $candidate = is_string($parsedHost) ? $parsedHost : '';
        } else {
            $candidate = preg_replace('/^[a-z][a-z0-9+\-.]*:\/\//i', '', $candidate) ?? $candidate;
            $candidate = preg_replace('/^\/\//', '', $candidate) ?? $candidate;
            $candidate = preg_split('/[\/?#]/', $candidate, 2)[0] ?? '';
            if (str_contains($candidate, '@')) {
                $parts = explode('@', $candidate);
                $candidate = end($parts);
            }
        }

        $candidate = trim($candidate);
        if ($candidate === '') {
            return '';
        }

        if (preg_match('/^\[([^\]]+)\](?::\d+)?$/', $candidate, $matches) === 1) {
            return $matches[1];
        }

        if (substr_count($candidate, ':') === 1) {
            $candidate = preg_replace('/:\d+$/', '', $candidate) ?? $candidate;
        }

        return $candidate;
    }

    private function queryOne(WccOpenApiClient $client, string $input, string $domain): array
    {
        $item = [
            'input' => $input,
            'domain' => $domain,
            'beianNo' => '',
            'error' => '',
        ];

        if ($domain === '') {
            $item['error'] = '域名格式不正确。';

            return $item;
        }

        try {
            $response = $client->queryBeianStatus($domain);
        } catch (Throwable $e) {
            $item['error'] = '查询失败。';

            return $item;
        }

        if (!($response['success'] ?? false)) {
            $item['error'] = (string)($response['message'] ?? $response['code'] ?? '查询失败。');

            return $item;
        }

        $item['beianNo'] = trim((string)($response['data']['beianNo'] ?? ''));

        return $item;
    }

    private function getClient(): WccOpenApiClient
    {
        if ($this->client instanceof WccOpenApiClient) {
            return $this->client;
        }

        return WccOpenApiClient::fromAppParams();
    }

    private function failure(string $code, string $message): array
    {
        return [
            'success' => false,
            'code' => $code,
            'message' => $message,
            'data' => [
                'items' => [],
            ],
        ];
    }
}
