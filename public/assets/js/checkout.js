/*
 * Validation de la commande : POST /api/commandes {adresse, ville, telephone}.
 *   201 → redirection vers la page de la commande
 *   409 → le stock a changé : on liste les produits en cause
 *   422 → champs invalides (messages sous les champs)
 */
(function () {
    'use strict';
    const { api, h, erreurApi, effacerErreurs } = window.Souk;
    const form = document.getElementById('form-commande');
    const bouton = document.getElementById('btn-confirmer');
    const conflit = document.getElementById('conflit');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        effacerErreurs(form);
        conflit.hidden = true;
        bouton.disabled = true;
        bouton.textContent = 'Envoi en cours…';

        const body = Object.fromEntries(['adresse', 'ville', 'telephone'].map((k) => [k, form.elements[k].value.trim()]));
        const res = await api('/api/commandes', { method: 'POST', body });

        if (res.ok) {
            window.Souk.majBadgePanier(0);
            location.href = Souk.url(`/mes-commandes/${res.data.data.id}?nouvelle=1`);
            return;
        }
        bouton.disabled = false;
        bouton.textContent = 'Confirmer la commande';

        if (res.status === 409 && res.data?.details?.produits) {
            conflit.replaceChildren(
                h('i', { class: 'bi bi-exclamation-triangle' }),
                h('div', {},
                    h('strong', {}, res.data.error),
                    h('ul', { class: 'mb-1 mt-1' }, ...res.data.details.produits.map((p) =>
                        h('li', {}, `${p.designation} : ${p.demande} demandé(s), ${p.disponible} disponible(s)`))),
                    h('a', { href: Souk.url('/panier') }, 'Modifier mon panier')));
            conflit.hidden = false;
            return;
        }
        erreurApi(res, form);
    });
})();
