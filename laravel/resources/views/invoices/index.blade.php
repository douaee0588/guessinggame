@extends('layouts.module')

@section('content')
<section class="module-card">
  @if ($rows === [])
    {!! module_empty_state('download', 'Pas encore de facture', 'Une facture apparaît ici dès qu’une commande est confirmée.') !!}
  @else
    <ul class="module-list">
      @foreach ($rows as $o)
        @php $payment = $payments[$o['order_kind'] . ':' . $o['order_id']] ?? null; $paid = ($payment['status'] ?? '') === 'paid'; @endphp
        <li class="module-spread"><span><strong>{{ $o['title'] }}</strong><br><span class="module-meta">{{ invoice_number($o['order_kind'], (int)$o['order_id'], $o['created_at']) }} · {{ $business ? trim($o['first_name'] . ' ' . $o['last_name']) : $o['display_name'] }} · {{ module_format_datetime($o['created_at'], 'Africa/Casablanca', false) }}</span><br>{!! module_status(...payment_label($payment)) !!}</span>
          <span class="module-actions"><strong>{{ module_format_money((string)$o['amount'], (string)$o['currency']) }}</strong>
            <a class="module-button module-button-small module-button-light" href="{{ route('invoices.show', [ADDRESS_ORDERS[$o['order_kind']], $o['order_public_id']]) }}">{!! module_icon('download') !!}PDF</a>
            @if (!$paid && $business)<form method="post" action="{{ route('payments.received') }}" data-confirm="Vous avez bien reçu l’argent ?">@csrf<input type="hidden" name="business" value="{{ $business['public_id'] }}"><input type="hidden" name="kind" value="{{ $o['order_kind'] }}"><input type="hidden" name="order" value="{{ $o['order_public_id'] }}"><button class="module-button module-button-small" type="submit">Paiement reçu</button></form>
            @elseif (!$paid)<a class="module-button module-button-small" href="{{ route('payments.show', [ADDRESS_ORDERS[$o['order_kind']], $o['order_public_id']]) }}">Payer</a>@endif</span></li>
      @endforeach
    </ul>
    @php module_pagination($page, $total, 20, $business ? ['business' => $business['public_id']] : []); @endphp
  @endif
</section>
@endsection
