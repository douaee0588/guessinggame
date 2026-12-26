@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez l’entreprise dans le menu.') !!}</section>
@else
  @if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
  <section class="module-card">
    <div class="module-card-head"><h2>{!! module_icon('sparkle') !!}Votre programme</h2>{!! $program ? module_status((int)$program['is_active'] === 1 ? 'Actif' : 'Arrêté', (int)$program['is_active'] === 1 ? 'ok' : 'off') : '' !!}</div>
    <form method="post" class="module-form">{!! module_form_tokens($business) !!}
      <div class="module-row">
        <div><label for="name">Nom</label><input id="name" name="name" maxlength="100" required value="{{ $values['name'] }}"></div>
        <div><label for="points_per_currency_unit">Points gagnés par MAD</label><input id="points_per_currency_unit" name="points_per_currency_unit" inputmode="decimal" required value="{{ (float)$values['points_per_currency_unit'] }}"></div>
      </div>
      <div class="module-row">
        <div><label for="points_for_reward">Points pour un cadeau</label><input id="points_for_reward" name="points_for_reward" type="number" min="1" required value="{{ $values['points_for_reward'] }}"></div>
        <div><label for="reward_value">Valeur du cadeau (MAD)</label><input id="reward_value" name="reward_value" inputmode="decimal" required value="{{ (float)$values['reward_value'] }}"></div>
        <div><label for="reward_description">Cadeau, en quelques mots</label><input id="reward_description" name="reward_description" maxlength="190" required value="{{ $values['reward_description'] }}"></div>
      </div>
      <label class="module-check"><input type="checkbox" name="is_active" value="1" {!! (int)$values['is_active'] === 1 ? 'checked' : '' !!}> Programme actif</label>
      <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('check') !!}Enregistrer</button></div>
      <p class="module-hint">Le client échange ses points contre un code de remise personnel, valable une fois chez vous.</p>
    </form>
  </section>
  @if ($members !== [])
  <section class="module-card"><h2>{!! module_icon('users') !!}Points de vos clients</h2>
    <ul class="module-list">@foreach ($members as $m)<li class="module-spread"><span>{{ $m['first_name'] . ' ' . $m['last_name'] }} <span class="module-meta">· {{ module_format_money((string)$m['spent'], 'MAD') }} d’achats</span></span><strong>{{ number_format((int)$m['points'], 0, ',', ' ') }} points</strong></li>@endforeach</ul></section>
  @endif
@endif
@endsection
