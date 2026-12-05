<?php

declare(strict_types=1);

use Bitrix\Main\Loader;

define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_SECURITY_SHOW_MESSAGE', true);

$documentRoot = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
if ($documentRoot === '') {
    http_response_code(500);
    echo 'DOCUMENT_ROOT is not set';

    exit;
}

require_once $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

if (!Loader::includeModule('main')) {
    http_response_code(500);
    echo 'main module not loaded';

    exit;
}

require_once $documentRoot . '/local/App/autoload.php';

$credentialsFile = __DIR__ . '/app_credentials.php';
if (!is_file($credentialsFile)) {
    http_response_code(500);
    echo 'Create app_credentials.php from app_credentials.example.php';

    exit;
}

require_once $credentialsFile;
require_once __DIR__ . '/crest.php';

if (!defined('C_REST_IGNORE_SSL')) {
    define('C_REST_IGNORE_SSL', true);
}