/*
 * Back Office — liste des commandes, filtrable par statut.
 *   GET /api/admin/commandes?statut=…   (meta.compteurs = nombre de commandes par statut)
 */
(function () {
    'use strict';
    const { api, h, prix, erreurApi } = window.Souk;
    const LIBELLES = { '': 'Toutes', en_attente: 'En attente', validee: 'Validées', expediee: 'Expédiées', livree: 'Livrées', annulee: 'Annulées' };
    const onglets = document.getElementById('onglets');
    const tbody = document.getElementById('commandes-body');
    let statut = new URLSearchParams(location.search).get('statut') ?? 'en_attente';

    const badge = (c) => h('span', { class: `status status--${c.statut}` }, c.statut_libelle);
    const date = (s) => new Date(s.replace(' ', 'T')).toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });

    async function charger() {
        history.replaceState(null, '', location.pathname + (statut ? `?statut=${statut}` : ''));
        const res = await api('/api/admin/commandes' + (statut ? `?statut=${statut}` : ''));
        if (!res.ok) return erreurApi(res);
        const { data, meta } = res.data;
        const total = Object.values(meta.compteurs).reduce((a, b) => a + b, 0);

        onglets.replaceChildren(...Object.entries(LIBELLES).map(([cle, libelle]) => h('button', {
            type: 'button', role: 'tab', class: 'status-tab' + (cle === statut ? ' is-active' : ''),
            'aria-selected': String(cle === statut), onclick: () => { statut = cle; charger(); },
        }, libelle, h('span', { class: 'status-tab__count' }, cle ? meta.compteurs[cle] : total))));

        tbody.replaceChildren(...(data.length ? data.map((c) => {
            const lien = Souk.url(`/admin/commandes/${c.id}`);
            return h('tr', { class: 'row-link', onclick: (e) => { if (!e.target.closest('a')) location.href = lien; } },
                h('td', { class: 'text-nowrap' }, h('a', { href: lien, class: 'fw-semibold' }, c.numero), h('div', { class: 'd-sm-none mt-1' }, badge(c))),
                h('td', {}, `${c.client.prenom} ${c.client.nom}`, h('div', { class: 'small text-muted-souk' }, c.ville_livraison)),
                h('td', { class: 'd-none d-md-table-cell small' }, date(c.created_at)),
                h('td', { class: 'text-center d-none d-sm-table-cell' }, c.nb_articles),
                h('td', { class: 'text-end text-nowrap fw-semibold' }, prix(c.montant_total)),
                h('td', { class: 'text-center d-none d-sm-table-cell' }, badge(c)),
                h('td', { class: 'text-end d-none d-sm-table-cell' }, h('i', { class: 'bi bi-chevron-right text-muted-souk' })));
        }) : [h('tr', {}, h('td', { colspan: 7, class: 'text-center text-muted-souk py-4' }, 'Aucune commande avec ce statut.'))]));
    }
    charger();
})();
