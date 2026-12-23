@extends('layouts.module')

@section('content')
<section class="module-card">
  <div class="module-card-head">
    {!! module_segmented(['all' => 'Toutes', 'unread' => 'Non lues'], $unreadOnly ? 'unread' : 'all',
        static fn(string $key): string => $key === 'unread' ? route('notifications.index') . '?unread=1' : route('notifications.index'), 'Filtre') !!}
    <a class="module-button module-button-small module-button-ghost" href="{{ route('notifications.preferences') }}">{!! module_icon('sliders') !!}Préférences</a>
  </div>

  @if ($result['items'] === [])
    {!! $unreadOnly ? module_empty_state('check', 'Tout est lu', 'Aucune notification non lue.') : module_empty_state('inbox', 'Rien pour l’instant', 'Vos notifications apparaîtront ici.') !!}
  @else
    <ul class="module-list">
      @foreach ($result['items'] as $item)@php $unread = $item['read_at'] === null; @endphp
        <li class="module-list-item{!! $unread ? ' module-unread' : '' !!}">
          <span class="module-kpi-icon module-tone-{{ (int)$item['id'] % 4 }}" aria-hidden="true">{!! module_icon('bell') !!}</span>
          <div>
            <div class="module-spread"><strong>{{ $item['title'] }}</strong><span class="module-meta">{{ module_format_datetime($item['created_at']) }}</span></div>
            @if ($unread)<span class="module-sr-only">(non lue)</span>@endif
            @if ($item['body'] !== null && $item['body'] !== '')<p>{{ $item['body'] }}</p>@endif
            <div class="module-actions">
              @if ($item['link_url'])
                <form method="post" class="module-inline">@csrf<input type="hidden" name="action" value="open"><input type="hidden" name="notification_id" value="{{ (int)$item['id'] }}">
                  <button class="module-button module-button-small module-button-light" type="submit">Ouvrir{!! module_icon('arrow-right') !!}</button></form>
              @endif
              @if ($unread)
                <form method="post" class="module-inline">@csrf<input type="hidden" name="action" value="read"><input type="hidden" name="notification_id" value="{{ (int)$item['id'] }}">
                  <button class="module-button module-button-small module-button-ghost" type="submit">{!! module_icon('check') !!}Marquer comme lue</button></form>
              @endif
            </div>
          </div>
        </li>
      @endforeach
    </ul>
    @php module_pagination($page, $result['total'], 20, $unreadOnly ? ['unread' => '1'] : []); @endphp
  @endif
</section>
@endsection
