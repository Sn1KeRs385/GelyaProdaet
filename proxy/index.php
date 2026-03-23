<?php

declare(strict_types=1);

$config = loadEnv(__DIR__ . '/.env');

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestPath = parse_url($requestUri, PHP_URL_PATH) ?: '/';

$relayWebhookPath = normalizePath(getRequiredConfig($config, 'RELAY_WEBHOOK_PATH'));
$relayApiPrefix = normalizePath($config['RELAY_API_PREFIX'] ?? '/bridge');
$telegramApiBaseUrl = rtrim($config['TELEGRAM_API_BASE_URL'] ?? 'https://api.telegram.org', '/');

if ($requestMethod === 'POST' && $requestPath === $relayWebhookPath) {
    relayWebhook($config);
    exit;
}

if (
    str_starts_with($requestPath, $relayApiPrefix . '/bot')
    || str_starts_with($requestPath, $relayApiPrefix . '/file/bot')
) {
    proxyTelegramApi($config, $telegramApiBaseUrl, $relayApiPrefix, $requestUri, $requestMethod);
    exit;
}

respond(
    404,
    ['Content-Type' => 'application/json; charset=utf-8'],
    json_encode(['ok' => false, 'message' => 'Not found'], JSON_THROW_ON_ERROR)
);

function relayWebhook(array $config): void
{
    $incomingSecret = getHeader('X-Telegram-Bot-Api-Secret-Token');
    $expectedTelegramSecret = getRequiredConfig($config, 'TELEGRAM_WEBHOOK_TOKEN');

    if ($incomingSecret === null || !hash_equals($expectedTelegramSecret, $incomingSecret)) {
        respond(
            403,
            ['Content-Type' => 'application/json; charset=utf-8'],
            json_encode(['ok' => false, 'message' => 'Forbidden'], JSON_THROW_ON_ERROR)
        );
    }

    $body = file_get_contents('php://input');
    if ($body === false) {
        respond(
            500,
            ['Content-Type' => 'application/json; charset=utf-8'],
            json_encode(['ok' => false, 'message' => 'Unable to read request body'], JSON_THROW_ON_ERROR)
        );
    }

    $targetUrl = getRequiredConfig($config, 'RELAY_TARGET_API_URL');
    $authHeader = $config['RELAY_AUTH_HEADER'] ?? 'X-Relay-Auth';
    $authSecret = getRequiredConfig($config, 'RELAY_AUTH_SECRET');
    $contentType = getHeader('Content-Type') ?? 'application/json';

    $headers = [
        'Accept: application/json',
        'Content-Type: ' . $contentType,
        $authHeader . ': ' . $authSecret,
        'X-Forwarded-For: ' . ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
        'X-Forwarded-Proto: https',
    ];

    forwardRequest($targetUrl, 'POST', $headers, $body);
}

function proxyTelegramApi(
    array $config,
    string $telegramApiBaseUrl,
    string $relayApiPrefix,
    string $requestUri,
    string $requestMethod
): void {
    $targetPath = substr($requestUri, strlen($relayApiPrefix));
    $targetUrl = $telegramApiBaseUrl . $targetPath;

    $body = file_get_contents('php://input');
    if ($body === false) {
        $body = '';
    }

    $forwardHeaders = [];
    foreach (getRequestHeadersSafe() as $name => $value) {
        $headerName = strtolower($name);
        if (in_array($headerName, ['host', 'content-length', 'connection'], true)) {
            continue;
        }

        $forwardHeaders[] = $name . ': ' . $value;
    }

    if (!hasHeader($forwardHeaders, 'Accept')) {
        $forwardHeaders[] = 'Accept: application/json';
    }

    forwardRequest(
        $targetUrl,
        $requestMethod,
        $forwardHeaders,
        $body,
        (int) ($config['RELAY_CONNECT_TIMEOUT'] ?? 15),
        (int) ($config['RELAY_TIMEOUT'] ?? 120)
    );
}

