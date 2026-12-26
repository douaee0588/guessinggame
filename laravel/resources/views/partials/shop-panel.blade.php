{{-- Horaires et avis d'une entreprise, en bas de sa page. --}}
@if ($panel['hours'] !== [])
<section class="module-card"><h2>{!! module_icon('clock') !!}Horaires</h2>
  <dl class="module-summary">@foreach (SHOP_DAYS as $day => $name)<div><dt>{{ $name }}</dt><dd>{{ isset($panel['hours'][$day]) ? implode(' – ', $panel['hours'][$day]) : 'Fermé' }}</dd></div>@endforeach</dl></section>
@endif
<section class="module-card" id="avis">
  <div class="module-card-head"><h2>{!! module_icon('star') !!}Avis des clients</h2>
    @if ($panel['summary']['count'] > 0)<span>{!! module_stars($panel['summary']['average']) !!} <strong>{{ number_format($panel['summary']['average'], 1, ',', '') }}</strong> <span class="module-meta">({{ $panel['summary']['count'] }})</span></span>@endif</div>
  @if ($panel['reviews'] === [])<p class="module-meta">Pas encore d’avis. Après votre commande, vous pourrez donner le vôtre.</p>
  @else<ul class="module-list">@foreach ($panel['reviews'] as $review)
    <li><p>{!! module_stars((float)$review['rating']) !!} <strong>{{ $review['title'] ?? '' }}</strong></p>
      <p class="module-meta">{{ $review['author'] }} · {{ $review['resource'] }} · {{ module_format_datetime($review['created_at'], 'Africa/Casablanca', false) }}</p>
      @if ($review['body'])<p>{!! nl2br(module_h($review['body'])) !!}</p>@endif
      @if ($review['reply'])<div class="module-quote"><strong>{{ $panel['room'] ? 'Réponse' : 'Réponse de ' . $panel['display_name'] }}</strong>{!! nl2br(module_h($review['reply']['body'])) !!}</div>@endif</li>
  @endforeach</ul>@endif
</section>
