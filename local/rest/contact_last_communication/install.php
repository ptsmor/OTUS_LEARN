<?php

declare(strict_types=1);

use App\Crm\ContactLastCommunication\RestAppSupport;

require_once __DIR__ . '/bootstrap.php';

$settingsPath = __DIR__ . '/settings.json';
$request = RestAppSupport::readIncomingEvent();

RestAppSupport::saveAuthFromPlacement($request, $settingsPath);

$result = CRest::installApp();
$accessToken = isset($request['AUTH_ID']) ? (string) $request['AUTH_ID'] : '';

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$handlerUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '') . '/local/rest/contact_last_communication/handler.php';
$bindResult = null;

$shouldBind = !empty($result['install'])
    || strtoupper((string) ($request['event'] ?? '')) === 'ONAPPINSTALL'
    || (($request['PLACEMENT'] ?? '') === 'DEFAULT' && $accessToken !== '');

if ($shouldBind) {
    $bindResult = RestAppSupport::bindActivityAddHandler(
        static fn (string $method, array $params = []): array => (array) CRest::call($method, $params),
        $handlerUrl,
        $accessToken !== '' ? $accessToken : null,
    );
}

if (($result['rest_only'] ?? true) === false) {
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="utf-8">
        <title>Установка приложения</title>
        <script src="//api.bitrix24.com/api/v1/"></script>
        <?php if (!empty($result['install'])): ?>
            <script>
                BX24.init(function () {
                    BX24.installFinish();
                });
            </script>
        <?php endif; ?>
    </head>
    <body>
    <?php if (!empty($result['install'])): ?>
        <p>Установка завершена.</p>
        <p>Обработчик события: <?= htmlspecialcharsbx($handlerUrl) ?></p>
    <?php else: ?>
        <p>Ошибка установки приложения.</p>
    <?php endif; ?>
    </body>
    </html>
    <?php

    return;
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode(
    [
        'install' => $result,
        'handlerUrl' => $handlerUrl,
        'eventBind' => $bindResult,
    ],
    JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
);