/*
 * exp_app_market: the crypto payment page asks the market every 15 seconds whether the transfer is confirmed
 * ([data-expmkt-pay] holds the check URL) and moves on to the receipt when it is.
 */
(function () {
    'use strict';
    var box = document.querySelector('[data-expmkt-pay]');
    if (!box || !window.fetch) {
        return;
    }
    var state = box.querySelector('[data-expmkt-pay-state]');
    var url = box.getAttribute('data-expmkt-pay');
    function check() {
        fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.next) {
                    window.location.href = data.next;
                    return;
                }
                if (state && data.message) {
                    state.textContent = data.message;
                }
                window.setTimeout(check, 15000);
            })
            .catch(function () { window.setTimeout(check, 30000); });
    }
    window.setTimeout(check, 15000);
}());
