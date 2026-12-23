@extends('layouts.legal', ['title' => 'Mentions légales'])

@section('content')
<dl class="legal-facts">
  <dt>Éditeur</dt><dd>{!! legal_info('company') !!}</dd>
  <dt>Siège</dt><dd>{!! legal_info('address') !!}</dd>
  <dt>Immatriculation</dt><dd>{!! legal_info('register') !!}</dd>
  <dt>Contact</dt><dd>{!! legal_info('email') !!}</dd>
  <dt>Hébergeur</dt><dd>{!! legal_info('host') !!}</dd>
  <dt>Protection des données</dt><dd>Déclaration CNDP : {!! legal_info('cndp') !!}</dd>
</dl>
<p>Les textes, logos et éléments graphiques de {!! legal_info('name') !!} sont protégés. Les contenus publiés par les professionnels (descriptions, photos, prix) restent sous leur responsabilité.</p>
@endsection
