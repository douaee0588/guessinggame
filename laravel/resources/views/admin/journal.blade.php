@extends('layouts.module')

@section('content')
  <section class="module-card">
    @if ($rows === []){!! module_empty_state('clock', 'Rien pour le moment', 'Les décisions des administrateurs apparaîtront ici.') !!}@else
    <div class="module-table-wrap"><table class="module-table"><thead><tr><th>Date</th><th>Administrateur</th><th>Action</th><th>Concerne</th></tr></thead><tbody>
      @foreach ($rows as $a)@php $changes = json_decode((string)$a['changes_json'], true); @endphp
        <tr><td>{{ module_format_datetime($a['created_at']) }}</td><td>{{ trim($a['first_name'] . ' ' . $a['last_name']) ?: '—' }}</td>
          <td><strong>{{ ADMIN_ACTIONS[$a['action']] }}</strong>@if (!empty($changes['reason']))<br><span class="module-meta">{{ $changes['reason'] }}</span>@endif</td><td>{{ $a['target'] ?: '—' }}</td></tr>
      @endforeach</tbody></table></div>@endif
    @php module_pagination($page, $total, 25); @endphp
  </section>
@endsection
