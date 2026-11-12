/*
 * Catalogue — recherche et filtres sans rechargement de page.
 *   1. on lit le formulaire de filtres ;
 *   2. on appelle GET /api/produits?categorie=…&q=…&min=…&max=…&promo=1&tri=…&page=… ;
 *   3. on reconstruit la grille avec les cartes produits ;
 *   4. on met à jour l'URL (history.replaceState) : la page filtrée peut être partagée ou rechargée.
 */
(function () {
    'use strict';
    const { api, h, prix, erreurApi } = window.Souk;

    const form = document.getElementById('filtres');
    const grille = document.getElementById('grille');
    const nombre = document.getElementById('resultats-nombre');
    const pagination = document.getElementById('pagination');
    let page = Number(new URLSearchParams(location.search).get('page')) || 1;
    let requete = 0; // pour ignorer les réponses arrivées dans le désordre

    function parametres() {
        const params = new URLSearchParams();
        const data = new FormData(form);
        for (const cle of ['q', 'categorie', 'min', 'max', 'tri']) {
            const v = String(data.get(cle) ?? '').trim();
            if (v !== '' && !(cle === 'tri' && v === 'recent')) params.set(cle, v);
        }
        if (form.elements.promo.checked) params.set('promo', '1');
        if (page > 1) params.set('page', String(page));
        return params;
    }

    // Même balisage que app/Views/partials/product-card.php
    function carte(p) {
        const lien = Souk.url(`/produits/${p.id}`);
        const rupture = p.quantite_stock === 0;
        return h('article', { class: 'product-card' + (rupture ? ' is-out' : '') },
            h('a', { class: 'product-card__media', href: lien, tabindex: '-1', 'aria-hidden': 'true' },
                p.photo_url
                    ? h('img', { src: p.photo_url, alt: '', loading: 'lazy' })
                    : h('span', { class: 'product-card__placeholder', 'data-cat': p.categorie.code }, h('span', {}, p.categorie.code)),
                p.en_promotion && h('span', { class: 'tag tag--promo' }, `-${p.remise} %`),
                rupture && h('span', { class: 'tag tag--out' }, 'Rupture de stock')),
            h('div', { class: 'product-card__body' },
                h('span', { class: 'product-card__cat' }, p.categorie.nom),
                h('h3', { class: 'product-card__title' }, h('a', { href: lien }, p.designation)),
                h('div', { class: 'product-card__foot' },
                    h('div', { class: 'price' },
                        h('span', { class: 'price__now' }, prix(p.prix_effectif)),
                        p.en_promotion && h('del', { class: 'price__old' }, prix(p.prix))),
                    h('button', {
                        class: 'btn-cart', type: 'button', 'data-add-to-cart': p.id, disabled: rupture,
                        'aria-label': `Ajouter « ${p.designation} » au panier`, title: 'Ajouter au panier',
                    }, h('i', { class: 'bi bi-bag-plus' })))));
    }

    function squelettes() {
        grille.setAttribute('aria-busy', 'true');
        grille.replaceChildren(...Array.from({ length: 6 }, () => h('div', { class: 'product-card product-card--skeleton' })));
    }

    function pages(meta) {
        if (meta.pages <= 1) return pagination.replaceChildren();
        const bouton = (n, label = String(n), actif = false) => h('button', {
            type: 'button', class: 'pager__btn' + (actif ? ' is-active' : ''), disabled: n < 1 || n > meta.pages,
            'aria-current': actif ? 'page' : null, onclick: () => { page = n; charger(true); },
        }, label);
        const items = [bouton(meta.page - 1, '‹')];
        for (let n = 1; n <= meta.pages; n++) items.push(bouton(n, String(n), n === meta.page));
        items.push(bouton(meta.page + 1, '›'));
        pagination.replaceChildren(...items);
    }

    async function charger(remonter = false) {
        const numero = ++requete;
        const params = parametres();
        history.replaceState(null, '', location.pathname + (params.toString() ? '?' + params : ''));
        squelettes();

        const res = await api('/api/produits?' + params);
        if (numero !== requete) return; // une recherche plus récente est en cours
        grille.setAttribute('aria-busy', 'false');
        if (!res.ok) {
            grille.replaceChildren(h('p', { class: 'empty-state' }, res.data?.error || 'Erreur de chargement.'));
            return erreurApi(res);
        }

        const { data, meta } = res.data;
        if (meta.page > meta.pages) { page = meta.pages; return charger(); }
        nombre.textContent = meta.total === 0 ? 'Aucun produit' : `${meta.total} produit${meta.total > 1 ? 's' : ''}`;
        grille.replaceChildren(...(data.length ? data.map(carte) : [h('div', { class: 'empty-state grid-span' },
            h('i', { class: 'bi bi-search-heart' }),
            h('p', {}, 'Aucun produit ne correspond à votre recherche.'),
            h('button', { class: 'btn btn-outline-souk btn-sm', type: 'button', onclick: () => { form.reset(); viderFormulaire(); } }, 'Effacer les filtres'))]));
        pages(meta);
        if (remonter) grille.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function viderFormulaire() {
        form.elements.q.value = '';
        form.elements.min.value = '';
        form.elements.max.value = '';
        form.elements.promo.checked = false;
        form.querySelector('input[name=categorie][value=""]').checked = true;
        document.querySelector('[name=tri]').value = 'recent';
        page = 1;
        charger();
    }

    // Saisie au clavier : on attend 300 ms après la dernière touche (évite une requête par lettre)
    let delai;
    form.addEventListener('input', (e) => {
        clearTimeout(delai);
        page = 1;
        delai = setTimeout(charger, e.target.type === 'search' || e.target.type === 'number' ? 300 : 0);
    });
    document.querySelector('[name=tri]').addEventListener('change', () => { page = 1; charger(); });
    form.addEventListener('submit', (e) => { e.preventDefault(); page = 1; charger(); });
    form.addEventListener('reset', (e) => { e.preventDefault(); viderFormulaire(); });

    // Filtres repliables sur mobile
    const toggle = document.getElementById('toggle-filtres');
    toggle?.addEventListener('click', () => {
        const panel = document.getElementById('filtres-panel');
        const ouvert = panel.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', String(ouvert));
    });

    charger();
})();
