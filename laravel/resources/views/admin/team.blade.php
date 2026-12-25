@extends('layouts.module')

@section('content')
  @if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
  <section class="module-card"><h2>{!! module_icon('users') !!}{{ count($team) }} administrateur{{ count($team) > 1 ? 's' : '' }}</h2>
    @foreach ($team as $m)
      <article class="complaint"><header><strong>{{ $m['first_name'] . ' ' . $m['last_name'] }}{{ (int)$m['id'] === $me ? ' (vous)' : '' }}</strong>{!! admin_badge(ADMIN_USER_STATES, $m['status']) !!}</header>
        <p class="module-meta">{{ $m['email'] }} · Dernière connexion : {{ $m['last_login_at'] ? module_format_datetime($m['last_login_at']) : 'jamais' }}</p>
        @if ((int)$m['id'] !== $me)<details><summary>Retirer l’accès</summary>
          <form method="post" class="module-form">@csrf<input type="hidden" name="member" value="{{ $m['public_id'] }}">
            <div><label for="p-{{ $m['id'] }}">Votre mot de passe</label><input id="p-{{ $m['id'] }}" type="password" name="my_password" autocomplete="current-password" required></div>
            <div class="module-actions"><button class="module-button module-button-light" name="action" value="remove">Retirer l’accès</button></div></form></details>@endif
      </article>
    @endforeach
  </section>
  <form method="post" class="module-card module-form">@csrf
    <h2>{!! module_icon('plus') !!}Ajouter une personne</h2>
    <div class="module-row"><div><label for="first_name">Prénom</label><input id="first_name" type="text" name="first_name" maxlength="100" required value="{{ $value('first_name') }}"></div>
      <div><label for="last_name">Nom</label><input id="last_name" type="text" name="last_name" maxlength="100" required value="{{ $value('last_name') }}"></div></div>
    <div class="module-row"><div><label for="email">E-mail</label><input id="email" type="email" name="email" maxlength="190" required value="{{ $value('email') }}"></div>
      <div><label for="new_password">Son mot de passe <span class="module-optional">(si elle n’a pas encore de compte)</span></label><input id="new_password" type="password" name="new_password" minlength="10" maxlength="72" autocomplete="new-password"></div></div>
    <div><label for="my_password">Votre mot de passe, pour confirmer</label><input id="my_password" type="password" name="my_password" autocomplete="current-password" required></div>
    <p class="module-hint">Cette personne verra tout : les comptes, les documents légaux et les commandes.</p>
    <div class="module-actions"><button class="module-button" name="action" value="add">Donner l’accès</button></div>
  </form>
@endsection
