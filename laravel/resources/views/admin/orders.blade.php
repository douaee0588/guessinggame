@extends('layouts.module')

@section('content')
  <section class="module-card">
    @include('admin.filters', ['placeholder' => 'Client, entreprise ou article', 'one' => 'commande', 'many' => 'commandes',
        'selects' => ['service' => ['Service', 'Tous les services', $services], 'etat' => ['État', 'Tous les états', ADMIN_ORDER_STATES]]])
    @include('admin.orders-table')
    @php module_pagination($page, $total, 25, array_filter($filters)); @endphp
  </section>
@endsection
