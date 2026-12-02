(function () {
    'use strict';

    if (!window.BX) {
        return;
    }

    BX.namespace('Otus.Timeman.Workday');

    var POPUP_ID = 'otus-workday-confirm-popup';
    var pendingProceed = null;
    var pendingButton = null;
    var pendingXhr = null;
    var pendingXhrBody = null;
    var nativeXhrSend = null;
    var confirmPopup = null;
    var allowNativeTimemanAction = false;
    var captureBound = false;
    var modalOpen = false;

    /**
     * Тексты модального окна по режиму start | continue.
     *
     * @param {string} mode
     * @return {{title: string, text: string, button: string}}
     */
    function getTexts(mode) {
        var messages = BX.message || {};
        var isContinue = mode === 'continue';

        return {
            title: isContinue
                ? (messages.OTUS_WORKDAY_CONFIRM_TITLE_CONTINUE || '')
                : (messages.OTUS_WORKDAY_CONFIRM_TITLE_START || ''),
            text: isContinue
                ? (messages.OTUS_WORKDAY_CONFIRM_TEXT_CONTINUE || '')
                : (messages.OTUS_WORKDAY_CONFIRM_TEXT_START || ''),
            button: isContinue
                ? (messages.OTUS_WORKDAY_CONFIRM_BTN_CONTINUE || '')
                : (messages.OTUS_WORKDAY_CONFIRM_BTN_START || ''),
        };
    }

    /**
     * Нормализует подпись кнопки.
     *
     * @param {HTMLElement} btn
     * @return {string}
     */
    function getButtonLabel(btn) {
        if (!btn) {
            return '';
        }

        var textEl = btn.querySelector
            ? btn.querySelector('.menu-popup-item-text, .menu-popup-item-title')
            : null;
        var raw = textEl
            ? (textEl.innerText || textEl.textContent)
            : (btn.innerText || btn.textContent);

        return String(raw || '')
            .replace(/\s+/g, ' ')
            .trim()
            .toLowerCase();
    }

    /**
     * Определяет режим по кнопке timeman.
     *
     * @param {HTMLElement} btn
     * @return {string|null}
     */
    function detectModeByButton(btn) {
        if (!btn) {
            return null;
        }

        var label = getButtonLabel(btn);
        if (label.indexOf('продолж') !== -1) {
            return 'continue';
        }
        if (label.indexOf('начать') !== -1) {
            return 'start';
        }

        if (btn.classList) {
            if (btn.classList.contains('ui-btn-icon-play')
                || btn.classList.contains('ui-btn-icon-unpause')) {
                return 'continue';
            }
            if (btn.classList.contains('ui-btn-icon-start')) {
                return 'start';
            }
        }

        return null;
    }

    /**
     * @param {string} label
     * @return {boolean}
     */
    function isWorktimeLabel(label) {
        return label.indexOf('продолж') !== -1
            || (label.indexOf('начать') !== -1 && label.indexOf('рабоч') !== -1)
            || label.indexOf('начать рабоч') !== -1
            || label === 'начать рабочий день'
            || label === 'продолжить рабочий день';
    }

    function shouldBypassGuard() {
        return allowNativeTimemanAction || modalOpen;
    }

    /**
     *
     * @return {void}
     */
    function resetTimemanUiLoading() {
        var selector = '.ui-btn-wait, .ui-btn--wait, .ui-btn-clock';
        var nodes = document.querySelectorAll(selector);
        var i;

        for (i = 0; i < nodes.length; i++) {
            var btn = nodes[i];
            if (confirmPopup && confirmPopup.popupContainer && confirmPopup.popupContainer.contains(btn)) {
                continue;
            }

            if (BX.removeClass) {
                BX.removeClass(btn, 'ui-btn-wait');
                BX.removeClass(btn, 'ui-btn--wait');
                BX.removeClass(btn, 'ui-btn-disabled');
                BX.removeClass(btn, 'ui-btn-clock');
            } else if (btn.classList) {
                btn.classList.remove('ui-btn-wait', 'ui-btn--wait', 'ui-btn-disabled', 'ui-btn-clock');
            }

            btn.removeAttribute('disabled');
        }
    }

    /**
     * Отменяет отложенный timeman.php или сбрасывает кнопку.
     *
     * @param {boolean} sendNow
     * @return {void}
     */
    function releasePendingXhr(sendNow) {
        var xhr = pendingXhr;
        var body = pendingXhrBody;

        pendingXhr = null;
        pendingXhrBody = null;

        if (!xhr) {
            return;
        }

        if (sendNow && nativeXhrSend) {
            nativeXhrSend.call(xhr, body);
            return;
        }

        try {
            xhr.abort();
        } catch (e) {
            /* XHR мог ещё не отправляться */
        }
    }

    /**
     * Полный сброс при закрытии модалки без подтверждения.
     *
     * @return {void}
     */
    function resetPendingAction() {
        modalOpen = false;
        pendingProceed = null;
        pendingButton = null;
        releasePendingXhr(false);
        resetTimemanUiLoading();
    }

    /**
     * @param {string} url
     * @return {boolean}
     */
    function isTimemanOpenRequest(url) {
        var normalized = String(url || '').toLowerCase();
        return normalized.indexOf('timeman.php') !== -1
            && (normalized.indexOf('action=open') !== -1 || normalized.indexOf('action=start') !== -1);
    }

    /**
     * Перехват только timeman.php?action=open.
     *
     * @return {void}
     */
    function bindTimemanXhrGuard() {
        if (BX.Otus.Timeman.Workday._xhrGuard || !window.XMLHttpRequest) {
            return;
        }

        BX.Otus.Timeman.Workday._xhrGuard = true;

        var xhrOpen = XMLHttpRequest.prototype.open;
        XMLHttpRequest.prototype.open = function (method, url) {
            this.__otusTimemanUrl = url;
            return xhrOpen.apply(this, arguments);
        };

        nativeXhrSend = XMLHttpRequest.prototype.send;
        XMLHttpRequest.prototype.send = function (body) {
            var self = this;

            if (!shouldBypassGuard() && isTimemanOpenRequest(self.__otusTimemanUrl)) {
                pendingXhr = self;
                pendingXhrBody = body;
                pendingProceed = function () {
                    releasePendingXhr(true);
                };
                pendingButton = null;
                BX.Otus.Timeman.Workday.showPopup('start');
                return;
            }

            return nativeXhrSend.apply(self, arguments);
        };
    }

    /**
     * @param {HTMLElement} node
     * @return {HTMLElement|null}
     */
    function findWorktimeActionButton(node) {
        var btn = BX.findParent(node, { className: 'ui-btn' })
            || BX.findParent(node, { className: 'menu-popup-item' })
            || BX.findParent(node, { tag: 'BUTTON' });

        if (!btn) {
            return null;
        }

        if (confirmPopup && confirmPopup.popupContainer && confirmPopup.popupContainer.contains(btn)) {
            return null;
        }

        var label = getButtonLabel(btn);
        if (label.indexOf('заверш') !== -1 || label.indexOf('законч') !== -1) {
            return null;
        }

        if (isWorktimeLabel(label)) {
            return btn;
        }

        if (!detectModeByButton(btn)) {
            return null;
        }

        var parent = btn;
        var depth = 0;
        while (parent && depth < 30) {
            if (parent.id === 'timeman_main'
                || parent.id === 'popup-window-content-timeman_main'
                || (parent.className && String(parent.className).indexOf('timeman') !== -1)
                || (parent.classList && parent.classList.contains('menu-popup'))
                || (parent.classList && parent.classList.contains('popup-window'))
                || (parent.classList && parent.classList.contains('menu-popup-items'))) {
                return btn;
            }
            parent = parent.parentNode;
            depth++;
        }

        return null;
    }

    /**
     * @param {IArguments|Array} args
     * @return {Function|null}
     */
    function extractProceed(args) {
        var list = args instanceof Array ? args : Array.prototype.slice.call(args);
        var i;
        var item;

        for (i = 0; i < list.length; i++) {
            item = list[i];
            if (!item) {
                continue;
            }
            if (typeof item === 'function') {
                return item;
            }
            if (typeof item.handler === 'function') {
                return item.handler;
            }
            if (typeof item.callback === 'function') {
                return item.callback;
            }
            if (typeof item.proceed === 'function') {
                return item.proceed;
            }
            if (item.getData && typeof item.getData === 'function') {
                var data = item.getData();
                if (data && typeof data.action === 'function') {
                    return data.action;
                }
                if (data && typeof data.callback === 'function') {
                    return data.callback;
                }
            }
        }

        return null;
    }

    /**
     * @param {HTMLElement} button
     * @return {void}
     */
    function triggerNativeClick(button) {
        if (!button) {
            return;
        }

        if (typeof BX.fireEvent === 'function') {
            BX.fireEvent(button, 'click');
            return;
        }

        if (typeof button.click === 'function') {
            button.click();
        }
    }

    /**
     * @param {Function|null} proceed
     * @param {HTMLElement|null} button
     * @return {void}
     */
    function runConfirmedAction(proceed, button) {
        allowNativeTimemanAction = true;

        if (typeof proceed === 'function') {
            proceed();
            window.setTimeout(function () {
                allowNativeTimemanAction = false;
            }, 0);
            return;
        }

        if (button) {
            window.setTimeout(function () {
                try {
                    triggerNativeClick(button);
                } finally {
                    window.setTimeout(function () {
                        allowNativeTimemanAction = false;
                    }, 50);
                }
            }, 80);
        } else {
            allowNativeTimemanAction = false;
        }
    }

    function onConfirmClick() {
        var proceed = pendingProceed;
        var button = pendingButton;

        pendingProceed = null;
        pendingButton = null;
        modalOpen = false;

        if (confirmPopup) {
            confirmPopup.close();
        }

        runConfirmedAction(proceed, button);
    }

    BX.Otus.Timeman.Workday.cancelPopup = function () {
        if (confirmPopup) {
            confirmPopup.close();
        }
        resetPendingAction();
    };

    BX.Otus.Timeman.Workday.showPopup = function (mode) {
        if (modalOpen) {
            return;
        }

        modalOpen = true;
        var texts = getTexts(mode);

        var content = BX.create('div', {
            props: { className: 'otus-workday-confirm__inner' },
            children: [
                BX.create('p', {
                    props: { className: 'otus-workday-confirm__text' },
                    text: texts.text,
                }),
            ],
        });

        if (!confirmPopup) {
            confirmPopup = BX.PopupWindowManager.create(POPUP_ID, null, {
                autoHide: false,
                closeByEsc: true,
                closeIcon: { right: '12px', top: '10px' },
                overlay: true,
                lightShadow: true,
                draggable: false,
                width: 420,
                className: 'otus-workday-confirm-popup',
                events: {
                    onPopupClose: function () {
                        if (!allowNativeTimemanAction) {
                            resetPendingAction();
                        }
                    },
                },
            });
        }

        confirmPopup.setTitleBar(texts.title);
        confirmPopup.setContent(content);
        confirmPopup.setButtons([
            new BX.PopupWindowButton({
                text: texts.button,
                className: 'popup-window-button ui-btn ui-btn-md ui-btn-light-border otus-workday-confirm__submit',
                events: {
                    click: function () {
                        onConfirmClick();
                    },
                },
            }),
        ]);
        confirmPopup.show();
    };

    /**
     * @param {string} mode
     * @return {boolean|void}
     */
    function onBeforeDayAction(mode) {
        if (shouldBypassGuard()) {
            return true;
        }

        var proceed = extractProceed(arguments);

        if (typeof proceed === 'function') {
            pendingProceed = proceed;
            pendingButton = null;
            BX.Otus.Timeman.Workday.showPopup(mode);
            return false;
        }

        return true;
    }

    function handleWorktimeClick(event) {
        if (shouldBypassGuard()) {
            return;
        }

        var button = findWorktimeActionButton(event.target);
        if (!button) {
            return;
        }

        var label = getButtonLabel(button);
        var mode = detectModeByButton(button);
        if (!mode) {
            if (label.indexOf('продолж') !== -1) {
                mode = 'continue';
            } else if (isWorktimeLabel(label)) {
                mode = 'start';
            }
        }

        if (!mode) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        if (event.stopImmediatePropagation) {
            event.stopImmediatePropagation();
        }

        pendingButton = button;
        pendingProceed = null;
        pendingXhr = null;
        pendingXhrBody = null;
        BX.Otus.Timeman.Workday.showPopup(mode);
    }

    function bindCaptureClick() {
        if (captureBound) {
            return;
        }

        captureBound = true;
        document.addEventListener('click', handleWorktimeClick, true);
    }

    function registerBeforeEvent(eventName, mode) {
        BX.addCustomEvent(eventName, function () {
            return onBeforeDayAction.apply(null, [mode].concat(Array.prototype.slice.call(arguments)));
        });
    }

    BX.Otus.Timeman.Workday.init = function () {
        bindTimemanXhrGuard();
        registerBeforeEvent('onBeforeTimeManDayStart', 'start');
        registerBeforeEvent('onBeforeTimeManDayContinue', 'continue');

        if (BX.Event && BX.Event.EventEmitter && typeof BX.Event.EventEmitter.subscribe === 'function') {
            BX.Event.EventEmitter.subscribe('BX.Timeman.Worktime:onBeforeContinue', function (event) {
                if (shouldBypassGuard()) {
                    return;
                }
                var data = event.getData && event.getData();
                var action = data && (data.action || data.callback);
                if (typeof action === 'function') {
                    pendingProceed = action;
                    pendingButton = null;
                    BX.Otus.Timeman.Workday.showPopup('continue');
                }
            });
        }
    };

    bindCaptureClick();

    BX.ready(function () {
        BX.Otus.Timeman.Workday.init();
    });
})();