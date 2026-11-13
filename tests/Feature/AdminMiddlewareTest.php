<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/__test/admin', static fn () => response()->noContent())
            ->middleware(['auth', 'admin']);
    }

    public function test_admin_route_redirects_guests_to_login(): void
    {
        $this->get('/__test/admin')
            ->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_an_admin_route(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get('/__test/admin')
            ->assertForbidden();

        $this->assertSame('customer', $customer->fresh()->role);
    }

    public function test_admin_can_access_an_admin_route(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)
            ->get('/__test/admin')
            ->assertNoContent();
    }
}
