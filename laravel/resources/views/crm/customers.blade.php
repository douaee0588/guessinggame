@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez l’entreprise dans le menu.') !!}</section>
@else
@php
    $tags = crm_tags($db, $business['id']);
    $result = crm_customers($db, $business['id'], $search, $tagFilter, $page, 25, $sort, $group);
    $people = business_people($db, $business['id'], '2000-01-01 00:00:00', gmdate('Y-m-d H:i:s', time() + 60));
    $guests = business_visitors_without_order($db, $business['id'], $visitors ? $page : 1);
    $self = '?business=' . rawurlencode($business['public_id']);
    $query = array_filter(['business' => $business['public_id'], 'q' => $search, 'tag' => $tagFilter, 'sort' => $sort, 'groupe' => $group], static fn($v) => $v !== null && $v !== '');
@endphp
  <section class="module-grid" aria-label="Vos clients en chiffres">
    {!! module_kpi('Ont visité', (string)$people['visitors'], 'eye', 'personnes différentes, depuis le début', (float)$people['visitors'], 0) !!}
    {!! module_kpi('Ont acheté', (string)$people['buyers'], 'cart', 'au moins une commande confirmée', (float)$people['buyers'], 3) !!}
    {!! module_kpi('Visiteurs devenus acheteurs', $people['rate'] === null ? '—' : number_format($people['rate'], 1, ',', '') . ' %', 'chart', 'acheteurs / visiteurs', $people['rate'], 1) !!}
    {!! module_kpi('Clients fidèles', (string)$people['loyal'], 'heart', '2 achats confirmés ou plus', (float)$people['loyal'], 2) !!}
  </section>

  <nav class="module-actions module-form-spaced" aria-label="Clients ou visiteurs">
    <a class="module-button module-button-small {{ $visitors ? 'module-button-light' : '' }}" href="{{ $self }}" @if (!$visitors) aria-current="page" @endif>Mes clients</a>
    <a class="module-button module-button-small {{ $visitors ? '' : 'module-button-light' }}" href="{{ $self }}&amp;vue=visiteurs" @if ($visitors) aria-current="page" @endif>Visiteurs sans achat ({{ $guests['total'] }})</a>
  </nav>

@if ($visitors)
  <section class="module-card">
    <h2>{!! module_icon('eye') !!}Ils ont visité, sans commander</h2>
    <p class="module-meta">Pour protéger les clients, vous voyez leur nom complet, leur e-mail et leur téléphone après leur première commande.</p>
    @if ($guests['items'] === [])
      {!! module_empty_state('eye', 'Personne pour l’instant', 'Les personnes connectées qui ouvrent votre page sans commander apparaîtront ici.') !!}
    @else
      <div class="module-table-wrap"><table class="module-table">
        <thead><tr><th>Personne</th><th class="num">Jours de visite</th><th class="num">Pages vues</th><th>Dernière visite</th></tr></thead>
        <tbody>@foreach ($guests['items'] as $guest)@php $name = $guest['first_name'] . ' ' . $guest['initial'] . '.'; @endphp
          <tr><td><span class="module-person">{!! module_avatar($name) !!}<strong>{{ $name }}</strong></span></td><td class="num">{{ (int)$guest['visits'] }}</td><td class="num">{{ (int)$guest['pages'] }}</td><td>{{ module_format_datetime($guest['last_seen']) }}</td></tr>
        @endforeach</tbody></table></div>
      @php module_pagination($page, $guests['total'], 25, ['business' => $business['public_id'], 'vue' => 'visiteurs']); @endphp
    @endif
    @if ($guests['anonymous'] > 0)<p class="module-meta">Et {{ $guests['anonymous'] }} visiteur(s) sans compte connecté.</p>@endif
  </section>
