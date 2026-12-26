<section class="module-card shop-video" aria-label="Notre vidéo"><h2>Notre vidéo</h2>
  <video controls preload="metadata" playsinline src="{{ asset($video['path']) }}"></video>@if ($video['caption'] !== '')<p class="module-meta">{{ $video['caption'] }}</p>@endif</section>
