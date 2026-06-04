<?php

namespace app\common\services\infosec\fixture;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

class InfosecDnsFixtureHttpClient
{
    public const DEFAULT_RECEIVE_PATH = '/api/infosec/received';
    public const LEGACY_RECEIVE_PATH = '/api/icp/infosec/received';

    private const METHOD = 'POST';

    public function send(array $payload, array $config, array $client): array
    {
        try {
            $request = $this->buildSignedRequest($payload, $config, $client);
            $httpResult = $this->postJson($request['url'], $request['headers'], $request['raw_body'], (int)$request['timeout']);

            return $this->parseHttpResult($httpResult, $request);
        } catch (Throwable $e) {
            return $this->failure('FIXTURE_HTTP_ERROR', $e->getMessage(), [
                'path' => $this->safePath($config),
                'payload_count' => $this->payloadCount($payload),
            ]);
        }
    }

    public function buildSignedRequest(
        array $payload,
        array $config,
        array $client,
        ?string $timestamp = null,
        ?string $nonce = null
    ): array {
        $baseUrl = rtrim((string)($config['baseUrl'] ?? $config['base_url'] ?? ''), '/');
        if ($baseUrl === '') {
            throw new InvalidArgumentException('Fixture HTTP baseUrl is required.');
        }

        $path = $this->receivePath($config);
        $appKey = $this->clientValue($client, 'app_key', 'appKey');
        $secret = $this->clientValue($client, 'secret', 'app_secret', 'appSecret');
        if ($appKey === '' || $secret === '') {
            throw new InvalidArgumentException('Fixture client app key and secret are required.');
        }

        $rawBody = $this->jsonBody($payload);
        $timestamp = $timestamp ?? (string)time();
        $nonce = $nonce ?? $this->newNonce();
        $baseString = $this->baseString(self::METHOD, $path, $timestamp, $nonce, $rawBody);
        $signature = hash_hmac('sha256', $baseString, $secret);

        return [
            'method' => self::METHOD,
            'url' => $baseUrl . $path,
            'path' => $path,
            'timeout' => max(1, (int)($config['timeout'] ?? 5)),
            'raw_body' => $rawBody,
            'base_string' => $baseString,
            'timestamp' => $timestamp,
            'nonce' => $nonce,
            'payload_count' => $this->payloadCount($payload),
            'headers' => [
                'Content-Type' => 'application/json; charset=UTF-8',
                'X-App-Key' => $appKey,
                'X-Timestamp' => $timestamp,
                'X-Nonce' => $nonce,
                'X-Sign' => $signature,
            ],
        ];
    }

    public function baseString(string $method, string $path, string $timestamp, string $nonce, string $rawBody): string
    {
        return implode("\n", [
            strtoupper($method),
            '/' . trim($path, '/'),
            $timestamp,
            $nonce,
            hash('sha256', $rawBody),
        ]);
    }

    public function newNonce(): string
    {
        try {
            return bin2hex(random_bytes(16));
        } catch (Throwable $e) {
            return str_replace('.', '', uniqid('', true)) . mt_rand(100000, 999999);
        }
    }

    private function postJson(string $url, array $headers, string $rawBody, int $timeout): array
    {
        if (function_exists('curl_init')) {
            return $this->postJsonWithCurl($url, $headers, $rawBody, $timeout);
        }

        return $this->postJsonWithStream($url, $headers, $rawBody, $timeout);
    }

