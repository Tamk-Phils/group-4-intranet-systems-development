<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_shows_landing_page_to_guests_and_redirects_staff_to_dashboard(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Employee')
            ->assertSee('System')
            ->assertSee('Enter the intranet');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }
}
