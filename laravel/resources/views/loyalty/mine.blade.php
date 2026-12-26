@extends('layouts.module')

@section('content')
<section class="module-card">
  <h2>{!! module_icon('sparkle') !!}Vos points</h2>
  @if ($programs === [])
    {!! module_empty_state('sparkle', 'Pas encore de points', 'Commandez chez une entreprise qui a un programme de fidélité : vos points apparaîtront ici.', ['Tous les services', route('services.index')]) !!}
  @else
    <ul class="module-list">
      @foreach ($programs as $p)@php $need = (int)$p['points_for_reward']; @endphp
        <li>
          <div class="module-spread"><strong>{{ $p['display_name'] }}</strong><strong>{{ number_format($p['points'], 0, ',', ' ') }} / {{ number_format($need, 0, ',', ' ') }} points</strong></div>
          {!! module_meter(min(100, $p['points'] * 100 / $need)) !!}
          <div class="module-spread"><span class="module-meta">Cadeau : {{ $p['reward_description'] }} ({{ module_format_money((string)$p['reward_value'], 'MAD') }})</span>
            @if ($p['points'] >= $need)<form method="post" class="module-inline" data-confirm="Échanger {{ $need }} points contre ce cadeau ?">@csrf<input type="hidden" name="shop" value="{{ $p['business_public_id'] }}"><button class="module-button module-button-small" type="submit">Prendre mon cadeau</button></form>
            @else<span class="module-meta">Encore {{ number_format($need - $p['points'], 0, ',', ' ') }} points</span>@endif</div>
        </li>
      @endforeach
    </ul>
  @endif
</section>
@if ($rewards !== [])
<section class="module-card">
  <h2>{!! module_icon('tag') !!}Mes cadeaux</h2>
  <ul class="module-list">
    @foreach ($rewards as $r)
      <li class="module-spread"><span><strong>{{ $r['code'] }}</strong> · {{ $r['display_name'] }}<br><span class="module-meta">{{ $r['description'] }}</span></span>
        @if ((int)$r['used'] === 1){!! module_status('Utilisé', 'off') !!}
        @else<a class="module-button module-button-small module-button-light" href="{{ pro_public_offers($r['type_key'], $r['business_public_id']) ?? route('rooms.browse') }}">Utiliser</a>@endif</li>
    @endforeach
  </ul>
</section>
@endif
@endsection
