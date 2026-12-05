<?php

namespace App\Crm\ContactLastCommunication;

/**
 * event.bind, токены CRest, разбор входящего события (как в примере Otus_b24-dz11).
 */
class RestAppSupport
{
    public const EVENT_ACTIVITY_ADD = 'ONCRMACTIVITYADD';

    /**
     * JSON из php://input + поля формы в $_REQUEST.
     *
     * @return array<string, mixed>
     */
    public static function readIncomingEvent(): array
    {
        $request = $_REQUEST;
        $raw = file_get_contents('php://input');
        if ($raw !== false && $raw !== '') {
            $json = json_decode($raw, true);
            if (is_array($json)) {
                $request = array_merge($request, $json);
            }
        }

        return $request;
    }

    /**
     * Токены из открытия install/handler (AUTH_ID, DOMAIN, …).
     *
     * @param array<string, mixed> $server
     */
    public static function saveAuthFromPlacement(array $server, string $settingsPath): void
    {
        if (empty($server['AUTH_ID']) || empty($server['DOMAIN'])) {
            return;
        }

        self::mergeAuthIntoSettings([
            'access_token' => (string) $server['AUTH_ID'],
            'expires_in' => (int) ($server['AUTH_EXPIRES'] ?? 3600),
            'refresh_token' => (string) ($server['REFRESH_ID'] ?? ''),
            'domain' => (string) $server['DOMAIN'],
            'application_token' => (string) ($server['APP_SID'] ?? ''),
            'client_endpoint' => 'https://' . (string) $server['DOMAIN'] . '/rest/',
        ], $settingsPath);
    }

    /**
     * @param callable(string, array<string, mixed>): array<string, mixed> $restCaller
     *
     * @return array<string, mixed>
     */
    public static function bindActivityAddHandler(callable $restCaller, string $handlerUrl, ?string $accessToken = null): array
    {
        $params = ['event' => self::EVENT_ACTIVITY_ADD, 'handler' => $handlerUrl];
        if ($accessToken !== null && $accessToken !== '') {
            $params['auth'] = $accessToken;
        }

        return ($restCaller)('event.bind', $params);
    }

    /**
     * @param array<string, mixed> $auth
     */
    public static function mergeAuthIntoSettings(array $auth, string $settingsPath): void
    {
        if ($auth === []) {
            return;
        }

        $current = [];
        if (is_file($settingsPath)) {
            $decoded = json_decode((string) file_get_contents($settingsPath), true);
            if (is_array($decoded)) {
                $current = $decoded;
            }
        }

        foreach (['access_token', 'expires_in', 'refresh_token', 'domain', 'client_endpoint', 'application_token'] as $key) {
            if (isset($auth[$key]) && $auth[$key] !== '') {
                $current[$key] = $auth[$key];
            }
        }

        file_put_contents($settingsPath, json_encode($current, JSON_UNESCAPED_UNICODE));
    }

    /**
     * @param array<string, mixed> $request
     */
    public static function isValidApplicationToken(array $request, string $settingsPath): bool
    {
        $incoming = $request['auth']['application_token'] ?? '';
        if ($incoming === '' || !is_file($settingsPath)) {
            return true;
        }

        $settings = json_decode((string) file_get_contents($settingsPath), true);
        if (!is_array($settings) || empty($settings['application_token'])) {
            return true;
        }

        return hash_equals((string) $settings['application_token'], (string) $incoming);
    }

    /**
     * ID дела из тела события (form-urlencoded или JSON).
     *
     * @param array<string, mixed> $request
     */
    public static function extractActivityIdFromEvent(array $request): int
    {
        $data = $request['data'] ?? null;
        if (!is_array($data)) {
            return 0;
        }

        $fields = $data['FIELDS'] ?? null;
        if (!is_array($fields)) {
            return 0;
        }

        return (int) ($fields['ID'] ?? 0);
    }

    /**
     * REST с того же сайта через http — меньше шанс «зависнуть» на self-request (как в примере dz11).
     */
    public static function preferLocalRestEndpoint(string $settingsPath): void
    {
        if (!is_file($settingsPath)) {
            return;
        }

        $settings = json_decode((string) file_get_contents($settingsPath), true);
        if (!is_array($settings)) {
            return;
        }

        $endpoint = (string) ($settings['client_endpoint'] ?? '');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if ($host === '' || $endpoint === '') {
            return;
        }

        if (!str_contains($endpoint, $host)) {
            return;
        }

        $settings['client_endpoint'] = 'http://' . $host . '/rest/';
        file_put_contents($settingsPath, json_encode($settings, JSON_UNESCAPED_UNICODE));
    }

    /**
     * Закрыть ответ порталу и продолжить работу (обход блокировки при REST на тот же сервер).
     */
    public static function finishHttpResponseForBackgroundWork(): void
    {
        if (headers_sent()) {
            return;
        }

        header('Content-Type: application/json; charset=utf-8');
        echo '{"ok":true}';

        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
    }
}