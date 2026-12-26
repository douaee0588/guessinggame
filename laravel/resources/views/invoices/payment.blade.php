@extends('layouts.module')

@section('content')
@php [$label, $color] = payment_label($payment, $o['delivery']); $paid = ($payment['status'] ?? '') === 'paid'; @endphp
<section class="module-card"><div class="module-card-head"><h2>{{ $o['display_name'] }}</h2>{!! module_status($label, $color) !!}</div>
  <ul class="module-list">@foreach ($o['lines'] as $line)<li class="module-spread"><span>{{ (int)$line['quantity'] }} × {{ $line['label'] }}</span><strong>{{ module_format_money((string)$line['total'], (string)$o['currency']) }}</strong></li>@endforeach
    @if ($o['discount'] > 0)<li class="module-spread"><span>Remise (code promo)</span><strong>− {{ module_format_money((string)$o['discount'], (string)$o['currency']) }}</strong></li>@endif
    <li class="module-spread"><strong>Total</strong><strong class="payment-total">{{ module_format_money((string)$o['amount'], (string)$o['currency']) }}</strong></li></ul>
  @if ($paid)<p class="module-meta">Payé le {{ module_format_datetime($payment['paid_at']) }}{{ $payment['reference'] ? ' · ' . $payment['reference'] : '' }}</p>@endif
  <div class="module-actions"><a class="module-button module-button-light" href="{{ route('invoices.show', [ADDRESS_ORDERS[$o['order_kind']], $o['order_public_id']]) }}">{!! module_icon('download') !!}Facture PDF</a></div>
</section>
@if (!$paid)
<div class="payment-choices">
  <form method="post" action="{{ $here }}" class="module-card">@csrf<input type="hidden" name="method" value="online_demo">
    <h2>{!! module_icon('key') !!}Payer en ligne</h2>
    <p class="module-note"><strong>Démonstration.</strong> Aucune carte n’est demandée et aucun argent n’est prélevé.</p>
    <div class="module-actions"><button class="module-button" type="submit">Payer {{ module_format_money((string)$o['amount'], (string)$o['currency']) }} (essai)</button></div></form>
  <form method="post" action="{{ $here }}" class="module-card">@csrf<input type="hidden" name="method" value="on_site">
    <h2>{!! module_icon('location') !!}{{ $o['delivery'] ? 'Payer à la livraison' : 'Payer sur place' }}</h2>
    <p>{{ $o['delivery'] ? 'Vous montrez la facture et vous payez la personne qui livre.' : 'Vous montrez la facture et vous payez l’entreprise sur place.' }}</p>
    <div class="module-actions">@if ($payment)<span class="module-meta">C’est votre choix actuel.</span>@else<button class="module-button module-button-light" type="submit">{{ $o['delivery'] ? 'Je paie à la livraison' : 'Je paie sur place' }}</button>@endif</div></form>
</div>
@endif
@endsection
