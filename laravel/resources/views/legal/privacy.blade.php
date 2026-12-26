@extends('layouts.legal', ['title' => 'Politique de confidentialité'])

@section('content')
<p>Cette page explique quelles données {!! legal_info('name') !!} collecte, pourquoi, combien de temps elles sont gardées et comment exercer vos droits. Elle respecte la loi marocaine n° 09-08 sur la protection des données personnelles et, pour les personnes en Europe, le Règlement général sur la protection des données (RGPD).</p>

<h2>1. Responsable du traitement</h2>
<p>{!! legal_info('company') !!}, {!! legal_info('address') !!}. Contact : {!! legal_info('email') !!}. Déclaration CNDP : {!! legal_info('cndp') !!}.</p>

<h2>2. Données collectées</h2>
<table>
  <thead><tr><th>Données</th><th>Pourquoi</th><th>Durée de conservation</th></tr></thead>
  <tbody>
    <tr><td>Nom, prénom, e-mail, téléphone, mot de passe (chiffré)</td><td>Créer et sécuriser votre compte</td><td>Tant que le compte existe, puis 30 jours</td></tr>
    <tr><td>Réservations, commandes, locations, rendez-vous, adresses de livraison ou de prise en charge, remarques</td><td>Réaliser le service demandé et en garder la trace</td><td>5 ans (obligations comptables et litiges)</td></tr>
    <tr><td>Numéro de permis (location de voiture ou de scooter)</td><td>Vérification par le loueur</td><td>Durée de la location, puis 1 an</td></tr>
    <tr><td>Documents d’entreprise (professionnels)</td><td>Vérifier que l’entreprise existe</td><td>Tant que l’entreprise est active, puis 1 an</td></tr>
    <tr><td>Réclamations</td><td>Vous répondre et régler le problème</td><td>Tant que le compte existe</td></tr>
    <tr><td>Jour de visite, nombre de pages vues et compte connecté (sans adresse IP)</td><td>Mesurer l’utilisation de la plateforme et des pages des entreprises</td><td>Tant que le compte existe</td></tr>
    <tr><td>Avis et favoris</td><td>Les afficher et vous les montrer</td><td>Tant que le compte existe</td></tr>
    <tr><td>Adresse IP, journaux de connexion et de sécurité</td><td>Bloquer les abus, protéger les comptes</td><td>12 mois</td></tr>
  </tbody>
</table>

<h2>3. Qui voit vos données</h2>
<ul>
  <li>Le professionnel chez qui vous réservez voit les informations nécessaires à la prestation (nom, téléphone, dates, remarques).</li>
  <li>Le professionnel dont vous ouvrez la page connectée à votre compte voit votre prénom, l’initiale de votre nom et la date de votre visite. Il voit votre e-mail et votre téléphone seulement si vous commandez ou vous inscrivez chez lui.</li>
  <li>Nos prestataires techniques (hébergement, envoi d’e-mails, protection anti-robots) les traitent pour notre compte.</li>
  <li>Nous ne vendons jamais vos données et ne les utilisons pas pour de la publicité ciblée.</li>
</ul>

<p>Sécurité du compte : nous gardons la date, l’adresse IP et le navigateur de vos connexions, pour que vous puissiez les vérifier dans « Profil et sécurité ».</p>
<p>Carte du chauffeur privé : quand vous ouvrez la carte ou écrivez une adresse de départ ou d’arrivée, votre navigateur demande le plan, l’adresse et la route aux services d’OpenStreetMap (openstreetmap.org, nominatim.openstreetmap.org, router.project-osrm.org). Ils reçoivent cette adresse et votre adresse IP, jamais votre nom.</p>
<h2>4. Sécurité</h2>
<p>Les mots de passe sont chiffrés, les connexions sont limitées en cas de tentatives répétées, l’adresse e-mail est vérifiée et chaque action sensible est enregistrée dans un journal.</p>

<h2>5. Vos droits</h2>
<p>Vous pouvez demander l’accès à vos données, leur correction, leur suppression, ou vous opposer à un traitement. Supprimez votre compte depuis « Mon compte », ou écrivez à {!! legal_info('email') !!} : nous répondons sous 30 jours. Vous pouvez aussi saisir la CNDP (Maroc) ou l’autorité de votre pays.</p>
@endsection
