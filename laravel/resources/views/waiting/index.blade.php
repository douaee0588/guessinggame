@extends('layouts.module')

@section('content')
<section class="module-card">
  @if ($list === [])
    {!! module_empty_state('clock', 'Aucune date attendue', 'Quand une salle, une voiture ou un article est déjà réservé, touchez « Me prévenir si ça se libère ».') !!}
  @else
    <ul class="module-list">
      @foreach ($list as $row)
        <li class="module-list-item">
          <span class="module-kpi-icon module-tone-1" aria-hidden="true">{!! module_icon('calendar') !!}</span>
          <div class="module-spread">
            <span><strong>{{ $row['label'] }}</strong> · {{ $row['display_name'] }}<br><span class="module-meta">{{ ucfirst($row['when']) }}</span></span>
            <span class="module-actions">{!! $row['notified_at'] ? module_status('S’est libéré', 'ok') : module_status('En attente', 'warn') !!}
              @if ($row['notified_at'] && $row['target'])<a class="module-button module-button-small" href="{{ $row['target']['link'] }}">Réserver</a>@endif
              <form method="post" class="module-inline">@csrf<input type="hidden" name="request_id" value="{{ (int)$row['id'] }}"><button class="module-button module-button-small module-button-ghost" type="submit">Retirer</button></form></span>
          </div>
        </li>
      @endforeach
    </ul>
  @endif
</section>
@endsection
