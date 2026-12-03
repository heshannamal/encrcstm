@php
 $placeholderImg = asset('images/product-placeholder.svg');
 $items = $order['items'] ?? [];
@endphp
<div class="ec-od-banner">
 <div class="ec-od-banner-left">
  <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
  <span>Order #{{ $order['formatted_id'] }}</span>
 </div>
 <span class="ec-order-badge ec-order-badge--{{ $order['status_key'] }}">
  <span class="ec-order-badge-dot" aria-hidden="true"></span>
  {{ $order['status_label'] }}
 </span>
</div>

<div class="ec-od-meta-grid">
 <div class="ec-od-meta-box">
  <div class="ec-od-meta-pair">
   <span>Billing Name</span>
   <strong>{{ $order['billing_name'] !== '' ? $order['billing_name'] : 'Not specified' }}</strong>
  </div>
  <div class="ec-od-meta-pair">
   <span>Payment Method</span>
   <strong>{{ $order['payment_method'] !== '' ? $order['payment_method'] : 'Not specified' }}</strong>
  </div>
  @if(($order['payment_status_label'] ?? '') !== '')
  <div class="ec-od-meta-pair">
   <span>Payment Status</span>
   <strong>{{ $order['payment_status_label'] }}</strong>
  </div>
  @endif
 </div>

 <div class="ec-od-meta-box">
  <div class="ec-od-meta-pair">
   <span>Order Date</span>
   <strong>{{ $order['created_at_modal'] !== '' ? $order['created_at_modal'] : '—' }}</strong>
  </div>
  <div class="ec-od-meta-pair">
   <span>Shipping Method</span>
   <strong>{{ $order['shipping_method'] !== '' ? $order['shipping_method'] : 'Not specified' }}</strong>
  </div>
  @if(($order['delivery_date'] ?? '') !== '')
  <div class="ec-od-meta-pair">
   <span>{{ $order['delivery_label'] }}</span>
   <strong>{{ $order['delivery_date'] }}</strong>
  </div>
  @endif
 </div>

 <div class="ec-od-meta-box">
  <div class="ec-od-meta-pair">
   <span>Shipping Address</span>
   @if(!empty($order['shipping_address_lines']))
    <address class="ec-od-address">
     @foreach($order['shipping_address_lines'] as $line)
      <span>{{ $line }}</span>
     @endforeach
    </address>
   @else
    <strong>Not specified</strong>
   @endif
  </div>
 </div>
</div>

<div class="ec-od-table-wrap">
 <table class="ec-od-table">
  <thead>
   <tr>
    <th scope="col" class="ec-od-col-img">Item</th>
    <th scope="col">Product</th>
    <th scope="col">Color</th>
    <th scope="col" class="ec-od-num">Size</th>
    <th scope="col" class="ec-od-num">Qty</th>
    <th scope="col" class="ec-od-num">Paid ($)</th>
   </tr>
  </thead>
  <tbody>
   @forelse($items as $item)
    <tr>
     <td class="ec-od-col-img">
      <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="ec-od-thumb" onerror="this.onerror=null;this.src='{{ $placeholderImg }}';">
     </td>
     <td class="ec-od-prod-cell">
      <strong>{{ $item['name'] }}</strong>
     </td>
     <td>{{ $item['color'] !== '' ? $item['color'] : '—' }}</td>
     <td class="ec-od-num">{{ $item['size'] }}</td>
     <td class="ec-od-num">{{ $item['quantity'] }}</td>
     <td class="ec-od-num">${{ number_format((float) $item['total_price'], 2) }}</td>
    </tr>
   @empty
    <tr>
     <td colspan="6" class="ec-od-empty-row">No line items recorded for this order.</td>
    </tr>
   @endforelse
  </tbody>
  <tfoot>
   <tr class="ec-od-total-row">
    <td colspan="3"></td>
    <td class="ec-od-num">Items Total</td>
    <td class="ec-od-num">{{ $order['total_qty'] }}</td>
    <td class="ec-od-num">${{ number_format((float) $order['items_subtotal'], 2) }}</td>
   </tr>
  </tfoot>
 </table>
</div>

@php
 $summaryRows = array_filter([
  ['label' => 'Subtotal', 'value' => $order['sub_total'] ?? null, 'show_zero' => false],
  ['label' => 'Sales Tax', 'value' => $order['sales_tax'] ?? null, 'show_zero' => false],
  ['label' => 'Shipping Fee', 'value' => $order['shipping_fee'] ?? null, 'show_zero' => false],
  ['label' => 'Other Fees', 'value' => $order['other_fee'] ?? null, 'show_zero' => false],
  ['label' => 'Processing Fee', 'value' => $order['processing_fee'] ?? null, 'show_zero' => false],
  ['label' => 'Discount', 'value' => $order['discount_amount'] ?? null, 'show_zero' => false, 'negative' => true],
 ], fn ($row) => $row['value'] !== null && ($row['show_zero'] || (float) $row['value'] > 0));
@endphp

@if(!empty($summaryRows) || ($order['invoice_total'] ?? 0) > 0)
<div class="ec-od-totals">
 @foreach($summaryRows as $row)
  <div class="ec-od-totals-line">
   <span>{{ $row['label'] }}</span>
   <strong>{{ !empty($row['negative']) ? '-' : '' }}${{ number_format((float) $row['value'], 2) }}</strong>
  </div>
 @endforeach
 <div class="ec-od-totals-line ec-od-totals-grand">
  <span>Invoice Total</span>
  <strong>${{ number_format((float) ($order['invoice_total'] ?? $order['items_subtotal']), 2) }}</strong>
 </div>
</div>
@endif
