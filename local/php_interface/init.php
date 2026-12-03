<?php

if (file_exists(__DIR__ . '/../../vendor/autoload.php'))
{
    require_once __DIR__ . '/../../vendor/autoload.php';
}

if (file_exists(__DIR__ . '/../App/autoload.php'))
{
    require_once __DIR__ . '/../App/autoload.php';
}

if (file_exists(__DIR__ . '/classes/Dadata.php'))
{
    require_once __DIR__ . '/classes/Dadata.php';
}

use App\Application\Event\ApplicationElementHandler;
use App\Application\Event\DealSyncHandler;
use App\Booking\Event\ElementHandler;
use App\Timeman\Event\WorkdayConfirmHandler;
use App\UserTypes\ProcedureBookingProperty;
use Bitrix\Main\EventManager;

$eventManager = EventManager::getInstance();

$eventManager->addEventHandler(
    'iblock',
    'OnIBlockPropertyBuildList',
    [ProcedureBookingProperty::class, 'GetUserTypeDescription']
);

$eventManager->addEventHandler(
    'iblock',
    'OnAfterIBlockElementAdd',
    [ElementHandler::class, 'onAfterElementAdd']
);

$eventManager->addEventHandler(
    'iblock',
    'OnAfterIBlockElementUpdate',
    [ElementHandler::class, 'onAfterElementUpdate']
);

$eventManager->addEventHandler(
    'main',
    'OnEpilog',
    [WorkdayConfirmHandler::class, 'onEpilog']
);

$eventManager->addEventHandler(
    'iblock',
    'OnAfterIBlockElementAdd',
    [ApplicationElementHandler::class, 'onAfterElementAdd']
);

$eventManager->addEventHandler(
    'iblock',
    'OnBeforeIBlockElementUpdate',
    [ApplicationElementHandler::class, 'onBeforeElementUpdate']
);

$eventManager->addEventHandler(
    'iblock',
    'OnAfterIBlockElementUpdate',
    [ApplicationElementHandler::class, 'onAfterElementUpdate']
);

$eventManager->addEventHandlerCompatible(
    'crm',
    'OnBeforeCrmDealUpdate',
    [DealSyncHandler::class, 'onBeforeDealUpdate']
);