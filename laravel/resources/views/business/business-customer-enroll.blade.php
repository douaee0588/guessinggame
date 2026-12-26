@extends('layouts.module')

@section('content')
@foreach ($errors as $error)<p class="module-flash module-flash-error" role="alert">{!! module_icon('alert') !!}<span>{{ $error }}</span></p>@endforeach
<section class="module-card"><h2>{!! module_icon('user') !!}Votre inscription</h2>
  <p>Connecté·e avec <strong>{{ $user['email'] }}</strong></p>
  <p class="module-hint">Vous gardez le même compte et le même mot de passe. L’inscription vaut seulement pour cette entreprise.</p>
  @if ($membershipStatus === 'suspended')
    <p>Votre inscription n’est pas active. Contactez l’entreprise.</p>
  @elseif (!$canJoin)
    <p>Cette entreprise n’accepte pas de nouveaux clients pour le moment. Les clients déjà inscrits gardent leurs réservations.</p>
  @else
    <form method="post" action="{{ route('business.customer-enroll') }}?business={!! rawurlencode($businessPublicId) !!}" data-loading-form data-loading-context="business" data-loading-message="Inscription en cours…">
      @csrf<input type="hidden" name="business_public_id" value="{{ $businessPublicId }}">
      <button class="module-button" type="submit">Devenir client</button>
    </form>
  @endif
  <div class="module-actions module-form-spaced"><a class="module-button module-button-light" href="{{ $businessUrl }}">Retour à la page</a><a class="module-button module-button-light" href="{{ route('account') }}">Mon compte</a></div>
</section>
@endsection
