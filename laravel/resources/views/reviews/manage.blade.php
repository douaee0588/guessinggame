@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez l’entreprise dans le menu.') !!}</section>
@else
@php
    $summary = reviews_summary($db, $business['id']);
    $result = reviews_list_for_business($db, $business['id'], $filter, $page);
    $query = ['business' => $business['public_id'], 'filter' => $filter];
    $distribution = '<span class="module-distribution">';
    foreach ($summary['distribution'] as $stars => $count) {
        $pct = $summary['count'] > 0 ? $count * 100 / $summary['count'] : 0;
        $distribution .= '<span>' . (int)$stars . ' ★</span>' . module_meter($pct, 'module-meter-star') . '<span>' . (int)$count . '</span>';
    }
    $distribution .= '</span>';
@endphp
  <div class="module-grid">
    {!! module_kpi('Note moyenne', $summary['average'] === null ? '—' : number_format($summary['average'], 1, ',', '') . ' / 5', 'star',
        $summary['average'] === null ? 'Pas encore d’avis' : module_stars($summary['average']), $summary['average'], 0) !!}
    {!! module_kpi('Avis publiés', (string)$summary['count'], 'message', '', (float)$summary['count'], 2) !!}
    {!! module_kpi('Répartition', '', 'chart', $distribution, null, 1) !!}
  </div>

  <section class="module-card">
    <div class="module-card-head">
      <h2>{!! module_icon('message') !!}Avis</h2>
      {!! module_segmented(['all' => 'Tous', 'unanswered' => 'Sans réponse', 'published' => 'Publiés', 'hidden' => 'Masqués'], $filter,
          static fn(string $key): string => '?' . http_build_query(['business' => $business['public_id'], 'filter' => $key]), 'Filtrer les avis') !!}
    </div>
    @if ($result['items'] === [])
      {!! module_empty_state('star', 'Aucun avis dans cette catégorie', 'Les avis arrivent après les réservations terminées.') !!}
    @else
      <ul class="module-list">
        @foreach ($result['items'] as $review)@php $author = module_short_name($review['first_name'], $review['last_name']); @endphp
          <li class="module-list-item module-review">
            {!! module_avatar($review['first_name'] . ' ' . $review['last_name']) !!}
            <div>
              <div class="module-spread">
                <span><strong>{{ $author }}</strong> <span class="module-meta">· {{ $review['resource_name'] ?? '' }} · {{ module_format_datetime($review['created_at']) }}</span></span>
                {!! module_status($review['status'] === 'hidden' ? 'Masqué' : 'Publié', $review['status'] === 'hidden' ? 'off' : 'ok') !!}
              </div>
              <p>{!! module_stars((float)$review['rating']) !!} <strong>{{ $review['title'] ?? '' }}</strong></p>
              @if ($review['body'])<p>{!! nl2br(module_h($review['body'])) !!}</p>@endif
              <p class="module-coupon-rules">
                @foreach (['rating_cleanliness' => 'Propreté', 'rating_comfort' => 'Confort', 'rating_value' => 'Qualité-prix'] as $key => $label)@if ($review[$key] !== null)
                  <span class="module-chip">{!! $label !!} {{ (int)$review[$key] }}/5</span>
                @endif
@endforeach</p>
              @if ($review['owner_reply'])<div class="module-quote"><strong>Votre réponse</strong>{!! nl2br(module_h($review['owner_reply'])) !!}</div>@endif

              <details class="module-reply" {!! $review['owner_reply'] ? '' : 'open' !!}>
                <summary>{!! $review['owner_reply'] ? 'Modifier la réponse' : 'Répondre' !!}</summary>
                <form method="post" class="module-form">{!! module_form_tokens($business) !!}
                  <input type="hidden" name="review_public_id" value="{{ $review['public_id'] }}"><input type="hidden" name="action" value="reply">
                  <label class="module-sr-only" for="reply-{{ $review['public_id'] }}">Réponse publique</label>
                  <textarea id="reply-{{ $review['public_id'] }}" name="reply" maxlength="{!! REVIEW_REPLY_MAX !!}" placeholder="Merci pour votre visite…">{{ $review['owner_reply'] ?? '' }}</textarea>
                  <div class="module-spread"><button class="module-button module-button-small" type="submit">{!! module_icon('send') !!}Publier la réponse</button>
                    @if ($review['owner_reply'])<span class="module-meta">Laissez vide puis publiez pour supprimer la réponse.</span>@endif</div>
                </form>
              </details>
              <form method="post" class="module-inline">{!! module_form_tokens($business) !!}
                <input type="hidden" name="review_public_id" value="{{ $review['public_id'] }}">
                <input type="hidden" name="action" value="{!! $review['status'] === 'hidden' ? 'publish' : 'hide' !!}">
                <button class="module-button module-button-small {!! $review['status'] === 'hidden' ? 'module-button-light' : 'module-button-ghost' !!}" type="submit">
                  {!! module_icon($review['status'] === 'hidden' ? 'eye' : 'eye-off') !!}{!! $review['status'] === 'hidden' ? 'Republier' : 'Masquer de ma page' !!}</button></form>
            </div>
          </li>
        @endforeach
      </ul>
      @php module_pagination($page, $result['total'], 20, $query); @endphp
    @endif
  </section>
@endif
@endsection
