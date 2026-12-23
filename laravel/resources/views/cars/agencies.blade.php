@extends('layouts.module')

@section('content')
<section class="module-card">
  <form method="get" class="module-form">
    <div class="module-row">
      <div><label for="city">Ville</label>
        <div class="module-input-icon">{!! module_icon('location') !!}<input id="city" name="city" maxlength="100" value="{{ $city }}" placeholder="Casablanca, Marrakech…"></div></div>
    </div>
    @if ($age !== '')<input type="hidden" name="age" value="{{ $age }}">@endif
    <input type="hidden" name="kind" value="{{ $kind }}">
    <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('search') !!}Voir les agences</button>
      @if ($city !== '')<a class="module-button module-button-ghost" href="{{ route('cars.agencies') }}">Toutes les villes</a>@endif</div>
  </form>
</section>

@if (!in_array($kind, ['quad', 'kids'], true)){!! module_segmented(['' => 'Tous les modèles'] + CAR_AGES, $age, static fn(string $key): string => $url(['city' => $city, 'kind' => $kind, 'age' => $key]), 'Récents ou anciens') !!}@endif

@if ($kind === 'quad')
  <section class="module-card car-brand-intro" data-reveal>
    <h2>Quads</h2>
    <p>Des quads à transmission intégrale pour les pistes, le sable et les cailloux : balade dans le désert, la palmeraie ou la montagne. Vérifiez auprès de l’agence le permis demandé, l’équipement fourni (casque, lunettes) et si un guide accompagne la sortie.</p>
  </section>
@elseif ($kind === 'kids')
  <section class="module-card car-brand-intro" data-reveal>
    <h2>Quads et motos pour enfants</h2>
    <p>Des mini quads et des mini motos à vitesse bridée, avec coupe-circuit, pour que les enfants apprennent à rouler en sécurité. Toujours avec un casque et sous la surveillance d’un adulte ; vérifiez auprès de l’agence l’âge conseillé et l’équipement fourni.</p>
  </section>
@elseif ($kind === 'moto')
  <section class="module-card car-brand-intro" data-reveal>
    <h2>Motos et scooters</h2>
    <p>Des scooters pour circuler en ville et des motos pour la route et les voyages. Vérifiez auprès de l’agence le permis demandé selon la cylindrée et l’équipement fourni (casque, gants).</p>
  </section>
@endif

@if ($age === 'classic' && $kind !== 'quad')
  <section class="module-card car-brand-intro" data-reveal>
    <h2>Modèles anciens de collection</h2>
    <p>Des voitures et des motos d’époque entretenues par les agences, pour un mariage, une cérémonie, un tournage, une séance photo ou une balade : Renault 4L, Citroën 2CV, Peugeot 404, Coccinelle, Mercedes 300 SL… Chacune garde son caractère d’origine : vérifiez la boîte de vitesses et le nombre de places avant de réserver.</p>
  </section>
@endif

@if ($agencies === [])
  <section class="module-card">{!! module_empty_state('car', 'Aucune agence pour le moment', 'Aucune agence ne propose encore de ' . ['car' => 'voiture', 'moto' => 'moto ou de scooter', 'quad' => 'quad', 'kids' => 'quad ou de moto pour enfants'][$kind] . ($age === 'classic' ? ' ancien(ne) de collection' : '') . ($city !== '' ? ' dans cette ville. Essayez une autre ville.' : '. Les agences apparaîtront ici dès qu’elles en auront ajouté.')) !!}</section>
@else
  <p class="module-meta">{{ count($agencies) }} agence(s) de location</p>
  <div class="module-favorites">
    @foreach ($agencies as $i => $agency)@php $link = route('cars.agency') . '?' . http_build_query(array_filter(['agency' => $agency['public_id'], 'kind' => $kind, 'age' => $age], 'strlen')); @endphp
      <article class="module-favorite module-tone-{!! $i % 4 !!}" data-reveal>
        @if (($cover = business_media_cover((string)$agency['public_id']) ?? CAR_AGENCY_COVERS[$agency['public_id']] ?? null) !== null)<div class="module-favorite-art has-photo is-cover" aria-hidden="true"><img src="{{ module_url($cover) }}" alt="" loading="lazy"></div>
@elseif ($agency['cover'] !== null)<div class="module-favorite-art car-photo-art">{!! car_photo_html($agency['cover']) !!}</div>
@else<div class="module-favorite-art" aria-hidden="true">{!! module_icon('car') !!}<i></i><i></i></div>@endif
        <div class="module-favorite-body">
          <h2>{{ $agency['display_name'] }}</h2>
          <p class="module-meta">{{ $agency['city'] }} · {{ (int)$agency['cars'] }} véhicule(s)</p>
          <ul class="module-specs">
            @foreach ($agency['brands'] as $brand => $count)
              <li><a href="{{ $link . '&' . http_build_query(['brand' => $brand]) }}">{{ $brand }}</a> <span class="module-meta">({{ (int)$count }})</span></li>
            @endforeach
          </ul>
          <p class="module-favorite-price">À partir de {{ module_format_money($agency['min_price'], $agency['currency']) }} <span class="module-meta">/ jour</span></p>
          <div class="module-spread"><span></span>
            <a class="module-button module-button-small" href="{{ $link }}">Voir les véhicules{!! module_icon('arrow-right') !!}</a></div>
        </div>
      </article>
    @endforeach
  </div>
@endif
@endsection
