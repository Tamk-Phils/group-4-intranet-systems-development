<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\StoreItem;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseOutlineCompletenessTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_and_admin_monitoring_dashboard_work(): void
    {
        $dept = Department::factory()->create();
        $admin = User::factory()->admin()->create(['department_id' => $dept->id]);
        $employee = User::factory()->create(['department_id' => $dept->id]);

        $this->get('/health')
            ->assertOk()
            ->assertJsonPath('status', 'healthy')
            ->assertJsonPath('checks.database.ok', true);

        $this->actingAs($employee)
            ->get('/monitoring')
            ->assertForbidden();

        $this->actingAs($admin)
            ->get('/monitoring')
            ->assertOk()
            ->assertSee('System Health');
    }

    public function test_wcag_guide_and_accessibility_stylesheet_are_available(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('guide'))
            ->assertOk()
            ->assertSee('Intranet vs. Internet vs. Extranet')
            ->assertSee('WCAG 2.1 AA');

        $this->assertFileExists(public_path('css/accessibility.css'));
        $this->assertFileExists(resource_path('views/errors/403.blade.php'));
        $this->assertFileExists(resource_path('views/errors/404.blade.php'));
        $this->assertFileExists(resource_path('views/errors/500.blade.php'));
    }

    public function test_versioned_api_exposes_store_items_and_health_endpoints(): void
    {
        $user = User::factory()->create();
        StoreItem::factory()->create(['sku' => 'TB-API-1', 'name' => 'API Catalog Dock']);

        $this->actingAs($user)
            ->getJson('/api/v1/store/items')
            ->assertOk()
            ->assertJsonFragment(['sku' => 'TB-API-1']);

        $this->actingAs($user)
            ->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('healthy', true);
    }

    public function test_security_audit_artisan_command_succeeds(): void
    {
        $this->seed(RbacSeeder::class);
        User::factory()->superAdmin()->create();

        $this->artisan('teamboard:security-audit --json')
            ->assertSuccessful();
    }
}
