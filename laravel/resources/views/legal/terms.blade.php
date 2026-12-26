@extends('layouts.legal', ['title' => 'Conditions d’utilisation'])

@section('content')
<p>{!! legal_info('name') !!} est une plateforme qui permet à des entreprises (les « professionnels ») de proposer leurs services en ligne, et à des personnes (les « clients ») de les réserver, de les commander ou de les louer. En créant un compte, vous acceptez les présentes conditions.</p>

<h2>1. Votre compte</h2>
<ul>
  <li>Vous devez donner des informations exactes et garder votre mot de passe secret.</li>
  <li>Vous êtes responsable de ce qui est fait avec votre compte. Prévenez-nous sans attendre si vous pensez qu’il a été utilisé par quelqu’un d’autre.</li>
  <li>Vous pouvez supprimer votre compte à tout moment depuis la page « Mon compte ».</li>
</ul>

<h2>2. Le rôle de {!! legal_info('name') !!}</h2>
<p>{!! legal_info('name') !!} met en relation les clients et les professionnels. Le contrat de service (location, repas, cours, rendez-vous…) est conclu directement entre le client et le professionnel. Le professionnel fixe ses prix, ses conditions et reste responsable de la prestation.</p>

<h2>3. Réservations, commandes et annulations</h2>
<ul>
  <li>Une demande devient ferme lorsque le professionnel la confirme, ou immédiatement quand la page l’indique.</li>
  <li>Les règles d’annulation sont affichées avant chaque réservation. Sauf mention contraire, le paiement se fait sur place auprès du professionnel. Le paiement en ligne proposé est une démonstration : aucun argent n’est prélevé.</li>
  <li>Une caution peut être demandée pour une location ; elle est rendue au retour de l’article en bon état.</li>
</ul>

<h2>4. Engagements des professionnels</h2>
<ul>
  <li>Exercer légalement leur activité et fournir des documents de vérification exacts.</li>
  <li>Décrire honnêtement leurs services, leurs prix et leurs disponibilités.</li>
  <li>Utiliser les données des clients uniquement pour réaliser la prestation.</li>
</ul>

<h2>5. Ce qui est interdit</h2>
<p>Publier un contenu illégal, trompeur ou offensant, usurper l’identité d’une autre personne, tenter d’accéder aux comptes d’autrui, perturber le service ou collecter des données en masse. Nous pouvons suspendre un compte qui ne respecte pas ces règles.</p>

<h2>6. Avis</h2>
<p>Un avis doit décrire une expérience réelle. Nous pouvons retirer un avis injurieux, hors sujet ou faux.</p>

<h2>7. Responsabilité</h2>
<p>Nous faisons notre possible pour que la plateforme soit disponible et sûre, sans pouvoir garantir l’absence totale d’interruption. Notre responsabilité ne couvre pas l’exécution de la prestation par le professionnel.</p>

<h2>8. Modifications et droit applicable</h2>
<p>Nous pouvons modifier ces conditions ; la date de mise à jour figure en haut de la page. Ces conditions sont soumises au droit marocain. En cas de litige, une solution amiable est recherchée en premier : écrivez-nous à {!! legal_info('email') !!}.</p>
@endsection