function forwardRequest(
    string $targetUrl,
    string $requestMethod,
    array $headers,
    string $body = '',
    int $connectTimeout = 15,
    int $timeout = 120
): void {
    $responseHeaders = [];
    $ch = curl_init($targetUrl);

    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $requestMethod,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => $connectTimeout,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_ENCODING => '',
        CURLOPT_HEADERFUNCTION => static function ($curl, string $headerLine) use (&$responseHeaders): int {
            $trimmedHeader = trim($headerLine);
            if ($trimmedHeader !== '') {
                $responseHeaders[] = $trimmedHeader;
            }

            return strlen($headerLine);
        },
    ]);

    if (!in_array($requestMethod, ['GET', 'HEAD'], true) && $body !== '') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    $responseBody = curl_exec($ch);

    if ($responseBody === false) {
        $error = curl_error($ch);
        curl_close($ch);

        respond(
            502,
            ['Content-Type' => 'application/json; charset=utf-8'],
            json_encode(['ok' => false, 'message' => $error], JSON_THROW_ON_ERROR)
        );
    }

    $statusCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    respond($statusCode, filterResponseHeaders($responseHeaders), $responseBody);
}

function filterResponseHeaders(array $headers): array
{
    $result = [];
    foreach ($headers as $header) {
        if (!str_contains($header, ':')) {
            continue;
        }

        [$name] = explode(':', $header, 2);
        $normalizedName = strtolower(trim($name));

        if (in_array($normalizedName, ['connection', 'content-length', 'transfer-encoding', 'content-encoding'], true)) {
            continue;
        }

        $result[] = $header;
    }

    return $result;
}

function respond(int $statusCode, array $headers, string $body): void
{
    http_response_code($statusCode);

    foreach ($headers as $header) {
        header($header, false);
    }

    echo $body;
    exit;
}

function getRequiredConfig(array $config, string $key): string
{
    $value = trim((string) ($config[$key] ?? ''));
    if ($value === '') {
        respond(
            500,
            ['Content-Type' => 'application/json; charset=utf-8'],
            json_encode(['ok' => false, 'message' => "Missing config: {$key}"], JSON_THROW_ON_ERROR)
        );
    }

    return $value;
}

function loadEnv(string $path): array
{
    if (!is_file($path)) {
        return [];
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return [];
    }

    $values = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $value = trim($value);
        $value = trim($value, "\"'");
        $values[trim($key)] = $value;
    }

    return $values;
}

function getRequestHeadersSafe(): array
{
    if (function_exists('getallheaders')) {
        return getallheaders();
    }

    $headers = [];
    foreach ($_SERVER as $key => $value) {
        if (!str_starts_with($key, 'HTTP_')) {
            continue;
        }

        $headerName = str_replace('_', '-', substr($key, 5));
        $headerName = ucwords(strtolower($headerName), '-');
        $headers[$headerName] = $value;
    }

    if (isset($_SERVER['CONTENT_TYPE'])) {
        $headers['Content-Type'] = $_SERVER['CONTENT_TYPE'];
    }

    if (isset($_SERVER['CONTENT_LENGTH'])) {
        $headers['Content-Length'] = $_SERVER['CONTENT_LENGTH'];
    }

    return $headers;
}

function getHeader(string $name): ?string
{
    foreach (getRequestHeadersSafe() as $headerName => $headerValue) {
        if (strcasecmp($headerName, $name) === 0) {
            return $headerValue;
        }
    }

    return null;
}

function hasHeader(array $headers, string $needle): bool
{
    foreach ($headers as $header) {
        if (str_starts_with(strtolower($header), strtolower($needle) . ':')) {
            return true;
        }
    }

    return false;
}

function normalizePath(string $path): string
{
    $trimmedPath = '/' . trim($path, '/');
    return $trimmedPath === '/' ? '/' : rtrim($trimmedPath, '/');
}
