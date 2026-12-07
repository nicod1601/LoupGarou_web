<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameTest extends TestCase
{
    use RefreshDatabase;

    private function payload(User $master, array $overrides = []): array
    {
        return array_merge([
            'name' => 'La nuit des loups',
            'max_players' => 6,
            'master_id' => $master->id,
            'roles' => ['loup_garou' => 2, 'villageois' => 3, 'voyante' => 1],
        ], $overrides);
    }

    private function makeGame(User $creator, ?User $master = null, int $players = 0): Game
    {
        $master ??= $creator;
        $game = Game::create([
            'name' => 'Partie', 'creator_id' => $creator->id, 'master_id' => $master->id, 'max_players' => 4,
        ]);
        $game->roles()->createMany([
            ['role' => 'loup_garou', 'count' => 1],
            ['role' => 'villageois', 'count' => 2],
            ['role' => 'voyante', 'count' => 1],
        ]);
        User::factory($players)->create()->each(
            fn (User $u, int $i) => GamePlayer::create(['game_id' => $game->id, 'user_id' => $u->id, 'number' => $i + 1])
        );

        return $game;
    }

    public function test_user_can_create_a_game_with_master_and_roles(): void
    {
        $creator = User::factory()->create();
        $master = User::factory()->create();

        $this->actingAs($creator)->post(route('games.store'), $this->payload($master))
            ->assertRedirect();

        $game = Game::firstOrFail();
        $this->assertSame($creator->id, $game->creator_id);
        $this->assertSame($master->id, $game->master_id);
        $this->assertSame(6, $game->max_players);
        $this->assertSame(['loup_garou' => 2, 'villageois' => 3, 'voyante' => 1], $game->roles->pluck('count', 'role')->all());
    }

    public function test_role_total_must_match_places(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('games.store'), $this->payload($user, ['roles' => ['loup_garou' => 1, 'villageois' => 2]]))
            ->assertSessionHasErrors('roles');

        $this->assertDatabaseCount('games', 0);
    }

    public function test_game_needs_a_wolf_and_a_villager(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('games.store'), $this->payload($user, ['roles' => ['villageois' => 6]]))
            ->assertSessionHasErrors('roles');

        $this->actingAs($user)
            ->post(route('games.store'), $this->payload($user, ['roles' => ['loup_garou' => 6]]))
            ->assertSessionHasErrors('roles');
    }

    public function test_unknown_role_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('games.store'), $this->payload($user, ['roles' => ['loup_garou' => 2, 'villageois' => 3, 'dieu' => 1]]))
            ->assertSessionHasErrors('roles');
    }

    public function test_unique_role_cannot_be_taken_twice(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('games.store'), $this->payload($user, ['roles' => ['loup_garou' => 2, 'villageois' => 2, 'voyante' => 2]]))
            ->assertSessionHasErrors(['roles' => 'Voyante : 1 maximum par partie.']);

        $this->assertDatabaseCount('games', 0);
    }

    public function test_brothers_must_come_in_threes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('games.store'), $this->payload($user, ['roles' => ['loup_garou' => 1, 'freres' => 2, 'villageois' => 3]]))
            ->assertSessionHasErrors(['roles' => 'Frères : le nombre doit être un multiple de 3.']);

        $this->assertDatabaseCount('games', 0);
    }

    public function test_game_with_wolf_variants_and_brothers_is_created(): void
    {
        $user = User::factory()->create();
        $roles = ['loup_blanc' => 1, 'freres' => 3, 'villageois' => 2];

        $this->actingAs($user)->post(route('games.store'), $this->payload($user, ['roles' => $roles]))
            ->assertRedirect();

        $this->assertEquals($roles, Game::firstOrFail()->roles->pluck('count', 'role')->all());
    }

    public function test_create_form_lists_roles_grouped_by_team(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('games.create'))
            ->assertOk()
            ->assertSeeInOrder(['Camp des loups-garous', 'Infect père des loups', 'Camp du village', 'Salvateur', 'Solitaires', 'Joueur de flûte']);
    }

    public function test_player_joins_and_gets_lowest_free_number(): void
    {
        $game = $this->makeGame(User::factory()->create(), null, 2);
        $newcomer = User::factory()->create();

        $this->actingAs($newcomer)->post(route('games.join', $game))->assertRedirect();
        $this->assertSame(3, $game->players()->where('user_id', $newcomer->id)->value('number'));

        // Un joueur part : sa place (n°1) est la prochaine attribuée.
        $game->players()->where('number', 1)->delete();
        $other = User::factory()->create();
        $this->actingAs($other)->post(route('games.join', $game));
        $this->assertSame(1, $game->players()->where('user_id', $other->id)->value('number'));
    }

    public function test_master_cannot_play_and_nobody_joins_twice_or_when_full(): void
    {
        $master = User::factory()->create();
        $game = $this->makeGame($master, null, 3);

        $this->actingAs($master)->post(route('games.join', $game));
        $this->assertSame(3, $game->players()->count());

        $player = $game->players()->first()->user;
        $this->actingAs($player)->post(route('games.join', $game));
        $this->assertSame(3, $game->players()->count());

        $this->actingAs(User::factory()->create())->post(route('games.join', $game));
        $this->assertSame(4, $game->players()->count());

        $this->actingAs(User::factory()->create())->post(route('games.join', $game));
        $this->assertSame(4, $game->players()->count());
    }

    public function test_master_is_not_shown_in_the_player_grid(): void
    {
        $master = User::factory()->create(['pseudo' => 'MaitreZ']);
        $game = $this->makeGame($master, null, 2);

        $html = $this->actingAs($master)->get(route('games.show', $game))->assertOk()->getContent();

        // Sans photo, chaque joueur est dessiné en maison (aria-label « Maison de … »).
        $this->assertStringNotContainsString('Maison de MaitreZ', $html);
        $this->assertSame(2, substr_count($html, 'aria-label="Maison de '));
        $this->assertSame(2, substr_count($html, 'Place libre'));
    }

    public function test_only_the_master_can_start_and_only_when_full(): void
    {
        $master = User::factory()->create();
        $game = $this->makeGame($master, null, 3);

        $this->actingAs($master)->post(route('games.start', $game))->assertSessionHas('error');
        $this->assertTrue($game->fresh()->isWaiting());

        $game->players()->create(['user_id' => User::factory()->create()->id, 'number' => 4]);

        $this->actingAs($game->players()->first()->user)->post(route('games.start', $game))->assertForbidden();
        $this->assertTrue($game->fresh()->isWaiting());

        $this->actingAs($master)->post(route('games.start', $game))->assertSessionHas('status');
        $this->assertTrue($game->fresh()->isStarted());
    }

    public function test_start_distributes_exactly_the_configured_roles(): void
    {
        $master = User::factory()->create();
        $game = $this->makeGame($master, null, 4);

        $this->actingAs($master)->post(route('games.start', $game));

        $given = $game->players()->pluck('role')->sort()->values()->all();
        $this->assertSame(['loup_garou', 'villageois', 'villageois', 'voyante'], $given);
    }

    public function test_players_only_see_their_own_role_and_master_sees_all(): void
    {
        $master = User::factory()->create();
        $game = $this->makeGame($master, null, 4);
        $this->actingAs($master)->post(route('games.start', $game));

        $players = $game->players()->with('user')->get();
        $wolf = $players->firstWhere('role', 'loup_garou');
        $seer = $players->firstWhere('role', 'voyante');

        // La voyante voit sa propre carte, mais pas le rôle du loup ni la composition de la partie.
        $html = $this->actingAs($seer->user)->get(route('games.show', $game))->getContent();
        $this->assertStringContainsString('Ton rôle', $html);
        $this->assertStringContainsString('Voyante', $html);
        $this->assertStringNotContainsString('Loup-garou', $html);
        $this->assertStringNotContainsString('Composition', $html);

        // Le maître du jeu voit le rôle de chacun.
        $html = $this->actingAs($master)->get(route('games.show', $game))->getContent();
        foreach ($players as $player) {
            $this->assertStringContainsString($player->role_label, $html);
        }
        $this->assertStringContainsString('Loup-garou', $html);
        $this->assertNotNull($wolf);
    }

    public function test_cannot_join_or_leave_after_start(): void
    {
        $master = User::factory()->create();
        $game = $this->makeGame($master, null, 4);
        $this->actingAs($master)->post(route('games.start', $game));

        $this->actingAs(User::factory()->create())->post(route('games.join', $game));
        $this->assertSame(4, $game->players()->count());

        $this->actingAs($game->players()->first()->user)->post(route('games.leave', $game));
        $this->assertSame(4, $game->players()->count());
    }

    public function test_only_creator_master_or_admin_can_delete_a_game(): void
    {
        $creator = User::factory()->create();
        $game = $this->makeGame($creator);

        $this->actingAs(User::factory()->create())->delete(route('games.destroy', $game))->assertForbidden();
        $this->assertDatabaseCount('games', 1);

        $this->actingAs(User::factory()->admin()->create())->delete(route('games.destroy', $game))->assertRedirect();
        $this->assertDatabaseCount('games', 0);
    }

    public function test_ghost_mode_is_chosen_when_creating_a_game(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('games.store'), $this->payload($user, ['name' => 'Avec fantômes', 'ghost_mode' => '1']));
        $this->actingAs($user)->post(route('games.store'), $this->payload($user, ['name' => 'Sans fantômes']));

        $this->assertTrue(Game::where('name', 'Avec fantômes')->sole()->ghost_mode);
        $this->assertFalse(Game::where('name', 'Sans fantômes')->sole()->ghost_mode);
    }
}
