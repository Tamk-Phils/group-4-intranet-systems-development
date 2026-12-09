<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\StoreItem;
use App\Models\StoreOrder;
use App\Models\StoreOrderItem;
use App\Models\User;
use App\Notifications\TeamBoardNotification;
use App\Services\ActivityLogger;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class StoreController extends Controller
{
    use AuthorizesRequests;

    private const CART_SESSION_KEY = 'teamboard_store_cart';

    /**
     * Display the internal procurement storefront, session cart, and recent orders.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', StoreItem::class);

        $search = trim((string) $request->string('q'));
        $selectedCategory = trim((string) $request->string('category'));

        $itemsQuery = StoreItem::query()
            ->with('department:id,name,code')
            ->when(! $request->user()->isAdmin(), fn ($q) => $q->active())
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($selectedCategory !== '', fn ($q) => $q->where('category', $selectedCategory))
            ->orderByDesc('is_active')
            ->orderBy('name');

        $items = $itemsQuery->paginate(12)->withQueryString();
        $cartData = $this->resolveCart($request);

        $recentOrders = StoreOrder::query()
            ->visibleTo($request->user())
            ->with(['user:id,name,employee_code', 'department:id,code', 'items'])
            ->latest()
            ->take(10)
            ->get();

        return view('store.index', [
            'items' => $items,
            'departments' => Department::query()->orderBy('name')->get(['id', 'name', 'code']),
            'categories' => StoreItem::CATEGORIES,
            'search' => $search,
            'selectedCategory' => $selectedCategory,
            'cartItems' => $cartData['items'],
            'cartTotals' => $cartData['totals'],
            'recentOrders' => $recentOrders,
        ]);
    }

    /**
     * Add an item to the user's session cart.
     */
    public function addToCart(Request $request, StoreItem $storeItem): RedirectResponse
    {
        $this->authorize('viewAny', StoreItem::class);

        if (! $storeItem->is_active || $storeItem->stock < 1) {
            return back()->with('error', 'This catalog item is currently out of stock or unavailable.');
        }

        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $addQty = (int) ($validated['quantity'] ?? 1);
        $cart = $request->session()->get(self::CART_SESSION_KEY, []);
        $currentQty = (int) ($cart[$storeItem->id] ?? 0);
        $targetQty = $currentQty + $addQty;

        if ($targetQty > $storeItem->stock) {
            return back()->with('error', "Only {$storeItem->stock} unit(s) of {$storeItem->name} remain in stock.");
        }

        $cart[$storeItem->id] = $targetQty;
        $request->session()->put(self::CART_SESSION_KEY, $cart);

        return back()->with('status', "Added {$addQty} × {$storeItem->name} to your cart.");
    }

    /**
     * Update cart item quantity or remove it when set to zero.
     */
    public function updateCart(Request $request, StoreItem $storeItem): RedirectResponse
    {
        $this->authorize('viewAny', StoreItem::class);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $qty = (int) $validated['quantity'];
        $cart = $request->session()->get(self::CART_SESSION_KEY, []);

        if ($qty === 0) {
            unset($cart[$storeItem->id]);
            $request->session()->put(self::CART_SESSION_KEY, $cart);

            return back()->with('status', "Removed {$storeItem->name} from your cart.");
        }

        if ($qty > $storeItem->stock) {
            return back()->with('error', "Requested quantity exceeds available stock ({$storeItem->stock}).");
        }

        $cart[$storeItem->id] = $qty;
        $request->session()->put(self::CART_SESSION_KEY, $cart);

        return back()->with('status', 'Cart quantity updated.');
    }

    /**
     * Clear all items from the user's cart.
     */
    public function clearCart(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', StoreItem::class);
        $request->session()->forget(self::CART_SESSION_KEY);

        return back()->with('status', 'Procurement cart cleared.');
    }

    /**
     * Place a transactional procurement order using authoritative server-side prices and stock checks.
     */
    public function checkout(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', StoreOrder::class);

        $rawCart = $request->session()->get(self::CART_SESSION_KEY, []);
        if (! is_array($rawCart) || $rawCart === []) {
            return back()->with('error', 'Your procurement cart is empty.');
        }

        $validated = $request->validate([
            'delivery_location' => ['required', 'string', 'max:140'],
            'cost_center' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = $request->user();

        try {
            $order = DB::transaction(function () use ($rawCart, $validated, $user): StoreOrder {
                $itemIds = array_map('intval', array_keys($rawCart));
                $catalogItems = StoreItem::query()
                    ->whereIn('id', $itemIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $linePayloads = [];
                $lineTotals = [];

                foreach ($rawCart as $itemId => $qty) {
                    $quantity = (int) $qty;
                    if ($quantity < 1) {
                        continue;
                    }

                    /** @var StoreItem|null $item */
                    $item = $catalogItems->get((int) $itemId);
                    if (! $item || ! $item->is_active) {
                        throw new RuntimeException('One or more selected catalog items are no longer available.');
                    }

                    if ($item->stock < $quantity) {
                        throw new RuntimeException("Insufficient stock for {$item->name} ({$item->stock} available).");
                    }

                    $lineTotal = $item->calculateLineTotalCents($quantity);
                    $lineTotals[] = $lineTotal;
                    $linePayloads[] = [
                        'item' => $item,
                        'quantity' => $quantity,
                        'line_total_cents' => $lineTotal,
                    ];
                }

                if ($linePayloads === []) {
                    throw new RuntimeException('No valid items were found in your cart.');
                }

                $totals = StoreOrder::calculateTotalsFromLines($lineTotals);

                $order = StoreOrder::query()->create([
                    'order_number' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                    'user_id' => $user->id,
                    'department_id' => $user->department_id,
                    'status' => StoreOrder::STATUS_PENDING,
                    'subtotal_cents' => $totals['subtotal_cents'],
                    'service_fee_cents' => $totals['service_fee_cents'],
                    'total_cents' => $totals['total_cents'],
                    'cost_center' => ! empty($validated['cost_center']) ? $validated['cost_center'] : ($user->department?->code ?? 'GENERAL'),
                    'delivery_location' => $validated['delivery_location'],
                    'notes' => $validated['notes'] ?? null,
                ]);

                foreach ($linePayloads as $payload) {
                    /** @var StoreItem $item */
                    $item = $payload['item'];
                    $item->decrement('stock', $payload['quantity']);

                    StoreOrderItem::query()->create([
                        'store_order_id' => $order->id,
                        'store_item_id' => $item->id,
                        'item_sku' => $item->sku,
                        'item_name' => $item->name,
                        'unit_price_cents' => $item->price_cents,
                        'quantity' => $payload['quantity'],
                        'line_total_cents' => $payload['line_total_cents'],
                    ]);
                }

                return $order;
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $request->session()->forget(self::CART_SESSION_KEY);

        ActivityLogger::record(
            $user,
            'store.order_placed',
            "Placed procurement order {$order->order_number} ({$order->formattedTotal()})",
            $order,
            $order->department_id,
            ['total_cents' => $order->total_cents]
        );

        $reviewers = User::query()
            ->active()
            ->where('id', '!=', $user->id)
            ->whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN])
            ->get();

        if ($reviewers->isNotEmpty()) {
            Notification::send($reviewers, new TeamBoardNotification(
                title: "New Procurement Order: {$order->order_number}",
                message: "{$user->name} placed order {$order->order_number} totaling {$order->formattedTotal()}.",
                category: 'store',
                url: route('store.orders.show', $order),
                actorName: $user->name,
            ));
        }

        return redirect()->route('store.orders.show', $order)
            ->with('status', "Order {$order->order_number} placed and routed for approval.");
    }

    /**
     * Show scoped order history list.
     */
    public function orders(Request $request): View
    {
        $this->authorize('viewAny', StoreOrder::class);

        $orders = StoreOrder::query()
            ->visibleTo($request->user())
            ->with(['user:id,name,employee_code', 'department:id,name,code', 'reviewer:id,name', 'items'])
            ->latest()
            ->paginate(15);

        return view('store.orders', [
            'orders' => $orders,
        ]);
    }

    /**
     * Show printable invoice / order detail view.
     */
    public function showOrder(StoreOrder $storeOrder): View
    {
        $this->authorize('view', $storeOrder);

        $storeOrder->load(['user:id,name,email,employee_code', 'department:id,name,code', 'reviewer:id,name,role', 'items']);

        return view('store.order-show', [
            'order' => $storeOrder,
        ]);
    }

    /**
     * Update an order's fulfillment status (restoring stock if cancelled).
     */
    public function updateOrderStatus(Request $request, StoreOrder $storeOrder): RedirectResponse
    {
        $this->authorize('review', $storeOrder);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(StoreOrder::STATUSES)],
        ]);

        $newStatus = $validated['status'];
        $previousStatus = $storeOrder->status;

        if ($newStatus === $previousStatus) {
            return back()->with('status', 'Order status is already up to date.');
        }

        DB::transaction(function () use ($storeOrder, $newStatus, $previousStatus, $request): void {
            if ($newStatus === StoreOrder::STATUS_CANCELLED && $previousStatus !== StoreOrder::STATUS_CANCELLED) {
                $storeOrder->load('items.storeItem');
                foreach ($storeOrder->items as $line) {
                    if ($line->storeItem) {
                        $line->storeItem->increment('stock', $line->quantity);
                    }
                }
            }

            $storeOrder->update([
                'status' => $newStatus,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        ActivityLogger::record(
            $request->user(),
            'store.order_updated',
            "Updated order {$storeOrder->order_number} from {$previousStatus} to {$newStatus}",
            $storeOrder,
            $storeOrder->department_id
        );

        if ($storeOrder->user && $storeOrder->user_id !== $request->user()->id) {
            $storeOrder->user->notify(new TeamBoardNotification(
                title: "Order {$storeOrder->order_number} ".ucfirst($newStatus),
                message: "Your procurement order {$storeOrder->order_number} was marked {$newStatus} by {$request->user()->name}.",
                category: 'store',
                url: route('store.orders.show', $storeOrder),
                actorName: $request->user()->name,
            ));
        }

        return back()->with('status', "Order {$storeOrder->order_number} marked as {$newStatus}.");
    }

    /**
     * Store a new catalog product (Admins & Super Admins).
     */
    public function storeItem(Request $request): RedirectResponse
    {
        $this->authorize('create', StoreItem::class);

        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:40', 'unique:store_items,sku'],
            'name' => ['required', 'string', 'max:140'],
            'category' => ['required', 'string', Rule::in(StoreItem::CATEGORIES)],
            'price_dollars' => ['required', 'numeric', 'min:0.5', 'max:25000'],
            'stock' => ['required', 'integer', 'min:0', 'max:10000'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $item = StoreItem::query()->create([
            'sku' => strtoupper(trim($validated['sku'])),
            'name' => trim($validated['name']),
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'price_cents' => (int) round(((float) $validated['price_dollars']) * 100),
            'stock' => (int) $validated['stock'],
            'is_active' => true,
            'department_id' => $validated['department_id'] ?: null,
            'created_by' => $request->user()->id,
        ]);

        ActivityLogger::record(
            $request->user(),
            'store.item_created',
            "Added store catalog item {$item->sku} ({$item->name})",
            $item,
            $item->department_id
        );

        return back()->with('status', "Catalog item {$item->name} added.");
    }

    /**
     * Resolve session cart lines against authoritative DB prices.
     *
     * @return array{items: list<array<string, mixed>>, totals: array{subtotal_cents: int, service_fee_cents: int, total_cents: int}}
     */
    private function resolveCart(Request $request): array
    {
        $rawCart = $request->session()->get(self::CART_SESSION_KEY, []);
        if (! is_array($rawCart) || $rawCart === []) {
            return [
                'items' => [],
                'totals' => StoreOrder::calculateTotalsFromLines([]),
            ];
        }

        $catalog = StoreItem::query()
            ->whereIn('id', array_map('intval', array_keys($rawCart)))
            ->get()
            ->keyBy('id');

        $resolved = [];
        $lineTotals = [];

        foreach ($rawCart as $itemId => $qty) {
            /** @var StoreItem|null $item */
            $item = $catalog->get((int) $itemId);
            $quantity = (int) $qty;
            if (! $item || $quantity < 1) {
                continue;
            }

            $lineTotal = $item->calculateLineTotalCents($quantity);
            $lineTotals[] = $lineTotal;
            $resolved[] = [
                'item' => $item,
                'quantity' => $quantity,
                'line_total_cents' => $lineTotal,
            ];
        }

        return [
            'items' => $resolved,
            'totals' => StoreOrder::calculateTotalsFromLines($lineTotals),
        ];
    }
}
