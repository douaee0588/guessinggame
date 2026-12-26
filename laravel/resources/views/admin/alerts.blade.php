@extends('layouts.module')

@section('content')
  <section class="module-card">
    @if ($alerts === []){!! module_empty_state('check', 'Rien à signaler', 'Aucun compte ne sort de l’ordinaire.') !!}
    @else<ul class="module-list">@foreach ($alerts as $a)
      <li class="module-spread"><span><strong>{{ $a['name'] }}</strong> <span class="module-meta">{{ $a['detail'] }}</span><br>{{ $a['reason'] }}</span>
        <a class="module-button module-button-small module-button-light" href="{{ route($a['kind'] === 'user' ? 'admin.user' : 'admin.business', $a['public_id']) }}">Voir la fiche</a></li>@endforeach</ul>@endif
  </section>
  <section class="module-card"><h2>{!! module_icon('eye') !!}Ce qui est surveillé</h2><ul>
    <li>10 commandes ou plus en 24 heures, par une même personne</li><li>5 commandes perdues ou plus en 30 jours, et plus de la moitié</li>
    <li>4 adresses de connexion ou plus en 24 heures</li><li>Le même téléphone sur plusieurs comptes</li>
    <li>3 réclamations ou plus en 90 jours contre une entreprise</li><li>Le même ICE pour des propriétaires différents</li></ul></section>
@endsection
