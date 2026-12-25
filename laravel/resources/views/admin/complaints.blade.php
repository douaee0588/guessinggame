@extends('layouts.module')

@section('content')
  @if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
  <section class="module-card">
    @include('admin.filters', ['placeholder' => 'Sujet, client ou entreprise', 'one' => 'réclamation', 'many' => 'réclamations',
        'selects' => ['etat' => ['État', 'Tous les états', COMPLAINT_STATES]]])
    @if ($rows === []){!! module_empty_state('message', 'Aucune réclamation', 'Les messages des clients et des entreprises arriveront ici.') !!}@endif
    @foreach ($rows as $c)
      <article class="complaint" id="r-{{ $c['public_id'] }}">
        <header><strong>{{ $c['subject'] }}</strong>{!! complaint_badge($c['status']) !!}</header>
        <p class="module-meta">{{ $c['first_name'] . ' ' . $c['last_name'] }} · {{ $c['email'] }}{{ $c['phone'] ? ' · ' . $c['phone'] : '' }}<br>{{ COMPLAINT_CATEGORIES[$c['category']] }}{{ $c['display_name'] ? ' · ' . $c['display_name'] : '' }} · {{ module_format_datetime($c['created_at']) }}</p>
        <p>{!! nl2br(e($c['message'])) !!}</p>
        @if ($c['admin_reply'])<div class="complaint-reply"><strong>Votre réponse · {{ module_format_datetime($c['replied_at']) }}</strong><p>{!! nl2br(e($c['admin_reply'])) !!}</p></div>@endif
        <details{!! $c['status'] === 'new' ? ' open' : '' !!}><summary>{{ $c['admin_reply'] ? 'Changer la réponse' : 'Répondre' }}</summary>
          <form method="post" class="module-form">@csrf
            <input type="hidden" name="complaint" value="{{ $c['public_id'] }}">
            <div><label for="reply-{{ $c['id'] }}">Réponse au client</label><textarea id="reply-{{ $c['id'] }}" name="reply" maxlength="2000" rows="3"></textarea></div>
            <div class="module-actions"><button class="module-button" type="submit" name="status" value="resolved">{!! module_icon('check') !!}Répondre et résoudre</button><button class="module-button module-button-light" type="submit" name="status" value="in_progress">Mettre en cours</button></div>
          </form></details>
      </article>
    @endforeach
    @php module_pagination($page, $total, 20, array_filter($filters)); @endphp
  </section>
@endsection
