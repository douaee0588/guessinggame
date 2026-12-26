@extends('layouts.module')

@section('content')
<section class="module-card">
  @if ($rows === [])
    {!! module_empty_state('download', 'Pas encore de facture', 'Une facture apparaît ici dès qu’une commande est confirmée.') !!}
  @else
    <ul class="module-list">
      @foreach ($rows as $o)
        <li class="module-spread"><span><strong>{{ $o['title'] }}</strong><br><span class="module-meta">{{ invoice_number($o['order_kind'], (int)$o['order_id'], $o['created_at']) }} · {{ $business ? trim($o['first_name'] . ' ' . $o['last_name']) : $o['display_name'] }} · {{ module_format_datetime($o['created_at'], 'Africa/Casablanca', false) }}</span></span>
          <span class="module-actions"><strong>{{ module_format_money((string)$o['amount'], (string)$o['currency']) }}</strong>
            <a class="module-button module-button-small module-button-light" href="{{ route('invoices.show', [$o['order_kind'], $o['order_public_id']]) }}">{!! module_icon('download') !!}PDF</a></span></li>
      @endforeach
    </ul>
    @php module_pagination($page, $total, 20, $business ? ['business' => $business['public_id']] : []); @endphp
  @endif
</section>
@endsection
