<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_reach_the_profile(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->put(route('profile.update'), ['pseudo' => 'Nico'])->assertRedirect(route('login'));
        $this->put(route('profile.password'), [])->assertRedirect(route('login'));
    }

    public function test_profile_page_shows_the_user_and_is_linked_from_the_menu(): void
    {
        $user = User::factory()->create(['pseudo' => 'Nico']);

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Mes informations')
            ->assertSee('value="Nico"', false);

        $this->actingAs($user)->get(route('games.index'))
            ->assertSee('href="'.route('profile.edit').'"', false);
    }

    public function test_user_can_change_pseudo(): void
    {
        $user = User::factory()->create(['pseudo' => 'Nico']);

        $this->actingAs($user)->put(route('profile.update'), ['pseudo' => 'Nicolas'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status');

        $this->assertSame('Nicolas', $user->fresh()->pseudo);
    }

    public function test_pseudo_must_be_valid_and_unique_but_can_stay_the_same(): void
    {
        User::factory()->create(['pseudo' => 'Pris']);
        $user = User::factory()->create(['pseudo' => 'Nico']);

        $this->actingAs($user)->put(route('profile.update'), ['pseudo' => 'Pris'])->assertSessionHasErrors('pseudo');
        $this->actingAs($user)->put(route('profile.update'), ['pseudo' => 'ab'])->assertSessionHasErrors('pseudo');
        $this->actingAs($user)->put(route('profile.update'), ['pseudo' => '<script>'])->assertSessionHasErrors('pseudo');
        $this->assertSame('Nico', $user->fresh()->pseudo);

        $this->actingAs($user)->put(route('profile.update'), ['pseudo' => 'Nico'])->assertSessionHasNoErrors();
    }

    public function test_changing_the_avatar_replaces_and_deletes_the_old_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/ancien.png', 'x');
        $user = User::factory()->create(['pseudo' => 'Nico', 'avatar' => 'avatars/ancien.png']);

        $this->actingAs($user)->put(route('profile.update'), [
            'pseudo' => 'Nico',
            'avatar' => UploadedFile::fake()->image('nouveau.png', 200, 200),
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertNotSame('avatars/ancien.png', $user->avatar);
        Storage::disk('public')->assertExists($user->avatar);
        Storage::disk('public')->assertMissing('avatars/ancien.png');
    }

    public function test_avatar_is_kept_when_no_file_is_sent_and_non_images_are_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['pseudo' => 'Nico', 'avatar' => 'avatars/garde.png']);

        $this->actingAs($user)->put(route('profile.update'), ['pseudo' => 'Nico2']);
        $this->assertSame('avatars/garde.png', $user->fresh()->avatar);

        $this->actingAs($user)->put(route('profile.update'), [
            'pseudo' => 'Nico2',
            'avatar' => UploadedFile::fake()->create('virus.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('avatar');
    }

    public function test_role_cannot_be_changed_through_the_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.update'), ['pseudo' => 'Sournois', 'role' => 'admin']);

        $this->assertFalse($user->fresh()->isAdmin());
    }

    public function test_user_can_change_password_with_the_current_one(): void
    {
        $user = User::factory()->create(['pseudo' => 'Nico']);

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'nouveau-secret',
            'password_confirmation' => 'nouveau-secret',
        ])->assertRedirect(route('profile.edit'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('nouveau-secret', $user->fresh()->password));

        // Le nouveau mot de passe fonctionne à la connexion.
        $this->post(route('logout'));
        $this->post(route('login'), ['pseudo' => 'Nico', 'password' => 'nouveau-secret'])->assertRedirect(route('games.index'));
    }

    public function test_password_change_is_refused_with_a_wrong_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'faux',
            'password' => 'nouveau-secret',
            'password_confirmation' => 'nouveau-secret',
        ])->assertSessionHasErrors('current_password', null, 'passwordUpdate');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_new_password_must_be_long_confirmed_and_different(): void
    {
        $user = User::factory()->create();
        $send = fn (array $data) => $this->actingAs($user)->put(route('profile.password'), ['current_password' => 'password'] + $data);

        $send(['password' => 'court', 'password_confirmation' => 'court'])->assertSessionHasErrors('password', null, 'passwordUpdate');
        $send(['password' => 'nouveau-secret', 'password_confirmation' => 'autre-chose'])->assertSessionHasErrors('password', null, 'passwordUpdate');
        $send(['password' => 'password', 'password_confirmation' => 'password'])->assertSessionHasErrors('password', null, 'passwordUpdate');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_profile_shows_statistics_of_finished_games_only(): void
    {
        $user = User::factory()->create();
        $master = User::factory()->create();
        $finished = function (string $role, ?string $winner) use ($user, $master): void {
            $game = Game::create(['name' => "Partie $role", 'creator_id' => $master->id, 'master_id' => $master->id, 'max_players' => 4]);
            GamePlayer::create(['game_id' => $game->id, 'user_id' => $user->id, 'number' => 1, 'role' => $role]);
            $game->forceFill(['status' => $winner ? Game::ENDED : Game::STARTED, 'winner' => $winner, 'started_at' => now()])->save();
        };

        $finished('loup_garou', 'loups');     // gagnée
        $finished('villageois', 'village');   // gagnée
        $finished('voyante', 'loups');        // perdue
        $finished('chasseur', 'maitre');      // arrêtée par le maître : ne compte pas
        $finished('sorciere', null);          // en cours : ne compte pas

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Mes statistiques')
            ->assertSeeInOrder(['3', 'parties jouées', '2', 'victoires · 67 %'])
            ->assertSee('Partie voyante')
            ->assertDontSee('Partie chasseur')
            ->assertDontSee('Partie sorciere');
    }
}
