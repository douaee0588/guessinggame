@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre entreprise dans le menu.') !!}</section>
@else
  @php
    $pending = appt_pending($db, $business['id']);
    $list = appt_day($db, $business['id'], $tz, $day);
    $settings = appt_settings($db, $business['id']);
    $revenue = array_sum(array_map(static fn($a) => in_array($a['status'], ['confirmed', 'completed'], true) ? module_cents($a['price']) : 0, $list));
    $base = ['business' => $business['public_id']];
  @endphp
  <div class="module-grid">
    {!! module_kpi('À confirmer', (string)count($pending), 'bell', '', (float)count($pending)) !!}
    {!! module_kpi('Rendez-vous ce jour', (string)count($list), 'calendar', '', (float)count($list), 1) !!}
    {!! module_kpi('Chiffre du jour', module_format_money(module_from_cents($revenue), 'MAD'), 'tag', '', null, 2) !!}
    {!! module_kpi('En parallèle', (int)$settings['capacity'] . ' ' . $vocab['unit'], $vocab['icon'], '', null, 3) !!}
  </div>

  @if ($pending !== [])
    <section class="module-card">
      <div class="module-card-head"><h2>{!! module_icon('bell') !!}Demandes à confirmer</h2><span class="module-meta">{{ count($pending) }}</span></div>
      <div>@foreach ($pending as $a) @include('appointments._ticket', ['mode' => 'pending']) @endforeach</div>
    </section>
  @endif

  <section class="module-card">
    <nav class="module-day-tabs" aria-label="Choisir le jour">
      @for ($i = -1; $i < 13; $i++)@php $d = $today->modify(($i >= 0 ? '+' : '') . $i . ' day'); $key = $d->format('Y-m-d'); @endphp
        <a href="?{{ http_build_query($base + ['day' => $key]) }}" {!! $key === $day ? 'aria-current="date"' : '' !!}><span>{!! APPT_DAYS[(int)$d->format('w')] !!}</span><strong>{!! $d->format('j') !!}</strong></a>
      @endfor
    </nav>
    <h2>{!! module_icon('calendar') !!}{{ module_format_datetime($day . ' 12:00:00', 'UTC', false) }}</h2>
    @if ($list === [])
      {!! module_empty_state('calendar', 'Journée libre', in_array((int)(new DateTimeImmutable($day))->format('w'), appt_closed_days($settings), true) ? 'Vous êtes fermé ce jour-là.' : 'Aucun rendez-vous pour le moment.') !!}
    @else
      <ol class="module-timeline module-agenda">
        @foreach ($list as $a)
          <li><time datetime="{{ str_replace(' ', 'T', $a['starts_at']) }}Z">{{ substr(module_format_datetime($a['starts_at'], $tz), -5) }}</time>@include('appointments._ticket', ['mode' => 'day'])</li>
        @endforeach
      </ol>
    @endif
  </section>
@endif
@endsection
