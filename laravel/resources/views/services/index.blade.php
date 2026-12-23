@extends('layouts.module')

@section('content')
<section class="module-card">
  <div class="module-card-head">
    {!! module_segmented(SERVICES_CATEGORIES, $category, static fn($k) => '?' . http_build_query(['show' => $k]), 'Catégories de services') !!}
    <div class="module-input-icon">{!! module_icon('search') !!}<label class="module-sr-only" for="service-search">Chercher un service</label>
      <input id="service-search" type="search" placeholder="Chercher : hammam, caftan, tajine…" data-filter-input="services"></div>
  </div>
</section>

<div class="module-favorites" data-filter-list="services">
  @foreach ($visible as $i => [$cat, $title, $text, $icon, $path, $types])@php $open = array_sum(array_map(static fn($t) => $counts[$t] ?? 0, $types)); @endphp
    <article class="module-favorite module-tone-{!! $i % 4 !!}" data-reveal data-filter-item="{{ mb_strtolower($title . ' ' . $text . ' ' . SERVICES_CATEGORIES[$cat]) }}">
      @php $photo = SERVICES_PHOTOS[$title] ?? null; @endphp
      <div class="module-favorite-art{!! $photo ? ' has-photo is-' . $photo[1] : '' !!}" aria-hidden="true">@if ($photo)<img src="{{ module_url($photo[0]) }}" alt="" loading="lazy">@else{!! module_icon($icon) !!}@endif<span class="module-art-label">{{ SERVICES_CATEGORIES[$cat] }}</span></div>
      <div class="module-favorite-body">
        <div class="module-spread"><h2>{{ $title }}</h2>{!! $types !== [] ? ($open > 0 ? module_status($open . ' ouvert(s)', 'ok') : module_status('Bientôt', 'warn')) : '' !!}</div>
        <p class="module-meta">{{ $text }}</p>
        <a class="module-button module-button-small" href="{{ module_url($path) }}">{!! $cat === 'mine' ? 'Ouvrir' : 'Découvrir' !!}{!! module_icon('arrow-right') !!}</a>
      </div>
    </article>
  @endforeach
</div>
<section class="module-card" data-filter-empty="services" hidden>{!! module_empty_state('search', 'Aucun service trouvé', 'Essayez un autre mot.') !!}</section>

@if ($pro !== [] && $category === 'all')
  <section class="module-card" data-reveal>
    <div class="module-card-head"><h2>{!! module_icon('building') !!}Pour les professionnels</h2><span class="module-meta">Les pages d’une activité s’affichent pour les entreprises de ce type</span></div>
    <ul class="module-list">
      @foreach ($pro as $i => [$title, $text, $icon, $path, $types])
        <li class="module-list-item" data-filter-item="{{ mb_strtolower($title . ' ' . $text) }}">
          <span class="module-avatar module-avatar-square module-tone-{!! $i % 4 !!}" aria-hidden="true">{!! module_icon($icon) !!}</span>
          <div class="module-spread">
            <div><strong>{{ $title }}</strong><p class="module-meta">{{ $text }}</p></div>
            <a class="module-button module-button-small module-button-light" href="{{ module_url($path) }}">Ouvrir{!! module_icon('arrow-right') !!}</a>
          </div>
        </li>
      @endforeach
    </ul>
  </section>
@endif
@endsection
