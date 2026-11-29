<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesFixtures;
use Tests\TestCase;

class WebAuthTest extends TestCase
{
    use CreatesFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite(); // views reference compiled assets that do not exist in the test run
    }

    public function test_login_page_is_displayed(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get('/shipments')->assertRedirect('/login');
        $this->get('/tracking')->assertRedirect('/login');
    }

    public function test_user_lands_on_the_live_map_after_signing_in(): void
    {
        User::factory()->create(['email' => 'ops@example.com', 'role' => UserRole::Operator]);

        $this->post('/login', ['email' => 'ops@example.com', 'password' => 'password'])
            ->assertRedirect(route('tracking.index'));

        $this->assertAuthenticated();
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->create(['email' => 'ops@example.com', 'role' => UserRole::Operator]);

        $this->post('/login', ['email' => 'ops@example.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_can_sign_out(): void
    {
        $user = $this->userWithRole(UserRole::Customer);

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_all_four_demo_accounts_are_offered_on_the_login_page(): void
    {
        config(['cargotrace.demo_login' => true]);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Quick demo login')
            ->assertSee('admin@cargotrace.test')
            ->assertSee('operator@cargotrace.test')
            ->assertSee('customer1@cargotrace.test')
            ->assertSee('customer2@cargotrace.test');
    }

    public function test_demo_accounts_can_be_switched_off(): void
    {
        config(['cargotrace.demo_login' => false]);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Quick demo login')
            ->assertDontSee('admin@cargotrace.test');
    }

    public function test_a_demo_account_card_signs_the_user_in(): void
    {
        User::factory()->create(['email' => 'operator@cargotrace.test', 'role' => UserRole::Operator]);

        $this->post('/login', [
            'email' => 'operator@cargotrace.test',
            'password' => config('cargotrace.demo_password'),
        ])->assertRedirect(route('tracking.index'));

        $this->assertAuthenticated();
    }
}
