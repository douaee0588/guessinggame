@extends('layouts.module')

@section('content')
  @if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
  <section class="module-card"><p class="module-hint">Un service fermé n’est plus proposé aux nouvelles entreprises. Il ne peut pas être fermé tant qu’une entreprise de ce service est en ligne.</p>
    @foreach ($categories as $c)
      <form method="post" class="module-form admin-category">@csrf<input type="hidden" name="category" value="{{ $c['id'] }}">
        <div><label for="n{{ $c['id'] }}">Nom</label><input id="n{{ $c['id'] }}" type="text" name="name" maxlength="100" required value="{{ $c['name'] }}"></div>
        <div><label for="o{{ $c['id'] }}">Ordre</label><input id="o{{ $c['id'] }}" type="number" name="sort_order" min="0" max="999" required value="{{ $c['sort_order'] }}"></div>
        <label class="module-check"><input type="checkbox" name="is_active" value="1" @checked((int)$c['is_active'] === 1)> Ouvert</label>
        <span class="module-meta">{{ (int)$c['businesses'] }} entreprise(s), {{ (int)$c['online'] }} en ligne</span>
        <button class="module-button module-button-small" type="submit">Enregistrer</button></form>
    @endforeach
  </section>
@endsection
