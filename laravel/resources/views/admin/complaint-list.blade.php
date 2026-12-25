<section class="module-card"><h2>{!! module_icon('message') !!}Réclamations</h2>
  @if ($complaints === [])<p class="module-meta">Aucune réclamation.</p>@endif
  @foreach ($complaints as $c)<article class="complaint"><header><strong>{{ $c['subject'] }}</strong>{!! complaint_badge($c['status']) !!}</header><p class="module-meta">{{ module_format_datetime($c['created_at']) }}</p></article>@endforeach
  @if ($complaints !== [])<a class="module-button module-button-small module-button-light" href="{{ route('admin.complaints') }}">Répondre aux réclamations</a>@endif
</section>
