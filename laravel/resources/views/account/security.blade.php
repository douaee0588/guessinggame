@extends('layouts.module')

@section('content')
@if ($codes !== [])
<section class="module-card" role="status"><h2>{!! module_icon('key') !!}Vos codes de secours</h2>
  <p>Si vous n’avez plus accès à votre e-mail, un de ces codes remplace le code reçu. Chacun sert une seule fois. Notez-les maintenant : ils ne seront plus affichés.</p>
  <ul class="security-codes">@foreach ($codes as $code)<li><code>{{ $code }}</code></li>@endforeach</ul></section>
@endif
<section class="module-card"><h2>{!! module_icon('user') !!}Ma photo</h2>
  <div class="security-photo">@if ($photo)<img src="{{ asset($photo) }}" alt="Votre photo" width="96" height="96">@else<span class="module-avatar" aria-hidden="true">{{ module_initials($account['first_name'] . ' ' . $account['last_name']) }}</span>@endif
    <form method="post" enctype="multipart/form-data" class="module-form">@csrf<input type="hidden" name="action" value="photo">
      <div><label for="photo">Choisir une photo <span class="module-optional">(JPG, PNG ou WebP, 8 Mo au maximum)</span></label><input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></div>
      <div class="module-actions"><button class="module-button" type="submit">Enregistrer la photo</button></div></form></div>
  @if ($photo)<form method="post" class="module-actions" data-confirm="Supprimer votre photo ?">@csrf<input type="hidden" name="action" value="photo_delete"><button class="module-button module-button-small module-button-light" type="submit">Supprimer la photo</button></form>@endif
</section>
<section class="module-card"><div class="module-card-head"><h2>{!! module_icon('key') !!}Connexion en deux étapes</h2>{!! module_status($enabled ? 'Activée' : 'Désactivée', $enabled ? 'ok' : 'off') !!}</div>
  <p>Après votre mot de passe, un code envoyé à {{ $account['email'] }} est demandé.</p>
  @if ($enabled)
    <form method="post" class="module-form">@csrf<input type="hidden" name="action" value="two_factor_off">
      <div><label for="password">Votre mot de passe</label><input id="password" type="password" name="password" autocomplete="current-password" required></div>
      <div class="module-actions"><button class="module-button module-button-light" type="submit">Désactiver</button></div></form>
  @else
    @if ($waiting)
      <form method="post" class="module-form">@csrf<input type="hidden" name="action" value="two_factor_confirm">
        <div><label for="code">Code reçu par e-mail</label><input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required></div>
        <div class="module-actions"><button class="module-button" type="submit">Activer</button></div></form>
    @endif
    <form method="post" class="module-actions">@csrf<input type="hidden" name="action" value="two_factor_send"><button class="module-button{{ $waiting ? ' module-button-light module-button-small' : '' }}" type="submit">{{ $waiting ? 'Renvoyer un code' : 'M’envoyer un code pour l’activer' }}</button></form>
  @endif
</section>
<section class="module-card"><h2>{!! module_icon('clock') !!}Mes connexions</h2>
  <ul class="module-list">
    @foreach ($sessions as $s)
      <li class="module-spread"><span><strong>{{ $s['device'] }}</strong><br><span class="module-meta">{{ module_format_datetime($s['created_at']) }} · {{ $s['ip'] }}</span></span>
        @if ($s['current']){!! module_status('Cet appareil', 'ok') !!}
        @elseif ($s['open'])<form method="post">@csrf<input type="hidden" name="action" value="close"><input type="hidden" name="session" value="{{ $s['id'] }}"><button class="module-button module-button-small module-button-light" type="submit">Déconnecter</button></form>
        @else{!! module_status('Terminée', 'info') !!}@endif</li>
    @endforeach
  </ul>
  <form method="post" class="module-actions" data-confirm="Déconnecter tous les autres appareils ?">@csrf<input type="hidden" name="action" value="close_others"><button class="module-button module-button-light" type="submit">Déconnecter tous les autres appareils</button></form>
  <p class="module-hint">Une connexion que vous ne reconnaissez pas ? Déconnectez-la, puis changez votre mot de passe dans <a href="{{ route('account') }}?theme=platform#security">Mon compte</a>.</p>
</section>
@endsection
