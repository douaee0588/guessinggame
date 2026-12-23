@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez l’entreprise dans le menu.') !!}</section>
@else
@php
    $tags = crm_tags($db, $business['id']);
    $result = crm_customers($db, $business['id'], $search, $tagFilter, $page, 25, $sort);
    $query = array_filter(['business' => $business['public_id'], 'q' => $search, 'tag' => $tagFilter, 'sort' => $sort], static fn($v) => $v !== null && $v !== '');
@endphp
  <section class="module-card">
    <form method="get" class="module-filters">
      <input type="hidden" name="business" value="{{ $business['public_id'] }}">
      <div class="module-grow"><label class="module-label" for="q">Rechercher</label>
        <div class="module-input-icon">{!! module_icon('search') !!}<input id="q" type="search" name="q" value="{{ $search }}" placeholder="Nom, e-mail ou téléphone"></div></div>
      <div><label class="module-label" for="tag">Étiquette</label><select id="tag" name="tag" data-autosubmit><option value="">Toutes</option>
        @foreach ($tags as $tag)<option value="{!! $tag['id'] !!}" {!! $tagFilter === $tag['id'] ? 'selected' : '' !!}>{{ $tag['name'] }} ({!! $tag['customers'] !!})</option>@endforeach</select></div>
      <div><label class="module-label" for="sort">Trier par</label><select id="sort" name="sort" data-autosubmit>
        @foreach (['last_visit' => 'Dernière visite', 'spent' => 'Total dépensé', 'visits' => 'Nombre de visites', 'name' => 'Nom'] as $key => $label)<option value="{!! $key !!}" {!! $sort === $key ? 'selected' : '' !!}>{!! $label !!}</option>@endforeach</select></div>
      <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('filter') !!}Filtrer</button></div>
    </form>

    <p class="module-meta">{!! $result['total'] !!} client(s)</p>
    @if ($result['items'] === [])
      {!! $search !== '' || $tagFilter
          ? module_empty_state('search', 'Aucun résultat', 'Aucun client ne correspond à ces critères.', ['Effacer les filtres', '?business=' . rawurlencode($business['public_id'])])
          : module_empty_state('users', 'Pas encore de clients', 'Vos clients apparaîtront ici après leur inscription ou leur première réservation.') !!}
    @else
      <div class="module-table-wrap"><table class="module-table">
        <thead><tr><th>Client</th><th class="num">Confirmées</th><th class="num">Total dépensé</th><th>Dernière visite</th><th>Étiquettes</th></tr></thead>
        <tbody>
          @foreach ($result['items'] as $customer)@php $name = $customer['first_name'] . ' ' . $customer['last_name']; @endphp
            <tr>
              <td><a class="module-person" href="{{ route('crm.customer') }}?{{ http_build_query(['business' => $business['public_id'], 'customer' => $customer['public_id']]) }}">
                {!! module_avatar($name) !!}<span><strong>{{ $name }}</strong>
                <small>{{ $customer['email'] }}@if ($customer['phone']) · {{ $customer['phone'] }}@endif</small></span></a></td>
              <td class="num">{{ (int)$customer['confirmed_reservations'] }}</td>
              <td class="num">{{ number_format((float)$customer['total_spent'], 2, ',', ' ') }}</td>
              <td>{{ module_format_datetime($customer['last_visit'], 'Africa/Casablanca', false) }}</td>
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
@endsection
