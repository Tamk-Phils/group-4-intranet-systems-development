@extends('layouts.app')

@section('title', $order->order_number.' — Procurement Receipt')

@section('content')
<div class="tb-page-header">
    <div>
        <div style="display:flex; gap:0.5rem; align-items:center; margin-bottom:0.35rem;">
            <span class="tb-badge tb-badge-indigo">{{ $order->cost_center ?? 'GENERAL' }}</span>
            <span class="tb-badge {{ $order->status === 'fulfilled' ? 'tb-badge-teal' : ($order->status === 'cancelled' ? 'tb-badge-red' : ($order->status === 'approved' ? 'tb-badge-indigo' : 'tb-badge-amber')) }}">
                {{ ucfirst($order->status) }}
            </span>
        </div>
        <h1 class="tb-page-title">Order {{ $order->order_number }}</h1>
        <p class="tb-page-subtitle">
            Placed by <strong>{{ $order->user?->name }}</strong>
            &middot; Delivery: {{ $order->delivery_location }}
            &middot; {{ $order->created_at->format('M d, Y H:i') }}
        </p>
    </div>
    <div style="display:flex; gap:0.5rem;">
        <button type="button" onclick="window.print()" class="tb-btn tb-btn-secondary">Print Receipt</button>
        <a href="{{ route('store.orders.index') }}" class="tb-btn tb-btn-secondary">&larr; All Orders</a>
    </div>
</div>

<div class="tb-split-main">
    <section class="tb-card tb-card-flush tb-table-wrap">
        <table class="tb-table">
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Product</th>
                    <th>Unit Price</th>
                    <th>Qty</th>
                    <th>Line Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $line)
                    <tr>
                        <td><code>{{ $line->item_sku }}</code></td>
                        <td><strong>{{ $line->item_name }}</strong></td>
                        <td>{{ \App\Models\StoreOrder::formatFcfa($line->unit_price_cents) }}</td>
                        <td>{{ $line->quantity }}</td>
                        <td><strong>{{ \App\Models\StoreOrder::formatFcfa($line->line_total_cents) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="padding:1rem 1.25rem; border-top:1px solid var(--tb-border); display:flex; flex-direction:column; gap:0.3rem; align-items:flex-end;">
            <div class="tb-muted">Subtotal: <strong>{{ \App\Models\StoreOrder::formatFcfa($order->subtotal_cents) }}</strong></div>
            <div class="tb-muted">Handling Fee: <strong>{{ \App\Models\StoreOrder::formatFcfa($order->service_fee_cents) }}</strong></div>
            <div style="font-size:1.15rem; color:var(--tb-navy);">Grand Total: <strong>{{ $order->formattedTotal() }}</strong></div>
        </div>
    </section>

    <aside class="tb-card">
        <h2 style="margin:0 0 0.5rem; font-size:1.05rem;">Order Metadata &amp; Approval</h2>
        <div class="tb-muted" style="font-size:13px; margin-bottom:0.75rem;">
            Department: <strong>{{ $order->department?->name ?? 'Unassigned' }}</strong><br>
            Notes: {{ $order->notes ?: 'None provided.' }}<br>
            @if ($order->reviewer)
                Last Reviewed By: <strong>{{ $order->reviewer->name }}</strong> ({{ $order->reviewed_at?->diffForHumans() }})
            @endif
        </div>

        @can('review', $order)
            <form method="POST" action="{{ route('store.orders.status', $order) }}" style="display:flex; flex-direction:column; gap:0.6rem;">
                @csrf
                @method('PATCH')
                <label for="order_status_select" class="tb-label">Update Fulfillment Status</label>
                <select id="order_status_select" name="status" class="tb-select">
                    @foreach (\App\Models\StoreOrder::STATUSES as $st)
                        <option value="{{ $st }}" @selected($order->status === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="tb-btn tb-btn-primary">Update Order Status</button>
            </form>
        @endcan
    </aside>
</div>
@endsection
