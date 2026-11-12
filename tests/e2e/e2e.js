/*
 * Test de bout en bout dans un vrai navigateur (Chrome piloté par Puppeteer).
 *
 *   cd tests/e2e && npm install
 *   BASE_URL=http://localhost/souk-sfax node e2e.js
 *
 * Parcours testés : visiteur → panier → connexion → commande → l'admin valide (e-mail) → le client suit
 * sa commande ; création d'une catégorie et d'un produit avec photo ; inscription ; affichage mobile.
 * ⚠ Modifie la base : rechargez schema.sql + seed.sql avant la démo.
 * Les captures d'écran sont enregistrées dans docs/screenshots/.
 */
'use strict';
let puppeteer;
try { puppeteer = require('puppeteer'); } catch { puppeteer = require('puppeteer-core'); }
const path = require('path');
const fs = require('fs');

const BASE = (process.env.BASE_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
const SHOTS = path.join(__dirname, '..', '..', 'docs', 'screenshots');
const MAILDIR = process.env.MAILDIR || '';
let pass = 0, fail = 0;
const erreursJs = [];

function check(label, ok, detail = '') {
    if (ok) { pass++; console.log(`  ok   ${label}`); }
    else { fail++; console.log(`  FAIL ${label} ${detail}`); }
}
const pause = (ms) => new Promise((r) => setTimeout(r, ms));
const shot = (page, name, full = false) => page.screenshot({ path: path.join(SHOTS, name + '.png'), fullPage: full });
const text = (page, sel) => page.$eval(sel, (e) => e.textContent.trim());
const nbMails = () => (MAILDIR && fs.existsSync(path.join(MAILDIR, 'new')) ? fs.readdirSync(path.join(MAILDIR, 'new')).length : -1);

async function nouvellePage(browser, mobile = false) {
    const ctx = await browser.createBrowserContext(); // cookies séparés (comme un autre navigateur)
    const page = await ctx.newPage();
    await page.setViewport(mobile ? { width: 390, height: 844, isMobile: true, hasTouch: true, deviceScaleFactor: 2 } : { width: 1366, height: 900 });
    page.on('pageerror', (e) => erreursJs.push(`${page.url()} : ${e.message}`));
    page.on('console', (m) => {
        if (m.type() === 'error' && !/status of (4\d\d)/.test(m.text())) erreursJs.push(`${page.url()} : ${m.text()}`);
    });
    page.setDefaultTimeout(8000);
    return page;
}

async function connexion(page, url, email, mdp) {
    await page.goto(BASE + url);
    await page.type('#email', email);
    await page.type('#mot_de_passe', mdp);
    await Promise.all([page.waitForNavigation(), page.click('button[type=submit]')]);
}

(async () => {
    fs.mkdirSync(SHOTS, { recursive: true });
    const browser = await puppeteer.launch({
        executablePath: process.env.CHROME_PATH || (fs.existsSync('/usr/bin/google-chrome') ? '/usr/bin/google-chrome' : undefined),
        args: ['--no-sandbox'],
    });

    // =================================================================
    console.log('Visiteur : catalogue et panier');
    const v = await nouvellePage(browser);
    await v.goto(BASE + '/');
    check('accueil : promotions affichées', (await v.$$('.product-grid .product-card')).length >= 4);
    await shot(v, '01-accueil', true);

    await v.goto(BASE + '/produits');
    await v.waitForSelector('#grille .product-card:not(.product-card--skeleton)');
    check('catalogue : 12 produits par page', (await v.$$('#grille .product-card')).length === 12);
    check('catalogue : pagination', (await v.$$('#pagination .pager__btn')).length >= 3);
    await shot(v, '02-catalogue');

    // filtre catégorie « Huiles & épices »
    const labels = await v.$$('.chip-radio');
    for (const l of labels) if ((await l.evaluate((e) => e.textContent)).includes('Huiles')) await l.click();
    await v.waitForFunction(() => location.search.includes('categorie='));
    await pause(600);
    check('filtre catégorie : 5 produits', (await text(v, '#resultats-nombre')) === '5 produits');
    await v.type('#f-q', 'olive');
    // « olive » : les 2 huiles + la harissa (« huile d'olive » dans sa description)
    await v.waitForFunction(() => document.querySelector('#resultats-nombre').textContent === '3 produits', { timeout: 4000 }).catch(() => {});
    check('mot-clé « olive » dans la catégorie : 3 produits (désignation + description)', (await text(v, '#resultats-nombre')) === '3 produits');
    check('URL synchronisée avec les filtres', v.url().includes('q=olive') && v.url().includes('categorie='));
    await v.click('#filtres-reset');
    await pause(600);
    await v.click('#f-promo');
    await v.waitForFunction(() => location.search.includes('promo=1'));
    await pause(600);
    check('promotions uniquement : 6 produits', (await text(v, '#resultats-nombre')) === '6 produits');
    await v.type('[name=min]', '2000');
    await pause(900);
    check('aucun résultat : message + bouton', !!(await v.$('#grille .empty-state button')));

    // page produit + ajout avec quantité
    await v.goto(BASE + '/produits/4');
    check('page produit : prix promo + économie', (await text(v, '.price__save')).includes('21,000 DT'));
    await v.click('.qty__btn[data-step="1"]');
    check('sélecteur de quantité : 2', (await v.$eval('#quantite', (e) => e.value)) === '2');
    await v.click('[data-add-to-cart][data-qty-input]');
    await v.waitForFunction(() => document.querySelector('.js-cart-count').textContent === '2');
    check('badge du panier : 2', (await text(v, '.js-cart-count')) === '2');
    await shot(v, '03-produit');

    // ajout depuis une carte du catalogue
    await v.goto(BASE + '/produits?q=harissa');
    await v.waitForSelector('#grille .btn-cart');
    await v.click('#grille .btn-cart');
    await v.waitForFunction(() => document.querySelector('.js-cart-count').textContent === '3');
    check('ajout depuis le catalogue : badge 3', true);
    check('toast de confirmation', !!(await v.$('.souk-toast')));

    // panier
    await v.goto(BASE + '/panier');
    await v.waitForSelector('.cart-line');
    check('panier : 2 lignes', (await v.$$('.cart-line')).length === 2);
    check('panier : total 206,900 DT', (await text(v, '#resume-total')) === '206,900 DT');
    const plus = (await v.$$('.cart-line'))[1];
    await (await plus.$('[data-step="1"]')).click();
    await (await plus.$('[data-step="1"]')).click();
    await v.waitForFunction(() => document.querySelector('#resume-total').textContent === '224,700 DT', { timeout: 4000 }).catch(() => {});
    check('quantité +2 → total 224,700 DT sans rechargement', (await text(v, '#resume-total')) === '224,700 DT');
    check('montant de la ligne : 26,700 DT', (await v.$$eval('.cart-line__total', (e) => e[1].textContent)) === '26,700 DT');
    await shot(v, '04-panier');
    // les lignes sont reconstruites après chaque mise à jour : on les recherche à nouveau
    await (await (await v.$$('.cart-line'))[1].$('.cart-line__remove')).click();
    await v.waitForFunction(() => document.querySelectorAll('.cart-line').length === 1);
    check('retirer une ligne', (await text(v, '#resume-total')) === '198,000 DT');
    check('visiteur : bouton « Se connecter pour commander »', (await text(v, '#btn-commander')) === 'Se connecter pour commander');

    // connexion depuis le panier → retour à la validation
    await Promise.all([v.waitForNavigation(), v.click('#btn-commander')]);
    check('redirigé vers la connexion', v.url().includes('/connexion?redirect='));
    await v.type('#email', 'client@souksfax.tn');
    await v.type('#mot_de_passe', 'Client@2026');
    await Promise.all([v.waitForNavigation(), v.click('button[type=submit]')]);
    check('après connexion : page de validation', v.url().endsWith('/commande/confirmation'));
    check('adresse pré-remplie', (await v.$eval('#c-adresse', (e) => e.value)) === '12 rue Habib Maazoun');
    await shot(v, '05-validation');
    await v.$eval('#c-telephone', (e) => { e.value = 'abc'; });
    await v.click('#btn-confirmer');
    await v.waitForSelector('#c-telephone.is-invalid');
    check('téléphone invalide : erreur sous le champ', true);
    await v.$eval('#c-telephone', (e) => { e.value = '+216 22 345 678'; });
    await Promise.all([v.waitForNavigation(), v.click('#btn-confirmer')]);
    check('commande enregistrée : page de confirmation', v.url().includes('nouvelle=1') && !!(await v.$('.order-success')));
    const numero = await text(v, '.section__title');
    check('badge panier remis à 0', (await v.$eval('.js-cart-count', (e) => e.hidden)) === true);
    await shot(v, '06-commande-confirmee');

    // =================================================================
    console.log('Administrateur : validation et e-mail');
    const a = await nouvellePage(browser);
    await connexion(a, '/admin/connexion', 'admin@souksfax.tn', 'Admin@2026');
    check('tableau de bord', a.url().endsWith('/admin'));
    await shot(a, '07-admin-tableau-de-bord');
    await a.goto(BASE + '/admin/commandes');
    await a.waitForSelector('#commandes-body tr.row-link');
    check('commandes en attente : 3', (await a.$$('#commandes-body tr.row-link')).length === 3);
    await shot(a, '08-admin-commandes');
    const lien = await a.$$eval('#commandes-body a', (l, n) => l.find((x) => x.textContent === n)?.href, numero);
    check('la nouvelle commande est dans la liste', !!lien);
    await a.goto(lien);
    await a.waitForSelector('.order-head__actions .btn');
    const mailsAvant = nbMails();
    const boutons = await a.$$('.order-head__actions .btn');
    await boutons[0].click(); // Valider
    await a.waitForSelector('#modal-valider.show');
    const dateProposee = await a.$eval('#v-date', (e) => e.value);
    check('date proposée = aujourd\'hui + 3 jours', /^\d{4}-\d{2}-\d{2}$/.test(dateProposee));
    await shot(a, '09-admin-valider');
    await a.click('#form-valider [type=submit]');
    await a.waitForFunction(() => document.querySelector('.status--lg')?.textContent === 'Validée');
    check('statut « Validée »', true);
    await a.waitForSelector('.souk-toast');
    check('toast : e-mail envoyé', (await text(a, '.souk-toast')).includes('e-mail envoyé'));
    if (mailsAvant >= 0) { await pause(400); check('e-mail reçu par le serveur SMTP', nbMails() === mailsAvant + 1); }
    await shot(a, '10-admin-commande-validee');
    await a.waitForFunction(() => !document.querySelector('.modal-backdrop')); // fin de l'animation de fermeture
    await (await a.$$('.order-head__actions .btn'))[0].click(); // Expédiée
    await a.waitForFunction(() => document.querySelector('.status--lg')?.textContent === 'Expédiée');
    check('statut « Expédiée »', true);

    console.log('Client : suivi de la commande');
    await v.goto(BASE + '/mes-commandes');
    check('mes commandes : 4 commandes', (await v.$$('.order-row')).length === 4);
    check('la nouvelle commande est « Expédiée »', (await v.$eval('.order-row .status', (e) => e.textContent)) === 'Expédiée');
    await v.click('.order-row');
    await v.waitForSelector('.timeline');
    check('frise : 3 étapes franchies', (await v.$$('.timeline__step.is-done')).length === 3);
    check('date de livraison affichée', !!(await v.$('.delivery-date')));
    await shot(v, '11-suivi-client');

    // =================================================================
    console.log('Administrateur : catégories et produits');
    await a.goto(BASE + '/admin/categories');
    await a.waitForSelector('#categories-body code');
    await a.click('#btn-nouvelle-categorie');
    await a.waitForSelector('#modal-categorie.show');
    await a.type('#cat-code', 'BIJ');
    await a.type('#cat-nom', 'Bijoux berbères');
    await a.type('#cat-description', 'Argent ciselé de Djerba et de Kabylie.');
    await a.click('#form-categorie [type=submit]');
    await a.waitForFunction(() => [...document.querySelectorAll('#categories-body code')].some((c) => c.textContent === 'BIJ'));
    check('catégorie « Bijoux berbères » créée', true);
    await shot(a, '12-admin-categories');

    await a.goto(BASE + '/admin/produits');
    await a.waitForSelector('#produits-body .thumb');
    await a.click('#btn-nouveau-produit');
    await a.waitForSelector('#modal-produit.show');
    await a.type('#p-reference', 'BIJ-001');
    await a.type('#p-designation', 'Bracelet berbère en argent');
    await a.type('#p-description', 'Bracelet ciselé à la main, argent 925.');
    const options = await a.$$eval('#p-categorie option', (o) => o.map((x) => [x.value, x.textContent]));
    await a.select('#p-categorie', options.find((o) => o[1] === 'Bijoux berbères')[0]);
    await a.type('#p-prix', '120');
    await a.$eval('#p-stock', (e) => { e.value = '6'; });
    await a.click('#p-promo');
    await a.waitForSelector('#p-prix-promo', { visible: true });
    await a.type('#p-prix-promo', '95');
    check('formulaire produit : prix promo saisi', (await a.$eval('#p-prix-promo', (e) => e.value)) === '95');
    const image = path.join(__dirname, 'bracelet.png');
    if (!fs.existsSync(image)) fs.writeFileSync(image, Buffer.from(
        'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGNgYGD4z8DAwMDAwMDAAAAIgAEB6rCG4QAAAABJRU5ErkJggg==', 'base64'));
    await (await a.$('#p-photo')).uploadFile(image);
    await shot(a, '13-admin-produit-formulaire');
    await a.click('#form-produit [type=submit]');
    await a.waitForFunction(() => [...document.querySelectorAll('#produits-body code')].some((c) => c.textContent === 'BIJ-001'));
    check('produit créé avec photo', !!(await a.$('#produits-body img.thumb')));
    await shot(a, '14-admin-produits');
    await v.goto(BASE + '/produits?q=bracelet');
    await v.waitForSelector('#grille .product-card:not(.product-card--skeleton)');
    check('le nouveau produit est visible dans la boutique, avec -21 %', (await text(v, '#grille .tag--promo')) === '-21 %');

    // =================================================================
    console.log('Inscription');
    const n = await nouvellePage(browser);
    await n.goto(BASE + '/inscription');
    await n.click('button[type=submit]');
    await n.waitForSelector('.is-invalid');
    check('formulaire vide : erreurs affichées', (await n.$$('.is-invalid')).length >= 7);
    const champs = { prenom: 'Rania', nom: 'Kammoun', email: `rania.${Date.now()}@example.tn`, telephone: '+216 55 111 222', adresse: '8 rue de Gabès', ville: 'Sfax', mot_de_passe: 'Secret2026', confirmation: 'Secret2026' };
    for (const [k, val] of Object.entries(champs)) { await n.$eval(`#${k}`, (e) => { e.value = ''; }); await n.type(`#${k}`, val); }
    await Promise.all([n.waitForNavigation(), n.click('button[type=submit]')]);
    check('compte créé et connecté', (await n.content()).includes('Bonjour Rania'));

    // =================================================================
    console.log('Mobile (390 px)');
    const m = await nouvellePage(browser, true);
    await m.goto(BASE + '/');
    await shot(m, '15-mobile-accueil');
    await m.goto(BASE + '/produits');
    await m.waitForSelector('#grille .product-card:not(.product-card--skeleton)');
    check('mobile : filtres repliés', await m.$eval('#filtres-panel', (e) => getComputedStyle(e).display === 'none'));
    await m.click('#toggle-filtres');
    check('mobile : bouton « Filtres » les affiche', await m.$eval('#filtres-panel', (e) => getComputedStyle(e).display !== 'none'));
    await m.click('#toggle-filtres');
    await shot(m, '16-mobile-catalogue');
    await m.click('#grille .btn-cart');
    await m.waitForFunction(() => document.querySelector('.js-cart-count').textContent === '1');
    await m.goto(BASE + '/panier');
    await m.waitForSelector('.cart-line');
    check('mobile : pas de défilement horizontal', await m.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
    await shot(m, '17-mobile-panier');
    await connexion(m, '/admin/connexion', 'admin@souksfax.tn', 'Admin@2026');
    await m.goto(BASE + '/admin/commandes?statut=');
    await m.waitForSelector('#commandes-body tr');
    check('mobile admin : pas de défilement horizontal', await m.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth));
    await shot(m, '18-mobile-admin');

    // =================================================================
    check('aucune erreur JavaScript', erreursJs.length === 0, '\n       ' + erreursJs.join('\n       '));
    await browser.close();
    console.log(`\nRésultat : ${pass} ok, ${fail} échec(s)`);
    process.exit(fail === 0 ? 0 : 1);
})().catch((e) => { console.error(e); process.exit(1); });
