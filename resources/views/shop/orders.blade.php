@extends('shop.layout')

@section('shop-title', 'My Orders')

@section('shop-content')
    @php
        $orders = $orders ?? [];
        $stats = $stats ?? [];
        $error = $error ?? null;
        $placeholderImg = asset('images/product-placeholder.svg');
        $totalOrders = (int) ($stats['total_orders'] ?? count($orders));
        $inPacking = (int) ($stats['in_packing'] ?? 0);
        $delivered = (int) ($stats['delivered'] ?? 0);
        $refundAndCancel = (int) ($stats['refund_and_cancel'] ?? 0);
    @endphp

    <section class="ec-shop-banner ec-account-banner">
        <div class="ec-banner-inner ec-orders-banner-row">
            <div>
                <h1>My <span>Orders</span></h1>
                <p>Track your custom apparel orders, production progress, and delivery updates.</p>
            </div>
            <a href="{{ route('shop.catalog') }}" class="ec-btn ec-orders-new-btn">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                <span>Start New Order</span>
                <span class="ec-arrow" aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </section>

    <div class="ec-account-grid">
        @include('shop.partials.account-sidebar')

        <div class="ec-account-main">
            <!-- 4-Column Order Summary Stats -->
            <section class="ec-order-stats-grid" aria-label="Order summary statistics">
                <div class="ec-modern-card ec-order-stat-card">
                    <div class="ec-order-stat-icon ec-order-stat-icon--red" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" />
                            <line x1="3" y1="6" x2="21" y2="6" />
                            <path d="M16 10a4 4 0 0 1-8 0" />
                        </svg>
                    </div>
                    <div class="ec-order-stat-body">
                        <strong>{{ $totalOrders }}</strong>
                        <span>Total Orders</span>
                    </div>
                </div>

                <div class="ec-modern-card ec-order-stat-card">
                    <div class="ec-order-stat-icon ec-order-stat-icon--amber" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m3 7 9-4 9 4v10l-9 4-9-4z" />
                            <path d="m3 7 9 4 9-4M12 11v10" />
                        </svg>
                    </div>
                    <div class="ec-order-stat-body">
                        <strong>{{ $inPacking }}</strong>
                        <span>In Packing</span>
                    </div>
                </div>

                <div class="ec-modern-card ec-order-stat-card">
                    <div class="ec-order-stat-icon ec-order-stat-icon--green" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                            <polyline points="22 4 12 14.01 9 11.01" />
                        </svg>
                    </div>
                    <div class="ec-order-stat-body">
                        <strong>{{ $delivered }}</strong>
                        <span>Shipped</span>
                    </div>
                </div>

                <div class="ec-modern-card ec-order-stat-card">
                    <div class="ec-order-stat-icon ec-order-stat-icon--slate" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="1 4 1 10 7 10" />
                            <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10" />
                        </svg>
                    </div>
                    <div class="ec-order-stat-body">
                        <strong>{{ $refundAndCancel }}</strong>
                        <span>Refund &amp; Cancel</span>
                    </div>
                </div>
            </section>

            <!-- Search & Filters Toolbar -->
            <section class="ec-modern-card ec-order-filters-card" aria-label="Filter orders">
                <div class="ec-order-filters-bar">
                    <div class="ec-order-search-wrap">
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8" />
                            <line x1="21" y1="21" x2="16.65" y2="16.65" />
                        </svg>
                        <label for="ecOrderSearch" class="ec-visually-hidden">Search orders</label>
                        <input
                            type="search"
                            id="ecOrderSearch"
                            class="ec-input ec-order-search-input"
                            placeholder="Search by order ID, product, or tracking number..."
                        >
                    </div>

                    <div class="ec-order-filter-controls">
                        <label for="ecOrderStatusFilter" class="ec-visually-hidden">Filter by order status</label>
                        <select id="ecOrderStatusFilter" class="ec-select ec-order-filter-select">
                            <option value="all">All Orders</option>
                            <option value="packing">In Packing</option>
                            <option value="shipped">Shipped</option>
                            <option value="delivered">Delivered</option>
                            <option value="refunded">Refunded</option>
                        </select>

                        <label for="ecOrderDateFilter" class="ec-visually-hidden">Filter by date range</label>
                        <select id="ecOrderDateFilter" class="ec-select ec-order-filter-select">
                            <option value="all">All Time</option>
                            <option value="30days">Last 30 Days</option>
                            <option value="recent">Last 3 Months</option>
                        </select>

                        <button type="button" id="ecOrderResetBtn" class="ec-edit-btn ec-order-reset-btn" hidden>
                            Reset
                        </button>
                    </div>
                </div>

                @if(!empty($orders))
                    <div class="ec-order-filter-meta">
                        <span id="ecOrderCountLabel">
                            Showing {{ count($orders) }} of {{ count($orders) }} {{ count($orders) === 1 ? 'order' : 'orders' }}
                        </span>
                    </div>
                @endif
            </section>

            <!-- Orders List -->
            <div id="ecOrdersList" class="ec-orders-list">
                @if($error && empty($orders))
                    <section class="ec-modern-card ec-order-empty">
                        <div class="ec-order-empty-icon ec-order-empty-icon--error" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10" />
                                <line x1="12" y1="8" x2="12" y2="12" />
                                <line x1="12" y1="16" x2="12.01" y2="16" />
                            </svg>
                        </div>
                        <h2>Failed to load orders</h2>
                        <p>{{ $error }}</p>
                        <button type="button" class="ec-btn ec-proceed ec-order-empty-cta" onclick="window.location.reload()">
                            Retry <span class="ec-arrow" aria-hidden="true">&rarr;</span>
                        </button>
                    </section>
                @elseif(empty($orders))
                    <section class="ec-modern-card ec-order-empty">
                        <div class="ec-order-empty-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" />
                                <line x1="3" y1="6" x2="21" y2="6" />
                                <path d="M16 10a4 4 0 0 1-8 0" />
                            </svg>
                        </div>
                        <h2>No orders yet</h2>
                        <p>Looks like you haven't placed any orders yet. Explore our custom apparel catalog and style your team today.</p>
                        <a href="{{ route('shop.catalog') }}" class="ec-btn ec-proceed ec-order-empty-cta">
                            Start Shopping <span class="ec-arrow" aria-hidden="true">&rarr;</span>
                        </a>
                    </section>
                @else
                    @foreach($orders as $order)
                        @php
                            $searchIndex = mb_strtolower(implode(' ', array_filter([
                                '#' . $order['formatted_id'],
                                (string) $order['id'],
                                $order['status_label'],
                                $order['tracking_number'] ?? '',
                                $order['carrier'] ?? '',
                                implode(' ', array_map(
                                    fn ($it) => ($it['name'] ?? '') . ' ' . ($it['description'] ?? '') . ' ' . ($it['size'] ?? '') . ' ' . ($it['color'] ?? ''),
                                    $order['items'] ?? []
                                )),
                            ])));
                        @endphp

                        <article
                            class="ec-modern-card ec-order-card"
                            data-status="{{ $order['status_key'] }}"
                            data-shipped="{{ !empty($order['is_shipped']) ? '1' : '0' }}"
                            data-date="{{ $order['created_at_iso'] }}"
                            data-search="{{ $searchIndex }}"
                        >
                            <header class="ec-order-card-head">
                                <div class="ec-order-card-head-left">
                                    <span class="ec-order-id-pill">#{{ $order['formatted_id'] }}</span>
                                    @if($order['created_at_formatted'] !== '')
                                        <span class="ec-order-date">
                                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect x="3" y="4" width="18" height="18" rx="2" />
                                                <line x1="16" y1="2" x2="16" y2="6" />
                                                <line x1="8" y1="2" x2="8" y2="6" />
                                                <line x1="3" y1="10" x2="21" y2="10" />
                                            </svg>
                                            {{ $order['created_at_formatted'] }}
                                        </span>
                                    @endif
                                </div>

                                <span class="ec-order-badge ec-order-badge--{{ $order['status_key'] }}">
                                    <span class="ec-order-badge-dot" aria-hidden="true"></span>
                                    {{ $order['status_label'] }}
                                </span>
                            </header>

                            <div class="ec-order-card-body">
                                @if(!empty($order['items']))
                                    <div class="ec-order-items-stack">
                                        @foreach($order['items'] as $item)
                                            <div class="ec-order-item-row">
                                                <img
                                                    src="{{ $item['image'] }}"
                                                    alt="{{ $item['name'] }}"
                                                    class="ec-order-item-img"
                                                    loading="lazy"
                                                    onerror="this.onerror=null;this.src='{{ $placeholderImg }}';"
                                                >

                                                <div class="ec-order-item-info">
                                                    <h3 class="ec-order-item-title">{{ $item['name'] }}</h3>
                                                    <p class="ec-order-item-desc">{{ $item['description'] }}</p>
                                                    <button type="button" class="ec-desc-toggle" aria-expanded="false" hidden>
                                                        <span>Show more</span>
                                                        <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <polyline points="6 9 12 15 18 9" />
                                                        </svg>
                                                    </button>

                                                    <div class="ec-order-specs">
                                                        <span class="ec-order-spec-chip">
                                                            <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z" />
                                                                <line x1="7" y1="7" x2="7.01" y2="7" />
                                                            </svg>
                                                            Size: {{ $item['size'] }}
                                                        </span>
                                                        <span class="ec-order-spec-chip">
                                                            <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <path d="m3 7 9-4 9 4v10l-9 4-9-4z" />
                                                                <path d="m3 7 9 4 9-4M12 11v10" />
                                                            </svg>
                                                            Qty: {{ $item['quantity'] }}
                                                        </span>
                                                        @if($item['color'] !== '')
                                                            <span class="ec-order-spec-chip" style="padding: 2px 10px;">Color: {{ $item['color'] }} <span style="width: 20px ; height: 18px; border-radius: 6px;background-color: #{{ $item['color_hex'] }};"></span></span>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="ec-order-item-meta">
                                                    <strong class="ec-order-item-price">${{ number_format((float) $item['total_price'], 2) }}</strong>
                                                    @if($order['delivery_date'] !== '')
                                                        <span class="ec-order-delivery-label">{{ $order['delivery_label'] }}</span>
                                                        <span class="ec-order-delivery-date">{{ $order['delivery_date'] }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="ec-order-fallback-summary">
                                        <span>Order #{{ $order['formatted_id'] }}</span>
                                        <strong>${{ number_format((float) $order['invoice_total'], 2) }}</strong>
                                    </div>
                                @endif

                                @if($order['show_progress'])
                                    @php
                                        $packingDone = $order['has_packing_slip'] || $order['has_shipping_label'] || $order['is_shipped'];
                                        $packingState = $packingDone ? 'completed' : 'active';
                                        $shippingState = $order['is_shipped']
                                            ? 'completed'
                                            : ($order['has_shipping_label'] ? 'active' : 'pending');
                                        $secondSegmentActive = $order['has_shipping_label'] || $order['is_shipped'];
                                    @endphp

                                    <div class="ec-order-progress" aria-label="Order progress">
                                        <div class="ec-order-progress-title">Order Progress</div>
                                        <div class="ec-order-timeline">
                                            <div class="ec-order-timeline-track" aria-hidden="true">
                                                <span class="ec-order-timeline-seg is-done"></span>
                                                <span class="ec-order-timeline-seg {{ $secondSegmentActive ? 'is-done' : '' }}"></span>
                                            </div>

                                            <div class="ec-order-step">
                                                <span class="ec-order-step-node is-completed" aria-hidden="true">
                                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                                        <polyline points="20 6 9 17 4 12" />
                                                    </svg>
                                                </span>
                                                <span class="ec-order-step-label">Order</span>
                                            </div>

                                            <div class="ec-order-step">
                                                <span class="ec-order-step-node is-{{ $packingState }}" aria-hidden="true">
                                                    @if($packingState === 'completed')
                                                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="20 6 9 17 4 12" />
                                                        </svg>
                                                    @else
                                                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="m3 7 9-4 9 4v10l-9 4-9-4z" />
                                                            <path d="m3 7 9 4 9-4M12 11v10" />
                                                        </svg>
                                                    @endif
                                                </span>
                                                <span class="ec-order-step-label">Packing</span>
                                            </div>

                                            <div class="ec-order-step">
                                                <span class="ec-order-step-node is-{{ $shippingState }}" aria-hidden="true">
                                                    @if($shippingState === 'completed')
                                                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="20 6 9 17 4 12" />
                                                        </svg>
                                                    @else
                                                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <rect x="1" y="3" width="15" height="13" />
                                                            <polygon points="16 8 20 8 23 11 23 16 16 16 16 8" />
                                                            <circle cx="5.5" cy="18.5" r="2.5" />
                                                            <circle cx="18.5" cy="18.5" r="2.5" />
                                                        </svg>
                                                    @endif
                                                </span>
                                                <span class="ec-order-step-label">Shipping</span>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <footer class="ec-order-card-footer">
                                    <div class="ec-order-card-actions">
                                        @if(!empty($order['is_shipped']) && !empty($order['tracking_url']))
                                            <a
                                                href="{{ $order['tracking_url'] }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="ec-btn ec-order-tracking-link-btn"
                                            >
                                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
                                                    <polyline points="15 3 21 3 21 9" />
                                                    <line x1="10" y1="14" x2="21" y2="3" />
                                                </svg>
                                                <span>View Tracking Link</span>
                                            </a>
                                        @endif

                                        @if(!empty($order['can_track']))
                                            <button
                                                type="button"
                                                class="ec-btn ec-order-track-btn"
                                                data-order-number="{{ $order['formatted_id'] }}"
                                                data-order-status="{{ $order['status_label'] }}"
                                                data-is-shipped="{{ !empty($order['is_shipped']) ? '1' : '0' }}"
                                                data-tracking="{{ $order['tracking_number'] ?? '' }}"
                                                data-tracking-url="{{ $order['tracking_url'] ?? '' }}"
                                                data-carrier="{{ $order['carrier'] ?? '' }}"
                                            >
                                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <circle cx="6" cy="19" r="3" />
                                                    <path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15" />
                                                    <circle cx="18" cy="5" r="3" />
                                                </svg>
                                                <span>Track Progress</span>
                                            </button>
                                        @endif
                                    </div>

                                    <div class="ec-order-card-total">
                                        <span>Order Total</span>
                                        <strong>${{ number_format((float) $order['invoice_total'], 2) }}</strong>
                                    </div>
                                </footer>
                            </div>
                        </article>
                    @endforeach

                    <section id="ecNoFilterResults" class="ec-modern-card ec-order-empty" hidden>
                        <div class="ec-order-empty-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8" />
                                <line x1="21" y1="21" x2="16.65" y2="16.65" />
                            </svg>
                        </div>
                        <h2>No matching orders found</h2>
                        <p>No orders match your current search or filter criteria. Try adjusting or clearing your filters.</p>
                        <button type="button" id="ecClearEmptyFilters" class="ec-btn ec-proceed ec-order-empty-cta">
                            Clear Filters
                        </button>
                    </section>
                @endif
            </div>
        </div>
    </div>

    <!-- Track Progress Modal -->
    <dialog id="ecTrackProgressDialog" class="ec-order-dialog ec-order-dialog--compact" aria-labelledby="ecTrackProgressTitle">
        <div class="ec-order-dialog-head">
            <h2 id="ecTrackProgressTitle">Order Tracking</h2>
            <button type="button" class="ec-order-dialog-close" data-dialog-close aria-label="Close tracking dialog">&times;</button>
        </div>
        <div id="ecTrackProgressBody" class="ec-order-dialog-body"></div>
        <div class="ec-order-dialog-foot">
            <span></span>
            <button type="button" class="ec-btn dark" data-dialog-close>Close</button>
        </div>
    </dialog>

    <script>
        (function () {
            const searchInput = document.getElementById('ecOrderSearch');
            const statusSelect = document.getElementById('ecOrderStatusFilter');
            const dateSelect = document.getElementById('ecOrderDateFilter');
            const resetBtn = document.getElementById('ecOrderResetBtn');
            const clearEmptyBtn = document.getElementById('ecClearEmptyFilters');
            const countLabel = document.getElementById('ecOrderCountLabel');
            const noResults = document.getElementById('ecNoFilterResults');
            const cards = Array.from(document.querySelectorAll('.ec-order-card'));

            /* Expand / collapse product descriptions only when clamped */
            function syncDescriptionToggles() {
                document.querySelectorAll('.ec-order-item-desc').forEach(function (desc) {
                    if (desc.closest('[hidden]')) {
                        return;
                    }

                    const toggle = desc.nextElementSibling;
                    if (!toggle || !toggle.classList.contains('ec-desc-toggle')) {
                        return;
                    }

                    if (desc.classList.contains('is-expanded')) {
                        toggle.hidden = false;
                        return;
                    }

                    toggle.hidden = desc.scrollHeight <= desc.clientHeight + 2;
                });
            }

            document.querySelectorAll('.ec-order-item-desc').forEach(function (desc) {
                const toggle = desc.nextElementSibling;

                function flip() {
                    if (toggle && toggle.hidden && !desc.classList.contains('is-expanded')) {
                        return;
                    }

                    const expanded = desc.classList.toggle('is-expanded');

                    if (toggle && toggle.classList.contains('ec-desc-toggle')) {
                        toggle.classList.toggle('is-expanded', expanded);
                        toggle.setAttribute('aria-expanded', String(expanded));
                        const label = toggle.querySelector('span');
                        if (label) {
                            label.textContent = expanded ? 'Show less' : 'Show more';
                        }
                    }
                }

                desc.addEventListener('click', flip);
                if (toggle && toggle.classList.contains('ec-desc-toggle')) {
                    toggle.addEventListener('click', flip);
                }
            });

            syncDescriptionToggles();
            window.addEventListener('resize', syncDescriptionToggles);
            window.addEventListener('load', syncDescriptionToggles, { once: true });
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(syncDescriptionToggles);
            }

            /* Live client-side search + status + date filtering */
            function applyFilters() {
                if (!cards.length) {
                    return;
                }

                const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
                const status = statusSelect ? statusSelect.value : 'all';
                const dateRange = dateSelect ? dateSelect.value : 'all';
                const now = Date.now();
                let visible = 0;

                cards.forEach(function (card) {
                    const cardStatus = card.dataset.status || '';
                    const cardShipped = card.dataset.shipped === '1';
                    const cardDate = card.dataset.date || '';
                    const haystack = card.dataset.search || '';

                    const statusMatch = status === 'all'
                        || (status === 'packing' && cardStatus === 'production')
                        || (status === 'shipped' && (cardStatus === 'shipped' || cardShipped))
                        || cardStatus === status;

                    const queryMatch = !query || haystack.includes(query);

                    let dateMatch = true;
                    if (dateRange !== 'all') {
                        const parsed = cardDate ? Date.parse(cardDate) : NaN;
                        if (Number.isNaN(parsed)) {
                            dateMatch = false;
                        } else {
                            const diffDays = (now - parsed) / (1000 * 60 * 60 * 24);
                            if (dateRange === '30days') {
                                dateMatch = diffDays <= 30;
                            } else if (dateRange === 'recent') {
                                dateMatch = diffDays <= 90;
                            }
                        }
                    }

                    const show = statusMatch && queryMatch && dateMatch;
                    card.hidden = !show;
                    if (show) {
                        visible++;
                    }
                });

                if (countLabel) {
                    countLabel.textContent = 'Showing ' + visible + ' of ' + cards.length + (cards.length === 1 ? ' order' : ' orders');
                }

                if (noResults) {
                    noResults.hidden = visible > 0;
                }

                if (resetBtn) {
                    resetBtn.hidden = !(query !== '' || status !== 'all' || dateRange !== 'all');
                }

                syncDescriptionToggles();
            }

            function resetFilters() {
                if (searchInput) {
                    searchInput.value = '';
                }
                if (statusSelect) {
                    statusSelect.value = 'all';
                }
                if (dateSelect) {
                    dateSelect.value = 'all';
                }
                applyFilters();
            }

            let searchTimer = null;
            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(applyFilters, 180);
                });
                searchInput.addEventListener('search', function () {
                    clearTimeout(searchTimer);
                    applyFilters();
                });
            }

            if (statusSelect) {
                statusSelect.addEventListener('change', applyFilters);
            }
            if (dateSelect) {
                dateSelect.addEventListener('change', applyFilters);
            }
            if (resetBtn) {
                resetBtn.addEventListener('click', resetFilters);
            }
            if (clearEmptyBtn) {
                clearEmptyBtn.addEventListener('click', resetFilters);
            }

            /* Dialog helpers */
            function wireDialogClose(dialog) {
                if (!dialog) {
                    return;
                }

                dialog.querySelectorAll('[data-dialog-close]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        if (typeof dialog.close === 'function') {
                            dialog.close();
                        } else {
                            dialog.removeAttribute('open');
                        }
                    });
                });

                dialog.addEventListener('click', function (event) {
                    if (event.target === dialog) {
                        if (typeof dialog.close === 'function') {
                            dialog.close();
                        } else {
                            dialog.removeAttribute('open');
                        }
                    }
                });
            }

            function escapeHtml(str) {
                return String(str || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function isSafeHttpUrl(url) {
                return /^https?:\/\//i.test(String(url || '').trim());
            }

            /* Track Progress modal */
            const trackDialog = document.getElementById('ecTrackProgressDialog');
            const trackTitle = document.getElementById('ecTrackProgressTitle');
            const trackBody = document.getElementById('ecTrackProgressBody');
            wireDialogClose(trackDialog);

            document.querySelectorAll('.ec-order-track-btn').forEach(function (button) {
                button.addEventListener('click', function () {
                    if (!trackDialog || !trackBody) {
                        return;
                    }

                    const num = (button.dataset.orderNumber || '').trim();
                    const status = (button.dataset.orderStatus || 'In Packing').trim();
                    const shipped = button.dataset.isShipped === '1';
                    const tracking = (button.dataset.tracking || '').trim();
                    const trackingUrl = (button.dataset.trackingUrl || '').trim();
                    const carrier = (button.dataset.carrier || '').trim();

                    if (trackTitle) {
                        trackTitle.textContent = num ? 'Track Order #' + num : 'Order Tracking';
                    }

                    let detailHtml = '<div class="ec-track-info">';
                    detailHtml += '<span class="ec-order-badge ec-order-badge--' + (shipped ? 'shipped' : 'production') + '">'
                        + '<span class="ec-order-badge-dot" aria-hidden="true"></span>'
                        + escapeHtml(status)
                        + '</span>';

                    if (tracking !== '') {
                        detailHtml += '<p>Your shipment has been assigned a tracking reference'
                            + (carrier ? ' via <strong>' + escapeHtml(carrier) + '</strong>' : '')
                            + '.</p>';
                        detailHtml += '<div class="ec-track-code"><span>Tracking Number</span><strong>'
                            + escapeHtml(tracking)
                            + '</strong></div>';
                    } else {
                        detailHtml += '<p>Your order is currently processing. Details will be updated as soon as shipping labels are generated.</p>';
                    }

                    if (isSafeHttpUrl(trackingUrl)) {
                        detailHtml += '<a href="' + escapeHtml(trackingUrl) + '" target="_blank" rel="noopener noreferrer" class="ec-btn ec-order-tracking-link-btn ec-track-link-cta">'
                            + '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                            + '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />'
                            + '<polyline points="15 3 21 3 21 9" />'
                            + '<line x1="10" y1="14" x2="21" y2="3" />'
                            + '</svg>'
                            + '<span>View Tracking Link</span>'
                            + '</a>';
                    }

                    detailHtml += '</div>';

                    trackBody.innerHTML = detailHtml;

                    if (typeof trackDialog.showModal === 'function') {
                        trackDialog.showModal();
                    } else {
                        trackDialog.setAttribute('open', 'open');
                    }
                });
            });
        })();
    </script>
@endsection

@if(!empty($error))
    @push('scripts')
        <script>
            if (window.EncoreToast) {
                window.EncoreToast(@json($error), 'error');
            }
        </script>
    @endpush
@endif
