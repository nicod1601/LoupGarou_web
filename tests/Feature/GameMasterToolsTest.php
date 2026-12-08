<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GameMasterToolsTest extends TestCase
{
    use RefreshDatabase;

    private User $master;

    protected function setUp(): void
    {
        parent::setUp();
        $this->master = User::factory()->create();
    }

    /** @param array<string, int> $roles */
    private function waitingGame(array $roles, int $joined, array $attributes = []): Game
    {
        $game = Game::create($attributes + [
            'name' => 'Village', 'creator_id' => $this->master->id, 'master_id' => $this->master->id,
            'max_players' => array_sum($roles),
        ]);
        foreach ($roles as $role => $count) {
            $game->roles()->create(['role' => $role, 'count' => $count]);
        }
        foreach (range(1, $joined) as $number) {
            GamePlayer::create(['game_id' => $game->id, 'user_id' => User::factory()->create()->id, 'number' => $number]);
        }

        return $game;
    }

    private function saveComposition(Game $game, array $data)
    {
        return $this->actingAs($this->master)->put(route('games.composition.update', $game), $data);
    }

    public function test_master_changes_the_roles_before_the_start(): void
    {
        $game = $this->waitingGame(['loup_garou' => 1, 'villageois' => 4], joined: 2);

        $this->actingAs($this->master)->get(route('games.composition.edit', $game))->assertOk();
        $this->saveComposition($game, ['max_players' => 5, 'roles' => ['loup_garou' => 1, 'voyante' => 1, 'villageois' => 3]])
            ->assertRedirect(route('games.show', $game))->assertSessionMissing('error');

        $this->assertEqualsCanonicalizing(['loup_garou', 'voyante', 'villageois'], $game->roles()->pluck('role')->all());
        $this->assertTrue($game->fresh()->isWaiting());
    }

    public function test_only_the_host_changes_the_roles_and_only_before_the_start(): void
    {
        $game = $this->waitingGame(['loup_garou' => 1, 'villageois' => 3], joined: 4);
        $data = ['max_players' => 4, 'roles' => ['loup_garou' => 2, 'villageois' => 2]];

        $this->actingAs(User::factory()->create())->put(route('games.composition.update', $game), $data)->assertForbidden();

        $this->actingAs($this->master)->post(route('games.start', $game));
        $this->saveComposition($game, $data)->assertSessionHas('error');
        $this->assertSame(1, (int) $game->roles()->where('role', 'loup_garou')->value('count'));
    }

    public function test_master_launches_an_incomplete_game_after_removing_roles(): void
    {
        $game = $this->waitingGame(['loup_garou' => 2, 'villageois' => 4], joined: 5);
        // Un départ a laissé un trou : les places sont 1, 2, 3, 4 et 6.
        $game->players()->where('number', 5)->update(['number' => 6]);

        // Sans retirer de rôle, le lancement est refusé.
        $this->saveComposition($game, ['max_players' => 5, 'start' => 1, 'roles' => ['loup_garou' => 2, 'villageois' => 4]])
            ->assertSessionHasErrors('roles');
        $this->assertTrue($game->fresh()->isWaiting());

        $this->saveComposition($game, ['max_players' => 5, 'start' => 1, 'roles' => ['loup_garou' => 1, 'villageois' => 4]])
            ->assertSessionMissing('error');

        $game->refresh();
        $this->assertSame('intro', $game->phase);
        $this->assertSame(5, $game->max_players);
        $this->assertSame([1, 2, 3, 4, 5], $game->players()->pluck('number')->all());
        $this->assertSame(1, $game->players()->where('role', 'loup_garou')->count());
    }

    public function test_master_renames_a_player_and_changes_the_photo_for_this_game_only(): void
    {
        Storage::fake('public');
        $game = $this->waitingGame(['loup_garou' => 1, 'villageois' => 3], joined: 2);
        [$first, $second] = $game->players()->with('user')->get()->all();
        $accountName = $first->user->pseudo;

        $this->actingAs($this->master)->put(route('games.players.update', [$game, $first]), [
            'pseudo' => 'Le Boulanger', 'avatar' => UploadedFile::fake()->image('a.png'),
        ])->assertSessionHasNoErrors();

        $first->refresh();
        $this->assertSame('Le Boulanger', $first->display_name);
        $this->assertSame($accountName, $first->user->pseudo);
        Storage::disk('public')->assertExists($first->avatar);
        $this->actingAs($this->master)->get(route('games.show', $game))->assertSee('Le Boulanger');

        // Deux joueurs ne peuvent pas porter le même nom, et un joueur ne peut pas en renommer un autre.
        $this->actingAs($this->master)->put(route('games.players.update', [$game, $second]), ['pseudo' => 'le boulanger'])
            ->assertSessionHasErrorsIn('player'.$second->id, 'pseudo');
        $this->actingAs($first->user)->put(route('games.players.update', [$game, $second]), ['pseudo' => 'Intrus'])
            ->assertForbidden();
    }

    public function test_relaunch_keeps_names_and_lets_the_master_change_the_roles(): void
    {
        $game = $this->waitingGame(['loup_garou' => 1, 'villageois' => 3], joined: 4, attributes: ['reveal_dead_roles' => true]);
        $game->players()->where('number', 1)->update(['pseudo' => 'Le Maire']);
        $game->forceFill(['status' => Game::ENDED])->save();

        $response = $this->actingAs($this->master)->post(route('games.relaunch', $game), ['edit_roles' => 1]);

        $next = Game::findOrFail($game->fresh()->next_game_id);
        $response->assertRedirect(route('games.composition.edit', $next));
        $this->assertTrue($next->reveal_dead_roles);
        $this->assertSame('Le Maire', $next->players()->where('number', 1)->value('pseudo'));
    }

    public function test_the_games_list_is_marked_to_refresh_itself(): void
    {
        $this->actingAs($this->master)->get(route('games.index'))->assertSee('data-live-list', false);
    }
}
