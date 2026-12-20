# Module 44 — Offres spéciales

**État : terminé.**

Chaque entreprise choisit **quelques articles** (une voiture, un caftan, un vélo, une prestation, un plat) et leur donne une réduction de 5 à 50 % pour une occasion (Nouvel an, Ramadan, Aïd el-Fitr, Aïd el-Adha, été…) entre deux dates.

- Espace pro : `manage.php` (menu « Offres spéciales »).
- Côté client : badge « Offre Nouvel an −15 % » et ancien prix barré ; le prix réduit est aussi celui de la réservation ou de la commande.
- Fonctions : `special_offers.php` (`offers_apply()` remplace le prix des articles en offre).

Installation : `php modules/tools/install.php 44-special-offers`. Sans la table, le site marche normalement, sans offres.
