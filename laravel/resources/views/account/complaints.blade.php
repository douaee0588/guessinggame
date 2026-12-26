@extends('layouts.module')

@section('content')
@if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
<form method="post" class="module-card module-form">
  @csrf
  <h2>{!! module_icon('message') !!}Nouvelle réclamation</h2>
  <div class="module-row">
    <div><label for="category">De quoi s’agit-il ?</label><select id="category" name="category" required><option value="">Choisir…</option>
      @foreach (COMPLAINT_CATEGORIES as $key => $label)<option value="{{ $key }}"{!! $value('category') === $key ? ' selected' : '' !!}>{{ $label }}</option>@endforeach</select></div>
    @if ($businesses !== [])
    <div><label for="business">Service ou entreprise <span class="module-optional">(facultatif)</span></label><select id="business" name="business"><option value="">Aucune</option>
      @foreach ($businesses as $id => $name)<option value="{{ $id }}"{!! $value('business') === $id ? ' selected' : '' !!}>{{ $name }}</option>@endforeach</select></div>
    @endif
  </div>
  <div><label for="subject">Sujet</label><input id="subject" name="subject" type="text" maxlength="150" required value="{{ $value('subject') }}" placeholder="En une phrase…"></div>
  <div><label for="message">Votre message</label><textarea id="message" name="message" maxlength="2000" rows="5" required data-counter placeholder="Que s’est-il passé ? Donnez la date si possible.">{{ $value('message') }}</textarea></div>
  <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('send') !!}Envoyer ma réclamation</button></div>
</form>

<section class="module-card">
  <h2>{!! module_icon('inbox') !!}Mes réclamations</h2>
  @if ($mine === [])<p class="module-meta">Vous n’avez envoyé aucune réclamation.</p>@endif
  @foreach ($mine as $c)
    <article class="complaint">
      <header><strong>{{ $c['subject'] }}</strong>{!! complaint_badge($c['status']) !!}</header>
      <p class="module-meta">{{ COMPLAINT_CATEGORIES[$c['category']] }}{{ $c['display_name'] ? ' · ' . $c['display_name'] : '' }} · {{ module_format_datetime($c['created_at']) }}</p>
      <p>{!! nl2br(e($c['message'])) !!}</p>
      @if ($c['admin_reply'])<div class="complaint-reply"><strong>Réponse de SYNKRA</strong><p>{!! nl2br(e($c['admin_reply'])) !!}</p></div>@endif
    </article>
  @endforeach
</section>
@endsection
