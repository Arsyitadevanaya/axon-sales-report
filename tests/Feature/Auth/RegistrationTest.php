<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Pendaftaran ditutup secara sengaja. Akun hanya dibuat lewat seeder
     * atau `php artisan tinker` — bukan lewat form publik.
     *
     * Alasannya: bila register terbuka, siapa pun bisa membuat akun, dan
     * begitu RBAC aktif itu berarti role bisa diperoleh di luar jalur yang
     * dikendalikan. Lihat docs/SECURITY.md SEC-09 (default-deny).
     */
    public function test_registration_screen_is_not_available(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_new_users_cannot_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertNotFound();
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_register_link_is_hidden_from_landing_page(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewHas('page', function (array $page): bool {
            return ($page['props']['canRegister'] ?? null) === false;
        });
    }

    public function test_seeded_users_can_still_log_in(): void
    {
        User::factory()->create([
            'email' => 'admin@axon.test',
            'password' => 'password',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@axon.test',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
