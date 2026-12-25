@if ($rows === []){!! module_empty_state('cart', 'Aucune commande', 'Rien ne correspond pour le moment.') !!}@else
<div class="module-table-wrap"><table class="module-table">
  <thead><tr><th>Commande</th><th>Client</th><th>Commandée le</th><th>Prévue le</th><th>État</th><th class="num">Montant</th></tr></thead>
  <tbody>@foreach ($rows as $o)
    <tr><td><strong>{{ $o['title'] ?: 'Commande' }}</strong><br><span class="module-meta">{{ $o['display_name'] }} · {{ $o['service'] }}</span></td>
      <td>{{ $o['first_name'] . ' ' . $o['last_name'] }}<br><span class="module-meta">{{ $o['email'] }}</span></td>
      <td>{{ module_format_datetime($o['created_at']) }}</td><td>{{ $o['planned_at'] ? module_format_datetime($o['planned_at'], 'Africa/Casablanca', false) : '—' }}</td>
      <td>{!! admin_badge(ADMIN_ORDER_STATES, $o['state']) !!}</td><td class="num">{{ module_format_money($o['amount'], $o['currency']) }}</td></tr>
  @endforeach</tbody></table></div>
@endif
