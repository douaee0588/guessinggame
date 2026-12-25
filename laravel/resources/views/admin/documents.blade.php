@if (!$documents)<p class="module-meta">Aucun document envoyé.</p>@else
<ul class="admin-docs">@foreach ($documents as $doc)
  <li><span><strong>{{ DOCUMENT_CHECK_TYPES[$doc['document_type']]['title'] ?? 'Photo du lieu, de l’équipe ou des véhicules' }}</strong> {!! admin_document_badge($doc) !!}<br>{{ $doc['original_filename'] }} · {{ number_format((int)$doc['file_size'] / 1024) }} Ko
    @if ($doc['keywords'])<br>Mots-clés trouvés : {{ str_replace(' | ', ', ', (string)$doc['keywords']) }}@if ($doc['notes'])<br><strong>{{ str_replace(' | ', ' ', (string)$doc['notes']) }}</strong>@endif
    @elseif ($doc['document_type'] !== 'supporting_document')<br>Envoyé avant le contrôle automatique.@endif</span>
    <div class="module-actions"><a class="module-button module-button-small" target="_blank" rel="noopener" href="{{ route('admin.document') }}?document={{ $doc['public_id'] }}&amp;voir=1">{!! module_icon('eye') !!}Voir</a>
      <a class="module-button module-button-small module-button-light" href="{{ route('admin.document') }}?document={{ $doc['public_id'] }}">{!! module_icon('download') !!}Télécharger</a>
      @if ($decide)<form method="post" class="module-actions">@csrf<input type="hidden" name="document" value="{{ $doc['public_id'] }}">
        @if (($doc['decision'] ?? '') !== 'admin.document_accepted')<button class="module-button module-button-small module-button-light" name="action" value="document_accepted">Valider</button>@endif
        @if (($doc['decision'] ?? '') !== 'admin.document_rejected')<button class="module-button module-button-small module-button-light" name="action" value="document_rejected">Refuser</button>@endif</form>@endif</div></li>@endforeach</ul>
<p class="module-hint">Le contrôle automatique reconnaît le type du papier et compare les numéros. Ouvrez chaque document et vérifiez que l’ICE et le registre de commerce existent sur les sites officiels (ICE : <a href="https://www.ice.gov.ma" rel="noreferrer">ice.gov.ma</a>, registre : <a href="https://www.directinfo.ma" rel="noreferrer">directinfo.ma</a>).</p>
@endif
