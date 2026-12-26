@extends('layouts.pro')

@section('content')
<main class="onboarding-main">
  <div class="onboarding-top"><a class="back-link" href="{{ route('professional-workspace') }}">{!! pro_arrow(true) !!} {{ t('Espace pro') }}</a><a class="back-link" href="{{ route('business.customization') }}?business={!! $id !!}">{{ t('Couleurs et textes de ma page') }} {!! pro_arrow() !!}</a></div>
  <div class="onboarding-intro"><h1>{{ t('Mes photos') }}</h1><p>{{ t('Mettez vos propres images : votre lieu, votre travail et chaque prestation. Les clients les voient sur votre page.') }}</p></div>
  @if (is_array($flash))<div class="pro-banner {!! $flash[0] === 'ok' ? 'is-ok' : 'is-bad' !!}" role="{!! $flash[0] === 'ok' ? 'status' : 'alert' !!}">{{ t((string)$flash[1]) }}</div>@endif
  <div class="pro-banner {!! $count >= BUSINESS_MEDIA_MINIMUM ? 'is-ok' : 'is-wait' !!}"><strong>{!! te('%d photo(s) envoyée(s), %d au minimum.', $count, BUSINESS_MEDIA_MINIMUM) !!}</strong> {!! $count >= BUSINESS_MEDIA_MINIMUM ? '' : te('Sans ces photos, votre page ne peut pas être publiée.') !!}</div>

  <section class="pro-card" id="couverture"><h2>{{ t('Grande photo') }}</h2><p class="pro-help">{{ t('C’est la première image que les clients voient. Une photo large et lumineuse est idéale.') }}</p>
    <div class="photo-cover">@if ($cover)<img src="{{ $cover['path'] }}" alt="{{ t('Grande photo') }}">@else<span>{{ t('Pas encore de photo') }}</span>@endif</div>
    <div class="photo-actions"><form method="post" enctype="multipart/form-data" action="{{ $self }}">{!! $hidden('save', 'cover') . $picker($cover ? 'Changer la photo' : 'Choisir une photo') !!}</form>{!! $cover ? $remove('cover', (int)$cover['id']) : '' !!}</div>
  </section>

  <section class="pro-card" id="galerie"><h2>{{ t('Ma galerie') }} <small>{{ count($gallery) }} / {!! BUSINESS_MEDIA_GALLERY_MAX !!}</small></h2><p class="pro-help">{{ t('Montrez votre lieu, votre équipe et votre travail. Écrivez une description sous chaque photo.') }}</p>
    <div class="photo-grid">
      @foreach ($gallery as $shot)<article class="photo-item"><img src="{{ $shot['path'] }}" alt="{{ $shot['caption'] }}" loading="lazy">
        <form method="post" action="{{ $self }}" class="photo-caption">{!! $hidden('caption', 'gallery', ['photo_id' => $shot['id']]) !!}<label for="caption-{{ (int)$shot['id'] }}">{{ t('Description') }}</label><input id="caption-{{ (int)$shot['id'] }}" name="caption" maxlength="120" value="{{ $shot['caption'] }}"><button type="submit">{{ t('Enregistrer') }}</button></form>
        {!! $remove('gallery', (int)$shot['id']) !!}</article>@endforeach
      @if (count($gallery) < BUSINESS_MEDIA_GALLERY_MAX)<form class="photo-item photo-new" method="post" enctype="multipart/form-data" action="{{ $self }}">{!! $hidden('save', 'gallery') !!}<label for="new-caption">{{ t('Description') }}</label><input id="new-caption" name="caption" maxlength="120" placeholder="{{ t('Exemple : notre salle') }}">{!! $picker('Ajouter une photo') !!}</form>@endif
    </div>
  </section>

  <section class="pro-card" id="video"><h2>{{ t('Ma vidéo') }}</h2><p class="pro-help">{{ t('Une courte vidéo de votre lieu ou de votre travail : MP4 ou WebM, 30 Mo au maximum.') }}</p>
    @if ($video)<video controls preload="metadata" playsinline src="{{ asset($video['path']) }}" style="width:100%;max-height:420px;border-radius:14px;background:#000"></video>@if ($video['caption'] !== '')<p>{{ $video['caption'] }}</p>@endif @endif
    <form method="post" enctype="multipart/form-data" action="{{ $self }}" class="photo-caption">{!! $hidden('video', 'video') !!}
      <label for="video-file">{{ t($video ? 'Changer la vidéo' : 'Choisir une vidéo') }}</label><input id="video-file" type="file" name="video" accept="video/mp4,video/webm" required>
      <label for="video-caption">{{ t('Description') }}</label><input id="video-caption" name="caption" maxlength="120"><button type="submit">{{ t('Enregistrer la vidéo') }}</button></form>
    @if ($video)<form method="post" action="{{ $self }}">{!! $hidden('video_delete', 'video') !!}<button class="photo-remove" type="submit">{{ t('Supprimer la vidéo') }}</button></form>@endif
  </section>

  <section class="pro-card" id="prestations"><h2>{{ t('Photos de mes prestations') }}</h2>
    @if ($offers === [])<p class="pro-help">{{ t('Ajoutez d’abord vos prestations : chacune aura ici sa photo.') }}</p>
    @else<div class="photo-grid">@foreach ($offers as $offer)<article class="photo-item">@if ($offer['path'])<img src="{{ $offer['path'] }}" alt="" loading="lazy">@else<div class="photo-empty">{{ t('Pas encore de photo') }}</div>@endif
      <strong>{{ $offer['name'] }}</strong>
      <form method="post" enctype="multipart/form-data" action="{{ $self }}">{!! $hidden('save', $offer['kind'], ['offer_id' => $offer['id']]) . $picker($offer['path'] ? 'Changer la photo' : 'Choisir une photo') !!}</form>
      {!! $offer['photo_id'] ? $remove($offer['kind'], (int)$offer['photo_id']) : '' !!}</article>@endforeach</div>@endif
    <p><a class="photo-link" href="{{ $trade['catalog'] }}?business={!! $id !!}">{{ t($trade['catalog_label']) }} {!! pro_arrow() !!}</a></p>
  </section>
</main>
@endsection
