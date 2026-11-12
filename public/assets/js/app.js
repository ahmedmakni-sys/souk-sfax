/*
 * Souk Sfax — JavaScript commun à toutes les pages.
 *
 *  Souk.api(path, {method, body})  appel de l'API REST avec fetch() → { ok, status, data }
 *  Souk.h(tag, attrs, ...enfants)  création d'éléments HTML SANS innerHTML (protection XSS)
 *  Souk.prix(n)                    45.5 → "45,500 DT"
 *  Souk.toast(message, type)       petite notification en bas de l'écran
 *  Souk.erreursFormulaire(form, details)  affiche les erreurs 422 sous chaque champ
 *  Souk.confirmer(message)         boîte de confirmation (Promise<boolean>)
 *  Souk.majBadgePanier(n)          met à jour le compteur du panier dans l'en-tête
 */
(function () {
    'use strict';

    const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.content ?? '';
    const baseUrl = meta('base-url').replace(/\/$/, '');

    // ---------- Appels à l'API ----------
    async function api(path, { method = 'GET', body = null } = {}) {
        const headers = { Accept: 'application/json' };
        if (method !== 'GET') {
            headers['X-CSRF-Token'] = meta('csrf-token'); // jeton anti-CSRF
        }
        let payload = body;
        if (body !== null && !(body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
            payload = JSON.stringify(body);
        }
        let response;
        try {
            response = await fetch(baseUrl + path, { method, headers, body: payload, credentials: 'same-origin' });
        } catch (e) {
            return { ok: false, status: 0, data: { error: 'Connexion au serveur impossible.' } };
        }
        const data = response.status === 204 ? null : await response.json().catch(() => null);
        return { ok: response.ok, status: response.status, data };
    }

    // ---------- Construction du DOM ----------
    // h('a', {href: '/x', class: 'btn'}, 'Texte', h('i', {class: 'bi bi-cart'}))
    // Les textes passent par createTextNode : une balise <script> dans un nom de produit reste du texte.
    function h(tag, attrs = {}, ...children) {
        const el = document.createElement(tag);
        for (const [key, value] of Object.entries(attrs || {})) {
            if (value === null || value === undefined || value === false) continue;
            if (key.startsWith('on') && typeof value === 'function') {
                el.addEventListener(key.slice(2).toLowerCase(), value);
            } else if (key === 'dataset') {
                Object.assign(el.dataset, value);
            } else {
                el.setAttribute(key, value === true ? '' : String(value));
            }
        }
        for (const child of children.flat()) {
            if (child === null || child === undefined || child === false) continue;
            el.append(child instanceof Node ? child : document.createTextNode(String(child)));
        }
        return el;
    }

    const prix = (n) => Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 3, maximumFractionDigits: 3 }).replace(/ /g, ' ') + ' DT';

    // ---------- Notifications ----------
    function toast(message, type = 'success') {
        let zone = document.getElementById('souk-toasts');
        if (!zone) {
            zone = h('div', { id: 'souk-toasts', class: 'souk-toasts', 'aria-live': 'polite' });
            document.body.append(zone);
        }
        const icons = { success: 'check-circle', danger: 'x-octagon', warning: 'exclamation-triangle', info: 'info-circle' };
        const t = h('div', { class: `souk-toast souk-toast--${type}`, role: 'status' },
            h('i', { class: `bi bi-${icons[type] || 'info-circle'}` }), h('span', {}, message));
        zone.append(t);
        setTimeout(() => t.classList.add('is-leaving'), 3800);
        setTimeout(() => t.remove(), 4300);
    }

    // ---------- Erreurs de formulaire (réponse 422 : details = {champ: message}) ----------
    function effacerErreurs(form) {
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback.js-error').forEach((el) => el.remove());
    }

    function erreursFormulaire(form, details = {}) {
        effacerErreurs(form);
        let premier = null;
        for (const [champ, message] of Object.entries(details || {})) {
            const input = form.querySelector(`[name="${CSS.escape(champ)}"]`);
            if (!input) continue;
            input.classList.add('is-invalid');
            const feedback = h('div', { class: 'invalid-feedback js-error' }, message);
            (input.closest('.input-group') || input).after(feedback);
            premier ??= input;
        }
        premier?.focus();
    }

    // Affiche le message d'une réponse d'erreur de l'API
    function erreurApi(res, form = null) {
        if (form && (res.status === 422 || res.data?.details)) {
            erreursFormulaire(form, res.data?.details);
            if (res.status === 422) {
                toast('Merci de corriger les champs indiqués.', 'warning');
                return;
            }
        }
        if (res.status === 401) {
            toast('Votre session a expiré : reconnectez-vous.', 'warning');
            return;
        }
        if (res.status === 403 && res.data?.details?.csrf) {
            toast('Session expirée : la page va être rechargée.', 'warning');
            setTimeout(() => location.reload(), 1500);
            return;
        }
        toast(res.data?.error || 'Une erreur est survenue.', 'danger');
    }

    // ---------- Confirmation (remplace confirm(), bloquant et peu esthétique) ----------
    function confirmer(message, { titre = 'Confirmation', bouton = 'Confirmer', danger = true } = {}) {
        return new Promise((resolve) => {
            const modalEl = h('div', { class: 'modal fade', tabindex: '-1' },
                h('div', { class: 'modal-dialog modal-dialog-centered' },
                    h('div', { class: 'modal-content' },
                        h('div', { class: 'modal-header' }, h('h2', { class: 'modal-title fs-5' }, titre),
                            h('button', { type: 'button', class: 'btn-close', 'data-bs-dismiss': 'modal', 'aria-label': 'Fermer' })),
                        h('div', { class: 'modal-body' }, h('p', { class: 'mb-0' }, message)),
                        h('div', { class: 'modal-footer' },
                            h('button', { type: 'button', class: 'btn btn-light', 'data-bs-dismiss': 'modal' }, 'Annuler'),
                            h('button', { type: 'button', class: danger ? 'btn btn-danger js-ok' : 'btn btn-souk js-ok' }, bouton)))));
            document.body.append(modalEl);
            const modal = new bootstrap.Modal(modalEl);
            let resultat = false;
            modalEl.querySelector('.js-ok').addEventListener('click', () => { resultat = true; modal.hide(); });
            modalEl.addEventListener('hidden.bs.modal', () => { modalEl.remove(); resolve(resultat); });
            modal.show();
        });
    }

    // ---------- Panier : compteur dans l'en-tête ----------
    function majBadgePanier(n) {
        document.querySelectorAll('.js-cart-count').forEach((el) => {
            el.textContent = n;
            el.hidden = n === 0;
            el.classList.remove('bump'); void el.offsetWidth; el.classList.add('bump');
        });
    }

    // Ajout au panier depuis n'importe quel bouton [data-add-to-cart="id"]
    async function ajouterAuPanier(produitId, quantite = 1, bouton = null) {
        bouton?.setAttribute('disabled', '');
        const res = await api('/api/panier/items', { method: 'POST', body: { produit_id: Number(produitId), quantite: Number(quantite) } });
        bouton?.removeAttribute('disabled');
        if (!res.ok) {
            erreurApi(res);
            return false;
        }
        majBadgePanier(res.data.data.nb_articles);
        toast('Ajouté au panier ✓');
        return true;
    }

    document.addEventListener('click', (event) => {
        const bouton = event.target.closest('[data-add-to-cart]');
        if (!bouton) return;
        event.preventDefault();
        const qteInput = bouton.dataset.qtyInput ? document.querySelector(bouton.dataset.qtyInput) : null;
        ajouterAuPanier(bouton.dataset.addToCart, qteInput ? qteInput.value : 1, bouton);
    });

    // Sélecteur de quantité [data-qty] : boutons − / + bornés par min / max de l'input
    document.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-qty] [data-step]');
        if (!btn) return;
        const input = btn.closest('[data-qty]').querySelector('input');
        const min = Number(input.min || 1), max = Number(input.max || 99);
        const v = Math.min(max, Math.max(min, (Number(input.value) || min) + Number(btn.dataset.step)));
        input.value = v;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    window.Souk = {
        api, h, prix, toast, confirmer, erreursFormulaire, effacerErreurs, erreurApi,
        majBadgePanier, ajouterAuPanier, url: (path) => baseUrl + path,
    };
})();
