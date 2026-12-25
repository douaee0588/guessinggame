<section class="module-card"><div class="module-card-head"><h2>{!! module_icon('check') !!}État de l’inscription</h2><span class="module-meta">{{ admin_steps_done($steps) }} étapes terminées</span></div>
  <ul class="admin-steps">@foreach ($steps as [$label, $done])<li>{!! module_status($done ? 'Fait' : 'Manque', $done ? 'ok' : 'warn') !!}<span>{{ $label }}</span></li>@endforeach</ul></section>
