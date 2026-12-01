(function () {
    'use strict';

    if (!window.BX) {
        return;
    }

    BX.namespace('Otus.Booking');
    BX.Otus.Booking.lastPopupId = null;

    /**
     * Закрывает предыдущий попап записи.
     *
     * @return void
     */
    BX.Otus.Booking.closeAny = function () {
        if (!BX.Otus.Booking.lastPopupId) {
            return;
        }

        var popup = BX.PopupWindowManager.getPopupById(BX.Otus.Booking.lastPopupId);
        if (popup) {
            popup.close();
            popup.destroy();
        }

        BX.Otus.Booking.lastPopupId = null;
    };

    /**
     * Открывает попап записи клиента.
     *
     * @param {Object} params doctorId, procedureId, procedureName
     */
    BX.Otus.Booking.open = function (params) {
        BX.Otus.Booking.closeAny();

        var settings = window.OTUS_BOOKING_SETTINGS || {};
        var messages = BX.message;
        var popupId = 'otus-procedure-booking-' + params.procedureId + '-' + Date.now();
        var patientFieldId = popupId + '-patient';
        var timeFieldId = popupId + '-time';

        var content = BX.create('div', {
            props: { className: 'otus-booking-popup' },
            children: [
                BX.create('p', {
                    props: { className: 'text-muted', style: 'margin:0 0 12px;' },
                    text: params.procedureName || '',
                }),
                BX.create('div', {
                    props: { className: 'ui-ctl ui-ctl-textbox ui-ctl-w100' },
                    children: [
                        BX.create('div', {
                            props: { className: 'ui-ctl-label-text' },
                            text: messages.OTUS_BOOKING_LABEL_PATIENT || 'ФИО клиента',
                        }),
                        BX.create('input', {
                            props: {
                                type: 'text',
                                className: 'ui-ctl-element',
                                id: patientFieldId,
                                autocomplete: 'off',
                            },
                            attrs: { value: '' },
                        }),
                    ],
                }),
                BX.create('div', {
                    props: { className: 'ui-ctl ui-ctl-textbox ui-ctl-w100', style: 'margin-top:12px;' },
                    children: [
                        BX.create('div', {
                            props: { className: 'ui-ctl-label-text' },
                            text: messages.OTUS_BOOKING_LABEL_TIME || 'Время записи',
                        }),
                        BX.create('input', {
                            props: {
                                type: 'text',
                                className: 'ui-ctl-element otus-booking-datetime',
                                id: timeFieldId,
                                autocomplete: 'off',
                            },
                            attrs: { value: '' },
                        }),
                    ],
                }),
            ],
        });

        var popup = BX.PopupWindowManager.create(popupId, null, {
            width: 420,
            autoHide: false,
            overlay: true,
            draggable: true,
            closeByEsc: true,
            titleBar: messages.OTUS_BOOKING_POPUP_TITLE || 'Записать клиента',
            content: content,
            events: {
                onPopupClose: function () {
                    this.destroy();
                },
            },
            buttons: [
                new BX.PopupWindowButton({
                    text: messages.OTUS_BOOKING_BTN_SAVE || 'Записать',
                    className: 'ui-btn ui-btn-success',
                    events: {
                        click: function () {
                            BX.Otus.Booking.submit(popup, params, settings, patientFieldId, timeFieldId);
                        },
                    },
                }),
                new BX.PopupWindowButton({
                    text: messages.OTUS_BOOKING_BTN_CLOSE || 'Закрыть',
                    className: 'ui-btn ui-btn-link',
                    events: {
                        click: function () {
                            popup.close();
                        },
                    },
                }),
            ],
        });

        BX.Otus.Booking.lastPopupId = popupId;
        popup.show();

        var timeInput = BX(timeFieldId);
        if (timeInput) {
            BX.bind(timeInput, 'click', function () {
                if (BX.calendar) {
                    BX.calendar({
                        node: timeInput,
                        field: timeInput,
                        bTime: true,
                        bSetFocus: false,
                    });
                }
            });
        }

        var patientInput = BX(patientFieldId);
        if (patientInput) {
            patientInput.value = '';
            patientInput.focus();
        }
    };

    /**
     * Отправка формы на сервер.
     */
    BX.Otus.Booking.submit = function (popup, params, settings, patientFieldId, timeFieldId) {
        var messages = BX.message;
        var patient = BX(patientFieldId);
        var time = BX(timeFieldId);

        var patientName = patient ? patient.value.trim() : '';
        var bookingTime = time ? time.value.trim() : '';

        if (!patientName) {
            alert(messages.OTUS_BOOKING_ERR_PATIENT || 'Введите ФИО клиента');
            return;
        }

        if (!bookingTime) {
            alert(messages.OTUS_BOOKING_ERR_TIME || 'Выберите дату и время');
            return;
        }

        BX.ajax({
            url: '/local/ajax/otus/booking_create.php',
            method: 'POST',
            dataType: 'json',
            data: {
                sessid: BX.bitrix_sessid(),
                doctorId: params.doctorId,
                procedureId: params.procedureId,
                patientName: patientName,
                bookingTime: bookingTime,
                settings: settings,
            },
            onsuccess: function (data) {
                if (!data) {
                    alert('Ошибка сохранения');
                    return;
                }
                if (data.success) {
                    popup.close();
                    if (BX.UI && BX.UI.Notification && BX.UI.Notification.Center) {
                        BX.UI.Notification.Center.notify({
                            content: messages.OTUS_BOOKING_SUCCESS || 'Клиент записан',
                        });
                    } else {
                        alert(messages.OTUS_BOOKING_SUCCESS || 'Клиент записан');
                    }
                    return;
                }

                var errors = data.errors || ['Ошибка сохранения'];
                alert(errors.join('\n'));
            },
            onfailure: function () {
                alert('Ошибка запроса');
            },
        });
    };

    BX.ready(function () {
        BX.bindDelegate(
            document.body,
            'click',
            { className: 'otus-procedure-booking-link' },
            function (event) {
                event.preventDefault();

                var node = event.target;
                if (!node || !node.getAttribute) {
                    return;
                }

                if (!BX.hasClass(node, 'otus-procedure-booking-link')) {
                    node = BX.findParent(node, { className: 'otus-procedure-booking-link' });
                }

                if (!node) {
                    return;
                }

                BX.Otus.Booking.open({
                    doctorId: parseInt(node.getAttribute('data-doctor-id'), 10) || 0,
                    procedureId: parseInt(node.getAttribute('data-procedure-id'), 10) || 0,
                    procedureName: node.getAttribute('data-procedure-name') || '',
                });
            }
        );
    });
})();