{{-- Recherche et filtres d'une liste. $selects : nom => [libellé, « tous », valeurs] --}}
<form method="get" class="module-filters admin-filters">
  <div class="module-grow"><label for="q">Rechercher</label><input id="q" type="search" name="q" maxlength="100" value="{{ $filters['q'] }}" placeholder="{{ $placeholder }}"></div>
  @foreach ($selects as $name => [$label, $all, $values])
    <div><label for="f-{{ $name }}">{{ $label }}</label><select id="f-{{ $name }}" name="{{ $name }}"><option value="">{{ $all }}</option>
      @foreach ($values as $key => $text)<option value="{{ $key }}"{!! $filters[$name] === (string)$key ? ' selected' : '' !!}>{{ $text }}</option>@endforeach</select></div>
  @endforeach
  <button class="module-button" type="submit">{!! module_icon('search') !!}Chercher</button>
  @if (array_filter($filters))<a class="module-button module-button-light" href="{{ url()->current() }}">Tout afficher</a>@endif
</form>
<p class="module-meta admin-total" role="status">{{ $total }} {{ $total > 1 ? $many : $one }}</p>
