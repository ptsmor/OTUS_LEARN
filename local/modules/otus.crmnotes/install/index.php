<?php

use Bitrix\Main\Application;
use Bitrix\Main\EventManager;
use Bitrix\Main\IO\Directory;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;

Loc::loadMessages(__FILE__);

class otus_crmnotes extends CModule
{
    public $MODULE_ID = 'otus.crmnotes';
    public $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME;
    public $MODULE_DESCRIPTION;
    public $PARTNER_NAME;
    public $PARTNER_URI;

    /**
     * Конструктор описания модуля.
     */
    public function __construct()
    {
        $arModuleVersion = [];
        include __DIR__ . '/version.php';

        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        $this->MODULE_NAME = Loc::getMessage('OTUS_CRMNOTES_MODULE_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('OTUS_CRMNOTES_MODULE_DESC');
        $this->PARTNER_NAME = Loc::getMessage('OTUS_CRMNOTES_PARTNER_NAME');
        $this->PARTNER_URI = '';
    }

    /**
     * Установка модуля.
     *
     * @return bool
     */
    public function DoInstall(): bool
    {
        ModuleManager::registerModule($this->MODULE_ID);
        $this->InstallDB();
        $this->InstallEvents();
        $this->InstallFiles();

        return true;
    }

    /**
     * Удаление модуля.
     *
     * @return void
     */
    public function DoUninstall(): void
    {
        $this->UnInstallEvents();
        $this->UnInstallFiles();
        $this->UnInstallDB();
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }

    /**
     * Создание таблицы БД.
     *
     * @return bool
     */
    public function InstallDB(): bool
    {
        Loader::includeModule($this->MODULE_ID);
        $connection = Application::getConnection();
        $entity = \Otus\CrmNotes\EntityNoteTable::getEntity();

        if (!$connection->isTableExists($entity->getDBTableName())) {
            $entity->createDbTable();
        }

        return true;
    }

    /**
     * Удаление таблицы БД.
     *
     * @return bool
     */
    public function UnInstallDB(): bool
    {
        Loader::includeModule($this->MODULE_ID);
        $connection = Application::getConnection();
        $entity = \Otus\CrmNotes\EntityNoteTable::getEntity();

        if ($connection->isTableExists($entity->getDBTableName())) {
            $connection->dropTable($entity->getDBTableName());
        }

        return true;
    }

    /**
     * Регистрация обработчиков событий.
     *
     * @return void
     */
    public function InstallEvents(): void
    {
        $em = EventManager::getInstance();
        $em->registerEventHandler(
            'crm',
            'onEntityDetailsTabsInitialized',
            $this->MODULE_ID,
            '\\Otus\\CrmNotes\\Event\\CrmTabsHandler',
            'onTabsInit'
        );
    }

    /**
     * Снятие обработчиков событий.
     *
     * @return void
     */
    public function UnInstallEvents(): void
    {
        $em = EventManager::getInstance();
        $em->unRegisterEventHandler(
            'crm',
            'onEntityDetailsTabsInitialized',
            $this->MODULE_ID,
            '\\Otus\\CrmNotes\\Event\\CrmTabsHandler',
            'onTabsInit'
        );
    }

    /**
     * Копирование файлов компонента в /local/components/.
     *
     * @return bool
     */
    public function InstallFiles(): bool
    {
        $source = Application::getDocumentRoot() . '/local/modules/' . $this->MODULE_ID . '/install/components';
        if (Directory::isDirectoryExists($source)) {
            CopyDirFiles(
                $source,
                Application::getDocumentRoot() . '/local/components',
                true,
                true
            );
        }

        return true;
    }

    /**
     * Удаление скопированных файлов компонента.
     *
     * @return bool
     */
    public function UnInstallFiles(): bool
    {
        Directory::deleteDirectory(
            Application::getDocumentRoot() . '/local/components/otus/crm.entity.notes'
        );

        return true;
    }
}