    private function postJsonWithCurl(string $url, array $headers, string $rawBody, int $timeout): array
    {
        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('Failed to initialize cURL.');
        }

        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $rawBody,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => false,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => $this->headerLines($headers),
        ]);

        $body = curl_exec($curl);
        $error = curl_error($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        return [
            'success' => $body !== false,
            'status' => $status,
            'body' => $body === false ? '' : (string)$body,
            'error' => $error,
        ];
    }

    private function postJsonWithStream(string $url, array $headers, string $rawBody, int $timeout): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => self::METHOD,
                'header' => implode("\r\n", $this->headerLines($headers)),
                'content' => $rawBody,
                'timeout' => $timeout,
                'ignore_errors' => true,
            ],
        ]);

        $body = @file_get_contents($url, false, $context);
        $status = 0;
        foreach (($http_response_header ?? []) as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', (string)$header, $matches) === 1) {
                $status = (int)$matches[1];
                break;
            }
        }

        return [
            'success' => $body !== false,
            'status' => $status,
            'body' => $body === false ? '' : (string)$body,
            'error' => $body === false ? 'HTTP request failed.' : '',
        ];
    }

    private function parseHttpResult(array $httpResult, array $request): array
    {
        $status = (int)($httpResult['status'] ?? 0);
        if (empty($httpResult['success'])) {
            return $this->failure('HTTP_ERROR', (string)($httpResult['error'] ?? 'HTTP request failed.'), $this->safeRequest($request), $status);
        }

        $body = (string)($httpResult['body'] ?? '');
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return $this->failure('JSON_INVALID', 'Response is not valid JSON.', $this->safeRequest($request), $status, $this->truncate($body));
        }

        if ($status < 200 || $status >= 300) {
            return $this->failure(
                (string)($decoded['code'] ?? 'HTTP_ERROR'),
                (string)($decoded['message'] ?? 'HTTP status is not successful.'),
                $this->safeRequest($request),
                $status,
                null,
                $decoded
            );
        }

        return [
            'success' => true,
            'code' => (string)($decoded['code'] ?? 'OK'),
            'message' => (string)($decoded['message'] ?? 'OK'),
            'http_status' => $status,
            'request' => $this->safeRequest($request),
            'response' => $decoded,
        ];
    }

    private function failure(
        string $code,
        string $message,
        array $request = [],
        ?int $httpStatus = null,
        ?string $rawResponse = null,
        ?array $response = null
    ): array {
        $result = [
            'success' => false,
            'code' => $code,
            'message' => $message,
            'http_status' => $httpStatus,
            'request' => $request,
        ];

        if ($rawResponse !== null) {
            $result['raw_response'] = $rawResponse;
        }
        if ($response !== null) {
            $result['response'] = $response;
        }

        return $result;
    }

    private function receivePath(array $config): string
    {
        $path = $this->safePath($config);
        if (!in_array($path, [self::DEFAULT_RECEIVE_PATH, self::LEGACY_RECEIVE_PATH], true)) {
            throw new InvalidArgumentException('Unsupported fixture receive path: ' . $path);
        }

        return $path;
    }

    private function safePath(array $config): string
    {
        $path = (string)($config['receivePath'] ?? $config['receive_path'] ?? self::DEFAULT_RECEIVE_PATH);
        $parsed = parse_url($path, PHP_URL_PATH);
        $path = is_string($parsed) ? $parsed : $path;

        return '/' . trim($path, '/');
    }

    private function safeRequest(array $request): array
    {
        return [
            'method' => (string)($request['method'] ?? self::METHOD),
            'path' => (string)($request['path'] ?? ''),
            'url' => (string)($request['url'] ?? ''),
            'app_key' => (string)($request['headers']['X-App-Key'] ?? ''),
            'timestamp' => (string)($request['timestamp'] ?? ''),
            'nonce' => (string)($request['nonce'] ?? ''),
            'payload_count' => (int)($request['payload_count'] ?? 0),
        ];
    }

    private function jsonBody(array $payload): string
    {
        $rawBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($rawBody)) {
            throw new InvalidArgumentException('Fixture payload JSON encoding failed.');
        }

        return $rawBody;
    }

    private function clientValue(array $client, string ...$keys): string
    {
        foreach ($keys as $key) {
            if (isset($client[$key])) {
                return trim((string)$client[$key]);
            }
        }

        return '';
    }

    private function headerLines(array $headers): array
    {
        $lines = [];
        foreach ($headers as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }

        return $lines;
    }

    private function payloadCount(array $payload): int
    {
        if ($payload === []) {
            return 0;
        }

        return array_is_list($payload) ? count($payload) : 1;
    }

    private function truncate(string $value): string
    {
        return strlen($value) > 500 ? substr($value, 0, 500) : $value;
    }
}
