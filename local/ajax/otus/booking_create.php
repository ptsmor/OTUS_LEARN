<?php

define('NO_KEEP_STATISTIC', true);
define('STOP_STATISTICS', true);
define('NO_AGENT_STATISTIC', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use App\Booking\BookingService;
use Bitrix\Main\Context;
use Bitrix\Main\Web\Json;

global $USER;

header('Content-Type: application/json; charset=UTF-8');

if (!$USER->IsAuthorized()) {
    echo Json::encode(['success' => false, 'errors' => ['Требуется авторизация']]);
    return;
}

if (!check_bitrix_sessid()) {
    echo Json::encode(['success' => false, 'errors' => ['Неверный sessid']]);
    return;
}

$request = Context::getCurrent()->getRequest();

$settings = $request->getPost('settings');
if (is_string($settings) && $settings !== '') {
    $decoded = json_decode($settings, true);
    $settings = is_array($decoded) ? $decoded : [];
}
if (!is_array($settings)) {
    $settings = [];
}

$service = new BookingService();
$result = $service->create(
    $settings,
    (int)$request->getPost('doctorId'),
    (int)$request->getPost('procedureId'),
    (string)$request->getPost('patientName'),
    (string)$request->getPost('bookingTime')
);

echo Json::encode($result);