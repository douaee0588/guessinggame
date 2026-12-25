{{-- $active : peut être suspendu ; $suspended : peut être réactivé ; $effect : ce que la suspension change --}}
@if ($active || $suspended)
<section class="module-card">
  <h2>{!! module_icon($active ? 'ban' : 'check') !!}{{ $active ? 'Suspendre' : 'Réactiver' }}</h2>
  <p class="module-meta">{{ $active ? $effect . ' Rien n’est effacé et vous pouvez réactiver à tout moment.' : 'Tout redevient comme avant la suspension.' }}</p>
  <form method="post" class="module-form">@csrf
    @if ($active)<div><label for="reason">Motif</label><input id="reason" type="text" name="reason" maxlength="500" required placeholder="Exemple : documents faux, plusieurs réclamations"></div>@endif
    <div class="module-actions"><button class="module-button{{ $active ? ' module-button-light' : '' }}" type="submit" name="action" value="{{ $active ? 'suspend' : 'restore' }}">{{ $active ? 'Suspendre' : 'Réactiver' }}</button></div>
  </form>
</section>
@endif
