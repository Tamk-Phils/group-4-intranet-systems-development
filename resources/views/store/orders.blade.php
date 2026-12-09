@extends('layouts.app')

@section('title', 'Procurement Orders — TeamBoard')

@section('content')
<div class="tb-page-header">
    <div>
        <h1 class="tb-page-title">Procurement Orders</h1>
        <p class="tb-page-subtitle">Role-scoped internal e-commerce orders, cost-center allocations, and fulfillment statuses.</p>
    </div>
    <a href="{{ route('store.index') }}" class="tb-btn tb-btn-primary">&larr; Back to Storefront</a>
</div>

<div class="tb-card tb-card-flush tb-table-wrap">
    <table class="tb-table">
        <thead>
            <tr>
                <th>Order #</th>
                <th>Requester</th>
                <th>Department</th>
                <th>Items</th>
                <th>Total</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                @php
                    $statusBadge = match($order->status) {
                        'fulfilled' => 'tb-badge-teal',
                        'approved' => 'tb-badge-indigo',
                        'cancelled' => 'tb-badge-red',
                        default => 'tb-badge-amber',
                    };
                @endphp
                <tr>
                    <td><strong>{{ $order->order_number }}</strong><div class="tb-muted" style="font-size:12px;">{{ $order->created_at->format('M d, Y H:i') }}</div></td>
                    <td>{{ $order->user?->name ?? 'Staff' }}</td>
                    <td>{{ $order->department?->name ?? $order->cost_center ?? 'General' }}</td>
                    <td>{{ $order->items->sum('quantity') }} unit(s)</td>
                    <td><strong>{{ $order->formattedTotal() }}</strong></td>
                    <td><span class="tb-badge {{ $statusBadge }}">{{ ucfirst($order->status) }}</span></td>
                    <td><a href="{{ route('store.orders.show', $order) }}" class="tb-btn tb-btn-secondary tb-btn-sm">View Receipt</a></td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="tb-muted">No orders found within your visibility scope.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($orders->hasPages())
    <div style="margin-top: 1rem;">{{ $orders->links() }}</div>
@endif
@endsection
