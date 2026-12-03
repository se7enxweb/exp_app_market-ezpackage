/*
 * exp_app_market:
 * - the crypto payment page asks the market every 15 seconds whether the transfer is confirmed ([data-expmkt-pay] holds
 *   the check URL) and moves on to the receipt when it is;
 * - an app page with a German description shows it to a browser whose first language is German, unless the visitor
 *   chose a language ((lang)/en or (lang)/de in the address: [data-expmkt-lang] is not empty). The page is the same for
 *   every visitor, so a cached copy stays right; without script the siteaccess's language and the links decide.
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

(function () {
    'use strict';
    var page = document.querySelector('[data-expmkt-lang]');
    if (!page || page.getAttribute('data-expmkt-lang') !== '') {
        return;
    }
    var languages = navigator.languages && navigator.languages.length ? navigator.languages : [navigator.language || ''];
    var wanted = String(languages[0] || '').toLowerCase().indexOf('de') === 0 ? 'de' : 'en';
    if (!page.querySelector('[data-expmkt-lang-text="de"]')) {
        return;
    }
    var texts = page.querySelectorAll('[data-expmkt-lang-text]');
    var i;
    for (i = 0; i < texts.length; i += 1) {
        var lang = texts[i].getAttribute('data-expmkt-lang-text');
        // an English caption without a German one stays visible in German too
        var keep = lang === 'en' && wanted === 'de' && texts[i].parentNode.querySelector('[data-expmkt-lang-text="de"]') === null;
        texts[i].hidden = !(lang === wanted || keep);
    }
    var links = page.querySelectorAll('[data-expmkt-lang-link]');
    for (i = 0; i < links.length; i += 1) {
        if (links[i].getAttribute('data-expmkt-lang-link') === wanted) {
            links[i].setAttribute('aria-current', 'true');
        } else {
            links[i].removeAttribute('aria-current');
        }
    }
}());
