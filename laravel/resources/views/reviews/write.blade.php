@extends('layouts.module')

@section('content')
@if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
<form method="post" class="module-card module-form module-review-form">
  @csrf
  <input type="hidden" name="reservation" value="{{ $reservation['public_id'] }}">

  <fieldset class="module-fieldset module-rating-block">
    <legend class="module-label">Votre note <span aria-hidden="true">*</span></legend>
    <div class="module-rating">
      @for ($i = 5; $i >= 1; $i--)
        <input type="radio" id="rating-{!! $i !!}" name="rating" value="{!! $i !!}" required {!! $value('rating') === (string)$i ? 'checked' : '' !!}>
        <label for="rating-{!! $i !!}" title="{!! $i !!} sur 5">★<span class="module-sr-only">{!! $i !!} sur 5</span></label>
      @endfor
    </div>
    <p class="module-rating-words" aria-hidden="true"><span>Décevant</span><span>Moyen</span><span>Bien</span><span>Très bien</span><span>Exceptionnel</span></p>
  </fieldset>

  <div class="module-row">
    @foreach (['rating_cleanliness' => 'Propreté', 'rating_comfort' => 'Confort', 'rating_value' => 'Rapport qualité-prix'] as $key => $label)
      <div><label for="{!! $key !!}">{!! $label !!} <span class="module-optional">(facultatif)</span></label>
        <select id="{!! $key !!}" name="{!! $key !!}"><option value="">—</option>
          @for ($i = 5; $i >= 1; $i--)<option value="{!! $i !!}" {!! $value($key) === (string)$i ? 'selected' : '' !!}>{!! str_repeat('★', $i) !!} ({!! $i !!}/5)</option>@endfor
        </select></div>
    @endforeach
  </div>

  <div><label for="title">Titre <span class="module-optional">(facultatif)</span></label>
    <input id="title" name="title" type="text" maxlength="{!! REVIEW_TITLE_MAX !!}" value="{{ $value('title') }}" placeholder="En une phrase…"></div>
  <div><label for="body">Votre expérience <span class="module-optional">(facultatif)</span></label>
    <textarea id="body" name="body" maxlength="{!! REVIEW_BODY_MAX !!}" data-counter placeholder="Ce que vous avez aimé, ce qui pourrait être amélioré…">{{ $value('body') }}</textarea>
    <p class="module-hint">Votre avis sera public avec votre prénom et l’initiale de votre nom. Vous pourrez le modifier pendant {!! REVIEW_EDIT_WINDOW_DAYS !!} jours.</p></div>

  <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('send') !!}{!! $existing ? 'Enregistrer' : 'Publier mon avis' !!}</button>
    <a class="module-button module-button-ghost" href="{{ route('reviews.mine') }}">Annuler</a></div>
</form>
@endsection
