@extends('layouts.module')

@section('content')
  @if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
  <form method="post" class="module-card module-form" data-confirm="Envoyer cette annonce maintenant ?">@csrf
    <h2>{!! module_icon('send') !!}Nouvelle annonce</h2>
    <div><label for="audience">Qui la reçoit ?</label><select id="audience" name="audience">@foreach (ANNOUNCEMENT_AUDIENCES as $key => $label)<option value="{{ $key }}" @selected($value('audience') === $key)>{{ $label }}</option>@endforeach</select></div>
    <div><label for="title">Titre</label><input id="title" type="text" name="title" maxlength="150" required value="{{ $value('title') }}"></div>
    <div><label for="body">Message</label><textarea id="body" name="body" rows="4" maxlength="500" required>{{ $value('body') }}</textarea></div>
    <p class="module-hint">L’annonce arrive dans la cloche « Notifications ». Elle n’est pas envoyée par e-mail.</p>
    <div class="module-actions"><button class="module-button" type="submit">Envoyer l’annonce</button></div>
  </form>
  @if ($sent !== [])<section class="module-card"><h2>{!! module_icon('clock') !!}Annonces envoyées</h2><ul class="module-list">
    @foreach ($sent as $a)<li><strong>{{ $a['title'] }}</strong><p>{{ $a['body'] }}</p><p class="module-meta">{{ module_format_datetime($a['created_at']) }} · {{ ANNOUNCEMENT_AUDIENCES[$a['audience']] ?? '' }} · {{ (int)$a['recipients'] }} personne(s)</p></li>@endforeach
  </ul></section>@endif
@endsection
