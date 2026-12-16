<?php
declare(strict_types=1);
require __DIR__ . '/_layout.php';
legal_start('Cookies');
?>
<p><?= legal_info('name') ?> n’utilise que des cookies <strong>nécessaires</strong> au fonctionnement du site. Ils ne servent ni à la publicité ni au suivi d’une page à l’autre sur d’autres sites, c’est pourquoi aucun bandeau de consentement n’est affiché.</p>
<table>
  <thead><tr><th>Cookie</th><th>Rôle</th><th>Durée</th></tr></thead>
  <tbody>
    <tr><td>Session (PHPSESSID ou nom équivalent)</td><td>Vous garder connecté et protéger les formulaires (jeton de sécurité)</td><td>Jusqu’à la déconnexion ou la fermeture du navigateur</td></tr>
    <tr><td>Cloudflare Turnstile</td><td>Vérifier que vous n’êtes pas un robot lors de l’inscription</td><td>Quelques minutes</td></tr>
    <tr><td>Thème (clair ou sombre)</td><td>Se souvenir de votre choix d’affichage</td><td>1 an</td></tr>
  </tbody>
</table>
<p>Vous pouvez supprimer les cookies dans les réglages de votre navigateur ; vous serez alors déconnecté.</p>
<?php legal_end();
