# Tous les services

**État : complet (PHP), testé. Pas de SQL.**

Une seule page, `index.php`, qui rassemble en **une même liste** tous les services utilisables de SYNKRA :

- **Réserver** : salles et coworking, voitures, chef à domicile ;
- **Commander** : cuisine marocaine, traiteur de fêtes et mariages, pâtisserie marocaine ;
- **Louer** : caftans et tenues, vélos et scooters ;
- **Découvrir** : cours de cuisine marocaine, excursions et guides ;
- **Bien-être et transport** : hammam et spa, studio photo, chauffeur privé ;
- **Mon espace** : réservations, locations, repas, chefs, articles loués, activités, rendez-vous, favoris, avis, notifications, compte ;
- **Pour les professionnels** (si le compte gère une entreprise) : espace pro, statistiques, clients, avis, codes promo, rappels et les pages de chaque activité.

Chaque carte affiche le nombre d'entreprises ouvertes pour cette activité (ou « Bientôt »).
Un service n'est listé que si sa page existe dans le projet. Filtre par catégorie (`?show=book|order|rent|learn|care|mine`)
et recherche instantanée dans la page.

Lien dans le menu : **Mon espace → Tous les services** (client) et **Pilotage → Tous les services** (pro).
Adresse : `modules/00-services/index.php`.
