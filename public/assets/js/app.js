/*
 * Souk Sfax — JavaScript commun.
 * Souk.api() : petite enveloppe autour de fetch() pour appeler l'API REST.
 *  - ajoute le jeton CSRF (lu dans <meta name="csrf-token">) aux requêtes qui modifient des données ;
 *  - envoie / reçoit du JSON ;
 *  - renvoie toujours { ok, status, data }.
 */
(function () {
    'use strict';

    const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.content ?? '';
    const baseUrl = meta('base-url').replace(/\/$/, '');

    async function api(path, { method = 'GET', body = null } = {}) {
        const headers = { Accept: 'application/json' };
        if (method !== 'GET') {
            headers['X-CSRF-Token'] = meta('csrf-token');
        }
        let payload = body;
        if (body !== null && !(body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
            payload = JSON.stringify(body);
        }
        const response = await fetch(baseUrl + path, { method, headers, body: payload, credentials: 'same-origin' });
        const data = response.status === 204 ? null : await response.json().catch(() => null);
        return { ok: response.ok, status: response.status, data };
    }

    window.Souk = { api, url: (path) => baseUrl + path };
})();
