<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesFixtures;
use Tests\TestCase;

class LocaleSettingTest extends TestCase
{
    use CreatesFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_authenticated_user_can_switch_language_and_it_persists(): void
    {
        $user = $this->userWithRole(UserRole::Operator);

        $this->actingAs($user)
            ->from('/dashboard')
            ->post('/locale', ['locale' => 'id'])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('status', 'Bahasa berhasil diperbarui.');

        $this->assertSame('id', $user->fresh()->locale);

        $this->actingAs($user->fresh())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('<html lang="id">', false)
            ->assertSee('Dasbor')
            ->assertSee('Peta langsung')
            ->assertSee('Pengiriman')
            ->assertSee('Eksepsi')
            ->assertSee('Keluar')
            ->assertSee('Dasbor Intelijen Global')
            ->assertSee('Total pengiriman')
            ->assertSee('Dalam perjalanan')
            ->assertSee('Terkirim');

        $this->actingAs($user->fresh())
            ->from('/dashboard')
            ->post('/locale', ['locale' => 'en'])
            ->assertRedirect('/dashboard');

        $this->assertSame('en', $user->fresh()->locale);
    }

    public function test_guest_can_switch_session_language(): void
    {
        $this->from('/login')
            ->post('/locale', ['locale' => 'id'])
            ->assertRedirect('/login')
            ->assertSessionHas('locale', 'id');
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $user = $this->userWithRole(UserRole::Customer);

        $this->actingAs($user)
            ->from('/dashboard')
            ->post('/locale', ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
    }
}
