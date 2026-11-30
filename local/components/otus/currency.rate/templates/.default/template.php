<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arParams */
/** @var array $arResult */
/** @var CBitrixComponentTemplate $this */

use Bitrix\Main\Localization\Loc;

$this->setFrameMode(true);
Loc::loadMessages(__FILE__);
?>
<div class="otus-currency-rate card shadow-sm">
    <div class="card-body">
        <h5 class="card-title"><?= Loc::getMessage('OTUS_CURRENCY_RATE_TITLE'); ?></h5>
        <p class="card-text mb-1">
            <strong><?= htmlspecialcharsbx($arResult['CURRENCY_NAME']); ?></strong>
            <span class="text-muted">(<?= htmlspecialcharsbx($arResult['CURRENCY']); ?>)</span>
        </p>
        <p class="card-text fs-5 mb-1"><?= htmlspecialcharsbx($arResult['RATE_FORMATTED']); ?></p>
        <?php if ($arResult['DATE_RATE_FORMATTED'] !== ''): ?>
            <p class="card-text text-muted small mb-0">
                <?= Loc::getMessage('OTUS_CURRENCY_RATE_DATE', [
                    '#DATE#' => htmlspecialcharsbx($arResult['DATE_RATE_FORMATTED']),
                ]); ?>
            </p>
        <?php endif; ?>
    </div>
</div>