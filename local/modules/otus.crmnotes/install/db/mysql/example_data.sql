-- Пример данных для проверки ДЗ (подставьте ENTITY_ID существующего элемента CRM).
-- ENTITY_TYPE_ID: 1 — лид, 2 — сделка, 3 — контакт, 4 — компания.

INSERT INTO otus_crm_entity_note (ENTITY_TYPE_ID, ENTITY_ID, TITLE, COMMENT, DATE_CREATE)
VALUES
    (1, 1, 'Первичный контакт', 'Запрос прайса по e-mail', NOW()),
    (1, 1, 'Квалификация', 'Бюджет подтверждён', NOW());