@extends('layouts.module')

@section('content')
<section class="module-card">
  <h2>{!! module_icon('sparkle') !!}À évaluer</h2>
  @if ($pending === [])
    {!! module_empty_state('check', 'Vous êtes à jour', 'Aucune réservation terminée en attente d’avis.') !!}
  @else
    <ul class="module-list">
      @foreach ($pending as $reservation)
        <li class="module-list-item">
          <span class="module-kpi-icon module-tone-1" aria-hidden="true">{!! module_icon('calendar') !!}</span>
          <div class="module-spread">
            <span><strong>{{ $reservation['resource_name'] }}</strong> · {{ $reservation['business_name'] }}<br>
              <span class="module-meta">{{ module_format_datetime($reservation['starts_at'], (string)$reservation['time_zone']) }}</span></span>
            <a class="module-button module-button-small" href="{{ route('reviews.write') }}?reservation={{ rawurlencode($reservation['public_id']) }}">{!! module_icon('star') !!}Donner mon avis</a>
          </div>
        </li>
      @endforeach
    </ul>
  @endif
</section>

<section class="module-card">
  <h2>{!! module_icon('message') !!}Avis publiés</h2>
  @if ($written === [])
    {!! module_empty_state('star', 'Pas encore d’avis', 'Vos avis publiés apparaîtront ici.') !!}
  @else
    <ul class="module-list">
      @foreach ($written as $review)
        <li>
          <div class="module-spread">
            <span>{!! module_stars((float)$review['rating']) !!} <strong>{{ $review['title'] ?? $review['resource_name'] ?? '' }}</strong></span>
            @if ($review['status'] === 'hidden'){!! module_status('Masqué par l’entreprise', 'off') !!}@endif
          </div>
          <p class="module-meta">{{ $review['business_name'] }} · {{ module_format_datetime($review['created_at'], 'Africa/Casablanca', false) }}</p>
          @if ($review['body'])<p>{!! nl2br(module_h($review['body'])) !!}</p>@endif
          @if ($review['owner_reply'])
            <div class="module-quote"><strong>Réponse de {{ $review['business_name'] }}</strong>{!! nl2br(module_h($review['owner_reply'])) !!}</div>
          @endif
          @if ((int)$review['editable'] === 1 && $review['status'] !== 'removed')
            <p><a class="module-button module-button-small module-button-light" href="{{ route('reviews.write') }}?reservation={{ rawurlencode($review['reservation_public_id']) }}">Modifier</a></p>
          @endif
        </li>
      @endforeach
    </ul>
  @endif
</section>
@endsection
