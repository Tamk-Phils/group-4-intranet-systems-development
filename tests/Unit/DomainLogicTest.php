<?php

namespace Tests\Unit;

use App\Models\StoreItem;
use App\Models\StoreOrder;
use App\Models\User;
use PHPUnit\Framework\TestCase;

class DomainLogicTest extends TestCase
{
    public function test_user_role_hierarchy_helpers_evaluate_accurately(): void
    {
        $superAdmin = new User(['role' => User::ROLE_SUPER_ADMIN]);
        $admin = new User(['role' => User::ROLE_ADMIN]);
        $deptHead = new User(['role' => User::ROLE_DEPARTMENT_HEAD]);
        $employee = new User(['role' => User::ROLE_EMPLOYEE]);

        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertTrue($superAdmin->isAdmin());
        $this->assertTrue($superAdmin->isManagerOrAdmin());
        $this->assertSame('Super Administrator', $superAdmin->roleLabel());

        $this->assertFalse($admin->isSuperAdmin());
        $this->assertTrue($admin->isStandardAdmin());
        $this->assertTrue($admin->isAdmin());
        $this->assertSame('Administrator', $admin->roleLabel());

        $this->assertTrue($deptHead->isDepartmentHead());
        $this->assertTrue($deptHead->isManagerOrAdmin());
        $this->assertFalse($deptHead->isAdmin());
        $this->assertSame('Department Head', $deptHead->roleLabel());

        $this->assertTrue($employee->isEmployee());
        $this->assertFalse($employee->isManagerOrAdmin());
        $this->assertSame('Employee', $employee->roleLabel());
    }

    public function test_store_item_pricing_and_formatting(): void
    {
        $item = new StoreItem([
            'price_cents' => 4500,
        ]);

        $this->assertSame('$45.00', $item->formattedPrice());
        $this->assertSame(13500, $item->calculateLineTotalCents(3));
        $this->assertSame(0, $item->calculateLineTotalCents(-2));
    }

    public function test_store_order_calculates_subtotal_capped_fee_and_total(): void
    {
        $standardTotals = StoreOrder::calculateTotalsFromLines([4500, 3500]);
        $this->assertSame(8000, $standardTotals['subtotal_cents']);
        $this->assertSame(160, $standardTotals['service_fee_cents']);
        $this->assertSame(8160, $standardTotals['total_cents']);

        $cappedTotals = StoreOrder::calculateTotalsFromLines([200000]);
        $this->assertSame(200000, $cappedTotals['subtotal_cents']);
        $this->assertSame(2500, $cappedTotals['service_fee_cents']);
        $this->assertSame(202500, $cappedTotals['total_cents']);

        $emptyTotals = StoreOrder::calculateTotalsFromLines([]);
        $this->assertSame(0, $emptyTotals['total_cents']);
    }
}
