<?php

namespace Otus\CrmNotes;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\Validators\LengthValidator;
use Bitrix\Main\Type\DateTime;

Loc::loadMessages(__FILE__);

/**
 * Запись, привязанная к элементу CRM (внешняя таблица модуля).
 */
class EntityNoteTable extends DataManager
{
    /**
     * Имя таблицы в БД.
     *
     * @return string
     */
    public static function getTableName(): string
    {
        return 'otus_crm_entity_note';
    }

    /**
     * Описание полей ORM.
     *
     * @return array
     */
    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configureTitle(Loc::getMessage('OTUS_CRMNOTES_FIELD_ID'))
                ->configurePrimary(true)
                ->configureAutocomplete(true),

            (new IntegerField('ENTITY_TYPE_ID'))
                ->configureTitle(Loc::getMessage('OTUS_CRMNOTES_FIELD_ENTITY_TYPE_ID'))
                ->configureRequired(true),

            (new IntegerField('ENTITY_ID'))
                ->configureTitle(Loc::getMessage('OTUS_CRMNOTES_FIELD_ENTITY_ID'))
                ->configureRequired(true),

            (new StringField('TITLE'))
                ->configureTitle(Loc::getMessage('OTUS_CRMNOTES_FIELD_TITLE'))
                ->configureRequired(true)
                ->addValidator(new LengthValidator(1, 255)),

            (new StringField('COMMENT'))
                ->configureTitle(Loc::getMessage('OTUS_CRMNOTES_FIELD_COMMENT'))
                ->addValidator(new LengthValidator(null, 2000)),

            (new DatetimeField('DATE_CREATE'))
                ->configureTitle(Loc::getMessage('OTUS_CRMNOTES_FIELD_DATE_CREATE'))
                ->configureDefaultValue(static function () {
                    return new DateTime();
                }),
        ];
    }
}