{{-- Trajet du chauffeur : départ et arrivée, écrits, choisis dans la liste ou touchés sur la carte. --}}
{!! trip_assets() !!}
<div class="trip" data-trip="edit" data-places="{{ json_encode(TRIP_PLACES, JSON_UNESCAPED_UNICODE) }}">
  <input type="hidden" name="trip_from" value="{{ $value('trip_from') }}"><input type="hidden" name="trip_to" value="{{ $value('trip_to') }}">
  <datalist id="trip-places">@foreach (TRIP_PLACES as [$place])<option value="{{ $place }}">@endforeach</datalist>
  <p class="module-hint">Écrivez une adresse, ou touchez la carte : d’abord le départ, puis l’arrivée. Vous pouvez déplacer les repères.</p>
  <div class="trip-map"></div>
  <p class="trip-info" role="status"></p>
</div>
