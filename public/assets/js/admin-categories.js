/*
 * Back Office — gestion des catégories via l'API REST.
 *   GET /api/categories · POST /api/categories · PUT /api/categories/{id} · DELETE /api/categories/{id}
 */
(function () {
    'use strict';
    const { api, h, toast, erreurApi, effacerErreurs, confirmer } = window.Souk;

    const tbody = document.getElementById('categories-body');
    const form = document.getElementById('form-categorie');
    const modal = new bootstrap.Modal(document.getElementById('modal-categorie'));
    const titre = document.getElementById('modal-categorie-titre');

    async function charger() {
        const res = await api('/api/categories');
        if (!res.ok) return erreurApi(res);
        const lignes = res.data.data.map((c) => h('tr', {},
            h('td', {}, h('code', {}, c.code)),
            h('td', { class: 'fw-semibold' }, c.nom),
            h('td', { class: 'd-none d-md-table-cell text-muted-souk small' }, c.description || '—'),
            h('td', { class: 'text-center' }, h('span', { class: 'badge badge-count' }, c.nb_produits)),
            h('td', { class: 'text-end text-nowrap' },
                h('button', { class: 'btn btn-icon', type: 'button', title: 'Modifier', 'aria-label': `Modifier ${c.nom}`, onclick: () => ouvrir(c) },
                    h('i', { class: 'bi bi-pencil' })),
                h('button', { class: 'btn btn-icon btn-icon--danger', type: 'button', title: 'Supprimer', 'aria-label': `Supprimer ${c.nom}`, onclick: () => supprimer(c) },
                    h('i', { class: 'bi bi-trash3' })))));
        tbody.replaceChildren(...(lignes.length ? lignes
            : [h('tr', {}, h('td', { colspan: 5, class: 'text-center text-muted-souk py-4' }, 'Aucune catégorie.'))]));
    }

    function ouvrir(c = null) {
        form.reset();
        effacerErreurs(form);
        titre.textContent = c ? `Modifier « ${c.nom} »` : 'Nouvelle catégorie';
        form.elements.id.value = c?.id ?? '';
        form.elements.code.value = c?.code ?? '';
        form.elements.nom.value = c?.nom ?? '';
        form.elements.description.value = c?.description ?? '';
        modal.show();
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const id = form.elements.id.value;
        const body = {
            code: form.elements.code.value.trim(),
            nom: form.elements.nom.value.trim(),
            description: form.elements.description.value.trim(),
        };
        const bouton = form.querySelector('[type=submit]');
        bouton.disabled = true;
        const res = await api(id ? `/api/categories/${id}` : '/api/categories', { method: id ? 'PUT' : 'POST', body });
        bouton.disabled = false;
        if (!res.ok) return erreurApi(res, form);
        modal.hide();
        toast(id ? 'Catégorie modifiée.' : 'Catégorie créée.');
        charger();
    });

    async function supprimer(c) {
        if (!(await confirmer(`Supprimer la catégorie « ${c.nom} » ?`, { bouton: 'Supprimer' }))) return;
        const res = await api(`/api/categories/${c.id}`, { method: 'DELETE' });
        if (!res.ok) return erreurApi(res);
        toast('Catégorie supprimée.');
        charger();
    }

    document.getElementById('btn-nouvelle-categorie').addEventListener('click', () => ouvrir());
    charger();
})();
