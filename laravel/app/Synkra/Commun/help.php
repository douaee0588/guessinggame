<?php
declare(strict_types=1);

/** Aide : questions et réponses par type de compte. */
const HELP_TOPICS = [
    'client' => ['Clients', 'user', [
        ['Comment réserver ou commander ?', 'Ouvrez « Tous les services », choisissez une entreprise, puis la date et l’heure. L’entreprise vous répond et vous recevez une notification.'],
        ['On me dit « déjà réservé ». Que faire ?', 'Une autre personne a réservé la même date avant vous. Choisissez une autre date, ou appuyez sur « Me prévenir si ça se libère ».'],
        ['Ma demande n’a pas de réponse.', 'Après 24 heures sans réponse, la demande est annulée toute seule et vous êtes prévenu. Vous pouvez alors choisir une autre entreprise.'],
        ['Comment annuler ?', 'Ouvrez votre commande dans « Mes commandes », puis « Annuler ». Après la limite indiquée, appelez l’entreprise.'],
        ['Comment payer ?', 'Quand l’entreprise a confirmé, ouvrez « Mes factures » puis « Payer » : sur place, à la livraison ou en ligne. Le paiement en ligne est une démonstration, aucun argent n’est prélevé.'],
        ['Où est ma facture ?', 'Dans « Mes factures », dès que l’entreprise a confirmé la commande.'],
        ['À quoi servent les points ?', 'Certaines entreprises donnent des points à chaque commande terminée. Dans « Mes points », échangez-les contre une remise.'],
    ]],
    'pro' => ['Entreprises', 'building', [
        ['Comment mettre mon entreprise en ligne ?', 'Créez l’entreprise, envoyez vos documents légaux et au moins deux photos. SYNKRA vérifie, puis vous publiez votre page.'],
        ['Une demande arrive. Que faire ?', 'Vous recevez une notification. Acceptez ou refusez dans les 24 heures : après, la demande est annulée et la date redevient libre.'],
        ['Deux clients peuvent-ils réserver la même date ?', 'Non. Le premier qui réserve garde la date. Les autres sont prévenus et peuvent s’inscrire sur la liste d’attente.'],
        ['Le client a payé sur place. Que faire ?', 'Dans « Factures », appuyez sur « Paiement reçu ». Le client est prévenu et la facture est marquée payée.'],
        ['Comment donner une remise ?', 'Créez un code dans « Codes promo », une offre dans « Offres spéciales » ou un programme dans « Fidélité ».'],
        ['Comment changer mes photos ou ajouter une vidéo ?', 'Ouvrez « Mes photos » dans le menu. La vidéo doit être en MP4, 30 Mo au maximum.'],
        ['Où voir mes clients et mes ventes ?', 'Dans « Clients » et « Statistiques ».'],
    ]],
    'account' => ['Compte et sécurité', 'key', [
        ['Comment mieux protéger mon compte ?', 'Dans « Profil et sécurité », activez la connexion en deux étapes : un code vous est envoyé par e-mail à chaque connexion.'],
        ['Quelqu’un utilise-t-il mon compte ?', 'Regardez l’historique dans « Profil et sécurité ». Si un appareil n’est pas à vous, déconnectez-le et changez votre mot de passe.'],
        ['J’ai oublié mon mot de passe.', 'Sur la page de connexion, choisissez « Mot de passe oublié ? » : un lien vous est envoyé par e-mail.'],
        ['Comment supprimer mon compte ?', 'Ouvrez « Mon compte », puis « Supprimer le compte ». C’est définitif.'],
        ['J’ai un problème avec une entreprise.', 'Écrivez-nous dans « Réclamations ». L’équipe SYNKRA vous répond.'],
    ]],
];
