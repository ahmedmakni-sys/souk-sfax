/*
 * Panier « à la Jumia » : tout se met à jour sans recharger la page.
 *   GET    /api/panier                      au chargement
 *   PATCH  /api/panier/items/{id}           quand la quantité change
 *   DELETE /api/panier/items/{id}           bouton « Retirer »
 * Le serveur renvoie toujours le panier recalculé (prix, montants, total) : le JS ne calcule rien.
 */
(function () {
    'use strict';
    const { api, h, prix, toast, erreurApi, majBadgePanier } = window.Souk;

    const racine = document.getElementById('panier');
    const zone = document.getElementById('panier-lignes');
    const resume = document.getElementById('panier-resume');
    const connecte = racine.dataset.connecte === '1';
    const bouton = document.getElementById('btn-commander');

    function vignette(l) {
        return l.photo_url
            ? h('img', { class: 'cart-line__img', src: l.photo_url, alt: '' })
            : h('span', { class: 'cart-line__img product-card__placeholder', 'data-cat': l.categorie_code }, h('span', {}, l.categorie_code));
    }

    function ligne(l) {
        const input = h('input', {
            class: 'qty__input', type: 'number', min: 1, max: l.quantite_stock, value: l.quantite,
            'aria-label': `Quantité de ${l.designation}`,
        });
        input.addEventListener('change', () => modifier(l, input));
        return h('article', { class: 'cart-line' + (l.stock_insuffisant ? ' has-warning' : '') },
            h('a', { href: Souk.url(`/produits/${l.produit_id}`), class: 'cart-line__media', tabindex: '-1', 'aria-hidden': 'true' }, vignette(l)),
            h('div', { class: 'cart-line__info' },
                h('a', { class: 'cart-line__name', href: Souk.url(`/produits/${l.produit_id}`) }, l.designation),
                h('div', { class: 'cart-line__unit' },
                    h('span', {}, prix(l.prix_unitaire)),
                    l.en_promotion && h('del', { class: 'ms-2 text-muted-souk small' }, prix(l.prix))),
                l.stock_insuffisant && h('p', { class: 'cart-line__warn' }, h('i', { class: 'bi bi-exclamation-triangle' }), ` Plus que ${l.quantite_stock} en stock : réduisez la quantité.`),
                h('button', { class: 'cart-line__remove', type: 'button', onclick: () => retirer(l) }, h('i', { class: 'bi bi-trash3' }), ' Retirer')),
            h('div', { class: 'qty qty--sm', 'data-qty': '' },
                h('button', { type: 'button', class: 'qty__btn', 'data-step': '-1', 'aria-label': 'Diminuer' }, h('i', { class: 'bi bi-dash' })),
                input,
                h('button', { type: 'button', class: 'qty__btn', 'data-step': '1', 'aria-label': 'Augmenter' }, h('i', { class: 'bi bi-plus' }))),
            h('strong', { class: 'cart-line__total', 'aria-label': 'Montant de la ligne' }, prix(l.montant)));
    }

    function afficher(panier) {
        majBadgePanier(panier.nb_articles);
        if (panier.retires?.length) {
            toast(`Retiré du panier (plus disponible) : ${panier.retires.join(', ')}`, 'warning');
        }
        if (panier.lignes.length === 0) {
            resume.hidden = true;
            zone.replaceChildren(h('div', { class: 'empty-state' },
                h('i', { class: 'bi bi-bag' }),
                h('p', {}, 'Votre panier est vide.'),
                h('a', { class: 'btn btn-souk', href: Souk.url('/produits') }, 'Découvrir le catalogue')));
            return;
        }
        zone.replaceChildren(...panier.lignes.map(ligne));
        resume.hidden = false;
        document.getElementById('resume-articles').textContent = panier.nb_articles;
        document.getElementById('resume-total').textContent = prix(panier.total);

        const bloque = panier.lignes.some((l) => l.stock_insuffisant);
        bouton.classList.toggle('disabled', bloque);
        bouton.setAttribute('aria-disabled', String(bloque));
        bouton.href = connecte ? racine.dataset.checkoutUrl : racine.dataset.loginUrl;
        bouton.textContent = connecte ? 'Passer la commande' : 'Se connecter pour commander';
        document.getElementById('resume-note').textContent = connecte
            ? 'Paiement à la livraison.'
            : 'Votre panier est conservé : connectez-vous ou créez un compte pour commander.';
    }

    async function charger() {
        const res = await api('/api/panier');
        if (!res.ok) return erreurApi(res);
        afficher(res.data.data);
    }

    let attente;
    function modifier(l, input) {
        clearTimeout(attente); // les clics rapides sur + / − n'envoient qu'une requête
        attente = setTimeout(async () => {
            const quantite = Number(input.value);
            const res = await api(`/api/panier/items/${l.produit_id}`, { method: 'PATCH', body: { quantite } });
            if (!res.ok) {
                erreurApi(res);
                return charger(); // on réaffiche les vraies valeurs du serveur
            }
            afficher(res.data.data);
        }, 250);
    }

    async function retirer(l) {
        const res = await api(`/api/panier/items/${l.produit_id}`, { method: 'DELETE' });
        if (!res.ok) return erreurApi(res);
        toast(`« ${l.designation} » retiré du panier.`, 'info');
        afficher(res.data.data);
    }

    charger();
})();
