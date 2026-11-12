/*
 * Back Office — gestion des produits via l'API REST.
 *   Création     : POST /api/produits (multipart/form-data : champs + photo)
 *   Modification : PUT  /api/produits/{id} (JSON), puis POST /api/produits/{id}/photo si une nouvelle photo est choisie
 *   Suppression  : DELETE /api/produits/{id}
 */
(function () {
    'use strict';
    const { api, h, prix, toast, erreurApi, effacerErreurs, confirmer } = window.Souk;

    const tbody = document.getElementById('produits-body');
    const pagination = document.getElementById('produits-pagination');
    const filtres = document.getElementById('filtres-produits');
    const form = document.getElementById('form-produit');
    const modal = new bootstrap.Modal(document.getElementById('modal-produit'));
    const titre = document.getElementById('modal-produit-titre');
    const blocPromo = document.getElementById('bloc-prix-promo');
    const apercu = document.getElementById('p-photo-apercu');
    let page = 1;

    // ---------- Liste ----------
    function vignette(p) {
        return p.photo_url
            ? h('img', { class: 'thumb', src: p.photo_url, alt: '', loading: 'lazy' })
            : h('span', { class: 'thumb thumb--vide', 'aria-hidden': 'true' }, p.categorie.code);
    }

    function etat(p) {
        if (!p.disponible) return h('span', { class: 'badge badge-off' }, 'Masqué');
        if (p.quantite_stock === 0) return h('span', { class: 'badge badge-rupture' }, 'Rupture');
        return h('span', { class: 'badge badge-on' }, 'En vente');
    }

    async function charger() {
        const params = new URLSearchParams({ tous: 1, page, par_page: 10, tri: 'recent' });
        const q = filtres.elements.q.value.trim();
        if (q) params.set('q', q);
        if (filtres.elements.categorie.value) params.set('categorie', filtres.elements.categorie.value);

        const res = await api('/api/produits?' + params);
        if (!res.ok) return erreurApi(res);
        const { data, meta } = res.data;

        tbody.replaceChildren(...(data.length ? data.map((p) => h('tr', {},
            h('td', {}, vignette(p)),
            h('td', {},
                h('div', { class: 'fw-semibold' }, p.designation),
                h('code', { class: 'small' }, p.reference)),
            h('td', { class: 'd-none d-lg-table-cell' }, p.categorie.nom),
            h('td', { class: 'text-end text-nowrap' },
                p.en_promotion
                    ? [h('div', { class: 'fw-semibold text-terracotta' }, prix(p.prix_promo)), h('del', { class: 'small text-muted-souk' }, prix(p.prix))]
                    : h('span', { class: 'fw-semibold' }, prix(p.prix))),
            h('td', { class: 'text-center' }, h('span', { class: 'badge ' + (p.quantite_stock <= 5 ? (p.quantite_stock === 0 ? 'badge-rupture' : 'badge-faible') : 'badge-count') }, p.quantite_stock)),
            h('td', { class: 'text-center' }, etat(p)),
            h('td', { class: 'text-end text-nowrap' },
                h('button', { class: 'btn btn-icon', type: 'button', title: 'Modifier', 'aria-label': `Modifier ${p.designation}`, onclick: () => ouvrir(p) }, h('i', { class: 'bi bi-pencil' })),
                h('button', { class: 'btn btn-icon btn-icon--danger', type: 'button', title: 'Supprimer', 'aria-label': `Supprimer ${p.designation}`, onclick: () => supprimer(p) }, h('i', { class: 'bi bi-trash3' })))))
            : [h('tr', {}, h('td', { colspan: 7, class: 'text-center text-muted-souk py-4' }, 'Aucun produit trouvé.'))]));

        pagination.replaceChildren(
            h('span', { class: 'small text-muted-souk' }, `${meta.total} produit(s) · page ${meta.page}/${meta.pages}`),
            h('div', { class: 'btn-group' },
                h('button', { class: 'btn btn-light btn-sm', type: 'button', disabled: meta.page <= 1, onclick: () => { page--; charger(); } }, '‹ Précédent'),
                h('button', { class: 'btn btn-light btn-sm', type: 'button', disabled: meta.page >= meta.pages, onclick: () => { page++; charger(); } }, 'Suivant ›')));
    }

    let delai;
    filtres.addEventListener('input', () => { clearTimeout(delai); delai = setTimeout(() => { page = 1; charger(); }, 300); });
    filtres.addEventListener('submit', (e) => e.preventDefault());

    // ---------- Formulaire ----------
    const majPromo = () => { blocPromo.hidden = !form.elements.en_promotion.checked; };
    form.elements.en_promotion.addEventListener('change', majPromo);

    form.elements.photo.addEventListener('change', () => {
        const file = form.elements.photo.files[0];
        if (file) { apercu.src = URL.createObjectURL(file); apercu.hidden = false; }
    });

    // Avant de modifier, on relit le produit : le stock a pu changer (commandes) depuis l'affichage de la liste
    async function ouvrir(p = null) {
        if (p) {
            const frais = await api(`/api/produits/${p.id}`);
            if (!frais.ok) return erreurApi(frais);
            p = frais.data.data;
        }
        form.reset();
        effacerErreurs(form);
        titre.textContent = p ? `Modifier « ${p.designation} »` : 'Nouveau produit';
        const el = form.elements;
        el.id.value = p?.id ?? '';
        el.reference.value = p?.reference ?? '';
        el.designation.value = p?.designation ?? '';
        el.description.value = p?.description ?? '';
        el.categorie_id.value = p?.categorie.id ?? (filtres.elements.categorie.value || '');
        el.prix.value = p?.prix ?? '';
        el.quantite_stock.value = p?.quantite_stock ?? 0;
        el.disponible.checked = p ? p.disponible : true;
        el.en_promotion.checked = p?.en_promotion ?? false;
        el.prix_promo.value = p?.prix_promo ?? '';
        apercu.hidden = !p?.photo_url;
        if (p?.photo_url) apercu.src = p.photo_url;
        majPromo();
        modal.show();
    }

    function champs() {
        const el = form.elements;
        return {
            reference: el.reference.value.trim(),
            designation: el.designation.value.trim(),
            description: el.description.value.trim(),
            categorie_id: el.categorie_id.value,
            prix: el.prix.value,
            quantite_stock: el.quantite_stock.value,
            disponible: el.disponible.checked,
            en_promotion: el.en_promotion.checked,
            prix_promo: el.en_promotion.checked ? el.prix_promo.value : null,
        };
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const id = form.elements.id.value;
        const photo = form.elements.photo.files[0];
        const bouton = form.querySelector('[type=submit]');
        bouton.disabled = true;

        let res;
        if (!id) {
            // Création : un seul envoi multipart (FormData) avec la photo
            const data = new FormData();
            for (const [k, v] of Object.entries(champs())) data.append(k, v === null ? '' : (typeof v === 'boolean' ? (v ? '1' : '0') : v));
            if (photo) data.append('photo', photo);
            res = await api('/api/produits', { method: 'POST', body: data });
        } else {
            res = await api(`/api/produits/${id}`, { method: 'PUT', body: champs() });
            if (res.ok && photo) {
                const data = new FormData();
                data.append('photo', photo);
                res = await api(`/api/produits/${id}/photo`, { method: 'POST', body: data });
            }
        }
        bouton.disabled = false;
        if (!res.ok) return erreurApi(res, form);

        modal.hide();
        toast(id ? 'Produit modifié.' : 'Produit créé.');
        charger();
    });

    async function supprimer(p) {
        if (!(await confirmer(`Supprimer « ${p.designation} » ? Cette action est définitive.`, { bouton: 'Supprimer' }))) return;
        const res = await api(`/api/produits/${p.id}`, { method: 'DELETE' });
        if (!res.ok) return erreurApi(res);
        toast('Produit supprimé.');
        charger();
    }

    document.getElementById('btn-nouveau-produit').addEventListener('click', () => ouvrir());
    charger();
})();
