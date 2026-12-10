<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\StoreItem;
use App\Models\StoreOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreEcommerceTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_browse_store_add_to_cart_and_checkout_transactionally(): void
    {
        $dept = Department::factory()->create(['code' => 'IT']);
        $admin = User::factory()->admin()->create(['department_id' => $dept->id]);
        $employee = User::factory()->create(['department_id' => $dept->id]);

        $item = StoreItem::factory()->create([
            'sku' => 'TB-TST-01',
            'name' => 'Test USB-C Hub',
            'price_cents' => 5000,
            'stock' => 10,
            'department_id' => $dept->id,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($employee)
            ->get(route('store.index'))
            ->assertOk()
            ->assertSee('Test USB-C Hub');

        $this->actingAs($employee)
            ->post(route('store.cart.add', $item), ['quantity' => 2])
            ->assertRedirect();

        $this->actingAs($employee)
            ->post(route('store.checkout'), [
                'delivery_location' => 'IT Centre - Desk 4',
                'cost_center' => 'IT',
                'notes' => 'Needed for workstation setup',
            ])
            ->assertRedirect();

        $order = StoreOrder::query()->where('user_id', $employee->id)->firstOrFail();

        // Subtotal = 2 * 5000 = 10000; 2% fee = 200; total = 10200
        $this->assertSame(10000, $order->subtotal_cents);
        $this->assertSame(200, $order->service_fee_cents);
        $this->assertSame(10200, $order->total_cents);
        $this->assertSame('pending', $order->status);

        $item->refresh();
        $this->assertSame(8, $item->stock);

        $this->actingAs($employee)
            ->get(route('store.orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number);
    }

    public function test_admin_can_create_product_and_cancel_order_restoring_stock(): void
    {
        $dept = Department::factory()->create(['code' => 'FIN']);
        $admin = User::factory()->admin()->create(['department_id' => $dept->id]);
        $employee = User::factory()->create(['department_id' => $dept->id]);

        // Employee cannot create catalog products
        $this->actingAs($employee)
            ->post(route('store.items.store'), [
                'name' => 'Blocked Item',
                'category' => 'Hardware',
                'price_fcfa' => 15000,
                'stock' => 5,
            ])
            ->assertForbidden();

        // Admin creates catalog product
        $this->actingAs($admin)
            ->post(route('store.items.store'), [
                'name' => 'Security Privacy Filter',
                'category' => 'Accessories',
                'price_fcfa' => 30000,
                'stock' => 5,
                'department_id' => $dept->id,
            ])
            ->assertRedirect();

        $createdItem = StoreItem::query()->where('name', 'Security Privacy Filter')->firstOrFail();

        $this->assertMatchesRegularExpression('/^TB-ACC-\d{3,}$/', $createdItem->sku);

        $this->actingAs($employee)
            ->post(route('store.cart.add', $createdItem), ['quantity' => 3]);

        $this->actingAs($employee)
            ->post(route('store.checkout'), ['delivery_location' => 'Finance Room 101']);

        $createdItem->refresh();
        $this->assertSame(2, $createdItem->stock);

        $order = StoreOrder::query()->where('user_id', $employee->id)->firstOrFail();

        // Cancelling restores stock cleanly
        $this->actingAs($admin)
            ->patch(route('store.orders.status', $order), ['status' => StoreOrder::STATUS_CANCELLED])
            ->assertRedirect();

        $createdItem->refresh();
        $order->refresh();

        $this->assertSame('cancelled', $order->status);
        $this->assertSame(5, $createdItem->stock);
    }

    public function test_store_order_visibility_isolates_employees_across_departments(): void
    {
        $deptA = Department::factory()->create(['code' => 'OPS']);
        $deptB = Department::factory()->create(['code' => 'ACAD']);
        $empA = User::factory()->create(['department_id' => $deptA->id]);
        $empB = User::factory()->create(['department_id' => $deptB->id]);

        $order = StoreOrder::query()->create([
            'order_number' => 'ORD-20261209-TEST1',
            'user_id' => $empA->id,
            'department_id' => $deptA->id,
            'status' => StoreOrder::STATUS_PENDING,
            'subtotal_cents' => 2500,
            'service_fee_cents' => 50,
            'total_cents' => 2550,
            'delivery_location' => 'Main Annex',
        ]);

        $this->actingAs($empA)->get(route('store.orders.show', $order))->assertOk();
        $this->actingAs($empB)->get(route('store.orders.show', $order))->assertForbidden();
    }
}
