<?php

/**
 * HTTP-клиент API DaData (suggest / findById).
 * Использует curl при наличии, иначе — Bitrix Main\\Web\\HttpClient.
 */
class Dadata
{
    private string $suggestUrl = 'https://suggestions.dadata.ru/suggestions/api/4_1/rs';

    private string $token;

    private string $secret;

    /** @var resource|\CurlHandle|null */
    private $handle = null;

    private bool $curlReady = false;

    /**
     * @param string $token API-ключ DaData
     * @param string $secret Секретный ключ DaData
     */
    public function __construct(string $token, string $secret)
    {
        $this->token = $token;
        $this->secret = $secret;
    }

    /**
     * Инициализирует транспорт (curl, если доступен).
     *
     * @return void
     */
    public function init(): void
    {
        if (!function_exists('curl_init')) {
            $this->curlReady = false;

            return;
        }

        $this->handle = curl_init();
        if ($this->handle === false) {
            $this->curlReady = false;

            return;
        }

        curl_setopt($this->handle, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($this->handle, CURLOPT_HTTPHEADER, $this->buildHeaders());
        curl_setopt($this->handle, CURLOPT_POST, 1);
        $this->curlReady = true;
    }

    /**
     * @return array<int, string>
     */
    private function buildHeaders(): array
    {
        return [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Token ' . $this->token,
            'X-Secret: ' . $this->secret,
        ];
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>|null
     */
    public function findById(string $type, array $fields): ?array
    {
        $url = $this->suggestUrl . '/findById/' . $type;

        return $this->executeRequest($url, $fields);
    }

    /**
     * @param array<string, mixed>|null $fields
     *
     * @return array<string, mixed>|null
     */
    public function suggest(string $type, ?array $fields = null): ?array
    {
        $url = $this->suggestUrl . '/suggest/' . $type;

        return $this->executeRequest($url, $fields);
    }

    /**
     * @return void
     */
    public function close(): void
    {
        if ($this->curlReady && (is_resource($this->handle) || $this->handle instanceof \CurlHandle)) {
            curl_close($this->handle);
        }
        $this->handle = null;
        $this->curlReady = false;
    }

    /**
     * @param array<string, mixed>|null $fields
     *
     * @return array<string, mixed>|null
     */
    private function executeRequest(string $url, ?array $fields): ?array
    {
        $body = $fields !== null ? json_encode($fields, JSON_UNESCAPED_UNICODE) : '';

        if ($this->curlReady && $this->handle !== null) {
            $result = $this->execCurl($url, $body);
        } else {
            $result = $this->execHttpClient($url, $body);
        }

        if ($result === null || $result === '') {
            return null;
        }

        $decoded = json_decode($result, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @return string|null
     */
    private function execCurl(string $url, string $body): ?string
    {
        curl_setopt($this->handle, CURLOPT_URL, $url);
        if ($body !== '') {
            curl_setopt($this->handle, CURLOPT_POST, 1);
            curl_setopt($this->handle, CURLOPT_POSTFIELDS, $body);
        }

        $result = curl_exec($this->handle);
        $info = curl_getinfo($this->handle);
        $this->assertHttpOk((int) ($info['http_code'] ?? 0));

        return is_string($result) ? $result : null;
    }

    /**
     * @return string|null
     */
    private function execHttpClient(string $url, string $body): ?string
    {
        if (!class_exists(\Bitrix\Main\Web\HttpClient::class)) {
            throw new \RuntimeException(
                'Нет расширения curl и класса Bitrix\\Main\\Web\\HttpClient. Включите php-curl на сервере.'
            );
        }

        $client = new \Bitrix\Main\Web\HttpClient([
            'socketTimeout' => 30,
            'streamTimeout' => 30,
        ]);
        $client->setHeader('Content-Type', 'application/json');
        $client->setHeader('Accept', 'application/json');
        $client->setHeader('Authorization', 'Token ' . $this->token);
        $client->setHeader('X-Secret', $this->secret);

        $ok = $body !== ''
            ? $client->post($url, $body)
            : $client->get($url);

        if (!$ok) {
            $status = (int) $client->getStatus();
            $this->assertHttpOk($status);
            throw new \RuntimeException('DaData request failed, HTTP ' . $status);
        }

        $status = (int) $client->getStatus();
        $this->assertHttpOk($status);

        return $client->getResult();
    }

    /**
     * @return void
     */
    private function assertHttpOk(int $httpCode): void
    {
        if ($httpCode === 429) {
            throw new \RuntimeException('DaData: too many requests');
        }
        if ($httpCode !== 200 && $httpCode !== 0) {
            throw new \RuntimeException('DaData request failed, HTTP ' . $httpCode);
        }
    }
}