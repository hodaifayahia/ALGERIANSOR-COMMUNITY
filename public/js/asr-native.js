/*
 * ASR Android bridge (Phase 10 contract §6.2, ADR-126/130). Runs only inside the Capacitor shell.
 * - Push: registers the FCM token on the web session (POST to the asr-native-devices meta, CSRF cookie header) when the
 *   app advertises push=1 in its user agent; asks for permission once and respects a denial.
 * - Taps and App Links: navigates only to URLs of this origin.
 * No bearer token is ever stored here; localStorage keeps only the last registered token and user.
 */
(function () {
    'use strict';

    var cap = window.Capacitor;

    if (!cap || typeof cap.isNativePlatform !== 'function' || !cap.isNativePlatform()) {
        return;
    }

    var plugins = cap.Plugins || {};
    var TOKEN_KEY = 'asr.push.token';
    var USER_KEY = 'asr.push.user';
    var ASKED_KEY = 'asr.push.asked';

    function meta(name) {
        var element = document.querySelector('meta[name="' + name + '"]');

        return element ? element.getAttribute('content') : null;
    }

    function storageGet(key) {
        try {
            return window.localStorage.getItem(key);
        } catch (error) {
            return null;
        }
    }

    function storageSet(key, value) {
        try {
            window.localStorage.setItem(key, value);
        } catch (error) {}
    }

    function sameOrigin(url) {
        try {
            return new URL(url, window.location.href).origin === window.location.origin;
        } catch (error) {
            return false;
        }
    }

    function open(url) {
        if (typeof url !== 'string' || url === '' || !sameOrigin(url)) {
            return;
        }

        var target = new URL(url, window.location.href).href;

        if (target !== window.location.href) {
            window.location.assign(target);
        }
    }

    function xsrfToken() {
        var match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);

        if (!match) {
            return null;
        }

        try {
            return decodeURIComponent(match[1]);
        } catch (error) {
            return null;
        }
    }

    function channelName() {
        var lang = (document.documentElement.lang || 'ar').slice(0, 2);
        var names = { ar: 'إشعارات ASR', fr: 'Notifications ASR', en: 'ASR notifications' };

        return names[lang] || names.ar;
    }

    function sendToken(endpoint, user, token) {
        if (storageGet(TOKEN_KEY) === token && storageGet(USER_KEY) === user) {
            return;
        }

        var headers = { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        var xsrf = xsrfToken();

        if (xsrf) {
            headers['X-XSRF-TOKEN'] = xsrf;
        }

        window.fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: headers,
            body: JSON.stringify({ token: token, platform: 'android', name: 'ASR Android' }),
        }).then(function (response) {
            if (response.ok) {
                storageSet(TOKEN_KEY, token);
                storageSet(USER_KEY, user);
            }
        }).catch(function () {});
    }

    function setUpPush() {
        var push = plugins.PushNotifications;
        var endpoint = meta('asr-native-devices');
        var user = meta('asr-native-user') || '';
        var agent = navigator.userAgent || '';

        if (!push || !endpoint || !sameOrigin(endpoint) || agent.indexOf('ASRApp/') === -1 || !/push=1/.test(agent)) {
            return;
        }

        push.addListener('registration', function (result) {
            if (result && typeof result.value === 'string' && result.value !== '') {
                sendToken(endpoint, user, result.value);
            }
        });

        Promise.resolve(push.createChannel ? push.createChannel({ id: 'asr_default', name: channelName(), importance: 4 }) : null)
            .catch(function () {})
            .then(function () {
                return push.checkPermissions();
            })
            .then(function (status) {
                if (status.receive === 'prompt' || status.receive === 'prompt-with-rationale') {
                    if (storageGet(ASKED_KEY) === '1') {
                        return status;
                    }

                    storageSet(ASKED_KEY, '1');

                    return push.requestPermissions();
                }

                return status;
            })
            .then(function (status) {
                if (status && status.receive === 'granted') {
                    return push.register();
                }
            })
            .catch(function () {});
    }

    function setUpNavigation() {
        var push = plugins.PushNotifications;
        var app = plugins.App;

        if (push) {
            push.addListener('pushNotificationActionPerformed', function (action) {
                var data = action && action.notification && action.notification.data;

                open(data && data.url);
            });
        }

        if (app) {
            app.addListener('appUrlOpen', function (event) {
                open(event && event.url);
            });

            if (typeof app.getLaunchUrl === 'function') {
                app.getLaunchUrl().then(function (result) {
                    var url = result && result.url;
                    var handled = null;

                    try {
                        handled = window.sessionStorage.getItem('asr.native.launch');
                        window.sessionStorage.setItem('asr.native.launch', url || '');
                    } catch (error) {}

                    if (url && url !== handled) {
                        open(url);
                    }
                }).catch(function () {});
            }
        }
    }

    setUpNavigation();
    setUpPush();
})();
