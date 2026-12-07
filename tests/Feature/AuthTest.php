<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/parties')->assertRedirect(route('login'));
        $this->get('/')->assertRedirect('/parties');
    }

    public function test_login_and_register_pages_render(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Connexion');
        $this->get(route('register'))->assertOk()->assertSee('Image de profil');
    }

    public function test_user_can_register_with_pseudo_password_and_avatar(): void
    {
        Storage::fake('public');

        $response = $this->post(route('register'), [
            'pseudo' => 'Nico',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
            'avatar' => UploadedFile::fake()->image('moi.png', 200, 200),
        ]);

        $response->assertRedirect(route('games.index'));
        $this->assertAuthenticated();

        $user = User::firstWhere('pseudo', 'Nico');
        $this->assertSame(User::ROLE_PLAYER, $user->role);
        Storage::disk('public')->assertExists($user->avatar);
    }

    public function test_avatar_url_uses_the_current_request_host(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/player.jpg', 'avatar');
        config(['app.url' => 'https://old-domain.example']);

        $user = User::factory()->create(['avatar' => 'avatars/player.jpg']);

        $this->actingAs($user)
            ->get('https://current-domain.example/parties')
            ->assertOk()
            ->assertSee('src="https://current-domain.example/storage/avatars/player.jpg"', false);
    }

    public function test_registration_requires_an_avatar_and_unique_pseudo(): void
    {
        User::factory()->create(['pseudo' => 'Nico']);

        $this->post(route('register'), [
            'pseudo' => 'Nico',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
        ])->assertSessionHasErrors(['pseudo', 'avatar']);

        $this->assertGuest();
    }

    public function test_registration_rejects_non_image_files(): void
    {
        Storage::fake('public');

        $this->post(route('register'), [
            'pseudo' => 'Nico',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
            'avatar' => UploadedFile::fake()->create('virus.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('avatar');
    }

    public function test_role_cannot_be_set_through_registration(): void
    {
        Storage::fake('public');

        $this->post(route('register'), [
            'pseudo' => 'Sournois',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
            'avatar' => UploadedFile::fake()->image('a.png'),
            'role' => 'admin',
        ]);

        $this->assertFalse(User::firstWhere('pseudo', 'Sournois')->isAdmin());
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create(['pseudo' => 'Nico']);

        $this->post(route('login'), ['pseudo' => 'Nico', 'password' => 'password'])
            ->assertRedirect(route('games.index'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['pseudo' => 'Nico']);

        $this->post(route('login'), ['pseudo' => 'Nico', 'password' => 'faux'])
            ->assertSessionHasErrors('pseudo');
        $this->assertGuest();
    }

    public function test_error_pages_use_the_site_design_and_explain_what_happened(): void
    {
        $this->get('/page-qui-nexiste-pas')->assertNotFound()->assertSee('Page introuvable');

        $this->actingAs(User::factory()->create())->get(route('admin.index'))
            ->assertForbidden()
            ->assertSee('Réservé aux administrateurs.')
            ->assertSee('Retour aux parties');
    }

    public function test_admin_area_is_restricted_to_admins(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.index'))->assertOk();
    }
}
