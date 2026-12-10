@extends('layouts.app')

@section('title', 'Internal Storefront — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Internal Procurement Store</h1>
        <p class="tb-page-subtitle">Order approved IT hardware, institutional apparel, stationery, and onboarding kits with departmental cost-center tracking.</p>
    </div>
    <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
        <a href="{{ route('store.orders.index') }}" class="tb-btn tb-btn-secondary">Order History ({{ $recentOrders->count() }})</a>
    </div>
</div>

{{-- Catalog Search & Category Filter --}}
<div class="tb-card" style="margin-bottom: 1rem;">
    <form method="GET" action="{{ route('store.index') }}" style="display:flex; gap:0.75rem; flex-wrap:wrap; align-items:end;">
        <div style="flex:2; min-width:220px;">
            <label for="store_q" class="tb-label">Search Catalog Item or SKU</label>
            <input id="store_q" name="q" type="search" value="{{ $search }}" class="tb-input" placeholder="e.g. TB-HW-101 or Docking Hub">
        </div>
        <div style="flex:1; min-width:170px;">
            <label for="store_cat" class="tb-label">Category</label>
            <select id="store_cat" name="category" class="tb-select">
                <option value="">All Categories</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" @selected($selectedCategory === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
        </div>
        <div style="display:flex; gap:0.45rem;">
            <button type="submit" class="tb-btn tb-btn-navy">Filter</button>
            <a href="{{ route('store.index') }}" class="tb-btn tb-btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="tb-split-main">
    {{-- Catalog Grid --}}
    <div>
        <div class="tb-grid tb-grid-2" style="margin-bottom: 1rem;">
            @forelse ($items as $item)
                <article class="tb-card" style="display:flex; flex-direction:column; justify-content:space-between; gap:0.85rem;">
                    <div>
                        <div style="display:flex; justify-content:space-between; align-items:start; gap:0.5rem; margin-bottom:0.45rem;">
                            <span class="tb-badge tb-badge-indigo">{{ $item->category }}</span>
                            <span class="tb-badge {{ $item->stock > 5 ? 'tb-badge-teal' : ($item->stock > 0 ? 'tb-badge-amber' : 'tb-badge-red') }}">
                                {{ $item->stock > 0 ? $item->stock.' in stock' : 'Out of stock' }}
                            </span>
                        </div>
                        <h2 style="margin:0 0 0.25rem; font-size:1.05rem; color:var(--tb-navy);">{{ $item->name }}</h2>
                        <div class="tb-muted" style="font-size:12px; margin-bottom:0.5rem;">
                            SKU: <code>{{ $item->sku }}</code>
                            @if ($item->department)
                                &middot; Managed by {{ $item->department->code }}
                            @endif
                        </div>
                        <p class="tb-muted" style="margin:0; font-size:13px;">{{ $item->description }}</p>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; gap:0.6rem; padding-top:0.75rem; border-top:1px solid var(--tb-border);">
                        <strong style="font-size:1.15rem; color:var(--tb-navy);">{{ $item->formattedPrice() }}</strong>
                        <form method="POST" action="{{ route('store.cart.add', $item) }}" style="display:flex; gap:0.4rem; align-items:center;">
                            @csrf
                            <input type="number" name="quantity" value="1" min="1" max="{{ max(1, $item->stock) }}" class="tb-input" style="width:66px;" aria-label="Quantity for {{ $item->name }}">
                            <button type="submit" class="tb-btn tb-btn-primary tb-btn-sm" @disabled(! $item->is_active || $item->stock < 1)>
                                + Add to Cart
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="tb-card" style="grid-column: 1 / -1;">
                    <p class="tb-muted" style="margin:0;">No catalog products match your current filter.</p>
                </div>
            @endforelse
        </div>

        @if ($items->hasPages())
            <div style="margin-bottom: 1rem;">{{ $items->links() }}</div>
        @endif

        {{-- Recent Orders Summary --}}
        <section class="tb-card tb-card-flush tb-table-wrap">
            <div style="padding:0.95rem 1.1rem; border-bottom:1px solid var(--tb-border); display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <h2 style="margin:0; font-size:1rem;">Recent Procurement Orders</h2>
                    <span class="tb-muted" style="font-size:12px;">Role-scoped order tracking &amp; invoice history</span>
                </div>
                <a href="{{ route('store.orders.index') }}" class="tb-btn tb-btn-secondary tb-btn-sm">View All</a>
            </div>
            <table class="tb-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Requested By</th>
                        <th>Cost Center</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentOrders as $order)
                        @php
                            $statusBadge = match($order->status) {
                                'fulfilled' => 'tb-badge-teal',
                                'approved' => 'tb-badge-indigo',
                                'cancelled' => 'tb-badge-red',
                                default => 'tb-badge-amber',
                            };
                        @endphp
                        <tr>
                            <td><strong>{{ $order->order_number }}</strong></td>
                            <td>{{ $order->user?->name ?? 'Staff' }}</td>
                            <td><span class="tb-badge tb-badge-slate">{{ $order->cost_center ?? 'GENERAL' }}</span></td>
                            <td><strong>{{ $order->formattedTotal() }}</strong></td>
                            <td><span class="tb-badge {{ $statusBadge }}">{{ ucfirst($order->status) }}</span></td>
                            <td><a href="{{ route('store.orders.show', $order) }}" class="tb-btn tb-btn-secondary tb-btn-sm">Receipt</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="tb-muted">No procurement orders placed yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>

    {{-- Right Sidebar: Cart + Checkout + Admin Add Product --}}
    <div style="display:flex; flex-direction:column; gap:1rem;">
        <aside class="tb-card" aria-labelledby="cart-heading">
            <div class="tb-page-header" style="margin-bottom:0.75rem;">
                <div>
                    <h2 id="cart-heading" style="margin:0; font-size:1.05rem;">Procurement Cart</h2>
                    <p class="tb-muted" style="margin:0.15rem 0 0; font-size:12px;">Server-verified stock &amp; pricing</p>
                </div>
                @if (count($cartItems) > 0)
                    <form method="POST" action="{{ route('store.cart.clear') }}">
                        @csrf
                        <button type="submit" class="tb-btn tb-btn-secondary tb-btn-sm">Clear</button>
                    </form>
                @endif
            </div>

            @forelse ($cartItems as $line)
                @php
                    /** @var \App\Models\StoreItem $cItem */
                    $cItem = $line['item'];
                @endphp
                <div style="padding:0.65rem 0; border-bottom:1px solid var(--tb-border); display:flex; flex-direction:column; gap:0.35rem;">
                    <div style="display:flex; justify-content:space-between; gap:0.5rem;">
                        <strong style="font-size:13.5px;">{{ $cItem->name }}</strong>
                        <span style="font-weight:600;">{{ \App\Models\StoreOrder::formatFcfa($line['line_total_cents']) }}</span>
                    </div>
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem;">
                        <span class="tb-muted" style="font-size:12px;">{{ $cItem->formattedPrice() }} each</span>
                        <form method="POST" action="{{ route('store.cart.update', $cItem) }}" style="display:flex; gap:0.3rem; align-items:center;">
                            @csrf
                            @method('PATCH')
                            <input type="number" name="quantity" value="{{ $line['quantity'] }}" min="0" max="{{ $cItem->stock }}" class="tb-input" style="width:60px;" aria-label="Update quantity for {{ $cItem->name }}">
                            <button type="submit" class="tb-btn tb-btn-secondary tb-btn-sm">Update</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="tb-muted" style="margin:0 0 0.75rem;">Your cart is empty. Add items from the catalog to submit an internal order.</p>
            @endforelse

            @if (count($cartItems) > 0)
                <div style="padding:0.75rem 0; display:flex; flex-direction:column; gap:0.3rem; font-size:13px;">
                    <div style="display:flex; justify-content:space-between;">
                        <span class="tb-muted">Subtotal</span>
                        <span>{{ \App\Models\StoreOrder::formatFcfa($cartTotals['subtotal_cents']) }}</span>
                    </div>
                    <div style="display:flex; justify-content:space-between;">
                        <span class="tb-muted">Handling Fee (2%, cap 15,000 FCFA)</span>
                        <span>{{ \App\Models\StoreOrder::formatFcfa($cartTotals['service_fee_cents']) }}</span>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size:15px; padding-top:0.35rem; border-top:1px solid var(--tb-border);">
                        <strong>Total</strong>
                        <strong>{{ \App\Models\StoreOrder::formatFcfa($cartTotals['total_cents']) }}</strong>
                    </div>
                </div>

                <form method="POST" action="{{ route('store.checkout') }}" data-validate="true" style="display:flex; flex-direction:column; gap:0.65rem; margin-top:0.35rem;">
                    @csrf
                    <div>
                        <label for="delivery_location" class="tb-label">Delivery Office / Room</label>
                        <input id="delivery_location" name="delivery_location" type="text" class="tb-input" value="{{ old('delivery_location', auth()->user()->office_location ?? 'Main Block') }}" required>
                    </div>
                    <div>
                        <label for="cost_center" class="tb-label">Department Cost Center</label>
                        <input id="cost_center" name="cost_center" type="text" class="tb-input" value="{{ old('cost_center', auth()->user()->department?->code ?? 'GENERAL') }}">
                    </div>
                    <div>
                        <label for="checkout_notes" class="tb-label">Justification / Notes (Optional)</label>
                        <textarea id="checkout_notes" name="notes" rows="2" class="tb-textarea" placeholder="Reason or project reference...">{{ old('notes') }}</textarea>
                    </div>
                    <button type="submit" class="tb-btn tb-btn-primary">Submit Procurement Order</button>
                </form>
            @endif
        </aside>

        @can('create', \App\Models\StoreItem::class)
            <section class="tb-card" aria-labelledby="add-item-heading">
                <h2 id="add-item-heading" style="margin:0 0 0.2rem; font-size:1.05rem;">Add Catalog Product</h2>
                <p class="tb-muted" style="margin:0 0 0.75rem; font-size:12px;">Administrator catalog inventory control</p>

                <form method="POST" action="{{ route('store.items.store') }}" data-validate="true" style="display:flex; flex-direction:column; gap:0.65rem;">
                    @csrf
                    <div>
                        <label class="tb-label">SKU Code</label>
                        <div class="tb-input" style="display:flex; align-items:center; background:var(--tb-surface-alt); color:var(--tb-muted);">
                            Generated automatically from the category
                        </div>
                    </div>
                    <div>
                        <label for="item_name" class="tb-label">Product Name</label>
                        <input id="item_name" name="name" type="text" class="tb-input" placeholder="e.g. Ergonomic Wireless Mouse" required>
                    </div>
                    <div class="tb-grid tb-grid-2">
                        <div>
                            <label for="item_category" class="tb-label">Category</label>
                            <select id="item_category" name="category" class="tb-select">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="item_dept" class="tb-label">Managing Dept</label>
                            <select id="item_dept" name="department_id" class="tb-select">
                                <option value="">Organization-Wide</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->code }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="tb-grid tb-grid-2">
                        <div>
                            <label for="item_price" class="tb-label">Unit Price (FCFA)</label>
                            <input id="item_price" name="price_fcfa" type="number" step="50" min="100" class="tb-input" placeholder="15000" required>
                        </div>
                        <div>
                            <label for="item_stock" class="tb-label">Initial Stock</label>
                            <input id="item_stock" name="stock" type="number" min="0" class="tb-input" value="10" required>
                        </div>
                    </div>
                    <div>
                        <label for="item_desc" class="tb-label">Description</label>
                        <textarea id="item_desc" name="description" rows="2" class="tb-textarea" placeholder="Specifications or eligibility notes..."></textarea>
                    </div>
                    <button type="submit" class="tb-btn tb-btn-navy">+ Add Product to Catalog</button>
                </form>
            </section>
        @endcan
    </div>
</div>
@endsection
