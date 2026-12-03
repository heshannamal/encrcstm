@extends('shop.layout')
@section('shop-title','Order #' . ($order['formatted_id'] ?? $order['id'] ?? ''))
@section('shop-content')
<section class="ec-shop-banner ec-account-banner">
 <div class="ec-banner-inner ec-orders-banner-row">
  <div>
   <h1>Order <span>#{{ $order['formatted_id'] ?? $order['id'] }}</span></h1>
   <p>Review your confirmed order details, items, and current fulfillment status.</p>
  </div>
  <a href="{{ route('shop.orders') }}" class="ec-btn dark ec-orders-new-btn">← All Orders</a>
 </div>
</section>

<div class="ec-account-grid">
 @include('shop.partials.account-sidebar')
 <div class="ec-account-main">
  <section class="ec-modern-card ec-order-detail-card">
   <div class="ec-card-heading">
    <h2>Order Summary</h2>
    <button type="button" class="ec-edit-btn" onclick="window.print()">Print Details</button>
   </div>

   @include('shop.partials.order-details-modal-body', ['order' => $order])

   @if(!empty($order['show_progress']))
    @php
     $packingState = !empty($order['has_packing_slip']) ? 'completed' : 'active';
     $shippingState = !empty($order['has_shipping_label'])
      ? (!empty($order['is_shipped']) ? 'completed' : 'active')
      : 'pending';
     $secondSegmentActive = !empty($order['has_shipping_label']);
    @endphp
    <div class="ec-order-progress ec-order-progress--detail" aria-label="Order progress">
     <div class="ec-order-progress-title">Order Progress</div>
     <div class="ec-order-timeline">
      <div class="ec-order-timeline-track" aria-hidden="true">
       <span class="ec-order-timeline-seg is-done"></span>
       <span class="ec-order-timeline-seg {{ $secondSegmentActive ? 'is-done' : '' }}"></span>
      </div>
      <div class="ec-order-step">
       <span class="ec-order-step-node is-completed" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
       </span>
       <span class="ec-order-step-label">Order</span>
      </div>
      <div class="ec-order-step">
       <span class="ec-order-step-node is-{{ $packingState }}" aria-hidden="true">
        @if($packingState === 'completed')
         <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        @else
         <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 7 9-4 9 4v10l-9 4-9-4z"/><path d="m3 7 9 4 9-4M12 11v10"/></svg>
        @endif
       </span>
       <span class="ec-order-step-label">Packing</span>
      </div>
      <div class="ec-order-step">
       <span class="ec-order-step-node is-{{ $shippingState }}" aria-hidden="true">
        @if($shippingState === 'completed')
         <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        @else
         <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
        @endif
       </span>
       <span class="ec-order-step-label">Shipping</span>
      </div>
     </div>
    </div>
   @endif
  </section>

  <div class="ec-modern-card">
   <h2>Need Help?</h2>
   <p class="ec-summary-note">Questions about your order or customization? Our team is here to help.</p>
   <a class="ec-outline-action" href="{{ config('site.team_url') }}">Contact Our Team →</a>
  </div>
 </div>
</div>
@endsection