@else
  <section class="module-card">
    <form method="get" class="module-filters">
      <input type="hidden" name="business" value="{{ $business['public_id'] }}">
      <div class="module-grow"><label class="module-label" for="q">Rechercher</label>
        <div class="module-input-icon">{!! module_icon('search') !!}<input id="q" type="search" name="q" value="{{ $search }}" placeholder="Nom, e-mail ou téléphone"></div></div>
      <div><label class="module-label" for="groupe">Groupe</label><select id="groupe" name="groupe" data-autosubmit>
        @foreach (CRM_GROUPS as $key => $label)<option value="{{ $key }}" {!! $group === $key ? 'selected' : '' !!}>{{ $label }}</option>@endforeach</select></div>
      <div><label class="module-label" for="tag">Étiquette</label><select id="tag" name="tag" data-autosubmit><option value="">Toutes</option>
        @foreach ($tags as $tag)<option value="{!! $tag['id'] !!}" {!! $tagFilter === $tag['id'] ? 'selected' : '' !!}>{{ $tag['name'] }} ({!! $tag['customers'] !!})</option>@endforeach</select></div>
      <div><label class="module-label" for="sort">Trier par</label><select id="sort" name="sort" data-autosubmit>
        @foreach (['last_order' => 'Dernière commande', 'spent' => 'Total dépensé', 'orders' => 'Nombre d’achats', 'name' => 'Nom'] as $key => $label)<option value="{!! $key !!}" {!! $sort === $key ? 'selected' : '' !!}>{!! $label !!}</option>@endforeach</select></div>
      <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('filter') !!}Filtrer</button></div>
    </form>

    <p class="module-meta">{!! $result['total'] !!} client(s)</p>
    @if ($result['items'] === [])
      {!! $search !== '' || $tagFilter || $group !== ''
          ? module_empty_state('search', 'Aucun résultat', 'Aucun client ne correspond à ces critères.', ['Effacer les filtres', '?business=' . rawurlencode($business['public_id'])])
          : module_empty_state('users', 'Pas encore de clients', 'Vos clients apparaîtront ici après leur inscription ou leur première commande.') !!}
    @else
      <div class="module-table-wrap"><table class="module-table">
        <thead><tr><th>Client</th><th class="num">Achats</th><th class="num">Total dépensé</th><th>Dernière commande</th><th>Dernière visite</th><th>Étiquettes</th></tr></thead>
        <tbody>
          @foreach ($result['items'] as $customer)@php $name = $customer['first_name'] . ' ' . $customer['last_name']; @endphp
            <tr>
              <td><a class="module-person" href="{{ route('crm.customer') }}?{{ http_build_query(['business' => $business['public_id'], 'customer' => $customer['public_id']]) }}">
                {!! module_avatar($name) !!}<span><strong>{{ $name }}</strong>
                <small>{{ $customer['email'] }}@if ($customer['phone']) · {{ $customer['phone'] }}@endif</small></span></a></td>
              <td class="num">{{ (int)$customer['confirmed'] }}@if ($customer['orders'] > $customer['confirmed'])<br><small class="module-meta">sur {{ (int)$customer['orders'] }} demande(s)</small>@endif</td>
              <td class="num">{{ number_format((float)$customer['total_spent'], 2, ',', ' ') }}</td>
              <td>{{ module_format_datetime($customer['last_order'], 'Africa/Casablanca', false) }}</td>
              <td>{{ module_format_datetime($customer['last_seen'], 'Africa/Casablanca', false) }}</td>
              <td>@foreach ($customer['tags'] as $tag)<span class="module-tag" style="--tag-color: {{ $tag['color'] }}">{{ $tag['name'] }}</span>@endforeach</td>
            </tr>
          @endforeach
        </tbody>
      </table></div>
      @php module_pagination($page, $result['total'], 25, $query); @endphp
    @endif
  </section>

  <section class="module-card">
    <h2>{!! module_icon('tag') !!}Étiquettes</h2>
    @if ($tags !== [])
      <ul class="module-list">
        @foreach ($tags as $tag)
          <li class="module-spread">
            <span><span class="module-tag" style="--tag-color: {{ $tag['color'] }}">{{ $tag['name'] }}</span> <span class="module-meta">{!! $tag['customers'] !!} client(s)</span></span>
            <form method="post" class="module-inline">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="delete_tag"><input type="hidden" name="tag_id" value="{!! $tag['id'] !!}">
              <button class="module-button module-button-small module-button-danger" type="submit">{!! module_icon('trash') !!}Supprimer</button></form>
          </li>
        @endforeach
      </ul>
    @endif
    <form method="post" class="module-form module-form-spaced">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="create_tag">
      <div class="module-row">
        <div><label for="tag-name">Nouvelle étiquette</label><input id="tag-name" name="name" type="text" maxlength="60" required placeholder="VIP, Entreprise, Étudiant…"></div>
        <div><span class="module-label" id="tag-color-label">Couleur</span>
          <div class="module-swatches" role="radiogroup" aria-labelledby="tag-color-label">
            @php $first = true; @endphp
@foreach (CRM_TAG_COLORS as $hex => $label)
              <label style="--swatch: {{ $hex }}"><input type="radio" name="color" value="{{ $hex }}" {!! $first ? 'checked' : '' !!}><span></span><span class="module-sr-only">{{ $label }}</span></label>
            @php $first = false; @endphp
@endforeach
          </div></div>
      </div>
      <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('plus') !!}Créer l’étiquette</button></div>
    </form>
  </section>
@endif
@endif
@endsection
