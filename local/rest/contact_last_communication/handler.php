<?php

declare(strict_types=1);

use App\Crm\ContactLastCommunication\RestActivityHandler;
use App\Crm\ContactLastCommunication\RestAppSupport;

require_once __DIR__ . '/bootstrap.php';

$settingsPath = __DIR__ . '/settings.json';
$request = RestAppSupport::readIncomingEvent();

RestAppSupport::saveAuthFromPlacement($request, $settingsPath);

if (!empty($request['auth']) && is_array($request['auth'])) {
    RestAppSupport::mergeAuthIntoSettings($request['auth'], $settingsPath);
}

RestAppSupport::preferLocalRestEndpoint($settingsPath);

if (!RestAppSupport::isValidApplicationToken($request, $settingsPath)) {
    http_response_code(403);
    echo 'Invalid application_token';

    exit;
}

$eventLower = strtolower((string) ($request['event'] ?? ''));

if ($eventLower !== 'oncrmactivityadd') {
    http_response_code(200);
    echo 'ignored';

    exit;
}

$activityId = RestAppSupport::extractActivityIdFromEvent($request);
RestAppSupport::finishHttpResponseForBackgroundWork();

$restCaller = static fn (string $method, array $params = []): array => (array) CRest::call($method, $params);
$processResult = (new RestActivityHandler($restCaller))->handleActivityAdded($activityId);

CRest::setLog(
    [
        'request' => $request,
        'process' => $processResult,
    ],
    'onCrmActivityAdd'
);