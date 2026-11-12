/*
 * Back Office — détail d'une commande et changement de statut.
 *   GET   /api/admin/commandes/{id}           → commande + transitions possibles
 *   PATCH /api/admin/commandes/{id}/statut    {statut, date_livraison_prevue?}
 * « Valider » ouvre une fenêtre pour choisir la date de livraison (aujourd'hui + 3 jours par défaut) ;
 * le serveur envoie alors l'e-mail au client et indique s'il est bien parti (email_envoye).
 */
(function () {
    'use strict';
    const { api, h, prix, toast, erreurApi, effacerErreurs, confirmer } = window.Souk;
    const racine = document.getElementById('commande');
    const id = racine.dataset.id;
    const modalEl = document.getElementById('modal-valider');
    const modal = new bootstrap.Modal(modalEl);
    const formValider = document.getElementById('form-valider');
    // Bootstrap ignore hide() pendant l'animation d'ouverture : on mémorise si la fenêtre est entièrement ouverte
    let modalOuverte = false;
    modalEl.addEventListener('shown.bs.modal', () => { modalOuverte = true; });
    modalEl.addEventListener('hidden.bs.modal', () => { modalOuverte = false; });
    const fermerModal = () => (modalOuverte ? modal.hide() : modalEl.addEventListener('shown.bs.modal', () => modal.hide(), { once: true }));

    const ACTIONS = {
        validee:  { libelle: 'Valider', icone: 'check2-circle', classe: 'btn-souk' },
        expediee: { libelle: 'Marquer comme expédiée', icone: 'truck', classe: 'btn-souk' },
        livree:   { libelle: 'Marquer comme livrée', icone: 'house-check', classe: 'btn-souk' },
        annulee:  { libelle: 'Annuler la commande', icone: 'x-circle', classe: 'btn-outline-danger' },
    };
    const ETAPES = ['en_attente', 'validee', 'expediee', 'livree'];
    const LIBELLES = { en_attente: 'En attente', validee: 'Validée', expediee: 'Expédiée', livree: 'Livrée', annulee: 'Annulée' };
    const dateHeure = (s) => new Date(s.replace(' ', 'T')).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' });
    const dateLongue = (s) => new Date(s + 'T12:00').toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

    function frise(c) {
        const dates = Object.fromEntries(c.historique.map((x) => [x.nouveau_statut, x.date]));
        const etapes = [...ETAPES, ...(c.statut === 'annulee' ? ['annulee'] : [])];
        return h('ol', { class: 'timeline' + (c.statut === 'annulee' ? ' timeline--cancelled' : '') }, ...etapes.map((e) =>
            h('li', { class: 'timeline__step' + (dates[e] ? ' is-done' : '') + (e === c.statut ? ' is-current' : '') + (e === 'annulee' ? ' is-cancel' : '') },
                h('span', { class: 'timeline__dot', 'aria-hidden': 'true' }),
                h('span', { class: 'timeline__label' }, LIBELLES[e]),
                dates[e] && h('time', { class: 'timeline__date' }, dateHeure(dates[e])))));
    }

    function afficher(c) {
        document.querySelector('.admin-topbar__title').textContent = `Commande ${c.numero}`;
        const actions = c.transitions.map((statut) => h('button', {
            type: 'button', class: `btn ${ACTIONS[statut].classe}`, onclick: () => changer(statut),
        }, h('i', { class: `bi bi-${ACTIONS[statut].icone}` }), ' ', ACTIONS[statut].libelle));

        racine.replaceChildren(
            h('div', { class: 'order-head' },
                h('span', { class: `status status--${c.statut} status--lg` }, c.statut_libelle),
                h('span', { class: 'text-muted-souk' }, `Passée le ${dateHeure(c.created_at)}`),
                h('div', { class: 'order-head__actions' }, ...(actions.length ? actions : [h('span', { class: 'text-muted-souk small' }, 'Aucune action possible : commande terminée.')]))),
            h('div', { class: 'panel mb-3' }, frise(c)),
            h('div', { class: 'cart' },
                h('div', { class: 'cart__lines panel' },
                    h('h2', { class: 'panel__title' }, 'Articles'),
                    h('table', { class: 'table souk-table mb-0' },
                        h('thead', {}, h('tr', {}, h('th', {}, 'Produit'), h('th', { class: 'text-end' }, 'Prix unitaire'), h('th', { class: 'text-center' }, 'Qté'), h('th', { class: 'text-end' }, 'Montant'))),
                        h('tbody', {}, ...c.lignes.map((l) => h('tr', {},
                            h('td', {}, l.designation),
                            h('td', { class: 'text-end text-nowrap' }, prix(l.prix_unitaire)),
                            h('td', { class: 'text-center' }, l.quantite),
                            h('td', { class: 'text-end text-nowrap fw-semibold' }, prix(l.montant))))),
                        h('tfoot', {}, h('tr', {}, h('th', { colspan: 3, class: 'text-end' }, 'Total'), h('th', { class: 'text-end text-nowrap' }, prix(c.montant_total)))))),
                h('aside', { class: 'cart__summary' },
                    h('h2', { class: 'cart__summary-title' }, 'Client'),
                    h('p', { class: 'mb-1 fw-semibold' }, `${c.client.prenom} ${c.client.nom}`),
                    h('p', { class: 'mb-3' }, h('a', { href: `mailto:${c.client.email}` }, c.client.email)),
                    h('h2', { class: 'cart__summary-title' }, 'Livraison'),
                    h('p', { class: 'mb-1' }, c.adresse_livraison),
                    h('p', { class: 'mb-1' }, c.ville_livraison),
                    h('p', { class: 'text-muted-souk' }, c.telephone),
                    c.date_livraison_prevue && h('p', { class: 'delivery-date' }, h('i', { class: 'bi bi-calendar-check' }), ' Prévue le ', h('strong', {}, dateLongue(c.date_livraison_prevue))))));
    }

    async function charger() {
        const res = await api(`/api/admin/commandes/${id}`);
        if (!res.ok) return erreurApi(res);
        afficher(res.data.data);
    }

    async function envoyer(statut, date = null) {
        const res = await api(`/api/admin/commandes/${id}/statut`, { method: 'PATCH', body: { statut, date_livraison_prevue: date } });
        if (!res.ok) {
            erreurApi(res, statut === 'validee' ? formValider : null);
            return false;
        }
        afficher(res.data.data);
        if (res.data.email_envoye === true) toast('Commande validée : e-mail envoyé au client.');
        else if (res.data.email_envoye === false) toast('Commande validée, mais l\'e-mail n\'a pas pu être envoyé (vérifiez la configuration SMTP).', 'warning');
        else toast(`Statut mis à jour : ${res.data.data.statut_libelle}.`);
        return true;
    }

    async function changer(statut) {
        if (statut === 'validee') {
            const d = new Date(); d.setDate(d.getDate() + 3);
            const local = new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
            effacerErreurs(formValider);
            formValider.elements.date_livraison_prevue.value = local;
            formValider.elements.date_livraison_prevue.min = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
            modal.show();
            return;
        }
        if (statut === 'annulee' && !(await confirmer('Annuler cette commande ? Le stock des produits sera restitué.', { bouton: 'Annuler la commande' }))) return;
        await envoyer(statut);
    }

    formValider.addEventListener('submit', async (event) => {
        event.preventDefault();
        const bouton = formValider.querySelector('[type=submit]');
        bouton.disabled = true;
        const ok = await envoyer('validee', formValider.elements.date_livraison_prevue.value);
        bouton.disabled = false;
        if (ok) fermerModal();
    });

    charger();
})();
