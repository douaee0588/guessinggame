@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez l’entreprise dans le menu.') !!}</section>
@else
  <section class="module-card">
    <h2>{!! module_icon('clock') !!}Horaires d’ouverture</h2>
    @if ($hours === [])<p class="module-hint">Pas encore d’horaires : vos clients peuvent réserver à toute heure.</p>@endif
    <form method="post" class="module-form">{!! module_form_tokens($business) !!}
      @foreach (SHOP_DAYS as $day => $name)@php $row = $hours === [] ? ['09:00', '18:00'] : ($hours[$day] ?? null); @endphp
        <div class="opening-day"><strong>{{ $name }}</strong>
          <label>De <input type="time" name="opens_at[{{ $day }}]" value="{{ $row[0] ?? '09:00' }}" aria-label="{{ $name }}, ouverture"></label>
          <label>à <input type="time" name="closes_at[{{ $day }}]" value="{{ $row[1] ?? '18:00' }}" aria-label="{{ $name }}, fermeture"></label>
          <label class="module-check"><input type="checkbox" name="closed[{{ $day }}]" value="1" {!! $row === null ? 'checked' : '' !!}> Fermé</label></div>
      @endforeach
      <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('check') !!}Enregistrer les horaires</button></div>
    </form>
  </section>
  @if ($dishes !== [])
  <section class="module-card">
    <h2>{!! module_icon('utensils') !!}Portions par jour</h2>
    <p class="module-hint">Quand toutes les portions d’un jour sont commandées, le plat n’est plus disponible ce jour-là. Vide = sans limite.</p>
    <form method="post" class="module-form">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="stock">
      <ul class="module-list">@foreach ($dishes as $dish)
        <li class="module-spread"><label for="stock-{{ (int)$dish['id'] }}">{{ $dish['name'] }} <span class="module-meta">· {{ $sold[(int)$dish['id']] ?? 0 }} commandée(s) pour aujourd’hui</span></label>
          <input class="opening-stock" id="stock-{{ (int)$dish['id'] }}" name="stock[{{ (int)$dish['id'] }}]" type="number" min="0" max="5000" value="{{ $dish['daily_stock'] }}"></li>
      @endforeach</ul>
      <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('check') !!}Enregistrer le stock</button></div>
    </form>
  </section>
  @endif
@endif
@endsection
