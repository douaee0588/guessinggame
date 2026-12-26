@php
/** Onglets d'une entreprise : chaque métier a ses réservations et ses prestations (salles, agenda, commandes, locations…). */
$trade = pro_trade($tabType);
$tabs = ['dashboard' => [$tabType === 'coworking' ? 'Réservations' : $trade['manage_label'], $trade['manage']], 'resources' => [$trade['catalog_label'], $trade['catalog']],
    'settings' => ['Infos et horaires', route('business.settings')], 'photos' => ['Mes photos', route('business.photos')], 'analytics' => ['Statistiques', route('business.analytics')]];
@endphp
<nav class="module-segmented" aria-label="{{ t('Gestion de l’entreprise') }}">
  @foreach ($tabs as $key => [$label, $href])<a href="{{ $href }}{{ $tabQuery === '' && $key === 'photos' ? '' : $tabQuery }}"{!! $key === $tab ? ' class="is-active" aria-current="page"' : '' !!}>{{ t($label) }}</a>@endforeach
</nav>
