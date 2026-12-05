<?php

/**
 * Тест REST CRUD гаража (реальные ID с портала).
 * /local/tools/autoservice/rest/test_crud.php — только администратор.
 */

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use App\Autoservice\Rest\IncomingWebhookInstaller;
use App\Autoservice\Rest\VehicleRestCrudTester;
use App\Autoservice\Rest\VehicleRestSampleData;
use Bitrix\Main\Loader;
use Otus\Autoservice\Rest\VehicleService;

global $USER;

require_once $_SERVER['DOCUMENT_ROOT'] . '/local/App/autoload.php';

$isAdmin = is_object($USER) && $USER->IsAdmin();
$runTest = $isAdmin && isset($_GET['run']) && $_GET['run'] === '1';
$resyncHooks = $isAdmin && isset($_GET['resync_webhooks']) && $_GET['resync_webhooks'] === '1';

$samples = VehicleRestSampleData::resolve();
$webhooks = IncomingWebhookInstaller::getInstalledWebhooks();
$hints = VehicleRestCrudTester::generatorHints($samples);
$testResult = null;
$resyncMessage = '';

if ($resyncHooks && Loader::includeModule('rest')) {
    IncomingWebhookInstaller::ensureWebhooks((int)$USER->GetID());
    $webhooks = IncomingWebhookInstaller::getInstalledWebhooks();
    $resyncMessage = 'Вебхуки обновлены: в генераторе подставлены актуальные ID.';
}

if ($runTest) {
    $testResult = VehicleRestCrudTester::runFullCrud($samples, $webhooks);
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Тест REST CRUD — гараж</title>
    <link rel="stylesheet" href="//cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="mb-3">Тест REST CRUD — гараж</h1>
    <p class="text-muted">ID контакта, марки и модели подставляются с портала. Кнопка внизу прогоняет list → add → update → delete.</p>

    <?php if (!$isAdmin) { ?>
        <div class="alert alert-danger">Войдите как администратор портала.</div>
    <?php } else { ?>
        <?php if ($resyncMessage !== '') { ?>
            <div class="alert alert-success"><?= htmlspecialcharsbx($resyncMessage) ?></div>
        <?php } ?>

        <div class="card mb-4">
            <div class="card-header">ID для параметров вебхука</div>
            <div class="card-body">
                <?php if (!$samples['ok']) { ?>
                    <div class="alert alert-warning mb-0">
                        <ul class="mb-0">
                            <?php foreach ($samples['errors'] as $error) { ?>
                                <li><?= htmlspecialcharsbx($error) ?></li>
                            <?php } ?>
                        </ul>
                    </div>
                <?php } else { ?>
                    <table class="table table-sm mb-0">
                        <thead>
                        <tr>
                            <th>Поле</th>
                            <th>Значение</th>
                            <th>На портале</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><code>CONTACT_ID</code></td>
                            <td><strong><?= (int)$samples['contactId'] ?></strong></td>
                            <td><?= htmlspecialcharsbx((string)$samples['contactLabel']) ?></td>
                        </tr>
                        <tr>
                            <td><code>BRAND_ID</code></td>
                            <td><strong><?= (int)$samples['brandId'] ?></strong></td>
                            <td><?= htmlspecialcharsbx((string)$samples['brandLabel']) ?></td>
                        </tr>
                        <tr>
                            <td><code>MODEL_ID</code></td>
                            <td><strong><?= (int)$samples['modelId'] ?></strong></td>
                            <td><?= htmlspecialcharsbx((string)$samples['modelLabel']) ?></td>
                        </tr>
                        <tr>
                            <td><code>id</code></td>
                            <td><strong><?= (int)$samples['vehicleId'] > 0 ? (int)$samples['vehicleId'] : '—' ?></strong></td>
                            <td>
                                <?php if ((int)$samples['vehicleId'] > 0) { ?>
                                    <?= htmlspecialcharsbx((string)$samples['vehicleLabel']) ?>
                                <?php } else { ?>
                                    появится после add (автотест создаёт сам)
                                <?php } ?>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                <?php } ?>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">Вебхуки</div>
            <div class="card-body">
                <?php if ($webhooks === []) { ?>
                    <p>Создайте вебхуки: <a href="install_webhooks.php">install_webhooks.php</a></p>
                <?php } else { ?>
                    <a class="btn btn-outline-secondary btn-sm mb-3" href="?resync_webhooks=1">Обновить примеры в генераторе</a>
                    <table class="table table-sm">
                        <thead>
                        <tr>
                            <th>Операция</th>
                            <th>Метод</th>
                            <th>Параметры</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $labels = ['list' => 'Список', 'add' => 'Добавить', 'update' => 'Обновить', 'delete' => 'Удалить'];
                        foreach (['list', 'add', 'update', 'delete'] as $code) {
                            if (!isset($webhooks[$code])) {
                                continue;
                            }
                            $hook = $webhooks[$code];
                            $method = (string)($hook['method'] ?? '');
                            $params = $hints[$method] ?? [];
                            ?>
                            <tr>
                                <td><?= htmlspecialcharsbx($labels[$code]) ?></td>
                                <td><code><?= htmlspecialcharsbx($method) ?></code></td>
                                <td>
                                    <?php foreach ($params as $name => $value) { ?>
                                        <span><code><?= htmlspecialcharsbx((string)$name) ?></code>=<?= htmlspecialcharsbx((string)$value) ?></span><br>
                                    <?php } ?>
                                </td>
                                <td><a href="<?= htmlspecialcharsbx((string)$hook['editUrl']) ?>">открыть</a></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                <?php } ?>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">Автопрогон</div>
            <div class="card-body">
                <p>Лог: <code>local/logs/otus_autoservice_rest_vehicle.log</code></p>
                <?php if ($samples['ok'] && $webhooks !== []) { ?>
                    <a class="btn btn-primary" href="?run=1">Запустить полный CRUD-тест</a>
                <?php } else { ?>
                    <button class="btn btn-primary" disabled>Запустить полный CRUD-тест</button>
                <?php } ?>

                <?php if (is_array($testResult)) { ?>
                    <hr>
                    <?php if (!empty($testResult['success'])) { ?>
                        <div class="alert alert-success">
                            Готово. Авто ID <?= (int)($testResult['createdVehicleId'] ?? 0) ?>,
                            госномер <?= htmlspecialcharsbx((string)($testResult['plate'] ?? '')) ?> — создано и удалено.
                        </div>
                    <?php } else { ?>
                        <div class="alert alert-danger">
                            <?= htmlspecialcharsbx((string)($testResult['error'] ?? 'Ошибка')) ?>
                        </div>
                    <?php } ?>
                    <?php if (!empty($testResult['steps']) && is_array($testResult['steps'])) { ?>
                        <?php foreach ($testResult['steps'] as $step) { ?>
                            <h6 class="mt-3"><?= htmlspecialcharsbx((string)($step['title'] ?? '')) ?></h6>
                            <pre class="bg-white border p-2 small"><?= htmlspecialcharsbx(
                                json_encode($step['response'] ?? [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
                            ) ?></pre>
                        <?php } ?>
                    <?php } ?>
                <?php } ?>
            </div>
        </div>

        <p class="small text-muted">
            <?= htmlspecialcharsbx(VehicleService::METHOD_LIST) ?>,
            <?= htmlspecialcharsbx(VehicleService::METHOD_ADD) ?>,
            <?= htmlspecialcharsbx(VehicleService::METHOD_UPDATE) ?>,
            <?= htmlspecialcharsbx(VehicleService::METHOD_DELETE) ?>
        </p>
    <?php } ?>
</div>
</body>
</html>
<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php';