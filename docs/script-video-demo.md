# Script de la vidéo de démonstration (≈ 8 minutes)

**Avant d'enregistrer**
- Réimporter `database/schema.sql` puis `database/seed.sql`.
- Configurer Mailtrap dans `config/config.php` et ouvrir la boîte Mailtrap dans un onglet.
- Avoir une image JPG d'un produit artisanal (photo prise par vous) pour l'ajout de produit.
- Deux fenêtres : navigateur normal (client) et navigation privée (admin), pour être connecté aux deux en même temps.
- Zoom du navigateur à 110 %, enregistrement en 1080p.

| Temps | À l'écran | À dire |
|---|---|---|
| 0:00 – 0:30 | Page d'accueil | Présentation du projet et du binôme. Souk Sfax vend de l'artisanat tunisien ; on va montrer le Front Office puis le Back Office. |
| 0:30 – 1:30 | Catalogue : catégorie « Huiles & épices », mot-clé « olive », fourchette de prix, « Promotions uniquement », tri par prix | Les résultats changent sans recharger la page : le JavaScript appelle l'API `/api/produits` avec `fetch()`. Montrer l'URL qui suit les filtres. |
| 1:30 – 2:00 | Page d'un produit en promotion | Prix barré, économie, stock. Choisir la quantité 2 et ajouter : le compteur du panier passe à 2. |
| 2:00 – 3:00 | Ajouter un 2ᵉ produit depuis une carte, ouvrir le panier, changer une quantité, retirer une ligne | Les montants et le total sont recalculés par le serveur à chaque action. Essayer une quantité supérieure au stock : message « Stock insuffisant ». |
| 3:00 – 3:45 | « Se connecter pour commander » → connexion avec client@souksfax.tn → page de validation | Le panier du visiteur est conservé après la connexion ; l'adresse est pré-remplie. |
| 3:45 – 4:15 | Confirmer la commande → page « Merci » → « Mes commandes » | La commande est « En attente » ; le stock du produit a baissé (le montrer côté admin ensuite). |
| 4:15 – 5:00 | Fenêtre privée : /admin → connexion admin → tableau de bord → Commandes en attente | Montrer qu'un visiteur qui tape /admin est redirigé vers la connexion. |
| 5:00 – 6:00 | Ouvrir la nouvelle commande → « Valider » → date proposée (+3 jours) → valider. Ouvrir Mailtrap | Le client reçoit l'e-mail avec la date de livraison. Puis « Marquer comme expédiée ». Revenir côté client : la frise affiche « Expédiée » et la date de livraison. |
| 6:00 – 7:00 | Catégories : créer « Bijoux berbères ». Produits : nouveau produit avec photo, en promotion | Les fenêtres utilisent l'API (POST multipart). Essayer de supprimer une catégorie qui contient des produits : refus 409 expliqué. |
| 7:00 – 7:30 | Boutique : rechercher le nouveau produit ; puis affichage mobile (outils développeur, iPhone) | Le site est responsive : filtres repliables, panier en cartes. |
| 7:30 – 8:00 | VS Code : arborescence `app/Core`, `routes/api.php`, terminal `vendor/bin/phpunit` | Architecture MVC écrite à la main et tests automatiques. Conclusion. |

**Astuce** : enregistrez en plusieurs séquences courtes, puis assemblez-les (Clipchamp, Shotcut ou OBS) ; c'est plus simple que tout réussir d'une traite.
